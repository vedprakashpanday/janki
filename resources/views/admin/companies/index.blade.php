@extends('layout.app')

@section('content')
    <div class="container-fluid px-2 px-md-4 py-3 company-page-wrapper">

        {{-- Clean Top Header --}}
        <div class="d-flex justify-content-between align-items-center mb-3 pb-2 border-bottom flex-wrap gap-2">
            <div>
                <h5 class="fw-bold mb-0 text-dark d-flex align-items-center gap-2">
                    <i class="fas fa-building text-primary"></i>
                    <span>Company Management</span>
                </h5>
            </div>

            <div class="d-flex align-items-center gap-2">
                <button id="addCompanyBtn" class="btn btn-primary btn-sm px-3 py-2 fw-semibold shadow-sm d-none"
                    onclick="openAddModal()">
                    <i class="fas fa-plus me-1"></i> Add Company
                </button>
            </div>
        </div>

        {{-- Mobile Search & Excel Bar --}}
        <div class="d-block d-md-none mb-3">
            <div class="d-flex gap-2">
                <div class="input-group input-group-sm shadow-sm">
                    <span class="input-group-text bg-white border-end-0">
                        <i class="fas fa-search text-muted"></i>
                    </span>
                    <input type="text" class="form-control border-start-0 shadow-none" id="mobileSearch"
                        placeholder="Search companies...">
                </div>
                <button class="btn btn-success btn-sm shadow-sm px-3 d-none" id="mobileExcelBtn" title="Download Excel">
                    <i class="fas fa-file-excel"></i>
                </button>
            </div>
        </div>

        {{-- Desktop Table View --}}
        <div class="card border shadow-sm rounded-3 d-none d-md-block">
            <div class="card-body p-3">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0" id="companyDataTable" style="width: 100%;">
                        <thead>
                            <tr>
                                <th class="text-center" style="width: 38px;">
                                    <input type="checkbox" class="form-check-input" id="checkAllDesktop">
                                </th>
                                <th>Sl No</th>
                                <th>ID</th>
                                <th>Prefix</th>
                                <th>Company Name</th>
                                <th>Parent Company</th>
                                <th>Directors</th>
                                <th>State / District</th>
                                <th>Status</th>
                                <th class="text-center">Action</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>
            </div>
        </div>

        {{-- Mobile Cards View --}}
        <div class="d-md-none" id="mobileCardsContainer">
            <div class="text-center py-5" id="mobileLoader">
                <div class="spinner-border spinner-border-sm text-primary" role="status"></div>
                <p class="mt-2 text-muted small mb-0">Loading companies...</p>
            </div>
        </div>
    </div>

    {{-- Bottom Center Floating Bulk Action Bar (Sirf selection par dikhega) --}}
    <div class="floating-bulk-bar d-none" id="bulkActions">
        <span class="badge bg-primary rounded-pill px-2 py-1 d-none d-md-inline" id="selectedCountBadge">0 selected</span>
        <button class="btn btn-sm btn-outline-light fw-semibold bulk-fab-btn" id="selectAllBtn" title="Select All">
            <i class="fas fa-check-double"></i>
            <span class="d-none d-md-inline ms-1">Select All</span>
        </button>
        <button class="btn btn-sm btn-danger fw-semibold bulk-fab-btn" id="deleteSelectedBtn" title="Delete Selected">
            <i class="fas fa-trash-alt"></i>
            <span class="d-none d-md-inline ms-1">Delete Selected</span>
        </button>
    </div>

    {{-- Add / Edit Company Modal (Proper Scrollable + All-Device Responsive) --}}
    <div class="modal fade" id="companyModal" tabindex="-1" aria-hidden="true" data-bs-backdrop="static">
        <div class="modal-dialog modal-xl modal-dialog-scrollable modal-fullscreen-sm-down">
            <form id="companyForm" class="modal-content border-0 shadow-lg" enctype="multipart/form-data">
                @csrf
                <div class="modal-header modal-header-pro border-0 px-3 px-md-4 py-3">
                    <h6 class="modal-title fw-bold text-white d-flex align-items-center gap-2 mb-0" id="modalTitle">
                        <i class="fas fa-plus-circle"></i> Add Company
                    </h6>
                    <button type="button" class="btn-close btn-close-white shadow-none" data-bs-dismiss="modal"
                        aria-label="Close"></button>
                </div>

                <div class="modal-body p-3 p-md-4 bg-light">
                    <input type="hidden" id="c_id" name="id">

                    {{-- Section 1: Basic & Registration --}}
                    <div class="pro-section-card mb-3">
                        <div class="pro-section-header">
                            <i class="fas fa-id-card text-primary me-2"></i>Basic & Registration Details
                        </div>
                        <div class="row g-3">
                            <div class="col-12 col-md-6">
                                <label class="pro-label">Company Name <span class="text-danger">*</span></label>
                                <input type="text" class="form-control form-control-sm pro-input" id="c_company_name"
                                    name="company_name" placeholder="e.g. Amitabh Developers" required>
                            </div>

                            <div class="col-12 col-md-6">
                                <label class="pro-label">Prefix Code (Short Name) <span class="text-danger">*</span></label>
                                <input type="text" class="form-control form-control-sm pro-input text-uppercase"
                                    id="c_company_code" name="company_code" placeholder="e.g. ABD" maxlength="10" required>
                                <small class="text-muted" style="font-size: 11px;">Used to generate branch/employee
                                    IDs.</small>
                            </div>

                            <div class="col-12 col-md-6">
                                <label class="pro-label">Parent Company</label>
                                <select class="form-select form-select-sm pro-input" id="c_parent_id" name="parent_id">
                                    <option value="">-- None (Master Company) --</option>
                                </select>
                            </div>

                            <div class="col-12 col-md-6">
                                <label class="pro-label">Company Logo</label>
                                <input type="file" class="form-control form-control-sm pro-input" id="c_company_logo"
                                    name="company_logo" accept="image/*">

                                <div id="logoPreviewBox" class="mt-2 d-none position-relative d-inline-block">
                                    <img id="logoPreviewImg" src="" class="border rounded shadow-sm"
                                        style="width: 60px; height: 60px; object-fit: cover;">
                                    <button type="button" id="clearLogoBtn"
                                        class="btn btn-danger position-absolute top-0 start-100 translate-middle rounded-circle shadow"
                                        style="width: 20px; height: 20px; padding: 0; font-size: 10px; line-height: 1;"
                                        title="Remove Logo">
                                        <i class="fas fa-times"></i>
                                    </button>
                                </div>
                                <input type="hidden" id="remove_logo_flag" name="remove_logo_flag" value="0">
                            </div>

                            <div class="col-12 col-sm-6 col-lg-4">
                                <label class="pro-label">CIN Number <span class="text-danger">*</span></label>
                                <input type="text" class="form-control form-control-sm pro-input text-uppercase"
                                    id="c_cin_no" name="cin_no" placeholder="CIN Number" required>
                            </div>

                            <div class="col-12 col-sm-6 col-lg-4">
                                <label class="pro-label">GST No (Optional)</label>
                                <input type="text" class="form-control form-control-sm pro-input text-uppercase"
                                    id="c_gst_no" name="gst_no" placeholder="GSTIN">
                            </div>

                            <div class="col-12 col-sm-6 col-lg-4">
                                <label class="pro-label">ISO Number</label>
                                <input type="text" class="form-control form-control-sm pro-input text-uppercase"
                                    id="c_iso_no" name="iso_no" placeholder="Optional">
                            </div>

                            <div class="col-12 col-sm-6">
                                <label class="pro-label">Trademark</label>
                                <input type="text" class="form-control form-control-sm pro-input" id="c_trademark"
                                    name="trademark" placeholder="Optional">
                            </div>

                            <div class="col-12 col-sm-6">
                                <label class="pro-label">Logo Reg. No.</label>
                                <input type="text" class="form-control form-control-sm pro-input text-uppercase"
                                    id="c_logo_reg_no" name="logo_reg_no" placeholder="Optional">
                            </div>
                        </div>
                    </div>

                    {{-- Section 2: Contact & Location --}}
                    <div class="pro-section-card mb-3">
                        <div class="pro-section-header">
                            <i class="fas fa-map-marker-alt text-primary me-2"></i>Contact & Location
                        </div>
                        <div class="row g-3">
                            <div class="col-12 col-sm-6 col-lg-4">
                                <label class="pro-label">Phone</label>
                                <input type="text" class="form-control form-control-sm pro-input" id="c_phone"
                                    name="phone" placeholder="Contact Number">
                            </div>

                            <div class="col-12 col-sm-6 col-lg-4">
                                <label class="pro-label">WhatsApp No</label>
                                <input type="text" class="form-control form-control-sm pro-input" id="c_whatsapp_no"
                                    name="whatsapp_no" placeholder="WhatsApp Number">
                            </div>

                            <div class="col-12 col-sm-12 col-lg-4">
                                <label class="pro-label">Email</label>
                                <input type="email" class="form-control form-control-sm pro-input" id="c_email"
                                    name="email" placeholder="Email Address">
                            </div>

                            <div class="col-12 col-sm-6">
                                <label class="pro-label">State</label>
                                <input type="text" class="form-control form-control-sm pro-input" id="c_state"
                                    name="state" placeholder="e.g. Bihar">
                            </div>

                            <div class="col-12 col-sm-6">
                                <label class="pro-label">District</label>
                                <input type="text" class="form-control form-control-sm pro-input" id="c_district"
                                    name="district" placeholder="e.g. Darbhanga">
                            </div>

                            <div class="col-12">
                                <label class="pro-label">Full Address</label>
                                <input type="text" class="form-control form-control-sm pro-input" id="c_address"
                                    name="address" placeholder="Full Address">
                            </div>

                            <div class="col-12">
                                <label class="pro-label">Google Map Location (Link or Iframe)</label>
                                <textarea class="form-control form-control-sm pro-input" id="c_map_url" name="map_url" rows="2"
                                    placeholder="Paste Google Map share link or <iframe> embed code here..."></textarea>
                                <small class="text-muted" style="font-size: 11px;">System will automatically extract
                                    Latitude & Longitude.</small>
                            </div>
                        </div>
                    </div>

                    {{-- Section 3: Board Members --}}
                    <div class="pro-section-card mb-3">
                        <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
                            <div class="pro-section-header mb-0">
                                <i class="fas fa-user-tie text-primary me-2"></i>Assign Directors / CEOs
                            </div>
                            <button type="button" class="btn btn-sm btn-outline-primary fw-semibold"
                                onclick="addDirectorRow()">
                                <i class="fas fa-plus me-1"></i> Add Director
                            </button>
                        </div>
                        <div id="directorRows"></div>
                    </div>

                    {{-- Section 4: Multiple Bank Details --}}
                    <div class="pro-section-card mb-3">
                        <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
                            <div class="pro-section-header mb-0">
                                <i class="fas fa-university text-primary me-2"></i>Company Bank Details
                            </div>
                            <button type="button" class="btn btn-sm btn-outline-success fw-semibold"
                                onclick="addBankRow()">
                                <i class="fas fa-plus me-1"></i> Add Row
                            </button>
                        </div>
                        <div id="bankRows"></div>
                    </div>

                    {{-- Section 5: Settings & Status --}}
                    <div class="pro-section-card">
                        <div class="row g-3 align-items-center">
                            <div class="col-12">
                                <div
                                    class="form-check form-switch p-3 border rounded bg-light d-flex align-items-center justify-content-between gap-3 m-0">
                                    <div>
                                        <label class="form-check-label fw-semibold text-dark mb-0" for="c_is_head">
                                            <i class="fas fa-crown text-warning me-1"></i> Head Operational Company (Master
                                            HO)
                                        </label>
                                        <small class="text-muted d-block">Turn ON for the main operational company.
                                            Privileged HO employees can access all companies.</small>
                                    </div>
                                    <input class="form-check-input flex-shrink-0 m-0" type="checkbox" id="c_is_head"
                                        name="is_head" value="1"
                                        style="width: 42px; height: 22px; cursor: pointer;">
                                </div>
                            </div>

                            <div class="col-12 col-md-4" id="statusFieldContainer">
                                <label class="pro-label">Status</label>
                                <select class="form-select form-select-sm pro-input" id="c_status" name="status">
                                    <option value="active">Active</option>
                                    <option value="inactive">Inactive</option>
                                </select>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="modal-footer bg-white border-top px-3 px-md-4 py-2 d-flex justify-content-end gap-2">
                    <button type="button" class="btn btn-sm btn-light border px-3 py-2 fw-semibold"
                        data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-sm btn-primary px-4 py-2 fw-semibold" id="saveBtn">Save
                        Company</button>
                </div>
            </form>
        </div>
    </div>

    {{-- View Company Profile Modal --}}
    <div class="modal fade" id="viewCompanyModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-scrollable modal-fullscreen-sm-down">
            <div class="modal-content border-0 shadow-lg">
                <div class="modal-header modal-header-pro border-0 px-4 py-3">
                    <h6 class="modal-title fw-bold text-white mb-0">
                        <i class="fas fa-building me-2"></i>Company Full Profile
                    </h6>
                    <button type="button" class="btn-close btn-close-white shadow-none" data-bs-dismiss="modal"
                        aria-label="Close"></button>
                </div>

                <div class="modal-body p-0 bg-light">
                    <div class="text-center p-4 bg-white border-bottom">
                        <div id="v_logo_container"
                            class="mx-auto mb-2 d-flex align-items-center justify-content-center text-white rounded-circle shadow-sm"
                            style="width: 76px; height: 76px; font-size: 24px; font-weight: bold; overflow: hidden; background-color: #13294b;">
                        </div>

                        <h5 class="fw-bold mb-1 text-uppercase text-dark">
                            <span id="v_name_display"></span>
                            <span id="v_status_display" class="ms-1"></span>
                        </h5>

                        <div class="text-primary fw-bold mb-2 small" id="v_code_display"></div>

                        <div
                            class="text-muted small fw-medium text-uppercase d-flex justify-content-center flex-wrap gap-2">
                            <span><i class="fas fa-sitemap text-secondary me-1"></i> <span
                                    id="v_parent_display"></span></span>
                            <span class="d-none d-sm-inline">|</span>
                            <span><i class="fas fa-map-marker-alt text-secondary me-1"></i> <span
                                    id="v_district_state_top"></span></span>
                        </div>
                    </div>

                    <div class="p-3 p-md-4 d-flex flex-column gap-3">
                        <div class="pro-section-card">
                            <div class="pro-section-header">
                                <i class="fas fa-address-book text-primary me-2"></i>Contact & Address
                            </div>
                            <div class="row g-3 small">
                                <div class="col-12 col-sm-4">
                                    <div class="fw-semibold text-dark">Mobile</div>
                                    <div class="text-muted" id="v_phone_display"></div>
                                </div>
                                <div class="col-12 col-sm-4">
                                    <div class="fw-semibold text-dark">WhatsApp</div>
                                    <div class="text-muted" id="v_whatsapp_display"></div>
                                </div>
                                <div class="col-12 col-sm-4">
                                    <div class="fw-semibold text-dark">Email</div>
                                    <div class="text-muted text-break" id="v_email_display"></div>
                                </div>
                                <div class="col-12">
                                    <div class="fw-semibold text-dark">Address</div>
                                    <div class="text-muted" id="v_address_display"></div>
                                </div>
                            </div>
                        </div>

                        <div class="pro-section-card">
                            <div class="pro-section-header">
                                <i class="fas fa-file-contract text-primary me-2"></i>Registration Details
                            </div>
                            <div class="row g-3 small">
                                <div class="col-6 col-md-4">
                                    <div class="fw-semibold text-dark">CIN Number</div>
                                    <div class="text-muted text-uppercase" id="v_cin_display"></div>
                                </div>
                                <div class="col-6 col-md-4">
                                    <div class="fw-semibold text-dark">GST No</div>
                                    <div class="text-muted text-uppercase" id="v_gst_display"></div>
                                </div>
                                <div class="col-6 col-md-4">
                                    <div class="fw-semibold text-dark">ISO Number</div>
                                    <div class="text-muted text-uppercase" id="v_iso_display"></div>
                                </div>
                                <div class="col-6 col-md-4">
                                    <div class="fw-semibold text-dark">Trademark</div>
                                    <div class="text-muted" id="v_trademark_display"></div>
                                </div>
                                <div class="col-6 col-md-4">
                                    <div class="fw-semibold text-dark">Logo Reg. No</div>
                                    <div class="text-muted text-uppercase" id="v_logo_reg_display"></div>
                                </div>
                            </div>
                        </div>

                        <div class="pro-section-card">
                            <div class="pro-section-header">
                                <i class="fas fa-user-tie text-primary me-2"></i>Board Members
                            </div>
                            <div id="v_directors_list"></div>
                        </div>

                        <div class="pro-section-card">
                            <div class="pro-section-header">
                                <i class="fas fa-university text-primary me-2"></i>Bank Details
                            </div>
                            <div id="v_bank_details_display">
                                <span class="text-muted small">No bank details added.</span>
                            </div>
                        </div>

                        <div class="pro-section-card">
                            <div class="pro-section-header">
                                <i class="fas fa-map text-primary me-2"></i>Location Map
                            </div>
                            <div id="v_map_display" class="w-100 rounded border overflow-hidden"
                                style="min-height: 220px; background: #f8fafc; display: flex; align-items: center; justify-content: center;">
                                <span class="text-muted small">Loading Map...</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.4/css/dataTables.bootstrap5.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/buttons/2.4.1/css/buttons.bootstrap5.min.css">

    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.4/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.4/js/dataTables.bootstrap5.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.4.1/js/dataTables.buttons.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.4.1/js/buttons.bootstrap5.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.4.1/js/buttons.html5.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <script>
        let userPermissions = {
            canEdit: false,
            canDelete: false,
            canPrint: false
        };

        let table;
        const apiToken = localStorage.getItem('admin_token') || localStorage.getItem('emp_token') || localStorage.getItem(
            'token');
        let selectedCompanies = [];

        // =======================================================
        // 1. DYNAMIC BOARD MEMBER ROWS
        // =======================================================
        window.addDirectorRow = function(personId = '', role = 'Director') {
            let uniqueId = Math.random().toString(36).substr(2, 9);
            let row = `
                <div class="row g-2 mb-2 director-row border rounded p-2 bg-light align-items-end">
                    <div class="col-12 col-sm-4">
                        <label class="pro-label">Role</label>
                        <select class="form-select form-select-sm role-select" name="roles[]" onchange="handleRoleChange(this, '${uniqueId}')">
                            <option value="Director" ${role == 'Director' ? 'selected' : ''}>Director</option>
                            <option value="CEO" ${role == 'CEO' ? 'selected' : ''}>CEO</option>
                        </select>
                    </div>
                    <div class="col-10 col-sm-6">
                        <label class="pro-label">Person</label>
                        <select class="form-control person-select" id="person_${uniqueId}" name="persons[]" required>
                            <option value="">Select ${role}</option>
                        </select>
                    </div>
                    <div class="col-2 col-sm-2">
                        <button type="button" class="btn btn-outline-danger btn-sm w-100" onclick="$(this).closest('.director-row').remove()" title="Remove">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                </div>
            `;
            $('#directorRows').append(row);

            let personDropdown = $(`#person_${uniqueId}`);
            personDropdown.select2({
                dropdownParent: $('#companyModal'),
                width: '100%',
                placeholder: `Select ${role}`
            });

            loadPersonsDropdown(personDropdown, role, personId);
        }

        window.handleRoleChange = function(element, uniqueId) {
            let selectedRole = $(element).val();
            let personDropdown = $(`#person_${uniqueId}`);
            personDropdown.empty().trigger('change');
            personDropdown.select2({
                dropdownParent: $('#companyModal'),
                width: '100%',
                placeholder: `Select ${selectedRole}`
            });
            loadPersonsDropdown(personDropdown, selectedRole, '');
        }

        window.loadPersonsDropdown = function(dropdown, role, selectedId) {
            let apiUrl = role === 'CEO' ? '/api/v1/super-admins?length=-1' : '/api/v1/directors/active';
            dropdown.html(`<option value="">Loading...</option>`).trigger('change');

            $.ajax({
                url: apiUrl,
                type: 'GET',
                headers: {
                    'Authorization': 'Bearer ' + apiToken
                },
                success: function(res) {
                    let opts = `<option value="">Select ${role}</option>`;
                    let list = res.data || res;

                    if (Array.isArray(list)) {
                        list.forEach(d => {
                            let displayId = role === 'CEO' ? (d.ceo_id || d.id) : (d.director_id ||
                                d.id);
                            opts +=
                            `<option value="${d.id}">${d.full_name} (${displayId})</option>`;
                        });
                    }

                    dropdown.html(opts);
                    if (selectedId) {
                        dropdown.val(selectedId).trigger('change');
                    } else {
                        dropdown.trigger('change');
                    }
                },
                error: function(xhr) {
                    console.error('Board member fetch error:', xhr.status, xhr.responseText);
                    dropdown.html(`<option value="">Error Loading Data</option>`).trigger('change');
                }
            });
        }


        // =======================================================
        // 2. DYNAMIC MULTIPLE BANK DETAILS ROWS
        // =======================================================
        window.addBankRow = function(bank = {}) {
            let rowIndex = $('.bank-row').length + 1;
            let row = `
                <div class="bank-row border rounded p-3 mb-2 bg-light">
                    <div class="d-flex justify-content-between align-items-center mb-2 pb-2 border-bottom">
                        <span class="small fw-bold text-secondary">
                            <i class="fas fa-landmark me-1 text-primary"></i> Bank Account #<span class="bank-row-num">${rowIndex}</span>
                        </span>
                        <button type="button" class="btn btn-outline-danger btn-sm py-0 px-2"
                            onclick="removeBankRow(this)" title="Remove Bank Row">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                    <div class="row g-2">
                        <div class="col-12 col-sm-6 col-lg-4">
                            <label class="pro-label">Bank Name</label>
                            <input type="text" class="form-control form-control-sm pro-input bank-name"
                                value="${bank.bank_name || ''}" placeholder="e.g. State Bank of India">
                        </div>
                        <div class="col-12 col-sm-6 col-lg-4">
                            <label class="pro-label">Account Type</label>
                            <select class="form-select form-select-sm pro-input bank-account-type">
                                <option value="current" ${(bank.account_type || 'current') === 'current' ? 'selected' : ''}>Current</option>
                                <option value="saving" ${bank.account_type === 'saving' ? 'selected' : ''}>Saving</option>
                            </select>
                        </div>
                        <div class="col-12 col-sm-6 col-lg-4">
                            <label class="pro-label">Account Holder Name</label>
                            <input type="text" class="form-control form-control-sm pro-input bank-account-name"
                                value="${bank.account_name || ''}" placeholder="Account Holder Name">
                        </div>
                        <div class="col-12 col-sm-6 col-lg-4">
                            <label class="pro-label">Account Number</label>
                            <input type="text" class="form-control form-control-sm pro-input bank-account-no"
                                value="${bank.account_no || ''}" placeholder="Account Number">
                        </div>
                        <div class="col-12 col-sm-6 col-lg-4">
                            <label class="pro-label">IFSC Code</label>
                            <input type="text" class="form-control form-control-sm pro-input text-uppercase bank-ifsc"
                                value="${bank.ifsc_code || ''}" placeholder="e.g. SBIN0000062">
                        </div>
                        <div class="col-12 col-sm-6 col-lg-4">
                            <label class="pro-label">Branch</label>
                            <input type="text" class="form-control form-control-sm pro-input bank-branch"
                                value="${bank.branch || ''}" placeholder="Branch Name">
                        </div>
                    </div>
                </div>
            `;
            $('#bankRows').append(row);
        }

        window.removeBankRow = function(btn) {
            $(btn).closest('.bank-row').remove();
            $('.bank-row').each(function(idx) {
                $(this).find('.bank-row-num').text(idx + 1);
            });
        }

        // =======================================================
        // 3. DATATABLES INITIALIZATION
        // =======================================================
        $(document).ready(function() {
            table = $('#companyDataTable').DataTable({
                language: {
                    infoFiltered: ""
                },
                dom: '<"row mb-3 align-items-center"<"col-md-6"B><"col-md-6"f>>rt<"row mt-3 align-items-center"<"col-md-6"i><"col-md-6"p>>',
                buttons: [{
                    extend: 'excelHtml5',
                    text: '<i class="fas fa-file-excel me-1"></i> Export Excel',
                    className: 'btn btn-success btn-sm shadow-sm d-none buttons-excel',
                    title: 'Group Of Companies',
                    exportOptions: {
                        columns: [1, 2, 3, 4, 5, 6, 7, 8]
                    }
                }],
                processing: true,
                serverSide: true,
                ajax: {
                    url: '/api/v1/companies',
                    type: 'GET',
                    headers: {
                        'Authorization': 'Bearer ' + apiToken
                    },
                    dataSrc: function(json) {
                        if (json.permissions) {
                            userPermissions.canEdit = json.permissions.can_edit;
                            userPermissions.canDelete = json.permissions.can_delete;
                            userPermissions.canPrint = json.permissions.can_print;

                            let addBtn = $('#addCompanyBtn');
                            if (json.permissions.can_add_direct) {
                                addBtn.html('<i class="fas fa-plus me-1"></i> Add Company');
                                addBtn.removeClass('d-none btn-warning text-dark').addClass(
                                    'btn-primary text-white');
                                addBtn.attr('onclick', 'openAddModal("direct")');
                            } else if (json.permissions.can_add_request) {
                                addBtn.html('<i class="fas fa-paper-plane me-1"></i> Request Company');
                                addBtn.removeClass('d-none btn-primary text-white').addClass(
                                    'btn-warning text-dark');
                                addBtn.attr('onclick', 'openAddModal("request")');
                            } else {
                                addBtn.addClass('d-none');
                            }

                            if (json.permissions.can_export) {
                                $('.buttons-excel').removeClass('d-none');
                                $('#mobileExcelBtn').removeClass('d-none');
                            } else {
                                $('.buttons-excel').addClass('d-none');
                                $('#mobileExcelBtn').addClass('d-none');
                            }
                        }
                        return json.data;
                    }
                },
                order: [
                    [2, 'desc']
                ],
                columns: [{
                        data: null,
                        orderable: false,
                        searchable: false,
                        className: 'text-center',
                        render: (data, type, row) =>
                            `<input type="checkbox" class="form-check-input row-checkbox" value="${row.id}">`
                    },
                    {
                        data: null,
                        orderable: false,
                        searchable: false,
                        render: (data, type, row, meta) => meta.row + meta.settings._iDisplayStart + 1
                    },
                    {
                        data: 'id',
                        className: 'fw-bold text-primary'
                    },
                    {
                        data: 'company_code'
                    },
                    {
                        data: 'company_name',
                        className: 'fw-semibold text-dark'
                    },
                    {
                        data: 'parent_name'
                    },
                    {
                        data: 'directors_html',
                        render: d => `<div style="font-size:12px;">${d}</div>`
                    },
                    {
                        data: null,
                        render: (data, type, row) => `${row.district}, ${row.state}`
                    },
                    {
                        data: 'status',
                        render: function(data) {
                            if (data === 'active')
                                return '<span class="badge bg-success-subtle text-success border border-success-subtle">Active</span>';
                            if (data === 'inactive')
                                return '<span class="badge bg-danger-subtle text-danger border border-danger-subtle">Inactive</span>';
                            if (data === 'pending')
                                return '<span class="badge bg-warning-subtle text-dark border border-warning-subtle">Pending</span>';
                            return data;
                        }
                    },
                    {
                        data: 'id',
                        orderable: false,
                        searchable: false,
                        className: 'text-center text-nowrap',
                        render: function(data) {
                            let buttons =
                                `<button onclick="viewCompany(${data})" class="btn btn-sm btn-light border text-primary me-1" title="View"><i class="fas fa-eye"></i></button>`;
                            if (userPermissions.canEdit) {
                                buttons +=
                                    `<button onclick="editCompany(${data})" class="btn btn-sm btn-light border text-success" title="Edit"><i class="fas fa-edit"></i></button>`;
                            }
                            return buttons;
                        }
                    }
                ],
                drawCallback: function(settings) {
                    if (settings.json) {
                        renderMobileCards(settings.json.data, settings);
                    }
                    bindCheckboxEvents();
                }
            });

            loadParentCompanies();

            $('#mobileSearch').on('keyup', function() {
                table.search(this.value).draw();
            });
            $('#mobileExcelBtn').on('click', function() {
                $('.buttons-excel').click();
            });

            // =======================================================
            // 4. FORM SUBMISSION
            // =======================================================
            $('#companyForm').on('submit', function(e) {
                e.preventDefault();

                let boardData = [];
                $('.director-row').each(function() {
                    let role = $(this).find('.role-select').val();
                    let selectedPersonId = $(this).find('.person-select').val();
                    if (selectedPersonId) {
                        boardData.push({
                            role: role,
                            director_id: role === 'Director' ? selectedPersonId : null,
                            ceo_id: role === 'CEO' ? selectedPersonId : null
                        });
                    }
                });

                let bankDetails = [];
                let seenAccounts = new Set();
                let duplicateFound = false;

                $('.bank-row').each(function() {
                    let bankName = $(this).find('.bank-name').val().trim();
                    let accountNo = $(this).find('.bank-account-no').val().trim();
                    let accountType = $(this).find('.bank-account-type').val();
                    let accountName = $(this).find('.bank-account-name').val().trim();
                    let ifsc = $(this).find('.bank-ifsc').val().trim().toUpperCase();
                    let branch = $(this).find('.bank-branch').val().trim();

                    if (bankName || accountNo || accountName || ifsc || branch) {
                        if (accountNo) {
                            if (seenAccounts.has(accountNo)) duplicateFound = true;
                            seenAccounts.add(accountNo);
                        }
                        bankDetails.push({
                            bank_name: bankName,
                            account_type: accountType,
                            account_name: accountName,
                            account_no: accountNo,
                            ifsc_code: ifsc,
                            branch: branch
                        });
                    }
                });

                if (duplicateFound) {
                    Swal.fire('Duplicate Account',
                        'Same Account Number ek se zyada row me enter hai. Please check karein.',
                        'warning');
                    return;
                }

                let id = $('#c_id').val();
                let url = id ? `/api/v1/companies/${id}` : '/api/v1/companies';

                let formData = new FormData(this);
                formData.append('board_assignments', JSON.stringify(boardData));
                formData.append('bank_details', JSON.stringify(bankDetails));
                if (id) formData.append('_method', 'PUT');

                $('#saveBtn').html('<span class="spinner-border spinner-border-sm me-1"></span> Saving...')
                    .prop('disabled', true);

                $.ajax({
                    url: url,
                    type: 'POST',
                    data: formData,
                    contentType: false,
                    processData: false,
                    headers: {
                        'Authorization': 'Bearer ' + apiToken
                    },
                    success: function(res) {
                        $('#companyModal').modal('hide');
                        Swal.fire('Success', res.message, 'success');
                        table.ajax.reload();
                        loadParentCompanies();
                    },
                    error: function(err) {
                        Swal.fire('Error', err.responseJSON?.message || 'Something went wrong',
                            'error');
                    },
                    complete: function() {
                        let btnText = $('#c_id').val() ?
                            'Update Details' :
                            ($('#statusFieldContainer').hasClass('d-none') ? 'Save Request' :
                                'Save Company');
                        $('#saveBtn').html(btnText).prop('disabled', false);
                    }
                });
            });

            $('#c_company_logo').on('change', function(e) {
                let file = e.target.files[0];
                if (file) {
                    let reader = new FileReader();
                    reader.onload = function(event) {
                        $('#logoPreviewImg').attr('src', event.target.result);
                        $('#logoPreviewBox').removeClass('d-none');
                        $('#remove_logo_flag').val('0');
                    }
                    reader.readAsDataURL(file);
                }
            });

            $('#clearLogoBtn').on('click', function() {
                $('#c_company_logo').val('');
                $('#logoPreviewBox').addClass('d-none');
                $('#logoPreviewImg').attr('src', '');
                $('#remove_logo_flag').val('1');
            });

            // =======================================================
            // 5. BULK DELETE LOGIC
            // =======================================================
            $('#selectAllBtn').on('click', function() {
                $('.row-checkbox').prop('checked', true).trigger('change');
            });

            $('#deleteSelectedBtn').on('click', function() {
                if (selectedCompanies.length === 0) return;

                Swal.fire({
                    title: 'Are you sure?',
                    text: `You are about to delete ${selectedCompanies.length} selected companies!`,
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#dc2626',
                    cancelButtonColor: '#64748b',
                    confirmButtonText: 'Yes, delete them!'
                }).then((result) => {
                    if (result.isConfirmed) {
                        $.ajax({
                            url: '/api/v1/bulk-delete',
                            type: 'POST',
                            headers: {
                                'Authorization': 'Bearer ' + apiToken
                            },
                            data: {
                                ids: selectedCompanies,
                                model: 'Company'
                            },
                            success: function(res) {
                                Swal.fire('Deleted!', res.message, 'success');
                                selectedCompanies = [];
                                $('#bulkActions').addClass('d-none').removeClass(
                                    'd-flex');
                                $('#checkAllDesktop').prop('checked', false);
                                table.ajax.reload();
                            }
                        });
                    }
                });
            });
        });

        // =======================================================
        // 6. UI HELPERS
        // =======================================================
        function bindCheckboxEvents() {
            $('.row-checkbox').off('change').on('change', function() {
                let val = $(this).val();
                if ($(this).is(':checked')) {
                    if (!selectedCompanies.includes(val)) selectedCompanies.push(val);
                } else {
                    selectedCompanies = selectedCompanies.filter(id => id !== val);
                }
                toggleBulkActions();
            });

            $('#checkAllDesktop').off('change').on('change', function() {
                $('.row-checkbox').prop('checked', $(this).is(':checked')).trigger('change');
            });
        }

        function toggleBulkActions() {
            $('#selectedCountBadge').text(`${selectedCompanies.length} selected`);
            if (selectedCompanies.length > 0 && userPermissions.canDelete) {
                $('#bulkActions').removeClass('d-none').addClass('d-flex');
            } else {
                $('#bulkActions').addClass('d-none').removeClass('d-flex');
                $('#checkAllDesktop').prop('checked', false);
            }
        }

        function loadParentCompanies() {
            $.ajax({
                url: '/api/v1/get-active-companies',
                type: 'GET',
                headers: {
                    'Authorization': 'Bearer ' + apiToken
                },
                success: function(res) {
                    let options = '<option value="">-- None (Master Company) --</option>';
                    if (res.status === 'success') {
                        res.data.forEach(c => {
                            options +=
                                `<option value="${c.id}">${c.company_name} (${c.company_code})</option>`;
                        });
                    }
                    $('#c_parent_id').html(options);
                }
            });
        }

        window.openAddModal = function(mode = 'direct') {
            $('#companyForm')[0].reset();
            $('#c_id').val('');
            $('#c_map_url').val('');
            $('#directorRows').empty();
            $('#bankRows').empty();
            addBankRow();
            $('#c_is_head').prop('checked', false);
            $('#logoPreviewBox').addClass('d-none');
            $('#remove_logo_flag').val('0');

            if (mode === 'request') {
                $('#modalTitle').html('<i class="fas fa-paper-plane me-2"></i>Request Company');
                $('#saveBtn').html('Save Request');
                $('#statusFieldContainer').addClass('d-none');
            } else {
                $('#modalTitle').html('<i class="fas fa-plus-circle me-2"></i>Add Company');
                $('#saveBtn').html('Save Company');
                $('#statusFieldContainer').removeClass('d-none');
            }

            $('#companyModal').modal('show');
        }

        function editCompany(id) {
            $.ajax({
                url: `/api/v1/companies/${id}`,
                type: 'GET',
                headers: {
                    'Authorization': 'Bearer ' + apiToken
                },
                success: function(res) {
                    let data = res.data;
                    $('#c_id').val(data.id);
                    $('#c_company_name').val(data.company_name);
                    $('#c_company_code').val(data.company_code);
                    $('#c_parent_id').val(data.parent_id);
                    $('#c_phone').val(data.phone);
                    $('#c_whatsapp_no').val(data.whatsapp_no);
                    $('#c_email').val(data.email);
                    $('#c_state').val(data.state);
                    $('#c_district').val(data.district);
                    $('#c_address').val(data.address);
                    $('#c_map_url').val(data.map_url || '');
                    $('#c_gst_no').val(data.gst_no);
                    $('#c_status').val(data.status);
                    $('#c_is_head').prop('checked', data.is_head == 1);
                    $('#c_cin_no').val(data.cin_no);
                    $('#c_iso_no').val(data.iso_no);
                    $('#c_trademark').val(data.trademark);
                    $('#c_logo_reg_no').val(data.logo_reg_no);

                    $('#directorRows').empty();
                    if (data.directors) data.directors.forEach(dir => addDirectorRow(dir.id, dir.pivot.role));
                    if (data.ceos) data.ceos.forEach(ceo => addDirectorRow(ceo.id, ceo.pivot.role));

                    $('#bankRows').empty();
                    if (data.bank_details && data.bank_details.length > 0) {
                        data.bank_details.forEach(bank => addBankRow(bank));
                    } else {
                        addBankRow();
                    }

                    if (data.company_logo) {
                        $('#logoPreviewImg').attr('src', '/' + data.company_logo);
                        $('#logoPreviewBox').removeClass('d-none');
                    } else {
                        $('#logoPreviewBox').addClass('d-none');
                    }
                    $('#remove_logo_flag').val('0');
                    $('#c_company_logo').val('');

                    $('#modalTitle').html('<i class="fas fa-edit me-2"></i>Edit Company');
                    $('#saveBtn').html('Update Details');
                    $('#statusFieldContainer').removeClass('d-none');
                    $('#companyModal').modal('show');
                }
            });
        }

        function viewCompany(id) {
            $.ajax({
                url: `/api/v1/companies/${id}`,
                type: 'GET',
                headers: {
                    'Authorization': 'Bearer ' + apiToken
                },
                success: function(res) {
                    let data = res.data;
                    if (data.company_logo) {
                        $('#v_logo_container').html(
                            `<img src="/${data.company_logo}" style="width:100%; height:100%; object-fit:cover;">`
                        ).css('background-color', 'transparent');
                    } else {
                        let initials = data.company_code ? data.company_code.substring(0, 3) : 'COM';
                        $('#v_logo_container').html(initials).css('background-color', '#13294b');
                    }

                    let boardItems = [];
                    if (data.directors) {
                        data.directors.forEach(d => boardItems.push(
                            `<li class="list-group-item d-flex justify-content-between align-items-center px-0">${d.full_name} <span class="badge bg-primary-subtle text-primary">${d.pivot.role}</span></li>`
                        ));
                    }
                    if (data.ceos) {
                        data.ceos.forEach(c => boardItems.push(
                            `<li class="list-group-item d-flex justify-content-between align-items-center px-0">${c.full_name} <span class="badge bg-dark">${c.pivot.role}</span></li>`
                        ));
                    }
                    $('#v_directors_list').html(boardItems.length ?
                        `<ul class="list-group list-group-flush small">${boardItems.join('')}</ul>` :
                        '<span class="text-muted small">No board members assigned.</span>');

                    $('#v_name_display').text(data.company_name);
                    $('#v_code_display').text(data.company_code);

                    let badgeHTML = '';
                    if (data.status === 'active') badgeHTML =
                        '<span class="badge bg-success-subtle text-success" style="font-size: 11px; vertical-align: middle;">Active</span>';
                    else if (data.status === 'inactive') badgeHTML =
                        '<span class="badge bg-danger-subtle text-danger" style="font-size: 11px; vertical-align: middle;">Inactive</span>';
                    else if (data.status === 'pending') badgeHTML =
                        '<span class="badge bg-warning-subtle text-dark" style="font-size: 11px; vertical-align: middle;">Pending</span>';
                    $('#v_status_display').html(badgeHTML);

                    $('#v_parent_display').text(data.parent ? data.parent.company_name : 'Master Company');
                    $('#v_district_state_top').text([data.district, data.state].filter(Boolean).join(', ') ||
                        'Location N/A');
                    $('#v_phone_display').text(data.phone || 'N/A');
                    $('#v_whatsapp_display').text(data.whatsapp_no || 'N/A');
                    $('#v_email_display').text(data.email || 'N/A');
                    $('#v_address_display').text([data.address, data.district, data.state].filter(Boolean).join(
                        ', ') || 'N/A');
                    $('#v_cin_display').text(data.cin_no || 'N/A');
                    $('#v_gst_display').text(data.gst_no || 'N/A');
                    $('#v_iso_display').text(data.iso_no || 'N/A');
                    $('#v_trademark_display').text(data.trademark || 'N/A');
                    $('#v_logo_reg_display').text(data.logo_reg_no || 'N/A');

                    if (data.bank_details && data.bank_details.length > 0) {
                        let bankHtml = '<div class="row g-2">';
                        data.bank_details.forEach(b => {
                            bankHtml += `
                                <div class="col-12 col-md-6">
                                    <div class="border rounded p-2 bg-light small h-100">
                                        <div class="d-flex justify-content-between align-items-center mb-1">
                                            <span class="fw-bold text-dark">${b.bank_name || 'N/A'}</span>
                                            <span class="badge bg-secondary text-uppercase">${b.account_type || 'N/A'}</span>
                                        </div>
                                        <div class="text-muted"><strong>Holder:</strong> ${b.account_name || 'N/A'}</div>
                                        <div class="text-muted"><strong>A/C No:</strong> ${b.account_no || 'N/A'}</div>
                                        <div class="text-muted"><strong>IFSC:</strong> ${b.ifsc_code || 'N/A'}</div>
                                        <div class="text-muted"><strong>Branch:</strong> ${b.branch || 'N/A'}</div>
                                    </div>
                                </div>`;
                        });
                        bankHtml += '</div>';
                        $('#v_bank_details_display').html(bankHtml);
                    } else {
                        $('#v_bank_details_display').html(
                            '<span class="text-muted small">No bank details added.</span>');
                    }

                    let mapContainer = $('#v_map_display');
                    if (data.map_url) {
                        if (data.map_url.includes('<iframe')) {
                            mapContainer.html(data.map_url).find('iframe').css({
                                width: '100%',
                                height: '240px',
                                border: 'none'
                            });
                        } else {
                            mapContainer.html(
                                `<a href="${data.map_url}" target="_blank" class="btn btn-sm btn-outline-primary px-3"><i class="fas fa-external-link-alt me-1"></i>Open in Google Maps</a>`
                            );
                        }
                    } else {
                        mapContainer.html(
                            '<span class="text-muted small"><i class="fas fa-map-marker-slash me-1"></i>Location Map not provided</span>'
                        );
                    }

                    $('#viewCompanyModal').modal('show');
                }
            });
        }

        // =======================================================
        // 7. MOBILE CARDS RENDERER
        // =======================================================
        function renderMobileCards(data, settings) {
            $('#mobileLoader').hide();
            let html = '';
            if (!data || data.length === 0) {
                html = '<div class="text-center p-4 bg-white border rounded-3 text-muted small">No companies found.</div>';
            } else {
                data.forEach((c, index) => {
                    let slNo = index + settings._iDisplayStart + 1;
                    let isChecked = selectedCompanies.includes(c.id.toString()) ? 'checked' : '';

                    let statusBadge = '';
                    if (c.status === 'active') statusBadge =
                        '<span class="badge bg-success-subtle text-success border border-success-subtle">Active</span>';
                    else if (c.status === 'inactive') statusBadge =
                        '<span class="badge bg-danger-subtle text-danger border border-danger-subtle">Inactive</span>';
                    else if (c.status === 'pending') statusBadge =
                        '<span class="badge bg-warning-subtle text-dark border border-warning-subtle">Pending</span>';

                    let colClass = userPermissions.canEdit ? 'col-6' : 'col-12';
                    let actionBtns = `
                        <div class="${colClass}">
                            <button onclick="viewCompany(${c.id})" class="btn btn-sm btn-light border text-primary w-100 fw-semibold">
                                <i class="fas fa-eye me-1"></i> View
                            </button>
                        </div>`;
                    if (userPermissions.canEdit) {
                        actionBtns += `
                            <div class="col-6">
                                <button onclick="editCompany(${c.id})" class="btn btn-sm btn-light border text-success w-100 fw-semibold">
                                    <i class="fas fa-edit me-1"></i> Edit
                                </button>
                            </div>`;
                    }

                    html += `
                    <div class="card border shadow-sm rounded-3 mb-2">
                        <div class="card-body p-3">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <div class="d-flex align-items-center gap-2">
                                    <input type="checkbox" class="form-check-input row-checkbox mobile-checkbox m-0" value="${c.id}" ${isChecked}>
                                    <span class="badge bg-light text-secondary border">#${slNo}</span>
                                    ${c.company_code}
                                </div>
                                <div>${statusBadge}</div>
                            </div>
                            <h6 class="fw-bold mb-1 text-dark">${c.company_name}</h6>
                            <div class="small text-muted mb-2">
                                <i class="fas fa-sitemap me-1"></i> ${c.parent_name || 'Master'}
                            </div>
                            <div class="p-2 rounded bg-light border small text-muted mb-2">
                                <strong class="text-dark">Board:</strong> ${c.directors_html || 'No Director'}
                            </div>
                            <div class="row g-2">
                                ${actionBtns}
                            </div>
                        </div>
                    </div>`;
                });
            }
            $('#mobileCardsContainer').html(html);
            bindCheckboxEvents();
        }
    </script>

    <style>
        .company-page-wrapper {
            padding-bottom: 85px !important;
        }

        .modal-header-pro {
            background-color: #13294b;
        }

        .pro-section-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 16px;
        }

        .pro-section-header {
            font-size: 12.5px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            color: #1e293b;
            margin-bottom: 12px;
        }

        .pro-label {
            font-size: 12px;
            font-weight: 600;
            color: #475569;
            margin-bottom: 4px;
            display: block;
        }

        .pro-input {
            border-radius: 6px;
            border-color: #cbd5e1;
            font-size: 13px;
        }

        .pro-input:focus {
            border-color: #2563eb;
            box-shadow: 0 0 0 2px rgba(37, 99, 235, 0.12);
        }

        .table thead th {
            font-size: 11.5px;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            color: #64748b;
            background-color: #f8fafc;
            border-bottom: 1px solid #e2e8f0;
            padding: 10px 8px;
        }

        .table tbody td {
            font-size: 13px;
            color: #1e293b;
            padding: 10px 8px;
        }

        /* Sleek Dark Enterprise Floating Bulk Bar (Bottom Center) */
        .floating-bulk-bar {
            position: fixed;
            bottom: 20px;
            left: 50%;
            transform: translateX(-50%);
            z-index: 1045;
            align-items: center;
            gap: 10px;
            background: #13294b;
            color: #fff;
            padding: 8px 16px;
            border-radius: 50px;
            box-shadow: 0 8px 24px rgba(15, 23, 42, 0.25);
        }

        /* Mobile View: Icon-Only Floating Buttons */
        @media (max-width: 767.98px) {
            .floating-bulk-bar {
                bottom: 16px;
                padding: 8px 12px;
                gap: 10px;
            }

            .bulk-fab-btn {
                width: 40px;
                height: 40px;
                padding: 0 !important;
                border-radius: 50% !important;
                display: inline-flex;
                align-items: center;
                justify-content: center;
            }
        }

        .select2-container {
            z-index: 9999 !important;
        }

        .select2-container--default .select2-selection--single {
            height: 31px;
            border-radius: 6px;
            border: 1px solid #cbd5e1;
            display: flex;
            align-items: center;
            font-size: 13px;
        }

        .select2-container--default .select2-selection--single .select2-selection__arrow {
            height: 29px;
        }
    </style>
@endpush
