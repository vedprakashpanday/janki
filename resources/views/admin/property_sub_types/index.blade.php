@extends('layout.app')

@section('content')
<div class="container-fluid">
    <div class="row mb-3 align-items-center">
        <div class="col-md-6">
            <h4 class="mb-0"><i class="fas fa-layer-group text-brand-primary"></i> Property Sub Types (e.g. 1BHK, 2BHK)</h4>
        </div>
        <div class="col-md-6 text-md-end mt-2 mt-md-0 d-flex gap-2 justify-content-md-end">
            <button class="btn btn-primary" onclick="openModal('direct')"><i class="fas fa-plus"></i> Add Sub Type</button>
            <button class="btn btn-danger" id="bulkDeleteBtn" style="display:none;"><i class="fas fa-trash"></i> Delete Selected</button>
        </div>
    </div>

    <div class="card shadow-sm border-0">
        <div class="card-body">
            <table class="table table-hover table-bordered w-100" id="dataTable">
                <thead class="table-light">
                    <tr>
                        <th width="5%"><input type="checkbox" id="selectAll"></th>
                        <th>Sub Type Name</th>
                        <th>Company & Category</th>
                        <th>Type & Phase</th>
                        <th>Status</th>
                        <th width="15%">Actions</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>

        <div class="d-md-none mt-3" id="mobileCardsContainer"></div>
    <div class="position-fixed bottom-0 start-50 translate-middle-x mb-5 pb-4 z-3" id="mobileFloatingAction" style="display: none; width: max-content;">
        <button class="btn btn-danger rounded-pill shadow-lg" id="mobileBulkDeleteBtn"><i class="fas fa-trash me-2"></i> Delete (<span id="mobileSelectedCount">0</span>)</button>
    </div>



    </div>
</div>

<div class="modal fade" id="subTypeModal" tabindex="-1" data-bs-backdrop="static">
    <div class="modal-dialog">
        <div class="modal-content">
            <form id="subTypeForm">
                <div class="modal-header">
                    <h5 class="modal-title" id="modalTitle">Add Sub Type</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                   <input type="hidden" id="edit_id" name="id">
                    
                    <div class="mb-2"><label class="form-label mb-0">Company</label><select class="form-control select2-modal" id="company_id" style="width:100%;"></select></div>
                    <div class="mb-2"><label class="form-label mb-0">Branch</label><select class="form-control select2-modal" id="branch_id" style="width:100%;"></select></div>
                    <div class="mb-2"><label class="form-label mb-0">Project</label><select class="form-control select2-modal" id="project_id" style="width:100%;"></select></div>
                    <div class="mb-2"><label class="form-label mb-0">Phase</label><select class="form-control select2-modal" id="phase_id" style="width:100%;"></select></div>
                    <div class="mb-2"><label class="form-label mb-0">Property Type (Villa/House)</label><select class="form-control select2-modal" id="property_type_id" style="width:100%;"></select></div>
                    <div class="mb-3"><label class="form-label mb-0">Category (Simplex/Duplex) <span class="text-danger">*</span></label><select class="form-control select2-modal" id="property_category_id" name="property_category_id" required style="width:100%;"></select></div>
                    
                    <div class="mb-3">
                        <label class="form-label">Sub Type Name (e.g. 1BHK / 2BHK) <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="sub_type_name" name="sub_type_name" required>
                    </div>

                    <div class="mb-3" id="statusWrapper" style="display: none;">
                        <label class="form-label">Status <span class="text-danger">*</span></label>
                        <select class="form-select" id="status" name="status">
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                            <option value="pending">Pending</option>
                        </select>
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
    let table;
    $(document).ready(function() {
        $('.select2-modal').select2({ dropdownParent: $('#subTypeModal') });

        table = $('#dataTable').DataTable({
            processing: true, serverSide: true,
            ajax: { url: '/api/v1/property-sub-types', type: 'GET' },
            columns: [
                { data: 'id', orderable: false, render: data => `<input type="checkbox" class="row-checkbox" value="${data}">` },
                { data: 'sub_type_name', render: data => `<span class="fw-bold text-primary">${data}</span>` },
                { 
    data: 'category', 
    render: function(data, type, row) { 
        let catName = data ? data.category_name : 'N/A';
        // 👇 Category -> PropertyType -> Company se naam nikalna
        let companyName = (data && data.property_type && data.property_type.company) ? data.property_type.company.company_name : 'N/A';
        
        return `<span class="fw-bold">${catName}</span><br>
                <small class="text-muted"><i class="fas fa-building me-1"></i> ${companyName}</small>`;
    } 
},
                { data: 'category', render: data => data && data.property_type ? `${data.property_type.type_name} <br><small class="text-muted">${data.property_type.phase?.phase_name}</small>` : 'N/A' },
                { data: 'status', render: data => `<span class="badge ${data==='active'?'bg-success':'bg-danger'}">${data.toUpperCase()}</span>` },
                {
                    data: null, orderable: false, render: function(data, type, row) {
                        let rowStr = encodeURIComponent(JSON.stringify(row));
                        return `<button type="button" class="btn btn-sm btn-info text-white me-1" onclick="editRow(this)" data-row="${rowStr}"><i class="fas fa-edit"></i></button>`;
                    }
                }
           ],
            drawCallback: function(settings) {
                let records = this.api().rows({page: 'current'}).data();
                let mobileHtml = records.length === 0 ? `<div class="alert alert-secondary text-center">No Records found.</div>` : '';
                
                records.each(function(row) {
                    let catName = row.category ? row.category.category_name : 'N/A';
                    let companyName = (row.category && row.category.property_type && row.category.property_type.company) ? row.category.property_type.company.company_name : 'N/A';
                    let typeName = (row.category && row.category.property_type) ? row.category.property_type.type_name : 'N/A';
                    let phaseName = (row.category && row.category.property_type && row.category.property_type.phase) ? row.category.property_type.phase.phase_name : 'N/A';
                    
                    let rowStr = encodeURIComponent(JSON.stringify(row));
                    let statusBadge = `<span class="badge ${row.status === 'active' ? 'bg-success' : 'bg-danger'}">${row.status.toUpperCase()}</span>`;
                    
                    mobileHtml += `
                    <div class="card shadow-sm border-0 mb-3">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <div class="d-flex align-items-center gap-2">
                                    <input type="checkbox" class="mobile-row-checkbox form-check-input mt-0" value="${row.id}" style="width: 1.2rem; height: 1.2rem;">
                                    <h6 class="mb-0 fw-bold text-primary">${row.sub_type_name}</h6>
                                </div>
                                ${statusBadge}
                            </div>
                            <div class="text-muted small mb-3">
                                <i class="fas fa-building me-1 text-secondary"></i> ${companyName}<br>
                                <i class="fas fa-tags me-1 text-info"></i> Category: <span class="fw-bold">${catName}</span><br>
                                <i class="fas fa-layer-group me-1"></i> Type & Phase: ${typeName} (${phaseName})
                            </div>
                            <div class="d-flex justify-content-end border-top pt-2">
                                <button type="button" class="btn btn-sm btn-info text-white" onclick="editRow(this)" data-row="${rowStr}"><i class="fas fa-edit"></i></button>
                            </div>
                        </div>
                    </div>`;
                });
                $('#mobileCardsContainer').html(mobileHtml);
            }
        });

        // Load Phases on load
        $.get('/api/v1/phases', function(res) {
            let o = '<option value="">Select Phase</option>';
            if(res.success && res.data) res.data.forEach(p => o += `<option value="${p.id}">${p.phase_name}</option>`);
            $('#phase_id').html(o);
        });

      // 1. Load Companies on load
        $.get('/api/v1/companies', function(res) {
            let o = '<option value="">Select Company</option>';
            if(res.data) res.data.forEach(c => o += `<option value="${c.id}">${c.company_name}</option>`);
            $('#company_id').html(o);
        });

        // 2. Company -> Branch
        $('#company_id').on('change', function() {
            let cId = $(this).val();
            $('#branch_id, #project_id, #phase_id, #property_type_id, #property_category_id').html('<option value="">Select</option>').trigger('change');
            if(cId) {
                $.get(`/api/v1/phases/get-branches/${cId}`, function(res) {
                    let o = '<option value="">Select Branch</option><option value="null">Head Office</option>';
                    if(res.success && res.data) res.data.forEach(b => o += `<option value="${b.id}">${b.branch_name}</option>`);
                    $('#branch_id').html(o).trigger('change');
                });
            }
        });

        // 3. Branch -> Project
        $('#branch_id').on('change', function() {
            let bId = $(this).val();
            let cId = $('#company_id').val(); // 👈 Company ID nikal rahe hain
            let apiParam = (bId && bId !== 'null') ? bId : 'null';
            $('#project_id, #phase_id, #property_type_id, #property_category_id').html('<option value="">Select</option>').trigger('change');
            
            if(bId !== '') {
                $.ajax({
                    url: `/api/v1/projects/get-by-branch/${apiParam}`,
                    type: 'GET',
                    data: cId ? { company_id: cId } : {}, // 👇 Company ID backend ko bhej rahe hain
                    success: function(res) {
                        let o = '<option value="">Select Project</option>';
                        if(res.success && res.data) res.data.forEach(p => o += `<option value="${p.id}">${p.project_name}</option>`);
                        $('#project_id').html(o).trigger('change');
                    }
                });
            }
        });

        // 4. Project -> Phase
        $('#project_id').on('change', function() {
            let pId = $(this).val();
            $('#phase_id, #property_type_id, #property_category_id').html('<option value="">Select</option>').trigger('change');
            if(pId) {
                $.get(`/api/v1/phases/get-by-project/${pId}`, function(res) {
                    let o = '<option value="">Select Phase</option>';
                    if(res.success && res.data) res.data.forEach(p => o += `<option value="${p.id}">${p.phase_name}</option>`);
                    $('#phase_id').html(o).trigger('change');
                });
            }
        });

        // 5. Phase -> Property Type
        $('#phase_id').on('change', function() {
            let pId = $(this).val(); 
            $('#property_type_id, #property_category_id').html('<option value="">Select</option>').trigger('change');
            if(pId) {
                $.get(`/api/v1/property-dependencies/types/${pId}`, function(res) {
                    let o = '<option value="">Select Type</option>';
                    if(res.success && res.data) res.data.forEach(t => o += `<option value="${t.id}">${t.type_name}</option>`);
                    $('#property_type_id').html(o).trigger('change');
                });
            }
        });

        // 6. Property Type -> Category
        $('#property_type_id').on('change', function() {
            let tId = $(this).val(); 
            $('#property_category_id').html('<option value="">Select Category</option>');
            if(tId) {
                $.get(`/api/v1/property-dependencies/categories/${tId}`, function(res) {
                    let o = '<option value="">Select Category</option>';
                    if(res.success && res.data) res.data.forEach(c => o += `<option value="${c.id}">${c.category_name}</option>`);
                    $('#property_category_id').html(o).trigger('change');
                });
            }
        });

        $('#subTypeForm').on('submit', function(e) {
            e.preventDefault();
            let id = $('#edit_id').val();
            let method = id ? 'PUT' : 'POST';
            let url = id ? `/api/v1/property-sub-types/${id}` : '/api/v1/property-sub-types';
            $.ajax({ url: url, type: method, data: $(this).serialize(), success: function(res) {
                $('#subTypeModal').modal('hide'); Swal.fire('Success', res.message, 'success'); table.ajax.reload(null, false);
            }});
        });

       // Bulk Delete Handlers...
        $('#selectAll').on('change', function() { 
            $('.row-checkbox').prop('checked', $(this).prop('checked')); 
            $('#bulkDeleteBtn').toggle($('.row-checkbox:checked').length > 0); 
        });
        
        $('#dataTable').on('change', '.row-checkbox', function() { 
            $('#bulkDeleteBtn').toggle($('.row-checkbox:checked').length > 0); 
        });

        // 👇 NAYA: Mobile checkbox logic
        $(document).on('change', '.mobile-row-checkbox', function() { 
            let c = $('.mobile-row-checkbox:checked').length; 
            if(c > 0) { 
                $('#mobileSelectedCount').text(c); 
                $('#mobileFloatingAction').fadeIn(); 
            } else {
                $('#mobileFloatingAction').fadeOut();
            }
        });

        // 👇 NAYA: Mobile aur Desktop dono ke buttons par delete trigger
        $('#bulkDeleteBtn, #mobileBulkDeleteBtn').on('click', function() {
            let ids = []; 
            if ($(window).width() >= 768) {
                $('.row-checkbox:checked').each(function() { ids.push($(this).val()); });
            } else {
                $('.mobile-row-checkbox:checked').each(function() { ids.push($(this).val()); });
            }

            if (ids.length) {
                Swal.fire({ title: 'Are you sure?', icon: 'warning', showCancelButton: true }).then((result) => {
                    if (result.isConfirmed) {
                        $.post('/api/v1/property-sub-types/bulk-delete', { ids: ids }, function(res) { 
                            Swal.fire('Deleted!', res.message, 'success'); 
                            table.ajax.reload(null, false); 
                            $('#bulkDeleteBtn').hide(); 
                            $('#mobileFloatingAction').fadeOut();
                        });
                    }
                });
            }
        });
    });

    window.openModal = function() {
        $('#subTypeForm')[0].reset(); $('#edit_id').val(''); 
        $('#company_id, #branch_id, #project_id, #phase_id, #property_type_id, #property_category_id').val('').trigger('change');
        
        $('#statusWrapper').hide();
        $('#status').removeAttr('required');

        $('#modalTitle').text('Add Sub Type'); $('#saveBtn').text('Save'); $('#subTypeModal').modal('show');
    };

    window.editRow = function(btn) {
        let row = JSON.parse(decodeURIComponent($(btn).data('row')));
        $('#subTypeForm')[0].reset(); 
        $('#edit_id').val(row.id);
        $('#sub_type_name').val(row.sub_type_name);
        
        $('#status').val(row.status);
        $('#statusWrapper').show();
        
        let compId = row.company_id;
        let bId = row.branch_id || 'null';
        let projId = row.project_id;
        let pId = row.category?.property_type?.phase_id;
        let tId = row.category?.property_type_id;
        let catId = row.property_category_id;

        // Auto-select cascading values with delay
        if(compId) { $('#company_id').val(compId).trigger('change'); }
        
        setTimeout(() => { if(bId) $('#branch_id').val(bId).trigger('change'); 
            setTimeout(() => { if(projId) $('#project_id').val(projId).trigger('change'); 
                setTimeout(() => { if(pId) $('#phase_id').val(pId).trigger('change'); 
                    setTimeout(() => { if(tId) $('#property_type_id').val(tId).trigger('change'); 
                        setTimeout(() => { if(catId) $('#property_category_id').val(catId).trigger('change'); }, 400);
                    }, 400);
                }, 400);
            }, 400);
        }, 400);
        
        $('#modalTitle').text('Edit Sub Type'); $('#saveBtn').text('Update'); $('#subTypeModal').modal('show');
    };
</script>
@endpush