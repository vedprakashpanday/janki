@extends('layout.app')
@section('content')
<div class="container-fluid">
    <div class="d-flex justify-content-between mb-3">
        <h4>Projects Master</h4>
        <div>
            <!-- Print/Export Buttons (RBAC) -->
           <a href="{{ route('admin.projects.print') }}" class="btn btn-secondary d-none" id="btn-print"><i class="fa fa-print"></i> Print</a>
            <button class="btn btn-success d-none" id="btn-export"><i class="fa fa-file-excel"></i> Export</button>
            <button class="btn btn-primary d-none" id="btn-add" data-bs-toggle="modal" data-bs-target="#projectModal"><i class="fa fa-plus"></i> Add Project</button>
        </div>
    </div>

    <!-- Bulk Actions -->
    <div id="bulk-actions" class="mb-2 d-none">
        <button class="btn btn-sm btn-info" id="select-all-btn">Select All</button>
        <button class="btn btn-sm btn-danger" id="bulk-delete-btn">Delete Selected</button>
    </div>

    <!-- Datatable (Mobile Responsive) -->
    <div class="table-responsive">
        <table class="table table-bordered" id="projectsTable">
           <thead>
                <tr>
                    <th style="width: 50px;">#</th>
                    <th>Project Name</th>
                    <th>Project Code</th> <!-- 🔥 NAYA -->
                    <th>Company</th>
                    <th class="d-none d-md-table-cell">Branch</th> 
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody></tbody>
        </table>
    </div>
</div>

<!-- Project Form Modal -->
<div class="modal fade" id="projectModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form id="projectForm">
                <div class="modal-header">
                    <h5 class="modal-title">Project Details</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
             <div class="modal-body">
                    <input type="hidden" id="project_id">
                    
                    <div class="mb-3">
                        <label>Company</label>
                        <select id="company_id" class="form-control" required></select>
                    </div>
                    
                    <div class="mb-3">
                        <label>Branch (Select Head Office if none)</label>
                        <select id="branch_id" class="form-control"></select>
                    </div>

                    <div class="mb-3">
                        <label>Project Name</label>
                        <input type="text" id="project_name" class="form-control" required>
                    </div>

                    <!-- 🔥 NAYA FIELD 🔥 -->
                    <div class="mb-3">
                        <label>Project Code</label>
                        <input type="text" id="project_code" class="form-control" placeholder="e.g. JVP" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-primary">Save Project</button>
                </div>
            </form>
        </div>
    </div>
</div>

@endsection
@push('scripts')
<script>
$(document).ready(function() {
    
    // 1. Get Token Dynamically
    function getAuthToken() {
        return localStorage.getItem('admin_token') || 
               localStorage.getItem('emp_token') || 
               localStorage.getItem('mem_token');
    }

    let token = getAuthToken();
    if(!token) {
        alert("Please login first!");
        return;
    }

    let perms = [];
    let isGod = false;

    function hasPerm(perm) {
        return isGod || perms.includes(perm);
    }

    // 2. Fetch User Context from API FIRST
    $.ajax({
        url: '/api/v1/context',
        type: 'GET',
        headers: {'Authorization': 'Bearer ' + token},
        success: function(context) {
            isGod = context.is_god || false;
            perms = context.permissions || [];

            // 3. Show Buttons based on real RBAC
            if (hasPerm('project_add_direct') || hasPerm('project_add_request')) $('#btn-add').removeClass('d-none');
            if (hasPerm('project_print')) $('#btn-print').removeClass('d-none');
            if (hasPerm('project_export')) $('#btn-export').removeClass('d-none');

            // 4. Data load karein abhi
            loadTable();
        },
        error: function(xhr) {
            console.error("Context fetch failed:", xhr.responseText);
        }
    });

    // 5. Load Data & Render Table
    function loadTable() {
        $.ajax({
            url: '/api/v1/projects',
            headers: {'Authorization': 'Bearer ' + token},
            success: function(res) {
                let html = '';
                if(res.data && res.data.length > 0) {
                    res.data.forEach(item => {
                        let branchName = item.branch ? item.branch.branch_name : `Head Office (${item.company?.company_name || 'N/A'})`;
                        let statusBadge = item.status === 'active' ? 'bg-success' : (item.status === 'pending' ? 'bg-warning' : 'bg-danger');
                        
                      html += `<tr>
                            <td><input type="checkbox" class="row-checkbox" value="${item.id}"></td>
                            <td>${item.project_name}</td>
                            <td><span class="badge bg-secondary">${item.project_code || 'N/A'}</span></td> <!-- 🔥 NAYA -->
                            <td>${item.company?.company_name || 'N/A'}</td>
                            <td class="d-none d-md-table-cell">${branchName}</td>
                            <td><span class="badge ${statusBadge}">${item.status}</span></td>
                            <td>`;
                        
                        // Render Action Buttons
                        if (hasPerm('project_view')) html += `<button class="btn btn-sm btn-info view-btn" data-id="${item.id}"><i class="fa fa-eye"></i></button> `;
                        if (hasPerm('project_edit')) html += `<button class="btn btn-sm btn-primary edit-btn" data-id="${item.id}"><i class="fa fa-edit"></i></button> `;
                        if (hasPerm('project_delete')) html += `<button class="btn btn-sm btn-danger del-btn" data-id="${item.id}"><i class="fa fa-trash"></i></button> `;
                        if (hasPerm('project_appr') && item.status !== 'active') html += `<button class="btn btn-sm btn-success appr-btn" data-id="${item.id}"><i class="fa fa-check"></i></button> `;
                        if (hasPerm('project_rej') && item.status !== 'inactive') html += `<button class="btn btn-sm btn-warning rej-btn" data-id="${item.id}"><i class="fa fa-times"></i></button> `;
                        
                        html += `</td></tr>`;
                    });
                } else {
                    html = `<tr><td colspan="6" class="text-center">No Projects Found</td></tr>`;
                }
                $('#projectsTable tbody').html(html);
            }
        });
    }

   // ----------------------------------------------------
    // 🔥 ADD BUTTON LOGIC (Reset Modal to Editable)
    // ----------------------------------------------------
    $('#btn-add').click(function() {
        // Enable form fields & change title
        $('#projectForm input, #projectForm select').prop('disabled', false);
        $('#projectForm button[type="submit"]').removeClass('d-none');
        $('.modal-title').text('Add Project');
        
        $('#project_id').val('');
        $('#projectForm')[0].reset();
        
        $.ajax({
            url: '/api/v1/companies',
            headers: {'Authorization': 'Bearer ' + token},
            success: function(res) {
                let opts = '<option value="">Select Company</option>';
                res.data.forEach(c => { opts += `<option value="${c.id}">${c.company_name}</option>`; });
                $('#company_id').html(opts);
            }
        });
    });

    // Cascading Dropdown: Company -> Branches
    $('#company_id').change(function() {
        let cid = $(this).val();
        if(!cid) return $('#branch_id').html('');
        
        $.ajax({
            url: `/api/v1/projects/get-branches/${cid}`,
            headers: {'Authorization': 'Bearer ' + token},
            success: function(res) {
                let opts = '';
                res.data.forEach(b => {
                    opts += `<option value="${b.id || ''}">${b.branch_name}</option>`;
                });
                $('#branch_id').html(opts);
            }
        });
    });

 $('#projectForm').submit(function(e) {
        e.preventDefault();
        let projectId = $('#project_id').val(); // Hidden input
       let payload = {
            company_id: $('#company_id').val(),
            branch_id: $('#branch_id').val() || null, 
            project_name: $('#project_name').val(),
            project_code: $('#project_code').val() // 🔥 NAYA
        };

        let requestUrl = projectId ? `/api/v1/projects/${projectId}` : '/api/v1/projects';
        let requestType = projectId ? 'PUT' : 'POST';

        $.ajax({
            url: requestUrl,
            type: requestType,
            headers: {'Authorization': 'Bearer ' + token},
            data: payload,
            success: function(res) {
                alert("Saved successfully!");
                $('#projectModal').modal('hide');
                $('#projectForm')[0].reset();
                $('#project_id').val(''); // Hidden ID reset
                loadTable();
            },
            error: function(xhr) {
                alert("Error: " + xhr.responseText);
            }
        });
    });

    // Checkbox & Bulk Actions Logic
    $(document).on('change', '.row-checkbox', function() {
        let checked = $('.row-checkbox:checked').length;
        if (checked > 0 && hasPerm('project_delete')) {
            $('#bulk-actions').removeClass('d-none');
        } else {
            $('#bulk-actions').addClass('d-none');
        }
    });

    $('#select-all-btn').click(function() {
        $('.row-checkbox').prop('checked', true).trigger('change');
    });



// ----------------------------------------------------
    // 🔥 1. APPROVE BUTTON LOGIC
    // ----------------------------------------------------
    $(document).on('click', '.appr-btn', function() {
        if(!confirm("Are you sure you want to Approve this project?")) return;
        let id = $(this).data('id');
        $.ajax({
            url: `/api/v1/projects/${id}/approve`,
            type: 'POST',
            headers: {'Authorization': 'Bearer ' + token},
            success: function(res) {
                alert(res.message);
                loadTable(); // Table refresh karein
            }
        });
    });

    // ----------------------------------------------------
    // 🔥 2. REJECT BUTTON LOGIC
    // ----------------------------------------------------
    $(document).on('click', '.rej-btn', function() {
        if(!confirm("Are you sure you want to Reject this project?")) return;
        let id = $(this).data('id');
        $.ajax({
            url: `/api/v1/projects/${id}/reject`,
            type: 'POST',
            headers: {'Authorization': 'Bearer ' + token},
            success: function(res) {
                alert(res.message);
                loadTable();
            }
        });
    });

    // ----------------------------------------------------
    // 🔥 3. DELETE BUTTON (SINGLE)
    // ----------------------------------------------------
    $(document).on('click', '.del-btn', function() {
        if(!confirm("Are you sure you want to Delete this project?")) return;
        let id = $(this).data('id');
        $.ajax({
            url: `/api/v1/projects/bulk-delete`, // Bulk delete API ko single ID bhej kar reuse kar rahe hain
            type: 'POST',
            headers: {'Authorization': 'Bearer ' + token},
            data: { ids: [id] },
            success: function(res) {
                alert(res.message);
                loadTable();
            }
        });
    });

    // ----------------------------------------------------
    // 🔥 4. BULK DELETE BUTTON (MULTIPLE)
    // ----------------------------------------------------
    $('#bulk-delete-btn').click(function() {
        if(!confirm("Delete all selected projects?")) return;
        
        let selectedIds = [];
        $('.row-checkbox:checked').each(function() {
            selectedIds.push($(this).val());
        });

        if(selectedIds.length === 0) return;

        $.ajax({
            url: '/api/v1/projects/bulk-delete',
            type: 'POST',
            headers: {'Authorization': 'Bearer ' + token},
            data: { ids: selectedIds },
            success: function(res) {
                alert(res.message);
                $('#select-all-btn').prop('checked', false);
                $('#bulk-actions').addClass('d-none');
                loadTable();
            }
        });
    });

    // ----------------------------------------------------
    // 🔥 EDIT BUTTON LOGIC (Reset Modal to Editable)
    // ----------------------------------------------------
    $(document).on('click', '.edit-btn', function() {
        let id = $(this).data('id');
        
        $('#projectForm input, #projectForm select').prop('disabled', false);
        $('#projectForm button[type="submit"]').removeClass('d-none');
        $('.modal-title').text('Edit Project');

        fetchAndPopulateModal(id);
    });

    // ----------------------------------------------------
    // 🔥 VIEW BUTTON LOGIC (Make Modal Readonly)
    // ----------------------------------------------------
    $(document).on('click', '.view-btn', function() {
        let id = $(this).data('id');
        
        $('#projectForm input, #projectForm select').prop('disabled', true);
        $('#projectForm button[type="submit"]').addClass('d-none');
        $('.modal-title').text('View Project Details');

        fetchAndPopulateModal(id);
    });

    // ----------------------------------------------------
    // 🔄 COMMON FUNCTION FOR EDIT & VIEW
    // ----------------------------------------------------
    function fetchAndPopulateModal(id) {
        $.ajax({
            url: `/api/v1/projects/${id}`,
            type: 'GET',
            headers: {'Authorization': 'Bearer ' + token},
           success: function(res) {
                let project = res.data;
                
                $('#project_id').val(project.id);
                $('#project_name').val(project.project_name);
                $('#project_code').val(project.project_code);
                
                $.get('/api/v1/companies', { headers: {'Authorization': 'Bearer ' + token} }, function(cRes) {
                    let opts = '<option value="">Select Company</option>';
                    cRes.data.forEach(c => { opts += `<option value="${c.id}">${c.company_name}</option>`; });
                    $('#company_id').html(opts).val(project.company_id).trigger('change');
                    
                    setTimeout(() => {
                        $('#branch_id').val(project.branch_id || '');
                        $('#projectModal').modal('show');
                    }, 500);
                });
            },
            error: function() {
                alert("Error fetching project details.");
            }
        });
    }

});
</script>
@endpush