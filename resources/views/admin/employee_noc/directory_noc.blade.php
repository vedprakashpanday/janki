@extends('layout.app')

@section('content')
<!-- Datatable & Buttons CSS -->
<link rel="stylesheet" href="https://cdn.datatables.net/1.11.5/css/dataTables.bootstrap5.min.css">
<link rel="stylesheet" href="https://cdn.datatables.net/buttons/2.2.2/css/buttons.bootstrap5.min.css">

<style>
    /* Floating Bulk Action Bar */
    #bulkActionBar {
        position: fixed;
        bottom: 25px;
        left: 50%;
        transform: translateX(-50%);
        background: #212529;
        color: #fff;
        padding: 12px 24px;
        border-radius: 50px;
        box-shadow: 0 8px 25px rgba(0,0,0,0.3);
        z-index: 1050;
        display: none;
        align-items: center;
        gap: 15px;
        animation: slideUp 0.25s ease-out;
    }
    @keyframes slideUp {
        from { transform: translate(-50%, 30px); opacity: 0; }
        to { transform: translate(-50%, 0); opacity: 1; }
    }

    /* Mobile Card View CSS for Datatable */
    @media (max-width: 768px) {
        #nocTable thead { display: none; }
        #nocTable tbody tr {
            display: block;
            margin-bottom: 15px;
            border: 1px solid #ddd;
            border-radius: 8px;
            padding: 10px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        #nocTable tbody td {
            display: flex;
            justify-content: space-between;
            align-items: center;
            border: none;
            padding: 8px 0;
            border-bottom: 1px solid #f1f1f1;
        }
        #nocTable tbody td:last-child { border-bottom: none; }
        #nocTable tbody td::before {
            content: attr(data-label);
            font-weight: bold;
            margin-right: 10px;
            color: #333;
        }
        .action-buttons { display: flex; gap: 5px; flex-wrap: wrap; justify-content: flex-end; }
    }
</style>

<div class="container-fluid py-4">
    <!-- Header -->
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
        <h4 class="mb-0" id="pageHeading">Employee NOC Management</h4>
        <div class="d-flex gap-2">
            <!-- Excel Export Button (Permission Controlled) -->
            <button id="btnExportExcel" class="btn btn-success d-none" onclick="exportToExcel()">
                <i class="fas fa-file-excel"></i> Export Excel
            </button>
            <!-- Create Button (Permission Controlled) -->
            <button id="btnCreateNoc" class="btn btn-primary d-none" onclick="openModal()">
                + Create NOC
            </button>
        </div>
    </div>

    <!-- Datatable Card -->
    <div class="card shadow-sm">
        <div class="card-body table-responsive">
            <table class="table table-hover w-100" id="nocTable">
                <thead class="table-light">
                    <tr>
                        <th style="width: 35px;">
                            <input type="checkbox" class="form-check-input" id="selectAllHeader" disabled>
                        </th>
                        <th>Ref No</th>
                        <th>Employee</th>
                        <th>Company/Branch</th>
                        <th>Status</th>
                        <th>Creation Date</th>
                        <th>Separation Date</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </div>
</div>

<!-- Floating Bulk Action Bar -->
<div id="bulkActionBar">
    <span class="fw-bold"><span id="selectedCount">0</span> Selected</span>
    <button type="button" class="btn btn-sm btn-outline-light" onclick="toggleSelectAll()">Select All</button>
    <button type="button" class="btn btn-sm btn-danger" onclick="bulkDeleteSelected()">
        <i class="fas fa-trash"></i> Delete Selected
    </button>
</div>

<!-- Create / Edit Modal -->
<div class="modal fade" id="nocModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form id="nocForm">
                @csrf
                <input type="hidden" id="noc_id" name="noc_id">
                
                <div class="modal-header">
                    <h5 class="modal-title" id="modalTitle">Create NOC</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                
                <div class="modal-body">
                    <div class="row g-3">
                        <!-- Cascading Dropdowns -->
                        <div class="col-md-6">
                            <label class="form-label">Company <span class="text-danger">*</span></label>
                            <select name="company_id" id="company_id" class="form-select" required>
                                <option value="">Select Company</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Branch</label>
                            <select name="branch_id" id="branch_id" class="form-select">
                                <option value="">Select Branch</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Department <span class="text-danger">*</span></label>
                            <select name="department_id" id="department_id" class="form-select" required>
                                <option value="">Select Department</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Designation <span class="text-danger">*</span></label>
                            <select name="designation_id" id="designation_id" class="form-select" required>
                                <option value="">Select Designation</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Employee <span class="text-danger">*</span></label>
                            <select name="employee_id" id="employee_id" class="form-select" required>
                                <option value="">Select Employee</option>
                            </select>
                        </div>

                        <!-- Dates -->
                        <div class="col-md-6">
                            <label class="form-label">Creation Date <span class="text-danger">*</span></label>
                            <input type="date" name="creation_date" id="creation_date" class="form-control" required value="{{ date('Y-m-d') }}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Job Separation Date <span class="text-danger">*</span></label>
                            <input type="date" name="job_separation_date" id="job_separation_date" class="form-control" required>
                        </div>

                        <!-- Dynamic Reasons -->
                        <div class="col-12 mt-4">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <label class="form-label fw-bold mb-0">Reasons <span class="text-danger">*</span></label>
                                <button type="button" class="btn btn-sm btn-success" onclick="addReason()">+ Add Reason</button>
                            </div>
                            <div id="reasonsContainer">
                                <div class="input-group mb-2 reason-row">
                                    <textarea name="reasons[]" class="form-control" rows="2" placeholder="Enter reason..." required></textarea>
                                    <button type="button" class="btn btn-danger" onclick="removeReason(this)">X</button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-primary" id="saveBtn">Save NOC</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.datatables.net/1.11.5/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.11.5/js/dataTables.bootstrap5.min.js"></script>
<!-- DataTables Excel Export Scripts -->
<script src="https://cdn.datatables.net/buttons/2.2.2/js/dataTables.buttons.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.1.3/jszip.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.2.2/js/buttons.html5.min.js"></script>

<script>
    // ==========================================
    // CONFIGURATION (Yahan Prefix aur Scope Change Karein)
    // ==========================================
    const PERM_PREFIX = 'emp_noc_dir_'; // Daily: 'emp_noc_' | Directory: 'emp_noc_dir_'
    const TIME_SCOPE = 'all_time';   // Daily: 'today'    | Directory: 'all_time'

    let table;
    let userPermissions = [];
    let isGodAdmin = false;

    // Token Helper
    function getAuthToken() {
        return localStorage.getItem('admin_token') || localStorage.getItem('emp_token') || '';
    }

    function getAuthHeaders() {
        let token = getAuthToken();
        return token ? { 'Authorization': 'Bearer ' + token } : {};
    }

    // Permission Helper
    function canDo(action) {
        if (isGodAdmin) return true;
        return userPermissions.includes(PERM_PREFIX + action);
    }

    function applyUIPermissions() {
        if (canDo('add_direct') || canDo('add_request')) {
            $('#btnCreateNoc').removeClass('d-none');
            if (!canDo('add_direct') && canDo('add_request')) {
                $('#btnCreateNoc').text('+ Request NOC');
            }
        }
        if (canDo('export')) {
            $('#btnExportExcel').removeClass('d-none');
        }
        if (canDo('delete')) {
            $('#selectAllHeader').prop('disabled', false);
        }
    }

    // ==========================================
    // BULK CHECKBOX & FLOATING BAR LOGIC
    // ==========================================
    function updateFloatingBar() {
        let checkedCount = $('.row-checkbox:checked').length;
        $('#selectedCount').text(checkedCount);
        
        if (checkedCount > 0 && canDo('delete')) {
            $('#bulkActionBar').css('display', 'flex');
        } else {
            $('#bulkActionBar').hide();
        }
    }

    $(document).on('change', '.row-checkbox', function() {
        updateFloatingBar();
        let total = $('.row-checkbox').length;
        let checked = $('.row-checkbox:checked').length;
        $('#selectAllHeader').prop('checked', total > 0 && total === checked);
    });

    $('#selectAllHeader').on('change', function() {
        $('.row-checkbox').prop('checked', $(this).is(':checked'));
        updateFloatingBar();
    });

    function toggleSelectAll() {
        let total = $('.row-checkbox').length;
        let checked = $('.row-checkbox:checked').length;
        let shouldCheck = checked < total;
        $('.row-checkbox').prop('checked', shouldCheck);
        $('#selectAllHeader').prop('checked', shouldCheck);
        updateFloatingBar();
    }

    function bulkDeleteSelected() {
        let ids = [];
        $('.row-checkbox:checked').each(function() {
            ids.push($(this).val());
        });

        if (ids.length === 0) return;

        if (confirm(`Are you sure you want to delete ${ids.length} selected NOC(s)?`)) {
            $.ajax({
                url: '/api/v1/employee-nocs/bulk-delete',
                type: 'POST',
                headers: getAuthHeaders(),
                data: {
                    _token: "{{ csrf_token() }}",
                    ids: ids
                },
                success: function(res) {
                    $('#selectAllHeader').prop('checked', false);
                    $('#bulkActionBar').hide();
                    table.ajax.reload(null, false);
                    alert(res.message);
                },
                error: function(xhr) {
                    alert(xhr.responseJSON ? xhr.responseJSON.message : 'Error deleting records');
                }
            });
        }
    }

    function exportToExcel() {
        if (table) {
            table.button('.buttons-excel').trigger();
        }
    }

    // ==========================================
    // APPROVE / REJECT STATUS ACTION
    // ==========================================
    function changeNocStatus(id, newStatus) {
        let actionText = newStatus === 'active' ? 'Approve' : 'Reject';
        if (confirm(`Are you sure you want to ${actionText} this NOC?`)) {
            $.ajax({
                url: `/api/v1/employee-nocs/${id}/status`,
                type: 'POST',
                headers: getAuthHeaders(),
                data: {
                    _token: "{{ csrf_token() }}",
                    status: newStatus
                },
                success: function(res) {
                    table.ajax.reload(null, false);
                    alert(res.message);
                },
                error: function(xhr) {
                    alert(xhr.responseJSON ? xhr.responseJSON.message : 'Action failed');
                }
            });
        }
    }

    // ==========================================
    // MODAL & CRUD FUNCTIONS
    // ==========================================
    function openModal(id = null) {
        $('#nocForm')[0].reset();
        $('#noc_id').val('');
        $('#reasonsContainer').html(`
            <div class="input-group mb-2 reason-row">
                <textarea name="reasons[]" class="form-control" rows="2" placeholder="Enter reason..." required></textarea>
                <button type="button" class="btn btn-danger" onclick="removeReason(this)">X</button>
            </div>
        `);
        $('#modalTitle').text(canDo('add_direct') ? 'Create NOC' : 'Request NOC');

        if (id) {
            $('#modalTitle').text('Edit NOC');
            $.ajax({
                url: `/api/v1/employee-nocs/${id}`,
                type: 'GET',
                headers: getAuthHeaders(),
                success: function(res) {
                    let data = res.data;
                    $('#noc_id').val(data.id);
                    $('#creation_date').val(data.creation_date ? data.creation_date.split('T')[0] : '');
                    $('#job_separation_date').val(data.job_separation_date ? data.job_separation_date.split('T')[0] : '');
                    
                    if(data.company) $('#company_id').html(`<option value="${data.company.id}" selected>${data.company.company_name}</option>`);
                    if(data.branch) {
                        $('#branch_id').html(`<option value="${data.branch.id}" selected>${data.branch.branch_name}</option>`);
                    } else if(data.company) {
                        $('#branch_id').html(`<option value="" data-is-ho="true" selected>Head Office (${data.company.company_name})</option>`);
                    }
                    if(data.department) $('#department_id').html(`<option value="${data.department.id}" selected>${data.department.department_name}</option>`);
                    if(data.designation) $('#designation_id').html(`<option value="${data.designation.id}" selected>${data.designation.designation_name}</option>`);
                    if(data.employee) $('#employee_id').html(`<option value="${data.employee.id}" selected>${data.employee.full_name} (${data.employee.member_id})</option>`);
                    
                    if (data.reasons && data.reasons.length > 0) {
                        $('#reasonsContainer').empty();
                        data.reasons.forEach(reason => {
                            $('#reasonsContainer').append(`
                                <div class="input-group mb-2 reason-row">
                                    <textarea name="reasons[]" class="form-control" rows="2" required>${reason}</textarea>
                                    <button type="button" class="btn btn-danger" onclick="removeReason(this)">X</button>
                                </div>
                            `);
                        });
                    }
                }
            });
        } else {
            $.ajax({
                url: '/api/v1/companies/search-dynamic',
                type: 'GET',
                headers: getAuthHeaders(),
                success: function(res) {
                    let options = '<option value="">Select Company</option>';
                    res.data.forEach(c => { options += `<option value="${c.id}">${c.company_name}</option>`; });
                    $('#company_id').html(options);
                }
            });
        }
        $('#nocModal').modal('show');
    }

    function addReason() {
        $('#reasonsContainer').append(`
            <div class="input-group mb-2 reason-row">
                <textarea name="reasons[]" class="form-control" rows="2" placeholder="Enter reason..." required></textarea>
                <button type="button" class="btn btn-danger" onclick="removeReason(this)">X</button>
            </div>
        `);
    }

    function removeReason(btn) {
        if($('.reason-row').length > 1) {
            $(btn).closest('.reason-row').remove();
        } else {
            alert('At least one reason is required.');
        }
    }

    function deleteNoc(id) {
        if (confirm('Are you sure you want to delete this NOC?')) {
            $.ajax({
                url: `/api/v1/employee-nocs/${id}`,
                type: 'DELETE',
                headers: getAuthHeaders(),
                data: { _token: "{{ csrf_token() }}" },
                success: function(res) {
                    table.ajax.reload(null, false);
                    alert(res.message);
                },
                error: function(xhr) {
                    alert(xhr.responseJSON ? xhr.responseJSON.message : 'Unauthorized');
                }
            });
        }
    }

    // ==========================================
    // DATATABLE INITIALIZATION
    // ==========================================
    function initDataTable() {
        let token = getAuthToken();

        table = $('#nocTable').DataTable({
            processing: true,
            serverSide: true,
            responsive: true,
            dom: 'Bfrtip',
            buttons: [
                {
                    extend: 'excelHtml5',
                    title: 'Employee_NOC_Report',
                    className: 'd-none',
                    exportOptions: {
                        columns: [1, 2, 3, 4, 5, 6]
                    }
                }
            ],
            ajax: {
                url: `/api/v1/employee-nocs?time_scope=${TIME_SCOPE}`,
                type: 'GET',
                headers: getAuthHeaders(),
                dataSrc: function(json) {
                    if (json.user_context) {
                        isGodAdmin = json.user_context.is_god;
                        userPermissions = json.user_context.permissions || [];
                        applyUIPermissions();
                    }
                    return json.data;
                }
            },
            drawCallback: function() {
                $('#selectAllHeader').prop('checked', false);
                updateFloatingBar();
            },
            createdRow: function(row, data, dataIndex) {
                $(row).find('td:eq(0)').attr('data-label', 'Select');
                $(row).find('td:eq(1)').attr('data-label', 'Ref No');
                $(row).find('td:eq(2)').attr('data-label', 'Employee');
                $(row).find('td:eq(3)').attr('data-label', 'Company/Branch');
                $(row).find('td:eq(4)').attr('data-label', 'Status');
                $(row).find('td:eq(5)').attr('data-label', 'Creation Date');
                $(row).find('td:eq(6)').attr('data-label', 'Separation Date');
                $(row).find('td:eq(7)').attr('data-label', 'Actions');
            },
            columns: [
                { 
                    data: 'id', orderable: false, searchable: false,
                    render: function(data) {
                        let disabled = canDo('delete') ? '' : 'disabled';
                        return `<input type="checkbox" class="form-check-input row-checkbox" value="${data}" ${disabled}>`;
                    }
                },
                { data: 'reference_no', render: function(data) { return data ? `<strong>${data}</strong>` : 'N/A'; } },
                { data: 'employee', render: function(data) { 
                    return data ? `${data.full_name} <br><small class="text-muted">${data.member_id}</small>` : 'N/A'; 
                }},
                { data: 'company', render: function(data, type, row) { 
                    let comp = data ? data.company_name : 'N/A';
                    let branch = row.branch ? row.branch.branch_name : 'Head Office';
                    return `${comp} <br><small class="text-muted">${branch}</small>`; 
                }},
                { data: 'status', render: function(data) {
                    let badge = 'bg-secondary';
                    if (data === 'active') badge = 'bg-success';
                    else if (data === 'pending') badge = 'bg-warning text-dark';
                    else if (data === 'inactive') badge = 'bg-danger';
                    return `<span class="badge ${badge} text-uppercase">${data || 'active'}</span>`;
                }},
                { data: 'creation_date', render: function(data) { return data ? data.split('T')[0] : 'N/A'; } },
                { data: 'job_separation_date', render: function(data) { return data ? data.split('T')[0] : 'N/A'; } },
                { data: 'id', orderable: false, render: function(data, type, row) {
                    let btns = '<div class="action-buttons">';
                    
                    // Approve & Reject Buttons (Only when status is pending)
                    if (row.status === 'pending') {
                        if (canDo('appr')) {
                            btns += `<button class="btn btn-sm btn-success" onclick="changeNocStatus(${data}, 'active')">Approve</button>`;
                        }
                        if (canDo('rej')) {
                            btns += `<button class="btn btn-sm btn-warning text-dark" onclick="changeNocStatus(${data}, 'inactive')">Reject</button>`;
                        }
                    }

                    if (canDo('edit')) {
                        btns += `<button class="btn btn-sm btn-info text-white" onclick="openModal(${data})">Edit</button>`;
                    }
                    if (canDo('print')) {
                        btns += `<a href="/admin/employee-noc/print/${data}?token=${token}" target="_blank" class="btn btn-sm btn-secondary">Print</a>`;
                    }
                    if (canDo('delete')) {
                        btns += `<button class="btn btn-sm btn-danger" onclick="deleteNoc(${data})">Delete</button>`;
                    }
                    
                    btns += '</div>';
                    return btns;
                }}
            ]
        });
    }

    // ==========================================
    // DOCUMENT READY
    // ==========================================
    $(document).ready(function() {
        initDataTable();

        // 1. Company -> Branch (With Head Office Option)
        $('#company_id').change(function() {
            let val = $(this).val();
            let companyName = $(this).find('option:selected').text();
            $('#branch_id').html('<option value="">Select Branch</option>');
            $('#department_id').html('<option value="">Select Department</option>');
            $('#designation_id').html('<option value="">Select Designation</option>');
            $('#employee_id').html('<option value="">Select Employee</option>');
            
            if(val) {
                $.ajax({
                    url: '/api/v1/branches/search-dynamic',
                    type: 'GET',
                    headers: getAuthHeaders(),
                    data: { company_id: val },
                    success: function(res) {
                        let options = '<option value="" disabled selected>Select Branch</option>';
                        options += `<option value="" data-is-ho="true">Head Office (${companyName})</option>`;
                        res.data.forEach(b => { options += `<option value="${b.id}">${b.branch_name}</option>`; });
                        $('#branch_id').html(options);
                    }
                });
            }
        });

        // 2. Branch -> Department
        $('#branch_id').change(function() {
            let val = $(this).val();
            let isHO = $(this).find('option:selected').data('is-ho');
            $('#department_id').html('<option value="">Select Department</option>');
            $('#designation_id').html('<option value="">Select Designation</option>');
            $('#employee_id').html('<option value="">Select Employee</option>');
            
            if(val || isHO) {
                $.ajax({
                    url: '/api/v1/departments/search-dynamic',
                    type: 'GET',
                    headers: getAuthHeaders(),
                    data: { company_id: $('#company_id').val(), branch_id: val },
                    success: function(res) {
                        let options = '<option value="">Select Department</option>';
                        res.data.forEach(d => { options += `<option value="${d.id}">${d.department_name}</option>`; });
                        $('#department_id').html(options);
                    }
                });
            }
        });

        // 3. Department -> Designation
        $('#department_id').change(function() {
            let val = $(this).val();
            $('#designation_id').html('<option value="">Select Designation</option>');
            $('#employee_id').html('<option value="">Select Employee</option>');
            if(val) {
                $.ajax({
                    url: '/api/v1/designations/search-dynamic',
                    type: 'GET',
                    headers: getAuthHeaders(),
                    data: { department_id: val },
                    success: function(res) {
                        let options = '<option value="">Select Designation</option>';
                        res.data.forEach(d => { options += `<option value="${d.id}">${d.designation_name}</option>`; });
                        $('#designation_id').html(options);
                    }
                });
            }
        });

        // 4. Designation -> Employee
        $('#designation_id').change(function() {
            let val = $(this).val();
            let branchVal = $('#branch_id').val();
            $('#employee_id').html('<option value="">Select Employee</option>');
            
            if(val) {
                $.ajax({
                    url: '/api/v1/employee-nocs-get-employees',
                    type: 'GET',
                    headers: getAuthHeaders(),
                    data: { 
                        company_id: $('#company_id').val(),
                        branch_id: branchVal,
                        department_id: $('#department_id').val(),
                        designation_id: val
                    },
                    success: function(res) {
                        let options = '<option value="">Select Employee</option>';
                        if(res.data && res.data.length > 0) {
                            res.data.forEach(e => { options += `<option value="${e.id}">${e.full_name} (${e.member_id})</option>`; });
                        } else {
                            options += '<option value="" disabled>No employees found</option>';
                        }
                        $('#employee_id').html(options);
                    }
                });
            }
        });

        // Form Submit (Create / Update)
        $('#nocForm').on('submit', function(e) {
            e.preventDefault();
            let id = $('#noc_id').val();
            let url = id ? `/api/v1/employee-nocs/${id}` : '/api/v1/employee-nocs';
            let method = id ? 'PUT' : 'POST';

            $.ajax({
                url: url,
                type: method,
                headers: getAuthHeaders(),
                data: $(this).serialize(),
                success: function(response) {
                    $('#nocModal').modal('hide');
                    table.ajax.reload(null, false);
                    alert(response.message);
                },
                error: function(xhr) {
                    alert('Error: ' + (xhr.responseJSON ? xhr.responseJSON.message : 'Something went wrong'));
                }
            });
        });
    });
</script>
@endpush