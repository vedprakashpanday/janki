@extends('layout.app')

@section('content')
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/buttons/2.4.1/css/buttons.bootstrap5.min.css">

    <style>
        .table-custom th {
            background-color: var(--sidebar-bg);
            color: #fff;
            font-size: 12.5px;
            border: none;
            white-space: nowrap;
        }

        .table-custom td {
            font-size: 13px;
            vertical-align: middle;
            border-bottom: 1px solid var(--border-color);
        }

        .emp-id-badge {
            color: var(--brand-primary);
            font-weight: 700;
            font-size: 12px;
        }

        .draft-badge {
            background: #fef3c7;
            color: #92400e;
            font-size: 10px;
            padding: 1px 6px;
            border-radius: 10px;
            font-weight: 600;
        }

        .emp-card {
            background: #fff;
            border-radius: 8px;
            border: 1px solid var(--border-color);
            padding: 10px;
            margin-bottom: 8px;
            box-shadow: 0 2px 4px var(--shadow-color);
        }

        @media (max-width: 768px) {
            .container-fluid.dir-wrapper {
                padding: 4px !important;
            }

            .modal-xl {
                max-width: 99%;
                margin: 4px auto;
            }

            .modal-body {
                padding: 10px !important;
            }
        }

        @media (min-width: 769px) {
            .modal-xl {
                max-width: 94%;
            }
        }

        .status-select {
            font-size: 11.5px;
            font-weight: 600;
            padding: 2px 22px 2px 8px;
            border-radius: 20px;
            cursor: pointer;
            width: auto;
            display: inline-block;
        }

        .status-select.st-active {
            background-color: #dcfce7;
            color: #166534;
            border-color: #86efac;
        }

        .status-select.st-inactive {
            background-color: #fee2e2;
            color: #991b1b;
            border-color: #fca5a5;
        }

        .status-select.st-pending {
            background-color: #fef3c7;
            color: #92400e;
            border-color: #fcd34d;
        }

        #bulkActionBar {
            position: fixed;
            bottom: 18px;
            left: 50%;
            transform: translateX(-50%);
            z-index: 1060;
            background: var(--sidebar-bg);
            color: #fff;
            padding: 8px 14px;
            border-radius: 50px;
            box-shadow: 0 8px 24px rgba(0, 0, 0, 0.25);
            display: none;
            align-items: center;
            gap: 10px;
        }

        .nav-pills .nav-link {
            color: #64748b;
            font-weight: 600;
            font-size: 12.5px;
        }

        .nav-pills .nav-link.active {
            background-color: var(--sidebar-bg);
            color: #fff;
        }

        .form-label {
            color: #475569;
            margin-bottom: 0.15rem;
            font-size: 12px;
        }

        .section-subhead {
            font-size: 13px;
            font-weight: 700;
            color: var(--brand-primary);
            border-bottom: 1px solid #e2e8f0;
            padding-bottom: 4px;
            margin: 12px 0 10px;
        }

        .bank-row-card {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 10px;
            margin-bottom: 10px;
            position: relative;
        }

        .file-preview-wrapper {
            display: none;
            position: relative;
            margin-top: 8px;
            padding: 8px;
            border: 1px dashed #cbd5e1;
            border-radius: 6px;
            background: #f8fafc;
            width: fit-content;
        }

        .remove-preview-btn {
            position: absolute;
            top: -10px;
            right: -10px;
            border-radius: 50%;
            width: 22px;
            height: 22px;
            padding: 0;
            font-size: 11px;
            display: flex;
            align-items: center;
            justify-content: center;
        }
    </style>

    <div class="container-fluid p-0 dir-wrapper">
        {{-- Header --}}
        <div class="d-flex justify-content-between align-items-center mb-2 mb-md-3">
            <div>
                <h5 class="fw-bold mb-0" style="color: var(--sidebar-bg);">
                    <i class="fas fa-user-shield text-primary me-1"></i> Company Directors
                </h5>
                <p class="text-secondary small d-none d-md-block mb-0">Manage corporate board of directors and legal
                    documents</p>
            </div>
            <button class="btn btn-sm text-white px-2 px-md-3 py-1 py-md-2 shadow-sm secured-item"
                data-permission="director_add" style="background-color: var(--brand-primary);" onclick="openAddModal()"
                title="Add Director">
                <i class="fas fa-user-plus"></i> <span class="d-none d-md-inline ms-1">Add Director</span>
            </button>
        </div>

        {{-- Mobile Search & Export --}}
        <div class="d-flex d-md-none gap-1 mb-2">
            <input type="text" id="mobileSearch" class="form-control form-control-sm shadow-sm"
                placeholder="Search Director...">
            <button class="btn btn-sm text-white shadow-sm px-2" style="background-color: #10b981;" id="mobileExcelBtn"
                title="Export Excel">
                <i class="fas fa-file-excel"></i>
            </button>
        </div>

        {{-- Desktop Table --}}
        <div class="card border-0 shadow-sm d-none d-md-block">
            <div class="card-body p-3">
                <div class="table-responsive">
                    <table id="directorTable" class="table table-hover table-custom w-100">
                        <thead>
                            <tr>
                                <th style="width: 30px;"><input type="checkbox" class="form-check-input"
                                        id="selectAllTable"></th>
                                <th>Director ID</th>
                                <th>Name</th>
                                <th>Mobile</th>
                                <th>Email</th>
                                <th>Status</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>
            </div>
        </div>

        {{-- Mobile Cards --}}
        <div id="mobileCardsContainer" class="d-block d-md-none">
            <div class="text-center text-muted my-3" id="cardsLoader">
                <i class="fas fa-spinner fa-spin fs-4 mb-1"></i><br><small>Loading...</small>
            </div>
        </div>
    </div>

    {{-- Floating Bulk Action Bar --}}
    <div id="bulkActionBar">
        <span class="small fw-bold"><span id="selectedCount">0</span> Selected</span>
        <button type="button" class="btn btn-sm btn-light py-0 px-2 fw-semibold" id="btnFloatSelectAll" title="Select All">
            <i class="fas fa-check-double"></i> <span class="d-none d-md-inline ms-1">Select All</span>
        </button>
        <button type="button" class="btn btn-sm btn-warning py-0 px-2 fw-semibold secured-item"
            data-permission="director_delete" id="btnFloatDeleteSelected" title="Soft Delete Selected">
            <i class="fas fa-trash-alt"></i> <span class="d-none d-md-inline ms-1">Delete</span>
        </button>
        <button type="button" class="btn btn-sm btn-danger py-0 px-2 fw-semibold d-none" id="btnFloatPermDelete"
            title="Permanent Delete (Admin Only)">
            <i class="fas fa-skull-crossbones"></i> <span class="d-none d-md-inline ms-1">Permanent Delete</span>
        </button>
    </div>

    {{-- Add / Edit Modal --}}
    <div class="modal fade" id="directorModal" tabindex="-1" aria-hidden="true" data-bs-backdrop="static">
        <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content border-0 shadow-lg">
                <div class="modal-header border-bottom py-2 px-3">
                    <h6 class="modal-title fw-bold mb-0" style="color: var(--sidebar-bg);" id="modalTitle">
                        <i class="fas fa-user-tie me-1 text-primary"></i> Register New Director
                    </h6>
                    <button type="button" class="btn-close shadow-none" data-bs-dismiss="modal"></button>
                </div>

                <div class="modal-body p-2 p-md-3">
                    <form id="directorForm" enctype="multipart/form-data">
                        <input type="hidden" name="id" id="edit_id">
                        <input type="hidden" name="_method" id="form_method" value="POST">
                        <input type="hidden" name="is_draft" id="is_draft" value="0">
                        <input type="hidden" name="current_step" id="current_step" value="1">

                        {{-- Tabs --}}
                        <ul class="nav nav-pills mb-3 bg-light p-1 rounded-3 shadow-sm flex-nowrap overflow-auto"
                            id="directorTabs" style="white-space: nowrap;">
                            <li class="nav-item"><a class="nav-link active py-1 px-2 px-md-3" data-bs-toggle="tab"
                                    data-step="1" href="#personal"><i class="fas fa-user me-1"></i> Personal</a></li>
                            <li class="nav-item"><a class="nav-link py-1 px-2 px-md-3" data-bs-toggle="tab"
                                    data-step="2" href="#bank"><i class="fas fa-university me-1"></i> Bank</a></li>
                            <li class="nav-item"><a class="nav-link py-1 px-2 px-md-3" data-bs-toggle="tab"
                                    data-step="3" href="#nominee"><i class="fas fa-users me-1"></i> Nominee</a></li>
                            <li class="nav-item"><a class="nav-link py-1 px-2 px-md-3" data-bs-toggle="tab"
                                    data-step="4" href="#dirDocs"><i class="fas fa-file-alt me-1"></i> Director Docs</a>
                            </li>
                            <li class="nav-item"><a class="nav-link py-1 px-2 px-md-3" data-bs-toggle="tab"
                                    data-step="5" href="#nomDocsStatus"><i class="fas fa-clipboard-check me-1"></i> Nom
                                    Docs & Submit</a></li>
                        </ul>

                        <div class="tab-content">
                            {{-- ================= TAB 1: PERSONAL ================= --}}
                            <div class="tab-pane fade show active" id="personal">
                                <div class="section-subhead mt-0">Basic Information</div>
                                <div class="row g-2">
                                    <div class="col-6 col-md-3">
                                        <label class="form-label fw-bold">Director ID</label>
                                        <input type="text" name="director_id" id="director_id"
                                            class="form-control form-control-sm fw-bold text-primary bg-light" readonly>
                                    </div>
                                    <div class="col-6 col-md-3">
                                        <label class="form-label fw-bold">Full Name <span
                                                class="text-danger">*</span></label>
                                        <input type="text" name="full_name" id="full_name"
                                            class="form-control form-control-sm" required>
                                    </div>
                                    <div class="col-6 col-md-3">
                                        <label class="form-label fw-bold">Father's Name</label>
                                        <input type="text" name="father_name" id="father_name"
                                            class="form-control form-control-sm">
                                    </div>
                                    <div class="col-6 col-md-3">
                                        <label class="form-label fw-bold">Mother's Name</label>
                                        <input type="text" name="mother_name" id="mother_name"
                                            class="form-control form-control-sm">
                                    </div>
                                    <div class="col-6 col-md-3">
                                        <label class="form-label fw-bold">Designation</label>
                                        <input type="text" name="designation" id="designation"
                                            class="form-control form-control-sm fw-bold bg-light" value="Director"
                                            readonly>
                                    </div>
                                    <div class="col-6 col-md-3">
                                        <label class="form-label fw-bold">Gender</label>
                                        <div class="pt-1">
                                            <div class="form-check form-check-inline me-2"><input class="form-check-input"
                                                    type="radio" name="gender" value="Male" id="g_male"><label
                                                    class="form-check-label small" for="g_male">Male</label></div>
                                            <div class="form-check form-check-inline me-2"><input class="form-check-input"
                                                    type="radio" name="gender" value="Female" id="g_female"><label
                                                    class="form-check-label small" for="g_female">Female</label></div>
                                            <div class="form-check form-check-inline"><input class="form-check-input"
                                                    type="radio" name="gender" value="Others" id="g_others"><label
                                                    class="form-check-label small" for="g_others">Others</label></div>
                                        </div>
                                    </div>
                                    <div class="col-6 col-md-3">
                                        <label class="form-label fw-bold">Marital Status</label>
                                        <select name="marital_status" id="marital_status"
                                            class="form-select form-select-sm">
                                            <option value="Unmarried">Unmarried</option>
                                            <option value="Married">Married</option>
                                            <option value="Other">Other</option>
                                        </select>
                                    </div>
                                    <div class="col-6 col-md-3" id="spouse_container" style="display:none;">
                                        <label class="form-label fw-bold">Spouse Name</label>
                                        <input type="text" name="spouse_name" id="spouse_name"
                                            class="form-control form-control-sm">
                                    </div>
                                    <div class="col-6 col-md-3" id="doa_container" style="display:none;">
                                        <label class="form-label fw-bold">Date of Anniversary</label>
                                        <input type="date" name="anniversary_date" id="anniversary_date"
                                            class="form-control form-control-sm">
                                    </div>
                                    <div class="col-6 col-md-3">
                                        <label class="form-label fw-bold">Date of Birth</label>
                                        <input type="date" name="dob" id="dob"
                                            class="form-control form-control-sm">
                                    </div>
                                    <div class="col-6 col-md-3">
                                        <label class="form-label fw-bold">Blood Group</label>
                                        <select name="blood_group" id="blood_group" class="form-select form-select-sm">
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
                                    <div class="col-6 col-md-3">
                                        <label class="form-label fw-bold">Contact No <span
                                                class="text-danger">*</span></label>
                                        <input type="text" name="contact_no" id="contact_no"
                                            class="form-control form-control-sm" maxlength="15" required>
                                    </div>
                                    <div class="col-6 col-md-3">
                                        <label class="form-label fw-bold">Alternate No</label>
                                        <input type="text" name="alternate_no" id="alternate_no"
                                            class="form-control form-control-sm" maxlength="15">
                                    </div>
                                    <div class="col-6 col-md-3">
                                        <label class="form-label fw-bold">Email ID</label>
                                        <input type="email" name="email" id="email"
                                            class="form-control form-control-sm">
                                    </div>
                                    <div class="col-6 col-md-3">
                                        <label class="form-label fw-bold">PAN No</label>
                                        <input type="text" name="pan_no" id="pan_no"
                                            class="form-control form-control-sm" style="text-transform:uppercase;"
                                            maxlength="10">
                                    </div>
                                    <div class="col-6 col-md-3">
                                        <label class="form-label fw-bold">Aadhar Card No <span
                                                class="text-danger">*</span></label>
                                        <input type="text" name="aadhar_no" id="aadhar_no"
                                            class="form-control form-control-sm" maxlength="20" required>
                                    </div>
                                    <div class="col-6 col-md-3">
                                        <label class="form-label fw-bold text-primary">Auto Password</label>
                                        <input type="text" name="password" id="mem_pass"
                                            class="form-control form-control-sm bg-light" readonly>
                                    </div>
                                </div>

                                {{-- Director Communication Address --}}
                                <div class="section-subhead">Communication Address</div>
                                <div class="row g-2">
                                    <div class="col-6 col-md-3"><label class="form-label fw-bold">Ward No / House
                                            No</label><input type="text" name="comm_ward_house_no"
                                            id="comm_ward_house_no" class="form-control form-control-sm dir-comm"></div>
                                    <div class="col-6 col-md-3"><label class="form-label fw-bold">Mohalla /
                                            Village</label><input type="text" name="comm_mohalla_village"
                                            id="comm_mohalla_village" class="form-control form-control-sm dir-comm"></div>
                                    <div class="col-6 col-md-3"><label class="form-label fw-bold">Panchayat</label><input
                                            type="text" name="comm_panchayat" id="comm_panchayat"
                                            class="form-control form-control-sm dir-comm"></div>
                                    <div class="col-6 col-md-3"><label class="form-label fw-bold">Post
                                            Office</label><input type="text" name="comm_post_office"
                                            id="comm_post_office" class="form-control form-control-sm dir-comm"></div>
                                    <div class="col-6 col-md-3"><label class="form-label fw-bold">Police
                                            Station</label><input type="text" name="comm_police_station"
                                            id="comm_police_station" class="form-control form-control-sm dir-comm"></div>
                                    <div class="col-6 col-md-3"><label class="form-label fw-bold">Block /
                                            Circle</label><input type="text" name="comm_block_circle"
                                            id="comm_block_circle" class="form-control form-control-sm dir-comm"></div>
                                    <div class="col-6 col-md-3"><label class="form-label fw-bold">District</label><input
                                            type="text" name="comm_district" id="comm_district"
                                            class="form-control form-control-sm dir-comm"></div>
                                    <div class="col-6 col-md-3"><label class="form-label fw-bold">State</label><input
                                            type="text" name="comm_state" id="comm_state"
                                            class="form-control form-control-sm dir-comm"></div>
                                    <div class="col-6 col-md-3"><label class="form-label fw-bold">Pincode</label><input
                                            type="text" name="comm_pincode" id="comm_pincode"
                                            class="form-control form-control-sm dir-comm" maxlength="6"></div>
                                    <div class="col-6 col-md-3"><label class="form-label fw-bold">Landmark</label><input
                                            type="text" name="comm_landmark" id="comm_landmark"
                                            class="form-control form-control-sm dir-comm"></div>
                                </div>

                                {{-- Director Correspondence Address --}}
                                <div class="section-subhead d-flex justify-content-between align-items-center">
                                    <span>Correspondence Address</span>
                                    <div class="form-check mb-0">
                                        <input class="form-check-input" type="checkbox" name="same_as_comm_address"
                                            value="1" id="same_as_comm_address">
                                        <label class="form-check-label small fw-semibold text-dark"
                                            for="same_as_comm_address">Same as Communication Address</label>
                                    </div>
                                </div>
                                <div class="row g-2">
                                    <div class="col-6 col-md-3"><label class="form-label fw-bold">Ward No / House
                                            No</label><input type="text" name="corr_ward_house_no"
                                            id="corr_ward_house_no" class="form-control form-control-sm dir-corr"></div>
                                    <div class="col-6 col-md-3"><label class="form-label fw-bold">Mohalla /
                                            Village</label><input type="text" name="corr_mohalla_village"
                                            id="corr_mohalla_village" class="form-control form-control-sm dir-corr"></div>
                                    <div class="col-6 col-md-3"><label class="form-label fw-bold">Panchayat</label><input
                                            type="text" name="corr_panchayat" id="corr_panchayat"
                                            class="form-control form-control-sm dir-corr"></div>
                                    <div class="col-6 col-md-3"><label class="form-label fw-bold">Post
                                            Office</label><input type="text" name="corr_post_office"
                                            id="corr_post_office" class="form-control form-control-sm dir-corr"></div>
                                    <div class="col-6 col-md-3"><label class="form-label fw-bold">Police
                                            Station</label><input type="text" name="corr_police_station"
                                            id="corr_police_station" class="form-control form-control-sm dir-corr"></div>
                                    <div class="col-6 col-md-3"><label class="form-label fw-bold">Block /
                                            Circle</label><input type="text" name="corr_block_circle"
                                            id="corr_block_circle" class="form-control form-control-sm dir-corr"></div>
                                    <div class="col-6 col-md-3"><label class="form-label fw-bold">District</label><input
                                            type="text" name="corr_district" id="corr_district"
                                            class="form-control form-control-sm dir-corr"></div>
                                    <div class="col-6 col-md-3"><label class="form-label fw-bold">State</label><input
                                            type="text" name="corr_state" id="corr_state"
                                            class="form-control form-control-sm dir-corr"></div>
                                    <div class="col-6 col-md-3"><label class="form-label fw-bold">Pincode</label><input
                                            type="text" name="corr_pincode" id="corr_pincode"
                                            class="form-control form-control-sm dir-corr" maxlength="6"></div>
                                    <div class="col-6 col-md-3"><label class="form-label fw-bold">Landmark</label><input
                                            type="text" name="corr_landmark" id="corr_landmark"
                                            class="form-control form-control-sm dir-corr"></div>
                                </div>

                                <div class="d-flex justify-content-end mt-3 pt-2 border-top">
                                    <button type="button" class="btn btn-sm btn-primary px-3 save-next-btn"
                                        data-next-tab="#bank" data-step="1">
                                        Save & Next <i class="fas fa-arrow-right ms-1"></i>
                                    </button>
                                </div>
                            </div>

                            {{-- ================= TAB 2: MULTIPLE BANK ACCOUNTS ================= --}}
                            <div class="tab-pane fade" id="bank">
                                <div class="d-flex justify-content-between align-items-center mb-2 border-bottom pb-2">
                                    <span class="fw-bold small" style="color: var(--brand-primary);">Bank Accounts
                                        (Multiple Allowed)</span>
                                    <button type="button" class="btn btn-sm btn-success py-0 px-2" id="addBankRowBtn">
                                        <i class="fas fa-plus"></i> <span class="d-none d-md-inline ms-1">Add Bank</span>
                                    </button>
                                </div>

                                <div id="bankAccountsContainer"></div>

                                <div class="d-flex justify-content-between mt-3 pt-2 border-top">
                                    <button type="button" class="btn btn-sm btn-light border prev-tab-btn"
                                        data-prev-tab="#personal"><i class="fas fa-arrow-left"></i></button>
                                    <button type="button" class="btn btn-sm btn-primary px-3 save-next-btn"
                                        data-next-tab="#nominee" data-step="2">
                                        Save & Next <i class="fas fa-arrow-right ms-1"></i>
                                    </button>
                                </div>
                            </div>

                            {{-- ================= TAB 3: NOMINEE ================= --}}
                            <div class="tab-pane fade" id="nominee">
                                <div class="section-subhead mt-0">Nominee Details</div>
                                <div class="row g-2">
                                    <div class="col-6 col-md-3"><label class="form-label fw-bold">Nominee
                                            Name</label><input type="text" name="nominee_name" id="nominee_name"
                                            class="form-control form-control-sm"></div>
                                    <div class="col-6 col-md-3"><label class="form-label fw-bold">Relation</label><input
                                            type="text" name="nominee_relation" id="nominee_relation"
                                            class="form-control form-control-sm" placeholder="e.g. Wife, Son"></div>
                                    <div class="col-6 col-md-3"><label class="form-label fw-bold">S/o, D/o,
                                            W/o</label><input type="text" name="nominee_so_do_wo"
                                            id="nominee_so_do_wo" class="form-control form-control-sm"></div>
                                    <div class="col-6 col-md-3"><label class="form-label fw-bold">Date of
                                            Birth</label><input type="date" name="nominee_dob" id="nominee_dob"
                                            class="form-control form-control-sm"></div>
                                    <div class="col-6 col-md-3"><label class="form-label fw-bold">Mobile No</label><input
                                            type="text" name="nominee_mobile" id="nominee_mobile"
                                            class="form-control form-control-sm" maxlength="15"></div>
                                    <div class="col-6 col-md-3"><label class="form-label fw-bold">Alt Mobile
                                            No</label><input type="text" name="nominee_alt_mobile"
                                            id="nominee_alt_mobile" class="form-control form-control-sm" maxlength="15">
                                    </div>
                                    <div class="col-6 col-md-3"><label class="form-label fw-bold">Email Id</label><input
                                            type="email" name="nominee_email" id="nominee_email"
                                            class="form-control form-control-sm"></div>
                                    <div class="col-6 col-md-3"><label class="form-label fw-bold">Nominee
                                            Aadhar</label><input type="text" name="nominee_aadhar" id="nominee_aadhar"
                                            class="form-control form-control-sm" maxlength="20"></div>
                                    <div class="col-6 col-md-3"><label class="form-label fw-bold">Nominee
                                            PAN</label><input type="text" name="nominee_pan" id="nominee_pan"
                                            class="form-control form-control-sm" style="text-transform:uppercase;"
                                            maxlength="10"></div>
                                </div>

                                {{-- Nominee Communication Address --}}
                                <div class="section-subhead">Nominee Communication Address</div>
                                <div class="row g-2">
                                    <div class="col-6 col-md-3"><label class="form-label fw-bold">Ward No / House
                                            No</label><input type="text" name="nom_comm_ward_house_no"
                                            id="nom_comm_ward_house_no" class="form-control form-control-sm nom-comm">
                                    </div>
                                    <div class="col-6 col-md-3"><label class="form-label fw-bold">Mohalla /
                                            Village</label><input type="text" name="nom_comm_mohalla_village"
                                            id="nom_comm_mohalla_village" class="form-control form-control-sm nom-comm">
                                    </div>
                                    <div class="col-6 col-md-3"><label class="form-label fw-bold">Panchayat</label><input
                                            type="text" name="nom_comm_panchayat" id="nom_comm_panchayat"
                                            class="form-control form-control-sm nom-comm"></div>
                                    <div class="col-6 col-md-3"><label class="form-label fw-bold">Post
                                            Office</label><input type="text" name="nom_comm_post_office"
                                            id="nom_comm_post_office" class="form-control form-control-sm nom-comm"></div>
                                    <div class="col-6 col-md-3"><label class="form-label fw-bold">Police
                                            Station</label><input type="text" name="nom_comm_police_station"
                                            id="nom_comm_police_station" class="form-control form-control-sm nom-comm">
                                    </div>
                                    <div class="col-6 col-md-3"><label class="form-label fw-bold">Block /
                                            Circle</label><input type="text" name="nom_comm_block_circle"
                                            id="nom_comm_block_circle" class="form-control form-control-sm nom-comm">
                                    </div>
                                    <div class="col-6 col-md-3"><label class="form-label fw-bold">District</label><input
                                            type="text" name="nom_comm_district" id="nom_comm_district"
                                            class="form-control form-control-sm nom-comm"></div>
                                    <div class="col-6 col-md-3"><label class="form-label fw-bold">State</label><input
                                            type="text" name="nom_comm_state" id="nom_comm_state"
                                            class="form-control form-control-sm nom-comm"></div>
                                    <div class="col-6 col-md-3"><label class="form-label fw-bold">Pincode</label><input
                                            type="text" name="nom_comm_pincode" id="nom_comm_pincode"
                                            class="form-control form-control-sm nom-comm" maxlength="6"></div>
                                    <div class="col-6 col-md-3"><label class="form-label fw-bold">Landmark</label><input
                                            type="text" name="nom_comm_landmark" id="nom_comm_landmark"
                                            class="form-control form-control-sm nom-comm"></div>
                                </div>

                                {{-- Nominee Correspondence Address --}}
                                <div class="section-subhead d-flex justify-content-between align-items-center">
                                    <span>Nominee Correspondence Address</span>
                                    <div class="form-check mb-0">
                                        <input class="form-check-input" type="checkbox" name="nom_same_as_comm_address"
                                            value="1" id="nom_same_as_comm_address">
                                        <label class="form-check-label small fw-semibold text-dark"
                                            for="nom_same_as_comm_address">Same as Communication Address</label>
                                    </div>
                                </div>
                                <div class="row g-2">
                                    <div class="col-6 col-md-3"><label class="form-label fw-bold">Ward No / House
                                            No</label><input type="text" name="nom_corr_ward_house_no"
                                            id="nom_corr_ward_house_no" class="form-control form-control-sm nom-corr">
                                    </div>
                                    <div class="col-6 col-md-3"><label class="form-label fw-bold">Mohalla /
                                            Village</label><input type="text" name="nom_corr_mohalla_village"
                                            id="nom_corr_mohalla_village" class="form-control form-control-sm nom-corr">
                                    </div>
                                    <div class="col-6 col-md-3"><label class="form-label fw-bold">Panchayat</label><input
                                            type="text" name="nom_corr_panchayat" id="nom_corr_panchayat"
                                            class="form-control form-control-sm nom-corr"></div>
                                    <div class="col-6 col-md-3"><label class="form-label fw-bold">Post
                                            Office</label><input type="text" name="nom_corr_post_office"
                                            id="nom_corr_post_office" class="form-control form-control-sm nom-corr"></div>
                                    <div class="col-6 col-md-3"><label class="form-label fw-bold">Police
                                            Station</label><input type="text" name="nom_corr_police_station"
                                            id="nom_corr_police_station" class="form-control form-control-sm nom-corr">
                                    </div>
                                    <div class="col-6 col-md-3"><label class="form-label fw-bold">Block /
                                            Circle</label><input type="text" name="nom_corr_block_circle"
                                            id="nom_corr_block_circle" class="form-control form-control-sm nom-corr">
                                    </div>
                                    <div class="col-6 col-md-3"><label class="form-label fw-bold">District</label><input
                                            type="text" name="nom_corr_district" id="nom_corr_district"
                                            class="form-control form-control-sm nom-corr"></div>
                                    <div class="col-6 col-md-3"><label class="form-label fw-bold">State</label><input
                                            type="text" name="nom_corr_state" id="nom_corr_state"
                                            class="form-control form-control-sm nom-corr"></div>
                                    <div class="col-6 col-md-3"><label class="form-label fw-bold">Pincode</label><input
                                            type="text" name="nom_corr_pincode" id="nom_corr_pincode"
                                            class="form-control form-control-sm nom-corr" maxlength="6"></div>
                                    <div class="col-6 col-md-3"><label class="form-label fw-bold">Landmark</label><input
                                            type="text" name="nom_corr_landmark" id="nom_corr_landmark"
                                            class="form-control form-control-sm nom-corr"></div>
                                </div>

                                <div class="d-flex justify-content-between mt-3 pt-2 border-top">
                                    <button type="button" class="btn btn-sm btn-light border prev-tab-btn"
                                        data-prev-tab="#bank"><i class="fas fa-arrow-left"></i></button>
                                    <button type="button" class="btn btn-sm btn-primary px-3 save-next-btn"
                                        data-next-tab="#dirDocs" data-step="3">
                                        Save & Next <i class="fas fa-arrow-right ms-1"></i>
                                    </button>
                                </div>
                            </div>

                            {{-- ================= TAB 4: DIRECTOR DOCS ================= --}}
                            <div class="tab-pane fade" id="dirDocs">
                                <div class="section-subhead mt-0">Upload Director Documents</div>
                                <div class="row g-2">
                                    <div class="col-6 col-md-3"><label class="form-label fw-bold">Passport
                                            Photo</label><input type="file" name="passport_photo"
                                            class="form-control form-control-sm" accept="image/*"></div>
                                    <div class="col-6 col-md-3"><label class="form-label fw-bold">Signature
                                            Photo</label><input type="file" name="signature_photo"
                                            class="form-control form-control-sm" accept="image/*"></div>
                                    <div class="col-6 col-md-3"><label class="form-label fw-bold">Aadhar
                                            (PDF)</label><input type="file" name="aadhar_pdf"
                                            class="form-control form-control-sm" accept=".pdf"></div>
                                    <div class="col-6 col-md-3"><label class="form-label fw-bold">PAN (PDF)</label><input
                                            type="file" name="pan_pdf" class="form-control form-control-sm"
                                            accept=".pdf"></div>
                                    <div class="col-6 col-md-3"><label class="form-label fw-bold">Passbook
                                            (PDF)</label><input type="file" name="bank_passbook_pdf"
                                            class="form-control form-control-sm" accept=".pdf"></div>
                                    <div class="col-6 col-md-3"><label class="form-label fw-bold">Residential
                                            Proof</label><input type="file" name="residential_proof_pdf"
                                            class="form-control form-control-sm" accept=".pdf"></div>
                                    <div class="col-6 col-md-3"><label class="form-label fw-bold">Landmark
                                            Doc</label><input type="file" name="landmark_doc_pdf"
                                            class="form-control form-control-sm" accept=".pdf"></div>
                                    <div class="col-6 col-md-3"><label class="form-label fw-bold">Other Doc</label><input
                                            type="file" name="other_doc_pdf" class="form-control form-control-sm"
                                            accept=".pdf"></div>
                                </div>

                                <div class="d-flex justify-content-between mt-3 pt-2 border-top">
                                    <button type="button" class="btn btn-sm btn-light border prev-tab-btn"
                                        data-prev-tab="#nominee"><i class="fas fa-arrow-left"></i></button>
                                    <button type="button" class="btn btn-sm btn-primary px-3 save-next-btn"
                                        data-next-tab="#nomDocsStatus" data-step="4">
                                        Save & Next <i class="fas fa-arrow-right ms-1"></i>
                                    </button>
                                </div>
                            </div>

                            {{-- ================= TAB 5: NOMINEE DOCS & FINAL SUBMIT ================= --}}
                            <div class="tab-pane fade" id="nomDocsStatus">
                                <div class="section-subhead mt-0">Nominee Documents</div>
                                <div class="row g-2 mb-3">
                                    <div class="col-6 col-md-3"><label class="form-label fw-bold">Nominee
                                            Photo</label><input type="file" name="nom_passport_photo"
                                            class="form-control form-control-sm" accept="image/*"></div>
                                    <div class="col-6 col-md-3"><label class="form-label fw-bold">Nominee
                                            Sign</label><input type="file" name="nom_signature_photo"
                                            class="form-control form-control-sm" accept="image/*"></div>
                                    <div class="col-6 col-md-3"><label class="form-label fw-bold">Nominee
                                            Aadhar</label><input type="file" name="nom_aadhar_pdf"
                                            class="form-control form-control-sm" accept=".pdf"></div>
                                    <div class="col-6 col-md-3"><label class="form-label fw-bold">Nominee
                                            PAN</label><input type="file" name="nom_pan_pdf"
                                            class="form-control form-control-sm" accept=".pdf"></div>
                                    <div class="col-6 col-md-3"><label class="form-label fw-bold">Nominee
                                            Passbook</label><input type="file" name="nom_bank_passbook_pdf"
                                            class="form-control form-control-sm" accept=".pdf"></div>
                                    <div class="col-6 col-md-3"><label class="form-label fw-bold">Residential
                                            Proof</label><input type="file" name="nom_residential_proof_pdf"
                                            class="form-control form-control-sm" accept=".pdf"></div>
                                    <div class="col-6 col-md-3"><label class="form-label fw-bold">Landmark
                                            Doc</label><input type="file" name="nom_landmark_doc_pdf"
                                            class="form-control form-control-sm" accept=".pdf"></div>
                                    <div class="col-6 col-md-3"><label class="form-label fw-bold">Other Doc</label><input
                                            type="file" name="nom_other_doc_pdf" class="form-control form-control-sm"
                                            accept=".pdf"></div>
                                </div>

                                <div class="section-subhead">Service Status</div>
                                <div class="row g-2">
                                    <div class="col-6 col-md-3">
                                        <label class="form-label fw-bold">Status</label>
                                        <select class="form-select form-select-sm" name="status" id="status">
                                            <option value="active">Active</option>
                                            <option value="pending">Pending</option>
                                            <option value="inactive">Inactive</option>
                                        </select>
                                    </div>
                                    <div class="col-6 col-md-3 leave-fields" style="display:none;">
                                        <label class="form-label fw-bold">Date of Leaving/Death</label>
                                        <input type="date" name="date_of_leaving_death" id="date_of_leaving_death"
                                            class="form-control form-control-sm">
                                    </div>
                                </div>

                                <div class="d-flex justify-content-between mt-3 pt-2 border-top">
                                    <button type="button" class="btn btn-sm btn-light border prev-tab-btn"
                                        data-prev-tab="#dirDocs"><i class="fas fa-arrow-left"></i></button>
                                    <button type="submit" class="btn btn-sm text-white px-4 fw-bold"
                                        style="background-color: var(--sidebar-bg);" id="saveBtn">
                                        <i class="fas fa-check-circle me-1"></i> Final Submit
                                    </button>
                                </div>
                            </div>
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
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <script>
        $(document).ready(function() {
            const apiToken = localStorage.getItem('admin_token') || localStorage.getItem('emp_token');
            if (!apiToken) window.location.href = '/login';

            $.ajaxSetup({
                headers: {
                    'Authorization': 'Bearer ' + apiToken
                }
            });
            $.fn.dataTable.ext.errMode = 'none';

            let bankRowIndex = 0;

            // 🔴 Inline Red Validation Helper
            function clearValidationErrors() {
                $('#directorForm .is-invalid').removeClass('is-invalid');
                $('#directorForm .field-error').remove();
            }

            function showFieldError(fieldName, message) {
                let input = $(`#directorForm [name="${fieldName}"]`);
                if (input.length) {
                    input.addClass('is-invalid');
                    input.after(
                        `<span class="text-danger small d-block mt-1 field-error"><i class="fas fa-exclamation-circle me-1"></i>${message}</span>`
                        );
                }
            }

            $(document).on('input change', '#directorForm .is-invalid', function() {
                $(this).removeClass('is-invalid');
                $(this).next('.field-error').remove();
            });

            function statusDropdownHtml(id, currentStatus) {
                const st = (currentStatus || 'pending').toLowerCase();
                return `
                    <select class="form-select form-select-sm status-select st-${st} row-status-toggle secured-item"
                        data-permission="director_edit" data-id="${id}">
                        <option value="active" ${st === 'active' ? 'selected' : ''}>Active</option>
                        <option value="pending" ${st === 'pending' ? 'selected' : ''}>Pending</option>
                        <option value="inactive" ${st === 'inactive' ? 'selected' : ''}>Inactive</option>
                    </select>`;
            }

            let table = $('#directorTable').DataTable({
                language: {
                    infoFiltered: ""
                },
                processing: true,
                serverSide: true,
                ajax: {
                    url: '/api/v1/directors',
                    type: 'GET',
                    dataSrc: 'data'
                },
                dom: '<"row mb-2"<"col-md-6"B><"col-md-6"f>>rt<"row mt-2"<"col-md-6"i><"col-md-6"p>>',
                buttons: [{
                    extend: 'excelHtml5',
                    text: '<i class="fas fa-file-excel me-1"></i> Export Excel',
                    className: 'btn btn-success btn-sm shadow-sm'
                }],
                columns: [{
                        data: 'id',
                        orderable: false,
                        render: d =>
                            `<input type="checkbox" class="form-check-input row-checkbox" value="${d}">`
                    },
                    {
                        data: 'director_id',
                        render: (d, t, row) =>
                            `<span class="emp-id-badge">${d}</span> ${row.is_draft ? '<span class="draft-badge ms-1">Draft</span>' : ''}`
                    },
                    {
                        data: 'full_name',
                        render: d => `<span class="fw-medium">${d}</span>`
                    },
                    {
                        data: 'contact_no'
                    },
                    {
                        data: 'email',
                        render: d => d || '-'
                    },
                    {
                        data: 'status',
                        orderable: false,
                        render: (s, t, row) => statusDropdownHtml(row.id, s)
                    },
                    {
                        data: 'id',
                        orderable: false,
                        className: 'text-end text-nowrap',
                        render: d => `
                            <div class="d-flex justify-content-end gap-1">
                                <button class="btn btn-sm btn-light text-primary shadow-sm edit-btn secured-item" data-permission="director_edit" title="Edit" data-id="${d}"><i class="fas fa-edit"></i></button>
                            </div>`
                    }
                ],
                drawCallback: function(settings) {
                    const rows = settings.json ? settings.json.data : [];
                    renderMobileCards(rows);
                    updateBulkBar();
                    if (typeof window.applyPermissions === 'function') window.applyPermissions();

                    if (settings.json && settings.json.is_admin) {
                        $('#btnFloatPermDelete').removeClass('d-none');
                    } else {
                        $('#btnFloatPermDelete').addClass('d-none');
                    }
                }
            });

            function renderMobileCards(data) {
                $('#cardsLoader').hide();
                let html = '';
                if (!data || data.length === 0) {
                    html =
                        '<div class="text-center text-muted p-2 border rounded bg-light small">No records found.</div>';
                } else {
                    data.forEach(d => {
                        html += `
                        <div class="emp-card mobile-emp-item">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <div class="d-flex align-items-center gap-2">
                                    <input type="checkbox" class="form-check-input m-0 row-checkbox" value="${d.id}">
                                    <div>
                                        <div class="fw-bold small" style="color: var(--sidebar-bg); line-height:1.1;">${d.full_name}</div>
                                        <span class="emp-id-badge">${d.director_id}</span>
                                        ${d.is_draft ? '<span class="draft-badge ms-1">Draft</span>' : ''}
                                    </div>
                                </div>
                                ${statusDropdownHtml(d.id, d.status)}
                            </div>
                            <div class="d-flex justify-content-between align-items-center mt-2 pt-1 border-top">
                                <div class="small text-secondary"><i class="fas fa-phone me-1"></i>${d.contact_no}</div>
                                <div class="d-flex gap-1">
                                    <button class="btn btn-sm btn-light text-primary py-0 px-2 edit-btn secured-item" data-permission="director_edit" data-id="${d.id}" title="Edit"><i class="fas fa-edit"></i></button>
                                </div>
                            </div>
                        </div>`;
                    });
                }
                $('#mobileCardsContainer').html(html);
                if (typeof window.applyPermissions === 'function') window.applyPermissions();
            }

            // ================= CHECKBOX & FLOATING BULK BAR =================
            function getSelectedIds() {
                const set = new Set();
                $('.row-checkbox:checked').each(function() {
                    set.add($(this).val());
                });
                return Array.from(set);
            }

            function updateBulkBar() {
                const ids = getSelectedIds();
                if (ids.length > 0) {
                    $('#selectedCount').text(ids.length);
                    $('#bulkActionBar').css('display', 'flex');
                } else {
                    $('#bulkActionBar').hide();
                    $('#selectAllTable').prop('checked', false);
                }
            }

            $(document).on('change', '.row-checkbox', function() {
                const val = $(this).val();
                const checked = $(this).is(':checked');
                $(`.row-checkbox[value="${val}"]`).prop('checked', checked);
                updateBulkBar();
            });

            $('#selectAllTable, #btnFloatSelectAll').on('click', function() {
                const allChecked = $('.row-checkbox').length > 0 && $('.row-checkbox:not(:checked)')
                    .length === 0;
                $('.row-checkbox').prop('checked', !allChecked);
                $('#selectAllTable').prop('checked', !allChecked);
                updateBulkBar();
            });

            // Soft Delete Selected
            $('#btnFloatDeleteSelected').on('click', function() {
                const ids = getSelectedIds();
                if (!ids.length) return;
                Swal.fire({
                    title: `Delete ${ids.length} record(s)?`,
                    text: 'Selected records will be soft deleted (moved to trash).',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#f59e0b',
                    confirmButtonText: 'Yes, Soft Delete'
                }).then((result) => {
                    if (result.isConfirmed) {
                        $.post('/api/v1/directors/bulk-delete', {
                            ids: ids
                        }, res => {
                            table.ajax.reload(null, false);
                            Swal.fire({
                                icon: 'success',
                                title: 'Deleted!',
                                text: res.message,
                                timer: 1500,
                                showConfirmButton: false
                            });
                        }).fail(xhr => Swal.fire('Error', xhr.responseJSON ? xhr.responseJSON
                            .message : 'Failed', 'error'));
                    }
                });
            });

            // Permanent Delete Selected (Strict Admin Only)
            $('#btnFloatPermDelete').on('click', function() {
                const ids = getSelectedIds();
                if (!ids.length) return;
                Swal.fire({
                    title: `Permanently Delete ${ids.length} record(s)?`,
                    text: 'This cannot be undone! Files & bank details will also be erased.',
                    icon: 'error',
                    showCancelButton: true,
                    confirmButtonColor: '#dc2626',
                    confirmButtonText: 'Yes, Permanent Delete'
                }).then((result) => {
                    if (result.isConfirmed) {
                        $.post('/api/v1/directors/bulk-delete-permanent', {
                            ids: ids
                        }, res => {
                            table.ajax.reload(null, false);
                            Swal.fire({
                                icon: 'success',
                                title: 'Permanently Deleted!',
                                text: res.message,
                                timer: 1500,
                                showConfirmButton: false
                            });
                        }).fail(xhr => Swal.fire('Error', xhr.responseJSON ? xhr.responseJSON
                            .message : 'Failed', 'error'));
                    }
                });
            });

            // ================= INLINE STATUS TOGGLE =================
            $(document).on('change', '.row-status-toggle', function() {
                const el = $(this);
                const id = el.data('id');
                const newStatus = el.val();

                $.ajax({
                    url: `/api/v1/directors/${id}/status`,
                    type: 'PATCH',
                    data: {
                        status: newStatus
                    },
                    success: function() {
                        el.removeClass('st-active st-inactive st-pending').addClass('st-' +
                            newStatus);
                        Swal.fire({
                            toast: true,
                            position: 'top-end',
                            icon: 'success',
                            title: 'Status updated!',
                            showConfirmButton: false,
                            timer: 1200
                        });
                    },
                    error: function(xhr) {
                        Swal.fire('Error', xhr.responseJSON ? xhr.responseJSON.message :
                            'Status update failed', 'error');
                        table.ajax.reload(null, false);
                    }
                });
            });

            // ================= DYNAMIC BANK ROWS =================
            function addBankRow(data = {}) {
                const idx = bankRowIndex++;
                const rowHtml = `
                <div class="bank-row-card" data-bank-idx="${idx}">
                    <input type="hidden" name="banks[${idx}][id]" value="${data.id || ''}">
                    <button type="button" class="btn btn-sm btn-outline-danger py-0 px-1 remove-bank-row" style="position:absolute; top:6px; right:6px;" title="Remove Bank">
                        <i class="fas fa-times"></i>
                    </button>
                    <div class="row g-2">
                        <div class="col-6 col-md-4"><label class="form-label fw-bold">Account Holder Name</label><input type="text" name="banks[${idx}][account_name]" class="form-control form-control-sm" value="${data.account_name || ''}"></div>
                        <div class="col-6 col-md-4"><label class="form-label fw-bold">Account No</label><input type="text" name="banks[${idx}][account_no]" class="form-control form-control-sm" value="${data.account_no || ''}"></div>
                        <div class="col-6 col-md-4">
                            <label class="form-label fw-bold">Account Type</label>
                            <select name="banks[${idx}][account_type]" class="form-select form-select-sm">
                                <option value="saving" ${(data.account_type || '').toLowerCase() === 'saving' ? 'selected' : ''}>Saving</option>
                                <option value="current" ${(data.account_type || '').toLowerCase() === 'current' ? 'selected' : ''}>Current</option>
                                <option value="cc" ${(data.account_type || '').toLowerCase() === 'cc' ? 'selected' : ''}>CC</option>
                                <option value="od" ${(data.account_type || '').toLowerCase() === 'od' ? 'selected' : ''}>OD</option>
                            </select>
                        </div>
                        <div class="col-6 col-md-4"><label class="form-label fw-bold">Bank Name</label><input type="text" name="banks[${idx}][bank_name]" class="form-control form-control-sm" value="${data.bank_name || ''}"></div>
                        <div class="col-6 col-md-4"><label class="form-label fw-bold">Branch</label><input type="text" name="banks[${idx}][branch]" class="form-control form-control-sm" value="${data.branch || ''}"></div>
                        <div class="col-6 col-md-4"><label class="form-label fw-bold">IFSC Code</label><input type="text" name="banks[${idx}][ifsc_code]" class="form-control form-control-sm" style="text-transform:uppercase;" value="${data.ifsc_code || ''}"></div>
                    </div>
                </div>`;
                $('#bankAccountsContainer').append(rowHtml);
            }

            $('#addBankRowBtn').on('click', () => addBankRow());
            $(document).on('click', '.remove-bank-row', function() {
                $(this).closest('.bank-row-card').remove();
            });

            // ================= MARITAL STATUS & ADDRESS SYNC =================
            $('#marital_status').on('change', function() {
                const val = $(this).val();
                if (val === 'Married') {
                    $('#spouse_container, #doa_container').show();
                } else if (val === 'Other') {
                    $('#spouse_container').show();
                    $('#doa_container').hide();
                    $('#anniversary_date').val('');
                } else {
                    $('#spouse_container, #doa_container').hide();
                    $('#spouse_name, #anniversary_date').val('');
                }
            });

            const addrSuffixes = ['ward_house_no', 'mohalla_village', 'panchayat', 'post_office', 'police_station',
                'block_circle', 'district', 'state', 'pincode', 'landmark'
            ];

            function syncAddress(commPrefix, corrPrefix, isChecked) {
                addrSuffixes.forEach(s => {
                    const corrInput = $(`#${corrPrefix}${s}`);
                    if (isChecked) corrInput.val($(`#${commPrefix}${s}`).val()).prop('readonly', true)
                        .addClass('bg-light');
                    else corrInput.prop('readonly', false).removeClass('bg-light');
                });
            }
            $('#same_as_comm_address').on('change', function() {
                syncAddress('comm_', 'corr_', $(this).is(':checked'));
            });
            $('.dir-comm').on('keyup change', function() {
                if ($('#same_as_comm_address').is(':checked')) syncAddress('comm_', 'corr_', true);
            });
            $('#nom_same_as_comm_address').on('change', function() {
                syncAddress('nom_comm_', 'nom_corr_', $(this).is(':checked'));
            });
            $('.nom-comm').on('keyup change', function() {
                if ($('#nom_same_as_comm_address').is(':checked')) syncAddress('nom_comm_', 'nom_corr_',
                    true);
            });

            // ================= SEARCH, PASSWORD & STATUS =================
            $('#mobileSearch').on('keyup', function() {
                let v = $(this).val().toLowerCase();
                $('.mobile-emp-item').filter(function() {
                    $(this).toggle($(this).text().toLowerCase().indexOf(v) > -1);
                });
            });
            $('#mobileExcelBtn').on('click', () => $('.buttons-excel').click());

            $('#full_name, #aadhar_no').on('keyup change', function() {
                if ($('#edit_id').val()) return;
                let fullName = $('#full_name').val().trim();
                let aadhar = $('#aadhar_no').val().replace(/\D/g, '');
                if (fullName.length < 1 || aadhar.length < 4) {
                    $('#mem_pass').val('');
                    return;
                }
                let namePart = fullName.split(' ')[0].substring(0, 3).toLowerCase();
                namePart = namePart.charAt(0).toUpperCase() + namePart.slice(1);
                $('#mem_pass').val(namePart + '@' + aadhar.slice(-4));
            });

            $('#status').on('change', function() {
                if ($(this).val() === 'inactive') $('.leave-fields').show();
                else {
                    $('.leave-fields').hide();
                    $('#date_of_leaving_death').val('');
                }
            });

            // ================= OPEN ADD MODAL =================
            window.openAddModal = function() {
                clearValidationErrors();
                $('#directorForm')[0].reset();
                $('#edit_id').val('');
                $('#form_method').val('POST');
                $('#designation').val('Director');
                $('#modalTitle').html(
                '<i class="fas fa-user-tie me-1 text-primary"></i> Register New Director');
                $('#spouse_container, #doa_container, .leave-fields').hide();
                syncAddress('comm_', 'corr_', false);
                syncAddress('nom_comm_', 'nom_corr_', false);
                $('#bankAccountsContainer').empty();
                addBankRow();
                $('#directorTabs a:first').tab('show');
                $('#directorModal').modal('show');

                $('#director_id').val('Generating...');
                $.get('/api/v1/directors/next-id', res => {
                    $('#director_id').val(res.status === 'success' ? res.next_id : 'Auto');
                });
            };

            // ================= SAVE & NEXT (DRAFT) + FINAL SUBMIT =================
            function submitDirectorForm(isDraft, stepNum, nextTabSelector = null, btnEl = null) {
                clearValidationErrors();
                $('#is_draft').val(isDraft ? 1 : 0);
                $('#current_step').val(stepNum);

                let id = $('#edit_id').val();
                let url = id ? `/api/v1/directors/${id}` : `/api/v1/directors`;
                $('#form_method').val(id ? 'PUT' : 'POST');

                let formData = new FormData($('#directorForm')[0]);
                let origHtml = btnEl ? btnEl.html() : '';
                if (btnEl) btnEl.html('<i class="fas fa-spinner fa-spin"></i>').prop('disabled', true);

                $.ajax({
                    url: url,
                    type: 'POST',
                    data: formData,
                    contentType: false,
                    processData: false,
                    success: function(res) {
                        if (res.data && res.data.id) {
                            $('#edit_id').val(res.data.id);
                            $('#director_id').val(res.data.director_id);
                            $('#form_method').val('PUT');
                        }
                        table.ajax.reload(null, false);

                        if (isDraft && nextTabSelector) {
                            $(`#directorTabs a[href="${nextTabSelector}"]`).tab('show');
                            Swal.fire({
                                toast: true,
                                position: 'top-end',
                                icon: 'success',
                                title: 'Draft saved!',
                                showConfirmButton: false,
                                timer: 1500
                            });
                        } else {
                            $('#directorModal').modal('hide');
                            Swal.fire({
                                icon: 'success',
                                title: 'Success',
                                text: res.message,
                                timer: 2000,
                                showConfirmButton: false
                            });
                        }
                    },
                    error: function(xhr) {
                        if (xhr.status === 422 && xhr.responseJSON && xhr.responseJSON.errors) {
                            let errors = xhr.responseJSON.errors;
                            let firstField = null;
                            Object.keys(errors).forEach(field => {
                                if (!firstField) firstField = field;
                                showFieldError(field, errors[field][0]);
                            });
                            if (firstField) {
                                let tabPane = $(`#directorForm [name="${firstField}"]`).closest(
                                    '.tab-pane').attr('id');
                                if (tabPane) $(`#directorTabs a[href="#${tabPane}"]`).tab('show');
                            }
                            Swal.fire({
                                icon: 'warning',
                                title: 'Required Fields Missing',
                                text: 'Please fill all mandatory fields highlighted in red.'
                            });
                        } else {
                            Swal.fire({
                                icon: 'error',
                                title: 'Error',
                                text: xhr.responseJSON ? xhr.responseJSON.message :
                                    'Something went wrong!'
                            });
                        }
                    },
                    complete: function() {
                        if (btnEl) btnEl.html(origHtml).prop('disabled', false);
                    }
                });
            }

            $('.save-next-btn').on('click', function() {
                clearValidationErrors();
                let hasError = false;
                if (!$('#full_name').val().trim()) {
                    showFieldError('full_name', 'Full Name is mandatory.');
                    hasError = true;
                }
                if (!$('#contact_no').val().trim()) {
                    showFieldError('contact_no', 'Contact No is mandatory.');
                    hasError = true;
                }
                if (!$('#aadhar_no').val().trim()) {
                    showFieldError('aadhar_no', 'Aadhar Card No is mandatory.');
                    hasError = true;
                }

                if (hasError) {
                    $('#directorTabs a[href="#personal"]').tab('show');
                    return;
                }
                submitDirectorForm(true, $(this).data('step'), $(this).data('next-tab'), $(this));
            });

            $('.prev-tab-btn').on('click', function() {
                $(`#directorTabs a[href="${$(this).data('prev-tab')}"]`).tab('show');
            });
            $('#directorForm').on('submit', function(e) {
                e.preventDefault();
                submitDirectorForm(false, 5, null, $('#saveBtn'));
            });

            // ================= EDIT MODAL =================
            $(document).on('click', '.edit-btn', function() {
                clearValidationErrors();
                let id = $(this).data('id');
                $.get(`/api/v1/directors/${id}`, function(res) {
                    let d = res.data;
                    $('#directorForm')[0].reset();
                    $('#edit_id').val(d.id);
                    $('#form_method').val('PUT');
                    $('#modalTitle').html(
                        '<i class="fas fa-user-edit me-1 text-primary"></i> Edit Director Profile'
                        );

                    Object.keys(d).forEach(key => {
                        let input = $(`#directorForm [name="${key}"]`);
                        if (input.length && !['file', 'radio', 'checkbox'].includes(input
                                .attr('type'))) input.val(d[key]);
                    });
                    $('#designation').val('Director');
                    if (d.gender) $(`input[name="gender"][value="${d.gender}"]`).prop('checked',
                        true);
                    $('#marital_status').val(d.marital_status || 'Unmarried').trigger('change');
                    $('#status').val(d.status || 'pending').trigger('change');
                    $('#same_as_comm_address').prop('checked', !!d.same_as_comm_address).trigger(
                        'change');
                    $('#nom_same_as_comm_address').prop('checked', !!d.nom_same_as_comm_address)
                        .trigger('change');

                    $('#bankAccountsContainer').empty();
                    if (d.bank_accounts && d.bank_accounts.length > 0) d.bank_accounts.forEach(b =>
                        addBankRow(b));
                    else addBankRow();

                    let fileFields = [
                        'passport_photo', 'signature_photo', 'aadhar_pdf', 'pan_pdf',
                        'bank_passbook_pdf',
                        'residential_proof_pdf', 'landmark_doc_pdf', 'other_doc_pdf',
                        'nom_passport_photo',
                        'nom_signature_photo', 'nom_aadhar_pdf', 'nom_pan_pdf',
                        'nom_bank_passbook_pdf',
                        'nom_residential_proof_pdf', 'nom_landmark_doc_pdf', 'nom_other_doc_pdf'
                    ];
                    fileFields.forEach(field => {
                        let filePath = d[field];
                        let input = $(`#directorModal input[name="${field}"]`);
                        let wrapper = input.next('.file-preview-wrapper');
                        let content = wrapper.find('.preview-content');
                        if (filePath) {
                            let fullUrl = filePath.startsWith('/') ? filePath : '/' +
                                filePath;
                            let ext = filePath.split('.').pop().toLowerCase();
                            content.html(['jpg', 'jpeg', 'png', 'webp', 'bmp'].includes(
                                ext) ?
                                `<img src="${fullUrl}" style="max-height:70px; border-radius:4px;">` :
                                `<a href="${fullUrl}" target="_blank" class="small fw-bold text-danger text-decoration-none"><i class="fas fa-file-pdf me-1"></i>View PDF</a>`
                                );
                            wrapper.show();
                        } else wrapper.hide();
                    });

                    $('#directorTabs a:first').tab('show');
                    $('#directorModal').modal('show');
                });
            });

            // ================= FILE PREVIEW GENERATORS =================
            $('input[type="file"]').each(function() {
                $(this).after(
                    `<div class="file-preview-wrapper"><button type="button" class="btn btn-danger remove-preview-btn"><i class="fas fa-times"></i></button><div class="preview-content text-center"></div></div>`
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
                                `<img src="${e.target.result}" style="max-height:70px; border-radius:4px;">`
                                );
                            wrapper.show();
                        };
                        reader.readAsDataURL(file);
                    } else {
                        content.html(
                            `<span class="small fw-bold text-danger"><i class="fas fa-file-pdf me-1"></i>${file.name}</span>`
                            );
                        wrapper.show();
                    }
                } else wrapper.hide();
            });
            $(document).on('click', '.remove-preview-btn', function() {
                let w = $(this).closest('.file-preview-wrapper');
                w.prev('input[type="file"]').val('');
                w.hide();
            });
            $('#directorModal').on('hidden.bs.modal', function() {
                $(this).find('input[type="file"]').val('');
                $(this).find('.file-preview-wrapper').hide();
            });
        });
    </script>
@endpush
