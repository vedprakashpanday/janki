   @extends('layout.app')

@section('content')
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/buttons/2.4.1/css/buttons.bootstrap5.min.css">

    <style>
        .table-custom th {
            background-color: var(--sidebar-bg);
            color: #fff;
            font-size: 13px;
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

        #bulkActions {
            display: none;
        }
    </style>

    <div class="container-fluid p-0">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h4 class="fw-bold mb-0" style="color: var(--sidebar-bg);">Ledger Management</h4>
            
            <div>
                <span id="bulkActions" class="me-2">
                    <button class="btn btn-dark px-3 py-2 shadow-sm" onclick="selectAllCheckboxes()">Select All</button>
                    <button class="btn btn-danger px-3 py-2 shadow-sm secured-item" data-permission="ledger_delete" onclick="deleteSelected()">Delete Selected</button>
                </span>

                <button type="button" class="btn text-white px-3 py-2 shadow-sm secured-item" data-permission="ledger_add_direct" style="background-color: var(--brand-primary);" onclick="openModal('add')">
                    <i class="fas fa-plus-circle me-1"></i> Add Ledger
                </button>
                
                <button type="button" class="btn text-white px-3 py-2 shadow-sm secured-item" data-permission="ledger_add_request" style="background-color: #f59e0b;" onclick="openModal('add')">
                    <i class="fas fa-hand-paper me-1"></i> Request Ledger
                </button>
            </div>
        </div>

        @php
            $printCompany = \App\Models\Company::find(1);
            $watermarkLogo = $printCompany && !empty($printCompany->company_logo) 
                ? asset($printCompany->company_logo) 
                : "https://ui-avatars.com/api/?name=".urlencode($printCompany->company_name ?? 'AB')."&color=7F9CF5&background=EBF4FF";
        @endphp
        <div id="printHeaderContainer" class="d-none">
            <x-print-header :company="$printCompany" :branch="null" />
        </div>

        <div class="d-flex d-md-none gap-2 mb-3">
            <input type="text" id="mobileSearch" class="form-control shadow-sm" placeholder="Search Ledgers...">
            <button type="button" class="btn text-white shadow-sm secured-item" data-permission="ledger_export"
                style="background-color: #10b981;" onclick="$('.buttons-excel').click()">
                <i class="fas fa-file-excel"></i>
            </button>
        </div>

        <div class="card border-0 shadow-sm mb-4 d-none d-md-block secured-item" data-permission="ledger_view">
            <div class="card-body p-4 table-responsive">
                <table id="ledgerTable" class="table table-hover table-custom w-100">
                    <thead>
                        <tr>
                            <th style="width: 40px;">#</th>
                            <th>Ledger Code</th>
                            <th>Ledger Name (Head of Account)</th>
                            <th>Total Child Ledgers</th>
                            <th>Status</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
        </div>

        <div id="mobileCardsContainer" class="d-block d-md-none secured-item" data-permission="ledger_view"></div>
    </div>

    <!-- 🔥 MODAL STRUCTURE UPDATE FOR DYNAMIC ROWS -->
    <div class="modal fade" id="ledgerModal" data-bs-backdrop="static" tabindex="-1">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content border-0 shadow">
                <div class="modal-header bg-light border-bottom-0">
                    <h5 class="modal-title fw-bold" id="modalTitle" style="color: var(--sidebar-bg);">Manage Ledger (Head of Account)</h5>
                    <button type="button" class="btn-close shadow-none" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4">
                    <form id="ledgerForm">
                        <input type="hidden" id="edit_id">

                        <div class="row g-3 mb-4 border-bottom pb-4">
                            <!-- Phase Toggle -->
                            <div class="col-12 mt-2">
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" id="addPhaseToggle" name="add_phase_toggle" value="1">
                                    <label class="form-check-label fw-bold text-primary" for="addPhaseToggle">Enable Specific Phase/Company</label>
                                </div>
                            </div>

                            <!-- Phase Search & Company Inputs -->
                            <div class="col-md-6 phase-section" style="display: none; position: relative;">
                                <label class="form-label small fw-bold">Search Phase (Min 3 chars)</label>
                                <input type="text" id="phase_search_input" class="form-control" placeholder="Type to search phase..." autocomplete="off">
                                <ul id="phase_suggestions" class="list-group position-absolute w-100 shadow-sm" style="z-index: 1050; display: none; max-height: 200px; overflow-y: auto;"></ul>
                                <input type="hidden" name="phase_id" id="hidden_phase_id">
                            </div>

                            <div class="col-md-6 phase-section" style="display: none;">
                                <label class="form-label small fw-bold">Company Name</label>
                                <input type="text" id="company_display_input" class="form-control bg-light" readonly placeholder="Auto-filled">
                                <input type="hidden" name="company_id" id="hidden_company_id">
                            </div>

                            <div class="col-md-5">
                                <label class="form-label small fw-bold text-secondary">Head of Account Name <span class="text-danger">*</span></label>
                                <input type="text" name="ledger_name" id="f_name_input" class="form-control border-primary" placeholder="e.g. Sales Account" required>
                            </div>

                            <div class="col-md-4">
                                <label class="form-label small fw-bold text-secondary">Head of Account Code <span class="text-danger">*</span></label>
                                <input type="text" name="ledger_code" id="f_code_input" class="form-control" required readonly>
                            </div>

                            <div class="col-md-3">
                                <label class="form-label small fw-bold text-secondary">Status</label>
                                <select name="status" id="f_status_input" class="form-select">
                                    <option value="Active">Active</option>
                                    <option value="Inactive">Inactive</option>
                                </select>
                            </div>

                            <div class="col-md-6 d-none">
                                <label class="form-label small fw-bold text-secondary">From Date</label>
                                <input type="date" name="from_date" id="f_from_input" class="form-control">
                            </div>
                            <div class="col-md-6 d-none">
                                <label class="form-label small fw-bold text-secondary">To Date</label>
                                <input type="date" name="to_date" id="f_to_input" class="form-control">
                            </div>
                        </div>

                        <!-- 🔥 DYNAMIC CHILD ROWS SECTION -->
                        <div class="mb-2 d-flex justify-content-between align-items-center">
                            <h6 class="fw-bold text-primary mb-0"><i class="fas fa-list me-1"></i> Add Child Ledgers</h6>
                            <button type="button" class="btn btn-sm btn-outline-primary" onclick="addChildRow()">
                                <i class="fas fa-plus"></i> Add Row
                            </button>
                        </div>
                        <div class="bg-light p-3 rounded border">
                            <div id="childRowsContainer"></div>
                        </div>

                        <div class="col-12 text-end mt-4 pt-3 border-top">
                            <button type="button" class="btn btn-secondary px-4 me-2" data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" class="btn text-white px-5 shadow-sm fw-medium" style="background-color: var(--brand-primary);" id="saveBtn">Save Record</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- 🔥 VIEW MODAL -->
    <div class="modal fade" id="viewModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content border-0 shadow">
                <div class="modal-header bg-light border-bottom-0">
                    <h5 class="modal-title fw-bold" style="color: var(--sidebar-bg);"><i class="fas fa-eye me-2 text-info"></i> Head of Account Details</h5>
                    <button type="button" class="btn-close shadow-none" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="row g-3">
                        <div class="col-12">
                            <div class="p-3 border rounded bg-light d-flex justify-content-between">
                                <div>
                                    <h6 class="fw-bold text-primary mb-1">Master Ledger Name</h6>
                                    <p class="mb-0 fs-5 fw-bold text-dark" id="v_name"></p>
                                </div>
                                <div class="text-end">
                                    <h6 class="fw-bold text-primary mb-1">Code</h6>
                                    <p class="mb-0 fs-6 fw-bold text-secondary" id="v_code"></p>
                                </div>
                            </div>
                        </div>
                        <div class="col-12">
                            <h6 class="fw-bold text-secondary mt-2 mb-2 border-bottom pb-1">Child Ledgers</h6>
                            <div class="table-responsive">
                                <table class="table table-sm table-striped">
                                    <thead class="bg-light">
                                        <tr>
                                            <th>Ledger Name</th>
                                            <th>Ledger Code</th>
                                            <th>Status</th>
                                        </tr>
                                    </thead>
                                    <tbody id="v_child_list"></tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-top-0">
                    <button type="button" class="btn btn-secondary px-4" data-bs-dismiss="modal">Close</button>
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
    <script src="https://cdn.datatables.net/buttons/2.4.1/js/buttons.print.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <script>
        $(document).ready(function() {
            let mode = 'add';
            let childCounter = 1;

            // Checkbox event listeners for triggering Bulk Action buttons
            $(document).on('change', '.row-checkbox', function() {
                let checkedCount = $('.row-checkbox:checked').length;
                if (checkedCount > 0) {
                    $('#bulkActions').show();
                } else {
                    $('#bulkActions').hide();
                }
            });


            // Toggle Logic
            $('#addPhaseToggle').on('change', function() {
                if ($(this).is(':checked')) {
                    $('.phase-section').fadeIn();
                } else {
                    $('.phase-section').fadeOut();
                    $('#phase_search_input, #company_display_input, #hidden_phase_id, #hidden_company_id').val('');
                }
            });

            // Phase Search AJAX
            let searchTimeout;
            $('#phase_search_input').on('keyup', function() {
                let query = $(this).val();
                let suggestionsBox = $('#phase_suggestions');

                clearTimeout(searchTimeout);

                if (query.length >= 3) {
                    searchTimeout = setTimeout(function() {
                        $.get('/api/v1/phases/search-dynamic-list?q=' + query, function(res) {
                            suggestionsBox.empty();
                            if (res.length > 0) {
                                res.forEach(item => {
                                    suggestionsBox.append(`
                                        <li class="list-group-item list-group-item-action cursor-pointer phase-option" 
                                            data-id="${item.id}" 
                                            data-name="${item.name}" 
                                            data-company-id="${item.company_id}" 
                                            data-company-name="${item.company_name}">
                                            <strong>${item.name}</strong> <br>
                                            <small class="text-muted">(${item.company_name})</small>
                                        </li>
                                    `);
                                });
                                suggestionsBox.show();
                            } else {
                                suggestionsBox.html('<li class="list-group-item text-danger">No phases found</li>').show();
                            }
                        });
                    }, 400);
                } else {
                    suggestionsBox.hide();
                }
            });

            $(document).on('click', '.phase-option', function() {
                $('#phase_search_input').val($(this).data('name'));
                $('#hidden_phase_id').val($(this).data('id'));
                $('#company_display_input').val($(this).data('company-name'));
                $('#hidden_company_id').val($(this).data('company-id'));
                $('#phase_suggestions').hide();
            });

            $(document).on('click', function(e) {
                if (!$(e.target).closest('.phase-section').length) {
                    $('#phase_suggestions').hide();
                }
            });


            // 1. DataTables Update for new columns
            let table = $('#ledgerTable').DataTable({
                language: { infoFiltered: "" },
                ajax: {
                    url: '/api/v1/ledgers',
                    dataSrc: function(json) {
                        renderMobileCards(json.data);
                        return json.data;
                    }
                },
                dom: '<"row mb-3"<"col-md-6"B><"col-md-6"f>>rt<"row mt-3"<"col-md-6"i><"col-md-6"p>>',
               buttons: [
                    {
                        extend: 'excelHtml5',
                        text: '<i class="fas fa-file-excel me-1"></i> Export',
                        className: 'btn btn-success btn-sm shadow-sm secured-item',
                        attr: { 'data-permission': 'ledger_export' },
                        exportOptions: {
                            columns: [0, 1, 2, 3, 4],
                            format: {
                                header: function (data, column) {
                                    return column === 0 ? 'SL No.' : data.replace(/<[^>]*>?/gm, '').trim();
                                },
                                body: function (data, row, column, node) {
                                    if (column === 0) return row + 1; 
                                    return $(node).text().trim();
                                }
                            }
                        }
                    },
                    {
                        extend: 'print',
                        text: '<i class="fas fa-print me-1"></i> Print',
                        className: 'btn btn-info btn-sm shadow-sm text-white secured-item ms-2',
                        attr: { 'data-permission': 'ledger_print' },
                        exportOptions: {
                            columns: [0, 1, 2, 3, 4], 
                            format: {
                                header: function (data, column) {
                                    return column === 0 ? 'SL No.' : data.replace(/<[^>]*>?/gm, '').trim();
                                },
                                body: function (data, row, column, node) {
                                    if (column === 0) return row + 1;
                                    return $(node).text().trim();
                                }
                            }
                        },
                        customize: function (win) {
                            $(win.document.body).find('h1').first().remove();
                            let printHeader = $('#printHeaderContainer').html();
                            $(win.document.body).prepend(printHeader);
                            
                            let watermark = '<div style="position: fixed; top: 50%; left: 50%; transform: translate(-50%, -50%); opacity: 0.1; z-index: -1;">' +
                                            '<img src="{{ $watermarkLogo }}" style="width: 350px; max-width: 80vw;">' +
                                            '</div>';
                            $(win.document.body).append(watermark);

                            $(win.document.body).find('table')
                                .removeClass('table-hover')
                                .addClass('table-bordered')
                                .css({
                                    'font-size': '12px',
                                    'margin-top': '15px',
                                    'width': '100%',
                                    'border-collapse': 'collapse'
                                });
                            
                            $(win.document.body).find('table th, table td').css({
                                'border': '1px solid #000',
                                'padding': '8px'
                            });
                        }
                    }
                ],
                columns: [{
                        data: 'id',
                        orderable: false,
                        render: d =>
                            `<input type="checkbox" class="form-check-input row-checkbox" value="${d}">`
                    },
                    {
                        data: 'ledger_code',
                        render: d => `<span class="fw-bold text-primary">${d}</span>`
                    },
                    {
                        data: 'ledger_name',
                        render: d => `<span class="fw-bold text-dark">${d}</span>`
                    },
                    {
                        data: 'child_ledger_count',
                        render: d => `<span class="badge bg-secondary"><i class="fas fa-list me-1"></i> ${d} Ledgers</span>`
                    },
                    {
                        data: 'status',
                        render: d => {
                            if (d === 'Active') return `<span class="badge bg-success">Active</span>`;
                            if (d === 'Pending') return `<span class="badge bg-warning text-dark">Pending</span>`;
                            return `<span class="badge bg-danger">Inactive</span>`;
                        }
                    },
                   {
                        data: 'id',
                        orderable: false,
                        className: 'text-end text-nowrap',
                        render: (d, t, row) => `
                            <div class="d-flex justify-content-end flex-nowrap gap-1">
                                <button class="btn btn-sm btn-light text-info shadow-sm secured-item" data-permission="ledger_view" title="View" onclick="openViewModal(${d})"><i class="fas fa-eye"></i></button>
                                <button class="btn btn-sm btn-light text-success shadow-sm secured-item" data-permission="ledger_appr" title="Approve" onclick="updateStatus(${d}, 'approve')"><i class="fas fa-check-circle"></i></button>
                                <button class="btn btn-sm btn-light text-danger shadow-sm secured-item" data-permission="ledger_rej" title="Reject" onclick="updateStatus(${d}, 'reject')"><i class="fas fa-times-circle"></i></button>
                                <button class="btn btn-sm btn-light text-primary shadow-sm secured-item" data-permission="ledger_edit" title="Edit" onclick="openModal('edit', ${d})"><i class="fas fa-edit"></i></button>
                            </div>`
                    }
                ],
                drawCallback: function() {
                    if (typeof window.applyPermissions === 'function') window.applyPermissions();
                }
            });

            function renderMobileCards(data) {
                let html = '';
                data.forEach(item => {
                    let stBadge = '';
                    if(item.status === 'Active') stBadge = `<span class="badge bg-success">Active</span>`;
                    else if(item.status === 'Pending') stBadge = `<span class="badge bg-warning text-dark">Pending</span>`;
                    else stBadge = `<span class="badge bg-danger">Inactive</span>`;

                    html += `
                    <div class="mobile-item ledger-card">
                        <div class="d-flex justify-content-between align-items-start mb-2">
                            <div class="d-flex align-items-center gap-2">
                                <input type="checkbox" class="form-check-input row-checkbox" value="${item.id}">
                                <div>
                                    <h6 class="fw-bold text-dark mb-0">${item.ledger_name}</h6>
                                    <small class="text-primary fw-bold">${item.ledger_code}</small>
                                </div>
                            </div>
                            ${stBadge}
                        </div>
                        <div class="small text-muted mb-3">
                            <span class="badge bg-secondary"><i class="fas fa-list me-1"></i> ${item.child_ledger_count} Ledgers</span>
                        </div>
                        <div class="pt-2 border-top d-flex gap-1 flex-wrap">
                            <button class="btn btn-sm btn-light text-info fw-bold flex-fill secured-item" data-permission="ledger_view" onclick="openViewModal(${item.id})"><i class="fas fa-eye"></i> View</button>
                            <button class="btn btn-sm btn-light text-success fw-bold flex-fill secured-item" data-permission="ledger_appr" onclick="updateStatus(${item.id}, 'approve')"><i class="fas fa-check"></i></button>
                            <button class="btn btn-sm btn-light text-danger fw-bold flex-fill secured-item" data-permission="ledger_rej" onclick="updateStatus(${item.id}, 'reject')"><i class="fas fa-times"></i></button>
                            <button class="btn btn-sm btn-light text-primary fw-bold flex-fill secured-item" data-permission="ledger_edit" onclick="openModal('edit', ${item.id})"><i class="fas fa-edit"></i> Edit</button>
                        </div>
                    </div>`;
                });
                $('#mobileCardsContainer').html(html || '<p class="text-center text-muted">No Ledgers found.</p>');
                if (typeof window.applyPermissions === 'function') window.applyPermissions();
            }

            $('#mobileSearch').on('keyup', function() {
                let value = $(this).val().toLowerCase();
                $(".ledger-card").filter(function() {
                    $(this).toggle($(this).text().toLowerCase().indexOf(value) > -1)
                });
            });

            // 🔥 DYNAMIC ROWS LOGIC 🔥
            window.addChildRow = function(id = '', name = '', code = '', status = 'active') {
                let parentCode = $('#f_code_input').val();
                let displayCode = code ? code : `${parentCode}-${childCounter}`;
                childCounter++;

                let statusSelect = `
                    <select class="form-select form-select-sm c-status">
                        <option value="active" ${status.toLowerCase() === 'active' ? 'selected' : ''}>Active</option>
                        <option value="inactive" ${status.toLowerCase() === 'inactive' ? 'selected' : ''}>Inactive</option>
                        <option value="pending" ${status.toLowerCase() === 'pending' ? 'selected' : ''}>Pending</option>
                    </select>`;

                let rowHtml = `
                    <div class="p-2 border rounded mb-2 child-row bg-white shadow-sm">
                        <div class="row g-2 align-items-center">
                            <input type="hidden" class="c-id" value="${id}">
                            <div class="col-12 col-md-5 mb-2 mb-md-0">
                                <input type="text" class="form-control form-control-sm c-name" placeholder="Child Ledger Name" value="${name}" required>
                            </div>
                            <div class="col-7 col-md-3">
                                <input type="text" class="form-control form-control-sm text-uppercase c-code bg-light" placeholder="CODE" value="${displayCode}" required readonly>
                            </div>
                            <div class="col-3 col-md-3">${statusSelect}</div>
                            <div class="col-2 col-md-1 text-end">
                                <button type="button" class="btn btn-danger btn-sm w-100" onclick="$(this).closest('.child-row').remove()"><i class="fas fa-trash"></i></button>
                            </div>
                        </div>
                    </div>`;
                
                $('#childRowsContainer').append(rowHtml);
            };

            window.openModal = function(type, id = null) {
                mode = type;
                $('#ledgerForm')[0].reset();
                $('#modalTitle').text(type === 'add' ? 'Add Head of Account' : 'Edit Head of Account');
                $('#edit_id').val('');
                
                $('#addPhaseToggle').prop('checked', false).trigger('change');
                $('#hidden_phase_id, #hidden_company_id, #company_display_input').val('');
                
                $('#childRowsContainer').empty();

                if (type === 'add') {
                    $.get('/api/v1/ledgers/generate-code', function(res) {
                        $('#f_code_input').val(res.code);
                        childCounter = 1;
                        addChildRow(); // Ek blank row de do shuruwat me
                    });
                } else if (type === 'edit') {
                    $.get(`/api/v1/ledgers/${id}`, function(res) {
                        let d = res.data;
                        $('#edit_id').val(d.id);
                        $('#f_name_input').val(d.ledger_name);
                        $('#f_code_input').val(d.ledger_code);
                        $('#f_status_input').val(d.status);

                        if(d.phase_id) {
                            $('#addPhaseToggle').prop('checked', true).trigger('change');
                            $('#hidden_phase_id').val(d.phase_id);
                            $('#hidden_company_id').val(d.company_id);
                            
                            if(d.phase) $('#phase_search_input').val(d.phase.phase_name);
                            if(d.company) $('#company_display_input').val(d.company.company_name);
                        }

                        // Populate Child Rows
                        childCounter = 1; // reset for numbering calculation if needed
                        if(d.child_ledgers && d.child_ledgers.length > 0) {
                            d.child_ledgers.forEach(c => {
                                addChildRow(c.id, c.ledger_name, c.ledger_code, c.status);
                            });
                        } else {
                            addChildRow();
                        }
                    });
                }
                $('#ledgerModal').modal('show');
            };

            window.openViewModal = function(id) {
                $.get(`/api/v1/ledgers/${id}`, function(res) {
                    let d = res.data;
                    $('#v_code').text(d.ledger_code);
                    $('#v_name').text(d.ledger_name);

                    // Child List Population
                    let tbody = '';
                    if (d.child_ledgers && d.child_ledgers.length > 0) {
                        d.child_ledgers.forEach(c => {
                            let st = c.status.toLowerCase() === 'active' ? 'text-success' : (c.status.toLowerCase() === 'pending' ? 'text-warning' : 'text-danger');
                            tbody += `<tr>
                                <td>${c.ledger_name}</td>
                                <td>${c.ledger_code}</td>
                                <td class="fw-bold ${st}">${c.status.toUpperCase()}</td>
                            </tr>`;
                        });
                    } else {
                        tbody = '<tr><td colspan="3" class="text-center text-muted">No child ledgers available</td></tr>';
                    }
                    $('#v_child_list').html(tbody);
                    
                    $('#viewModal').modal('show');
                }).fail(function() {
                    alert("Failed to fetch ledger details.");
                });
            };

            // Save Data with Dynamic Array
            $('#ledgerForm').submit(function(e) {
                e.preventDefault();
                
                let childLedgersList = [];
                $('.child-row').each(function() {
                    let cName = $(this).find('.c-name').val().trim(),
                        cCode = $(this).find('.c-code').val().trim(),
                        cStatus = $(this).find('.c-status').val(),
                        cId = $(this).find('.c-id').val();

                    if (cName && cCode) {
                        childLedgersList.push({
                            id: cId, name: cName, code: cCode, status: cStatus
                        });
                    }
                });

                let formData = $(this).serializeArray();
                formData.push({
                    name: 'child_ledgers',
                    value: JSON.stringify(childLedgersList)
                });

                let id = $('#edit_id').val();
                let url = mode === 'add' ? '/api/v1/ledgers' : `/api/v1/ledgers/${id}`;
                let type = mode === 'add' ? 'POST' : 'PUT';
                if (mode === 'edit') formData.push({ name: '_method', value: 'PUT' });

                let btn = $('#saveBtn');
                btn.prop('disabled', true).text('Saving...');

                $.ajax({
                    url: url,
                    type: type,
                    data: formData,
                    success: function(res) {
                        Swal.fire('Success', res.message, 'success');
                        $('#ledgerModal').modal('hide');
                        table.ajax.reload(null, false);
                    },
                    error: function(err) {
                        Swal.fire('Error', err.responseJSON.message || "Error occurred", 'error');
                    },
                    complete: function() {
                        btn.prop('disabled', false).text('Save Record');
                    }
                });
            });

            window.updateStatus = function(id, action) {
                Swal.fire({
                    title: `Are you sure?`,
                    text: `You want to ${action} this ledger master!`,
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#3085d6',
                    cancelButtonColor: '#d33',
                    confirmButtonText: `Yes, ${action} it!`
                }).then((result) => {
                    if(result.isConfirmed) {
                        $.post(`/api/v1/ledgers/${id}/status`, {
                            action: action,
                            _method: 'POST'
                        }, function(res) {
                            Swal.fire('Done!', res.message, 'success');
                            table.ajax.reload(null, false);
                        }).fail(function(err) {
                            Swal.fire('Error', err.responseJSON.message || "Unauthorized!", 'error');
                        });
                    }
                });
            };

            window.selectAllCheckboxes = function() {
                let allChecked = $('.row-checkbox').length === $('.row-checkbox:checked').length;
                $('.row-checkbox').prop('checked', !allChecked);
                let count = $('.row-checkbox:checked').length;
                if(count > 0) $('#bulkActions').show();
                else $('#bulkActions').hide();
            };

            window.deleteSelected = function() {
                let ids = [];
                $('.row-checkbox:checked').each(function() {
                    ids.push($(this).val());
                });

                if (ids.length === 0) return Swal.fire('Oops', "Please select at least one item.", 'info');

                Swal.fire({
                    title: `Delete ${ids.length} Records?`,
                    text: "This action cannot be undone!",
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#d33',
                    confirmButtonText: 'Yes, Delete!'
                }).then((result) => {
                    if (result.isConfirmed) {
                        $.post('/api/v1/ledgers/bulk-delete', {
                            ids: ids,
                            _method: 'POST'
                        }, function(res) {
                            Swal.fire('Deleted', res.message, 'success');
                            $('#bulkActions').hide();
                            table.ajax.reload(null, false);
                        });
                    }
                });
            };
        });
    </script>
@endpush