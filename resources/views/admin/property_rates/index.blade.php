@extends('layout.app')

@section('content')
    <div class="container-fluid">
        <div class="row mb-3 align-items-center">
            <div class="col-md-5">
                <h4 class="mb-0"><i class="fas fa-money-bill-wave text-brand-primary"></i> Property Rates</h4>
                <p class="text-muted small mb-0">Manage Per SqFt rates strictly by Product Category & SubType.</p>
            </div>
            <div class="col-md-7 text-md-end mt-2 mt-md-0 d-flex gap-2 justify-content-md-end flex-wrap">
                <button class="btn btn-success secured-item" data-permission="p_rate_export" id="exportBtn"><i
                        class="fas fa-file-excel"></i> Export</button>
                <button class="btn btn-info secured-item text-white" data-permission="p_rate_print" id="printBtn"><i
                        class="fas fa-print"></i> Print</button>
                <button class="btn btn-primary secured-item" data-permission="p_rate_add_direct"
                    onclick="openModal('direct')"><i class="fas fa-plus"></i> Add Rate</button>
                <button class="btn btn-warning secured-item" data-permission="p_rate_add_request"
                    onclick="openModal('request')"><i class="fas fa-paper-plane"></i> Request</button>
                <button class="btn btn-danger secured-item" data-permission="p_rate_delete" id="bulkDeleteBtn"
                    style="display:none;"><i class="fas fa-trash"></i> Delete Selected</button>
            </div>
        </div>

        <!-- Desktop Datatable -->
        <div class="card shadow-sm border-0 d-none d-md-block">
            <div class="card-body">
                <table class="table table-hover table-bordered w-100" id="propertyRatesTable">
                    <thead class="table-light">
                        <tr>
                            <th width="5%"><input type="checkbox" id="selectAll"></th>
                            <th>Rate / SqFt</th>
                            <th>Validity Dates</th>
                            <th>Company & Project</th>
                            <th>Product Details (Type -> Category)</th>
                            <th>Status</th>
                            <th width="15%">Actions</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
        </div>

        <!-- Mobile Cards -->
        <div class="d-md-none mt-3" id="mobileCardsContainer"></div>

        <!-- Mobile FAB -->
        <div class="position-fixed bottom-0 start-50 translate-middle-x mb-5 pb-4 z-3" id="mobileFloatingAction"
            style="display: none; width: max-content;">
            <button class="btn btn-danger rounded-pill shadow-lg secured-item px-4" data-permission="p_rate_delete"
                id="mobileBulkDeleteBtn">
                <i class="fas fa-trash me-2"></i> Delete Selected (<span id="mobileSelectedCount">0</span>)
            </button>
        </div>
    </div>

    <!-- Modal -->
    <div class="modal fade" id="propertyRateModal" tabindex="-1" data-bs-backdrop="static">
        <div class="modal-dialog">
            <div class="modal-content">
                <form id="propertyRateForm">
                    <div class="modal-header">
                        <h5 class="modal-title" id="modalTitle">Add Property Rate</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" id="edit_id" name="id">

                        <div id="scopeContainer">
                            <div class="mb-3 secured-item" data-permission="public" id="companyWrapper"
                                style="display:none;">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <label class="form-label mb-0">Select Company</label>
                                    <div><button type="button" class="btn btn-sm btn-outline-primary py-0"
                                            onclick="selectAll('#company_id')">Select All</button> <button type="button"
                                            class="btn btn-sm btn-outline-danger py-0"
                                            onclick="clearAll('#company_id')">Clear All</button></div>
                                </div>
                                <select class="form-control select2-modal" id="company_id" name="company_id[]"
                                    multiple="multiple" style="width:100%;"></select>
                            </div>
                            <div class="mb-3 secured-item" data-permission="public" id="branchWrapper"
                                style="display:none;">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <label class="form-label mb-0">Select Branch</label>
                                    <div><button type="button" class="btn btn-sm btn-outline-primary py-0"
                                            onclick="selectAll('#branch_id')">Select All</button> <button type="button"
                                            class="btn btn-sm btn-outline-danger py-0"
                                            onclick="clearAll('#branch_id')">Clear All</button></div>
                                </div>
                                <select class="form-control select2-modal" id="branch_id" name="branch_id[]"
                                    multiple="multiple" style="width:100%;"></select>
                            </div>
                        </div>

                        <div class="mb-3 secured-item" data-permission="public" id="projectWrapper"
                            style="display:none;">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <label class="form-label mb-0">Select Project</label>
                                <div><button type="button" class="btn btn-sm btn-outline-primary py-0"
                                        onclick="selectAll('#project_id')">Select All</button> <button type="button"
                                        class="btn btn-sm btn-outline-danger py-0" onclick="clearAll('#project_id')">Clear
                                        All</button></div>
                            </div>
                            <select class="form-control select2-modal" id="project_id" name="project_id[]"
                                multiple="multiple" style="width:100%;"></select>
                        </div>

                        <div class="mb-2">
                            <label class="form-label mb-0">Select Phase</label>
                            <select class="form-control select2-modal" id="phase_id" name="phase_id[]"
                                multiple="multiple" style="width:100%;"></select>
                        </div>

                        <div class="mb-2">
                            <label class="form-label mb-0">Select Property Type</label>
                            <select class="form-control select2-modal" id="property_type_id" name="property_type_id[]"
                                multiple="multiple" style="width:100%;"></select>
                        </div>

                        <div class="mb-2">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <label class="form-label mb-0">Select Category <span class="text-danger">*</span></label>
                                <div><button type="button" class="btn btn-sm btn-outline-primary py-0"
                                        onclick="selectAll('#property_category_id')">Select All</button> <button
                                        type="button" class="btn btn-sm btn-outline-danger py-0"
                                        onclick="clearAll('#property_category_id')">Clear All</button></div>
                            </div>
                            <select class="form-control select2-modal" id="property_category_id"
                                name="property_category_id[]" multiple="multiple" required style="width:100%;"></select>
                        </div>

                        <div class="mb-2" id="subTypeWrapperRate" style="display:none;">
                            <label class="form-label mb-0 text-success">Select Villa Subtype (Optional)</label>
                            <select class="form-control select2-modal" id="property_sub_type_id"
                                name="property_sub_type_id" style="width:100%;"></select>
                        </div>

                        <div class="mb-3 border-top pt-3 mt-3">
                            <label class="form-label">Rate Amount (₹ Per SqFt) <span class="text-danger">*</span></label>
                            <input type="number" step="0.01"
                                class="form-control border-primary fw-bold text-primary fs-5" id="rate_amount"
                                name="rate_amount" required>
                        </div>

                        <div class="row">
                            <div class="col-6 mb-3">
                                <label class="form-label">Start Date <span class="text-danger">*</span></label>
                                <input type="date" class="form-control" id="start_date" name="start_date" required>
                            </div>
                            <div class="col-6 mb-3">
                                <label class="form-label">End Date</label>
                                <input type="date" class="form-control" id="end_date" name="end_date">
                            </div>
                        </div>

                        <div class="mb-3 mt-2" id="statusWrapper" style="display: none;">
                            <label class="form-label">Status <span class="text-danger">*</span></label>
                            <select class="form-select" id="status" name="status">
                                <option value="active">Active</option>
                                <option value="inactive">Inactive</option>
                                <option value="pending">Pending</option>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer"><button type="button" class="btn btn-secondary"
                            data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-primary"
                            id="saveBtn">Save Rate</button></div>
                </form>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    <script>
        let table, globalContext = {},
            allPhasesData = [];

        $(document).ready(function() {
            fetchContextAndSetup();

            $('.select2-modal').select2({
                dropdownParent: $('#propertyRateModal .modal-content'),
                placeholder: "Search and Select...",
                allowClear: true,
                width: '100%'
            });

            table = $('#propertyRatesTable').DataTable({
                language: {
                    infoFiltered: ""
                },
                processing: true,
                serverSide: true,
                ajax: {
                    url: '/api/v1/property-rates',
                    type: 'GET'
                },
                columns: [{
                        data: 'id',
                        orderable: false,
                        searchable: false,
                        render: data => `<input type="checkbox" class="row-checkbox" value="${data}">`
                    },
                    {
                        data: 'rate_amount',
                        render: data => `<span class="fw-bold text-success fs-6">₹${data} / SqFt</span>`
                    },
                    {
                        data: 'start_date',
                        render: function(data, type, row) {
                            let start = data ? data : 'Not Set';
                            let end = row.end_date ? row.end_date : 'Ongoing';
                            return `<span class="text-primary">${start}</span> to <span class="text-danger">${end}</span>`;
                        }
                    },
                    {
                        data: 'project',
                        render: function(data, type, row) {
                            let projectName = data ? data.project_name : 'N/A';
                            let companyName = row.company ? row.company.company_name : 'N/A';
                            return `<span class="fw-bold text-info">${projectName}</span><br>
                                <small class="text-muted"><i class="fas fa-building me-1"></i> ${companyName}</small>`;
                        }
                    },
                    {
                        data: 'category',
                        render: function(data, type, row) {
                            let typeName = row.property_type ? row.property_type.type_name : 'N/A';
                            let catName = data ? data.category_name : 'N/A';
                            let subName = row.sub_type ? ' <span class="text-danger fw-bold">[' +
                                row.sub_type.sub_type_name + ']</span>' : '';
                            return `<span class="fw-bold">${typeName} <i class="fas fa-arrow-right text-muted mx-1"></i> ${catName}${subName}</span>`;
                        }
                    },
                    {
                        data: 'status',
                        render: data =>
                            `<span class="badge ${data === 'active' ? 'bg-success' : (data === 'pending' ? 'bg-warning' : 'bg-danger')}">${data.toUpperCase()}</span>`
                    },
                    {
                        data: null,
                        orderable: false,
                        render: function(data, type, row) {
                            let buttons = '',
                                isGod = window.userGodMode || false,
                                perms = window.userPerms || [];
                            let rowDataStr = encodeURIComponent(JSON.stringify(row));

                            if (row.status === 'pending') {
                                if (isGod || perms.includes('p_rate_approve')) buttons +=
                                    `<button type="button" class="btn btn-sm btn-success me-1" onclick="actionApprove(${row.id})"><i class="fas fa-check"></i></button>`;
                                if (isGod || perms.includes('p_rate_reject')) buttons +=
                                    `<button type="button" class="btn btn-sm btn-danger me-1" onclick="actionReject(${row.id})"><i class="fas fa-times"></i></button>`;
                            }
                            if (isGod || perms.includes('p_rate_edit')) buttons +=
                                `<button type="button" class="btn btn-sm btn-info me-1 text-white" onclick="editRow(this)" data-row="${rowDataStr}"><i class="fas fa-edit"></i></button>`;
                            return buttons;
                        }
                    }
                ],
                drawCallback: function(settings) {
                    if (typeof window.applyPermissions === 'function') window.applyPermissions();

                    let records = this.api().rows({
                        page: 'current'
                    }).data();
                    let mobileHtml = records.length === 0 ?
                        `<div class="alert alert-secondary text-center">No Records found.</div>` : '';
                    records.each(function(row) {
                        let typeName = row.property_type ? row.property_type.type_name : 'N/A';
                        let catName = row.category ? row.category.category_name : 'N/A';
                        let subName = row.sub_type ? ' [' + row.sub_type.sub_type_name + ']' :
                            '';
                        let projName = row.project ? row.project.project_name : 'N/A';

                        let rowDataStr = encodeURIComponent(JSON.stringify(row));
                        let isGod = window.userGodMode || false,
                            perms = window.userPerms || [];
                        let buttons = '';

                        if (row.status === 'pending') {
                            if (isGod || perms.includes('p_rate_approve')) buttons +=
                                `<button type="button" class="btn btn-sm btn-success me-1" onclick="actionApprove(${row.id})"><i class="fas fa-check"></i></button>`;
                            if (isGod || perms.includes('p_rate_reject')) buttons +=
                                `<button type="button" class="btn btn-sm btn-danger me-1" onclick="actionReject(${row.id})"><i class="fas fa-times"></i></button>`;
                        }
                        if (isGod || perms.includes('p_rate_edit')) buttons +=
                            `<button type="button" class="btn btn-sm btn-info me-1 text-white" onclick="editRow(this)" data-row="${rowDataStr}"><i class="fas fa-edit"></i></button>`;

                        mobileHtml +=
                            `<div class="card shadow-sm border-0 mb-3"><div class="card-body"><div class="d-flex justify-content-between align-items-start mb-2"><div class="d-flex align-items-center gap-2"><input type="checkbox" class="mobile-row-checkbox form-check-input mt-0" value="${row.id}" style="width: 1.2rem; height: 1.2rem;"><h6 class="mb-0 fw-bold text-success fs-5">₹${row.rate_amount} <small class="text-muted fs-6">/ SqFt</small></h6></div><span class="badge ${row.status === 'active' ? 'bg-success' : (row.status === 'pending' ? 'bg-warning' : 'bg-danger')}">${row.status.toUpperCase()}</span></div><div class="text-muted small mb-3">
    <span class="fw-bold text-dark"><i class="fas fa-box me-1 text-primary"></i> ${typeName} -> ${catName}${subName}</span><br>
    <span class="fw-bold text-info"><i class="fas fa-building me-1"></i> ${projName}</span><br>
    <i class="fas fa-building me-1 text-secondary"></i> ${row.company ? row.company.company_name : 'N/A'}<br><div class="d-flex justify-content-end border-top pt-2">${buttons}</div></div></div>`;
                    });
                    $('#mobileCardsContainer').html(mobileHtml);
                    if (typeof window.applyPermissions === 'function') window.applyPermissions();
                }
            });

            // Cascading dropdowns
            $('#company_id').on('change', function() {
                let ids = $(this).val()|| [];
                $('#branch_id, #project_id, #phase_id, #property_type_id, #property_category_id').empty()
                    .trigger('change');
                if (ids.length) loadBranches(ids);
            });

            $('#branch_id').on('change', function() {
                let cIds = $('#company_id').val() || (globalContext.company_id ? [globalContext.company_id
                    .toString()
                ] : []);
                let bIds = $(this).val() || (globalContext.branch_id ? [globalContext.branch_id
                .toString()] : []);
                $('#project_id, #phase_id, #property_type_id, #property_category_id').empty().trigger(
                    'change');
                if (bIds.length > 0 || cIds.length > 0) loadProjects(bIds, cIds);
            });

            $('#project_id').on('change', function() {
                let pIds = $(this).val() || [];
                let cIds = $('#company_id').val() || (globalContext.company_id ? [globalContext.company_id
                    .toString()
                ] : []);
                let bIds = $('#branch_id').val() || (globalContext.branch_id ? [globalContext.branch_id
                    .toString()
                ] : []);
                $('#phase_id, #property_type_id, #property_category_id').empty().trigger('change');
                filterAndLoadPhases(cIds, bIds, pIds);
            });

            $('#phase_id').on('change', function() {
                let pIds = $(this).val()|| [];
                $('#property_type_id, #property_category_id').empty().trigger('change');
                if (pIds.length) loadTypes(pIds);
            });
            $('#property_type_id').on('change', function() {
                let tIds = $(this).val()|| [];
              
                $('#property_category_id').empty().trigger('change');
                if (tIds.length) loadCategories(tIds);
            });

            $('#property_category_id').on('change', function() {
                let catIds = $(this).val() || [];
                let text = $(this).find("option:selected").text().toLowerCase();
                if (text.includes('villa') || text.includes('simplex') || text.includes('duplex') || text
                    .includes('house')) {
                    $('#subTypeWrapperRate').slideDown();
                    if (catIds.length === 1) {
                        $.get(`/api/v1/bookings/sub-types/${catIds[0]}`, function(res) {
                            let o = '<option value="">All Variants / None</option>';
                            if (res.success && res.data) res.data.forEach(s => o +=
                                `<option value="${s.id}">${s.sub_type_name}</option>`);
                            $('#property_sub_type_id').html(o);
                        });
                    }
                } else {
                    $('#subTypeWrapperRate').slideUp();
                    $('#property_sub_type_id').val('');
                }
            });

            $('#selectAll').on('change', function() {
                $('.row-checkbox').prop('checked', $(this).prop('checked'));
                toggleBulkDeleteBtn();
            });
            $('#propertyRatesTable').on('change', '.row-checkbox', toggleBulkDeleteBtn);
            $(document).on('change', '.mobile-row-checkbox', function() {
                let c = $('.mobile-row-checkbox:checked').length;
                if (c > 0) {
                    $('#mobileSelectedCount').text(c);
                    $('#mobileFloatingAction').fadeIn();
                } else $('#mobileFloatingAction').fadeOut();
            });

            $('#bulkDeleteBtn, #mobileBulkDeleteBtn').on('click', function() {
                let ids = [];
                if ($(window).width() >= 768) $('.row-checkbox:checked').each(function() {
                    ids.push($(this).val());
                });
                else $('.mobile-row-checkbox:checked').each(function() {
                    ids.push($(this).val());
                });
                if (ids.length === 0) return;

                Swal.fire({
                    title: 'Are you sure?',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#E53E3E',
                    confirmButtonText: 'Yes, delete!'
                }).then((result) => {
                    if (result.isConfirmed) $.post('/api/v1/property-rates/bulk-delete', {
                        ids: ids
                    }, function(res) {
                        Swal.fire('Deleted!', res.message, 'success');
                        table.ajax.reload(null, false);
                        toggleBulkDeleteBtn();
                        $('#mobileFloatingAction').fadeOut();
                    });
                });
            });

            $('#propertyRateForm').on('submit', function(e) {
                e.preventDefault();
                let id = $('#edit_id').val(),
                    url = id ? `/api/v1/property-rates/${id}` : '/api/v1/property-rates',
                    method = id ? 'PUT' : 'POST';
                $.ajax({
                    url: url,
                    type: method,
                    data: $(this).serialize(),
                    success: function(res) {
                        $('#propertyRateModal').modal('hide');
                        Swal.fire('Success', res.message, 'success');
                        table.ajax.reload(null, false);
                    },
                    error: function(err) {
                        Swal.fire('Error', err.responseJSON.message || 'Something went wrong!',
                            'error');
                    }
                });
            });

            $('#exportBtn').on('click', function() {
                let p = window.location.pathname.split('/')[1];
                let t = localStorage.getItem('token') || localStorage.getItem('admin_token') || localStorage
                    .getItem('emp_token') || '';
                window.location.href = `/${p}/property-rates/export?token=${t}`;
            });
            $('#printBtn').on('click', function() {
                let p = window.location.pathname.split('/')[1];
                let t = localStorage.getItem('token') || localStorage.getItem('admin_token') || localStorage
                    .getItem('emp_token') || '';
                window.open(`/${p}/property-rates/print?token=${t}`, '_blank');
            });
        });

        window.selectAll = function(selector) {
            $(selector + ' > option').prop("selected", "selected");
            $(selector).trigger("change");
        };
        window.clearAll = function(selector) {
            $(selector).val(null).trigger("change");
        };

        function toggleBulkDeleteBtn() {
            $('#bulkDeleteBtn').toggle($('.row-checkbox:checked').length > 0);
        }

        function fetchContextAndSetup() {
            $.get('/api/v1/context', function(res) {
                globalContext = res;
                if (res.is_god) {
                    $('#companyWrapper, #branchWrapper, #projectWrapper').show();
                    loadCompanies();
                } else if (res.is_director) {
                    $('#branchWrapper, #projectWrapper').show();
                    loadBranches([res.company_id]);
                } else {
                    $('#projectWrapper').show();
                    cacheAllPhases(res.company_id, res.branch_id);
                }
            });
        }

        function loadCompanies() {
            $.get('/api/v1/get-active-companies', function(res) {
                let o = '';
                if (res.data) res.data.forEach(c => {
                    o += `<option value="${c.id}">${c.company_name}</option>`;
                });
                $('#company_id').html(o).trigger('change');
            });
        }

        function loadBranches(cIds) {
            let o = '';
            $('#company_id option:selected').each(function() {
                let v = $(this).val();
                if (v) o += `<option value="HO_${v}">Head Office (${$(this).text()})</option>`;
            });
            if (!cIds || !cIds.length) {
                $('#branch_id').html(o).trigger('change');
                cacheAllPhases([]);
                return;
            }

            Promise.all(cIds.map(id => new Promise(res => $.get(`/api/v1/phases/get-branches/${id}`, r => res(r.data || []))
                .fail(() => res([]))))).then(results => {
                results.forEach(arr => arr.forEach(b => o += `<option value="${b.id}">${b.branch_name}</option>`));
                $('#branch_id').html(o).trigger('change');
                cacheAllPhases(cIds);
            });
        }

        function cacheAllPhases(cIds) {
            $.get('/api/v1/phases', function(res) {
                if (res.success && res.data) {
                    allPhasesData = res.data;
                    filterAndLoadPhases(cIds, $('#branch_id').val() || []);
                }
            });
        }

        function loadProjects(branchIdsArray, compIdsArray) {
            let options = '';
            let requests = branchIdsArray.map(id => {
                let apiParam = '';
                let specificCompanyId = '';

                if (id.startsWith('HO_')) {
                    apiParam = 'null';
                    specificCompanyId = id.split('_')[1];
                } else {
                    apiParam = id;
                    specificCompanyId = compIdsArray.length === 1 ? compIdsArray[0] : '';
                }

                return new Promise((resolve) => {
                    $.ajax({
                        url: `/api/v1/projects/get-by-branch/${apiParam}`,
                        type: 'GET',
                        data: specificCompanyId ? {
                            company_id: specificCompanyId
                        } : {},
                        success: function(res) {
                            resolve(res.data || []);
                        },
                        error: function() {
                            resolve([]);
                        }
                    });
                });
            });

            Promise.all(requests).then(function(results) {
                results.forEach(projArray => {
                    projArray.forEach(p => {
                        if (options.indexOf(`value="${p.id}"`) === -1) {
                            options += `<option value="${p.id}">${p.project_name}</option>`;
                        }
                    });
                });
                $('#project_id').html(options).trigger('change');
                cacheAllPhases(compIdsArray);
            });
        }

        function filterAndLoadPhases(companyIdsArray, branchIdsArray, projectIdsArray) {
            let options = '';
            allPhasesData.forEach(p => {
                let c = p.company_id ? p.company_id.toString() : '';
                let b = p.branch_id ? p.branch_id.toString() : '';
                let proj = p.project_id ? p.project_id.toString() : '';

                let isCompanyMatch = companyIdsArray.length === 0 || companyIdsArray.includes(c);
                let isBranchMatch = branchIdsArray.length === 0 || (b === "" && branchIdsArray.includes("HO_" +
                    c)) || branchIdsArray.includes(b);
                let isProjectMatch = projectIdsArray.length === 0 || projectIdsArray.includes(proj);

                if (isCompanyMatch && isBranchMatch && isProjectMatch) {
                    options +=
                        `<option value="${p.id}">${p.phase_name} (${p.branch ? p.branch.branch_name : 'HO'})</option>`;
                }
            });
            $('#phase_id').html(options).trigger('change');
        }

        function loadTypes(pIds) {
            let o = '';
            Promise.all(pIds.map(id => new Promise(res => $.get(`/api/v1/property-dependencies/types/${id}`, r => res(r
                .data || [])).fail(() => res([]))))).then(results => {
                results.forEach(arr => arr.forEach(t => o += `<option value="${t.id}">${t.type_name}</option>`));
                $('#property_type_id').html(o).trigger('change');
            });
        }

        function loadCategories(tIds) {
            let o = '';
            Promise.all(tIds.map(id => new Promise(res => $.get(`/api/v1/property-dependencies/categories/${id}`, r => res(r
                .data || [])).fail(() => res([]))))).then(results => {
                results.forEach(arr => arr.forEach(c => o +=
                `<option value="${c.id}">${c.category_name}</option>`));
                $('#property_category_id').html(o).trigger('change');
            });
        }

        window.openModal = function(type) {
            $('#propertyRateForm')[0].reset();
            $('#edit_id').val('');
            $('#company_id, #branch_id, #project_id, #phase_id, #property_type_id, #property_category_id').val(null)
                .trigger('change');
            $('#property_sub_type_id').val(null).trigger('change');

            $('#statusWrapper').hide();
            $('#status').removeAttr('required');

            $('#modalTitle').text(type === 'direct' ? 'Add Property Rate' : 'Request Property Rate');
            $('#saveBtn').text(type === 'direct' ? 'Save Rate' : 'Submit Request');
            $('#propertyRateModal').modal('show');
        };

        window.editRow = function(btn) {
            let row = JSON.parse(decodeURIComponent($(btn).data('row')));
            $('#propertyRateForm')[0].reset();
            $('#edit_id').val(row.id);
            $('#rate_amount').val(row.rate_amount);
            $('#start_date').val(row.start_date);
            $('#end_date').val(row.end_date);

            $('#status').val(row.status);
            $('#statusWrapper').show();

            let cId = row.company_id,
                cName = row.company ? row.company.company_name : 'Selected Company';
            let bId = row.branch_id;
            let bName = row.branch ? row.branch.branch_name : `Head Office (${cName})`;
            let bVal = bId ? bId : `HO_${cId}`;

            let projId = row.project_id;
            let projName = row.project ? row.project.project_name : 'Selected Project';
            let pId = (row.property_type && row.property_type.phase) ? row.property_type.phase_id : '';
            let pName = (row.property_type && row.property_type.phase) ? row.property_type.phase.phase_name :
                'Selected Phase';

            let tId = row.property_type_id;
            let tName = row.property_type ? row.property_type.type_name : 'Selected Type';

            let catId = row.property_category_id;
            let catName = row.category ? row.category.category_name : 'Selected Category';
            let subTypeId = row.property_sub_type_id;

            if (!$('#company_id option[value="' + cId + '"]').length) $('#company_id').append(new Option(cName, cId,
                true, true));
            $('#company_id').val([cId]).trigger('change');
            setTimeout(() => {
                if (!$('#branch_id option[value="' + bVal + '"]').length) $('#branch_id').append(new Option(
                    bName, bVal, true, true));
                $('#branch_id').val([bVal]).trigger('change');
                setTimeout(() => {
                    if (!$('#project_id option[value="' + projId + '"]').length) $('#project_id')
                        .append(new Option(projName, projId, true, true));
                    $('#project_id').val([projId]).trigger('change');
                    setTimeout(() => {
                        if (!$('#phase_id option[value="' + pId + '"]').length) $('#phase_id')
                            .append(new Option(pName, pId, true, true));
                        $('#phase_id').val([pId]).trigger('change');
                        setTimeout(() => {
                            if (!$('#property_type_id option[value="' + tId + '"]')
                                .length) $('#property_type_id').append(new Option(tName,
                                tId, true, true));
                            $('#property_type_id').val([tId]).trigger('change');
                            setTimeout(() => {
                                if (!$('#property_category_id option[value="' +
                                        catId + '"]').length) $(
                                    '#property_category_id').append(
                                    new Option(catName, catId, true, true));
                                $('#property_category_id').val([catId]).trigger(
                                    'change');
                                setTimeout(() => {
                                    if (subTypeId) {
                                        $('#property_sub_type_id').val(
                                            subTypeId).trigger(
                                            'change');
                                    }
                                }, 350);
                            }, 350);
                        }, 350);
                    }, 350);
                }, 350);
            }, 350);
            $('#modalTitle').text('Edit Property Rate');
            $('#saveBtn').text('Update Rate');
            $('#propertyRateModal').modal('show');
        };

        window.actionApprove = function(id) {
            $.post(`/api/v1/property-rates/${id}/approve`, res => {
                table.ajax.reload(null, false);
                Swal.fire('Approved!', res.message, 'success');
            });
        };
        window.actionReject = function(id) {
            $.post(`/api/v1/property-rates/${id}/reject`, res => {
                table.ajax.reload(null, false);
                Swal.fire('Rejected!', res.message, 'success');
            });
        };
    </script>
@endpush
