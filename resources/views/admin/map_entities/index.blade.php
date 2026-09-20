@extends('layout.app')

@section('content')
<div class="container-fluid">
    <div class="row mb-3 align-items-center">
        <div class="col-md-5">
            <h4 class="mb-0"><i class="fas fa-palette text-brand-primary"></i> Map Entities & Colors</h4>
        </div>
        <div class="col-md-7 text-md-end mt-2 mt-md-0 d-flex gap-2 justify-content-md-end flex-wrap">
            <button class="btn btn-primary secured-item" data-permission="map_entity_add_direct" onclick="openModal('direct')"><i class="fas fa-plus"></i> Add New Entity</button>
            <button class="btn btn-danger secured-item" data-permission="map_entity_delete" id="bulkDeleteBtn" style="display:none;"><i class="fas fa-trash"></i> Delete Selected</button>
        </div>
    </div>

    <!-- Data Table -->
    <div class="card shadow-sm border-0 d-none d-md-block">
        <div class="card-body">
            <table class="table table-hover table-bordered w-100" id="mapEntitiesTable">
                <thead class="table-light">
                    <tr>
                        <th width="5%"><input type="checkbox" id="selectAll"></th>
                        <th>Entity Name</th>
                        <th>Project & Phase</th>
                        <th>Preview</th>
                        <th>Status</th>
                        <th width="12%">Actions</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </div>
</div>

<!-- ============================================================== -->
<!-- 🟢 ADD/EDIT MODAL 🟢 -->
<!-- ============================================================== -->
<div class="modal fade" id="mapEntityModal" tabindex="-1" data-bs-backdrop="static">
    <div class="modal-dialog">
        <div class="modal-content">
            <form id="mapEntityForm">
                <div class="modal-header">
                    <h5 class="modal-title" id="modalTitle">Add Map Entity</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" id="edit_id" name="id">
                    
                    <div id="scopeContainer">
                        <div class="mb-3 secured-item" data-permission="public" id="companyWrapper" style="display:none;">
                            <label class="form-label mb-0">Company</label>
                            <select class="form-control select2-modal" id="company_id" style="width:100%;"></select>
                        </div>
                        <div class="mb-3 secured-item" data-permission="public" id="branchWrapper" style="display:none;">
                            <label class="form-label mb-0">Branch</label>
                            <select class="form-control select2-modal" id="branch_id" style="width:100%;"></select>
                        </div>
                        <div class="mb-3 secured-item" data-permission="public" id="projectWrapper" style="display:none;">
                            <label class="form-label mb-0">Project</label>
                            <select class="form-control select2-modal" id="project_id" style="width:100%;"></select>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label mb-0">Phase <span class="text-danger">*</span></label>
                        <select class="form-control select2-modal" id="phase_id" name="phase_id" required style="width:100%;"></select>
                    </div>

                    <hr>

                    <div class="mb-3">
                        <label class="form-label">Entity Name <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="entity_name" name="entity_name" placeholder="e.g., Road, Park, Swimming Pool" required>
                    </div>

                    <div class="row">
                        <div class="col-6 mb-3">
                            <label class="form-label">Background Color</label>
                            <input type="color" class="form-control form-control-color w-100" id="bg_color" name="bg_color" value="#ffffff" title="Choose Background Color">
                        </div>
                        <div class="col-6 mb-3">
                            <label class="form-label">Text Color</label>
                            <input type="color" class="form-control form-control-color w-100" id="text_color" name="text_color" value="#000000" title="Choose Text Color">
                        </div>
                    </div>
                    
                    <div class="p-3 text-center border rounded mt-2" id="previewBox" style="background: #ffffff; color: #000000; font-weight: bold;">
                        Live Preview
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary" id="saveBtn">Save</button>
                </div>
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
    let table, globalContext = {}, allPhasesData = [];

    $(document).ready(function() {
        fetchContextAndSetup();
       $('.select2-modal').select2({ dropdownParent: $('#mapEntityModal .modal-content'), placeholder: "Select...", allowClear: true });

        // Live Preview Update
        $('#bg_color, #text_color').on('input', function() {
            $('#previewBox').css({
                'background-color': $('#bg_color').val(),
                'color': $('#text_color').val()
            }).text($('#entity_name').val() || 'Live Preview');
        });

        $('#entity_name').on('input', function() {
            $('#previewBox').text($(this).val() || 'Live Preview');
        });

        table = $('#mapEntitiesTable').DataTable({
            processing: true, serverSide: true,
            ajax: { url: '/api/v1/map-entities', type: 'GET' },
            columns: [
                { data: 'id', orderable: false, searchable: false, render: data => `<input type="checkbox" class="row-checkbox" value="${data}">` },
                { data: 'entity_name', render: data => `<span class="fw-bold">${data}</span>` },
                { 
                    data: 'phase', 
                    render: function(data, type, row) {
                        let projName = row.project ? row.project.project_name : 'N/A';
                        let phaseName = data ? data.phase_name : 'N/A';
                        let branchName = row.branch ? row.branch.branch_name : 'HO';
                        return `<span class="text-info fw-bold">${projName}</span><br>${phaseName} <small class="text-muted">(${branchName})</small>`;
                    }
                },
                {
                    data: null, orderable: false, searchable: false,
                    render: function(data, type, row) {
                        return `<div style="background-color: ${row.bg_color}; color: ${row.text_color}; padding: 5px 10px; border-radius: 4px; border: 1px solid #ccc; text-align: center; font-weight: bold; width: max-content;">${row.entity_name}</div>`;
                    }
                },
                { data: 'status', render: data => `<span class="badge ${data === 'active' ? 'bg-success' : 'bg-warning'}">${data.toUpperCase()}</span>` },
                {
                    data: null, orderable: false,
                    render: function(data, type, row) {
                        let buttons = '';
                        let rowDataStr = encodeURIComponent(JSON.stringify(row));
                        buttons += `<button type="button" class="btn btn-sm btn-info me-1 text-white" onclick="editRow(this)" data-row="${rowDataStr}"><i class="fas fa-edit"></i></button>`;
                        return buttons;
                    }
                }
            ]
        });

        // Cascading Dropdowns
       $('#company_id').on('change', function() { let id = $(this).val(); $('#branch_id, #project_id, #phase_id').empty().trigger('change'); if(id) loadBranches([id]); });
        $('#branch_id').on('change', function() { 
            let cId = $('#company_id').val() || (globalContext.company_id ? globalContext.company_id.toString() : ''); 
            let bId = $(this).val() || (globalContext.branch_id ? globalContext.branch_id.toString() : ''); 
            $('#project_id, #phase_id').empty().trigger('change'); 
            if(bId !== '') {
                $.get(`/api/v1/projects/get-by-branch/${bId}`, function(res) {
                    let o = '<option value="">Select Project</option>';
                    res.data.forEach(p => o += `<option value="${p.id}">${p.project_name}</option>`);
                    $('#project_id').html(o);
                });
            }
        });
        $('#project_id').on('change', function() {
            let pId = $(this).val();
            let cId = $('#company_id').val() || (globalContext.company_id ? globalContext.company_id.toString() : '');
            let bId = $('#branch_id').val() || (globalContext.branch_id ? globalContext.branch_id.toString() : '');
            $('#phase_id').empty().trigger('change');
            filterAndLoadPhases([cId], [bId], [pId]);
        });

        // Form Submit
        $('#mapEntityForm').on('submit', function(e) {
            e.preventDefault();
            let id = $('#edit_id').val(), url = id ? `/api/v1/map-entities/${id}` : '/api/v1/map-entities', method = id ? 'PUT' : 'POST';
            $.ajax({ url: url, type: method, data: $(this).serialize(), success: function(res) { $('#mapEntityModal').modal('hide'); Swal.fire('Success', res.message, 'success'); table.ajax.reload(null, false); }, error: function() { Swal.fire('Error', 'Missing required fields', 'error'); } });
        });

        // Bulk Delete
        $('#selectAll').on('change', function() { $('.row-checkbox').prop('checked', $(this).prop('checked')); toggleBulkDeleteBtn(); });
        $('#mapEntitiesTable').on('change', '.row-checkbox', toggleBulkDeleteBtn);
        $('#bulkDeleteBtn').on('click', function() {
            let ids = []; $('.row-checkbox:checked').each(function() { ids.push($(this).val()); });
            if (ids.length === 0) return;
            Swal.fire({ title: 'Are you sure?', icon: 'warning', showCancelButton: true, confirmButtonColor: '#E53E3E', confirmButtonText: 'Yes, delete!' }).then((result) => {
                if (result.isConfirmed) $.post('/api/v1/map-entities/bulk-delete', { ids: ids }, function(res) { Swal.fire('Deleted!', res.message, 'success'); table.ajax.reload(null, false); toggleBulkDeleteBtn(); });
            });
        });
    });

    window.toggleBulkDeleteBtn = function() { $('#bulkDeleteBtn').toggle($('.row-checkbox:checked').length > 0); }

  window.openModal = function(type) {
        $('#mapEntityForm')[0].reset(); $('#edit_id').val(''); 
        $('#company_id, #branch_id, #project_id, #phase_id').val(null).trigger('change');
        $('#previewBox').css({'background-color': '#ffffff', 'color': '#000000'}).text('Live Preview');
        $('#modalTitle').text('Add Map Entity'); $('#saveBtn').text('Save');
        $('#mapEntityModal').modal('show');
    };

    window.editRow = function(btn) {
        let row = JSON.parse(decodeURIComponent($(btn).data('row')));
        $('#mapEntityForm')[0].reset(); $('#edit_id').val(row.id);
        $('#entity_name').val(row.entity_name); 
        $('#bg_color').val(row.bg_color); $('#text_color').val(row.text_color);
        $('#previewBox').css({'background-color': row.bg_color, 'color': row.text_color}).text(row.entity_name);
        
        let cId = row.company_id, bId = row.branch_id ? row.branch_id : `HO_${row.company_id}`, pId = row.phase_id, projId = row.project_id;
        let cName = row.company ? row.company.company_name : 'Selected Company';
        let bName = row.branch ? row.branch.branch_name : `Head Office`;
        let projName = row.project ? row.project.project_name : 'Selected Project';
        let pName = row.phase ? row.phase.phase_name : 'Selected Phase';

        if(cId) { if(!$('#company_id').find(`option[value="${cId}"]`).length) $('#company_id').append(new Option(cName, cId, true, true)); $('#company_id').val(cId).trigger('change.select2'); }
        setTimeout(() => {
            if(bId) { if(!$('#branch_id').find(`option[value="${bId}"]`).length) $('#branch_id').append(new Option(bName, bId, true, true)); $('#branch_id').val(bId).trigger('change.select2'); }
            setTimeout(() => {
                if(projId) { if(!$('#project_id').find(`option[value="${projId}"]`).length) $('#project_id').append(new Option(projName, projId, true, true)); $('#project_id').val(projId).trigger('change.select2'); }
                setTimeout(() => {
                    if(pId) { if(!$('#phase_id').find(`option[value="${pId}"]`).length) $('#phase_id').append(new Option(pName, pId, true, true)); $('#phase_id').val(pId).trigger('change.select2'); }
                }, 200);
            }, 200);
        }, 200);

        $('#modalTitle').text('Edit Map Entity'); $('#saveBtn').text('Update'); $('#mapEntityModal').modal('show');
    };

    // Global Functions (Reused from your logic)
    function fetchContextAndSetup() {
        $.get('/api/v1/context', function(res) {
            globalContext = res;
            if (res.is_god) { $('#companyWrapper, #branchWrapper, #projectWrapper').show(); loadCompanies(); } 
            else if (res.is_director) { $('#branchWrapper').show(); $('#projectWrapper').show(); loadBranches([res.company_id]); } 
            else cacheAllPhases(res.company_id, res.branch_id);
        });
    }

    function loadCompanies() { $.get('/api/v1/get-active-companies', function(res) { let o = '<option value="">Select Company</option>'; if(res.data) res.data.forEach(c => { o += `<option value="${c.id}">${c.company_name}</option>`; }); $('#company_id').html(o).trigger('change'); }); }
    
    function loadBranches(cIds) {
        let o = '<option value="">Select Branch</option>';
        $('#company_id option:selected').each(function() { let v = $(this).val(); if (v) o += `<option value="HO_${v}">Head Office (${$(this).text()})</option>`; });
        if (!cIds || !cIds.length) { $('#branch_id').html(o).trigger('change'); cacheAllPhases([]); return; }
        Promise.all(cIds.map(id => new Promise(res => $.get(`/api/v1/phases/get-branches/${id}`, r => res(r.data || [])).fail(() => res([]))))).then(results => {
            results.forEach(arr => arr.forEach(b => o += `<option value="${b.id}">${b.branch_name}</option>`));
            $('#branch_id').html(o).trigger('change'); cacheAllPhases(cIds);
        });
    }

    function cacheAllPhases(cIds) { $.get('/api/v1/phases', function(res) { if(res.success && res.data) { allPhasesData = res.data; filterAndLoadPhases(cIds, $('#branch_id').val() ? [$('#branch_id').val()] : []); } }); }
    
   function filterAndLoadPhases(cIds, bIds, pIds = []) {
        let o = '<option value="">Select Phase</option>';
        allPhasesData.forEach(p => {
            let c = p.company_id ? p.company_id.toString() : '', b = p.branch_id ? p.branch_id.toString() : '', proj = p.project_id ? p.project_id.toString() : '';
            let isCompanyMatch = !cIds.length || cIds.includes(c);
            let isBranchMatch = !bIds.length || (b === "" && bIds.includes("HO_"+c)) || bIds.includes(b);
            let isProjectMatch = !pIds.length || pIds.includes(proj);
            if(isCompanyMatch && isBranchMatch && isProjectMatch) {
                o += `<option value="${p.id}">${p.phase_name} (${p.branch ? p.branch.branch_name : 'HO'})</option>`;
            }
        });
        $('#phase_id').html(o).trigger('change');
    }
</script>
@endpush