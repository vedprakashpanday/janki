@extends('layout.app')
@section('title', 'Delegated Admin Access')

@section('content')
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<style>
    .select2-container .select2-selection--single { height: 40px; padding-top: 5px; border-color: #cbd5e1; border-radius: 8px; }
    .module-checklist-box {
        max-height: 260px;
        overflow-y: auto;
        border: 1px solid #e2e8f0;
        border-radius: 8px;
        padding: 10px;
        background: #f8fafc;
    }
    .module-pill {
        display: inline-block;
        background: #e0f2fe;
        color: #0369a1;
        font-size: 11px;
        font-weight: 600;
        padding: 3px 8px;
        border-radius: 12px;
        margin: 2px;
    }
    .module-pill.full-admin {
        background: #fef3c7;
        color: #92400e;
        border: 1px solid #f59e0b;
    }
    .priv-mobile-card {
        background: #fff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 14px;
        margin-bottom: 12px;
        box-shadow: 0 2px 6px rgba(0,0,0,0.04);
    }
</style>

<div class="container-fluid p-0">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center mb-4 gap-2">
        <div>
            <h4 class="fw-bold mb-0" style="color: var(--sidebar-bg);">
                <i class="fas fa-user-shield me-2 text-primary"></i> Module-Scoped Privileged Access
            </h4>
            <small class="text-muted">Delegate Admin power for specific modules only — or full system access.</small>
        </div>
    </div>

    <div class="row g-3">
        <!-- Left: Grant Access Form -->
        <div class="col-12 col-lg-5 col-xl-4">
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-header bg-primary text-white border-0 py-3">
                    <h6 class="mb-0 fw-bold"><i class="fas fa-plus-circle me-2"></i> Grant Privileged Access</h6>
                </div>
                <div class="card-body p-3">
                    <form id="grantAccessForm">
                        <input type="hidden" id="user_type" name="user_type">

                        <div class="mb-3">
                            <label class="form-label small fw-bold text-secondary">1. Search Employee or Member *</label>
                            <select class="form-control" id="user_id" name="user_id" required></select>
                            <small class="text-muted">Type Name or Member ID (min 3 chars)</small>
                        </div>

                        <div class="mb-3">
                            <label class="form-label small fw-bold text-secondary">2. Admin Power Scope *</label>
                            <div class="d-flex gap-2">
                                <div class="form-check border rounded p-2 flex-fill bg-light">
                                    <input class="form-check-input ms-0 me-1" type="radio" name="scope_mode" id="scope_specific" value="specific" checked>
                                    <label class="form-check-label small fw-bold" for="scope_specific">Specific Modules</label>
                                </div>
                                <div class="form-check border rounded p-2 flex-fill bg-light">
                                    <input class="form-check-input ms-0 me-1" type="radio" name="scope_mode" id="scope_all" value="all">
                                    <label class="form-check-label small fw-bold text-danger" for="scope_all">Full Admin (*)</label>
                                </div>
                            </div>
                        </div>

                        <div id="grant_modules_wrapper" class="mb-3">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <label class="form-label small fw-bold text-secondary mb-0">3. Select Allowed Modules</label>
                                <div class="small">
                                    <a href="#" id="grant_select_all" class="text-success fw-bold text-decoration-none">All</a> |
                                    <a href="#" id="grant_clear_all" class="text-danger text-decoration-none">Clear</a>
                                </div>
                            </div>
                            <input type="text" class="form-control form-control-sm mb-2" id="grant_module_search" placeholder="Search module...">
                            <div class="module-checklist-box" id="grant_modules_list">
                                <div class="text-center text-muted small py-2">Loading modules...</div>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-success w-100 fw-bold py-2 shadow-sm" id="btnGrantSubmit">
                            <i class="fas fa-check-shield me-1"></i> Grant Privileged Access
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <!-- Right: Active Privileged Users -->
        <div class="col-12 col-lg-7 col-xl-8">
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-header bg-dark text-white border-0 py-3 d-flex justify-content-between align-items-center">
                    <h6 class="mb-0 fw-bold"><i class="fas fa-users-cog me-2"></i> Active Privileged Users</h6>
                    <span class="badge bg-light text-dark" id="privCountBadge">0 Users</span>
                </div>
                <div class="card-body p-3">
                    <!-- Desktop Table -->
                    <div class="table-responsive d-none d-md-block">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light small">
                                <tr>
                                    <th>#</th>
                                    <th>User</th>
                                    <th>Allowed Admin Modules</th>
                                    <th class="text-end">Actions</th>
                                </tr>
                            </thead>
                            <tbody id="privilegedTableBody"></tbody>
                        </table>
                    </div>
                    <!-- Mobile Cards -->
                    <div id="privilegedMobileCards" class="d-block d-md-none"></div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Edit Modules Modal -->
<div class="modal fade" id="editModulesModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-primary text-white border-0">
                <h6 class="modal-title fw-bold"><i class="fas fa-edit me-2"></i> Edit Privileged Modules</h6>
                <button type="button" class="btn-close btn-close-white shadow-none" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-3">
                <input type="hidden" id="edit_priv_id">
                <div class="mb-2 fw-bold text-dark" id="edit_priv_user_label"></div>
                <div class="d-flex gap-2 mb-3">
                    <div class="form-check border rounded p-2 flex-fill bg-light">
                        <input class="form-check-input ms-0 me-1" type="radio" name="edit_scope_mode" id="edit_scope_specific" value="specific">
                        <label class="form-check-label small fw-bold" for="edit_scope_specific">Specific Modules</label>
                    </div>
                    <div class="form-check border rounded p-2 flex-fill bg-light">
                        <input class="form-check-input ms-0 me-1" type="radio" name="edit_scope_mode" id="edit_scope_all" value="all">
                        <label class="form-check-label small fw-bold text-danger" for="edit_scope_all">Full Admin (*)</label>
                    </div>
                </div>
                <div id="edit_modules_wrapper">
                    <input type="text" class="form-control form-control-sm mb-2" id="edit_module_search" placeholder="Search module...">
                    <div class="module-checklist-box" id="edit_modules_list"></div>
                </div>
                <button type="button" class="btn btn-primary w-100 fw-bold mt-3" id="btnSaveEditedModules">Save Changes</button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
$(document).ready(function() {
    let authToken = localStorage.getItem('admin_token') || localStorage.getItem('emp_token');
    let ALL_MODULES = [];
    let PRIVILEGED_LIST = [];

    $.ajaxSetup({
        headers: { 'Accept': 'application/json', 'Authorization': 'Bearer ' + authToken }
    });

    // Load Active Modules
    $.get('/api/v1/privileged-access/modules', function(res) {
        ALL_MODULES = res.data || [];
        renderModuleCheckboxes('#grant_modules_list', 'grant_mod_cb', []);
    });

    function renderModuleCheckboxes(containerId, cbClass, selectedSlugs) {
        let html = '';
        ALL_MODULES.forEach(m => {
            let checked = selectedSlugs.includes(m.permission_base) ? 'checked' : '';
            html += `<div class="form-check mod-item mb-1" data-name="${m.module_name.toLowerCase()}">
                <input class="form-check-input ${cbClass}" type="checkbox" value="${m.permission_base}" id="${cbClass}_${m.id}" ${checked}>
                <label class="form-check-label small fw-medium text-dark" for="${cbClass}_${m.id}">${m.module_name}</label>
            </div>`;
        });
        $(containerId).html(html || '<div class="text-muted small">No modules found.</div>');
    }

    // Search filter inside checklists
    $('#grant_module_search').on('input', function() {
        let q = $(this).val().toLowerCase();
        $('#grant_modules_list .mod-item').each(function() {
            $(this).toggle($(this).data('name').includes(q));
        });
    });
    $('#edit_module_search').on('input', function() {
        let q = $(this).val().toLowerCase();
        $('#edit_modules_list .mod-item').each(function() {
            $(this).toggle($(this).data('name').includes(q));
        });
    });

    $('input[name="scope_mode"]').on('change', function() {
        $('#grant_modules_wrapper').toggle($(this).val() === 'specific');
    });
    $('input[name="edit_scope_mode"]').on('change', function() {
        $('#edit_modules_wrapper').toggle($(this).val() === 'specific');
    });

    $('#grant_select_all').click(function(e) { e.preventDefault(); $('.grant_mod_cb:visible').prop('checked', true); });
    $('#grant_clear_all').click(function(e) { e.preventDefault(); $('.grant_mod_cb').prop('checked', false); });

    // Select2 User Search
    $('#user_id').select2({
        placeholder: 'Search Name or Member ID...',
        minimumInputLength: 3,
        ajax: {
            url: '/api/v1/privileged-access/search',
            dataType: 'json',
            delay: 250,
            headers: { 'Authorization': 'Bearer ' + authToken },
            data: params => ({ q: params.term }),
            processResults: data => ({ results: data.results }),
            cache: true
        }
    });
    $('#user_id').on('select2:select', function(e) { $('#user_type').val(e.params.data.user_type); });

    // Load Privileged Users
    function loadPrivilegedUsers() {
        $.get('/api/v1/privileged-access', function(res) {
            PRIVILEGED_LIST = res.data || [];
            $('#privCountBadge').text(PRIVILEGED_LIST.length + ' Users');

            let dHtml = '', mHtml = '';
            if (PRIVILEGED_LIST.length === 0) {
                dHtml = '<tr><td colspan="4" class="text-center text-muted py-4">No privileged users assigned yet.</td></tr>';
                mHtml = '<div class="text-center text-muted py-4">No privileged users assigned yet.</div>';
            } else {
                PRIVILEGED_LIST.forEach((item, idx) => {
                    let pills = item.is_full_admin
                        ? `<span class="module-pill full-admin"><i class="fas fa-crown me-1"></i>All Modules (Full Admin)</span>`
                        : item.allowed_module_names.map(n => `<span class="module-pill">${n}</span>`).join('');

                    let typeBadge = `<span class="badge ${item.user_type === 'employee' ? 'bg-info text-dark' : 'bg-success'}">${item.user_type.toUpperCase()}</span>`;

                    dHtml += `<tr>
                        <td>${idx + 1}</td>
                        <td><div class="fw-bold text-dark">${item.user_name}</div><small class="text-muted">${item.member_id}</small> ${typeBadge}</td>
                        <td>${pills}</td>
                        <td class="text-end text-nowrap">
                            <button class="btn btn-sm btn-outline-primary edit-priv-btn me-1" data-id="${item.id}"><i class="fas fa-edit"></i> Edit</button>
                            <button class="btn btn-sm btn-danger revoke-btn" data-id="${item.id}"><i class="fas fa-trash"></i></button>
                        </td>
                    </tr>`;

                    mHtml += `<div class="priv-mobile-card">
                        <div class="d-flex justify-content-between align-items-start mb-2">
                            <div><div class="fw-bold text-dark">${item.user_name}</div><small class="text-muted">${item.member_id}</small></div>
                            ${typeBadge}
                        </div>
                        <div class="mb-2">${pills}</div>
                        <div class="d-flex gap-2">
                            <button class="btn btn-sm btn-outline-primary flex-fill edit-priv-btn" data-id="${item.id}"><i class="fas fa-edit me-1"></i> Edit Modules</button>
                            <button class="btn btn-sm btn-danger flex-fill revoke-btn" data-id="${item.id}"><i class="fas fa-trash me-1"></i> Revoke</button>
                        </div>
                    </div>`;
                });
            }
            $('#privilegedTableBody').html(dHtml);
            $('#privilegedMobileCards').html(mHtml);
        });
    }
    loadPrivilegedUsers();

    // Grant Submit
    $('#grantAccessForm').submit(function(e) {
        e.preventDefault();
        let scopeMode = $('input[name="scope_mode"]:checked').val();
        let selectedMods = $('.grant_mod_cb:checked').map(function() { return $(this).val(); }).get();

        $.post('/api/v1/privileged-access', {
            user_id: $('#user_id').val(),
            user_type: $('#user_type').val(),
            scope_mode: scopeMode,
            allowed_modules: selectedMods
        }, function(res) {
            alert(res.message);
            $('#user_id').val(null).trigger('change');
            $('#user_type').val('');
            $('.grant_mod_cb').prop('checked', false);
            loadPrivilegedUsers();
        }).fail(xhr => alert(xhr.responseJSON?.message || 'Failed to grant access.'));
    });

    // Open Edit Modal
    $(document).on('click', '.edit-priv-btn', function() {
        let id = $(this).data('id');
        let item = PRIVILEGED_LIST.find(x => x.id == id);
        if (!item) return;

        $('#edit_priv_id').val(id);
        $('#edit_priv_user_label').text(`${item.user_name} (${item.member_id})`);

        if (item.is_full_admin) {
            $('#edit_scope_all').prop('checked', true);
            $('#edit_modules_wrapper').hide();
            renderModuleCheckboxes('#edit_modules_list', 'edit_mod_cb', []);
        } else {
            $('#edit_scope_specific').prop('checked', true);
            $('#edit_modules_wrapper').show();
            renderModuleCheckboxes('#edit_modules_list', 'edit_mod_cb', item.allowed_modules_list || []);
        }
        $('#editModulesModal').modal('show');
    });

    $('#btnSaveEditedModules').click(function() {
        let id = $('#edit_priv_id').val();
        let scopeMode = $('input[name="edit_scope_mode"]:checked').val();
        let selectedMods = $('.edit_mod_cb:checked').map(function() { return $(this).val(); }).get();

        $.ajax({
            url: '/api/v1/privileged-access/' + id,
            type: 'PUT',
            data: { scope_mode: scopeMode, allowed_modules: selectedMods },
            success: function(res) {
                $('#editModulesModal').modal('hide');
                alert(res.message);
                loadPrivilegedUsers();
            },
            error: xhr => alert(xhr.responseJSON?.message || 'Update failed.')
        });
    });

    // Revoke
    $(document).on('click', '.revoke-btn', function() {
        if (!confirm("Revoke this user's privileged access?")) return;
        $.ajax({
            url: '/api/v1/privileged-access/' + $(this).data('id'),
            type: 'DELETE',
            success: function(res) { alert(res.message); loadPrivilegedUsers(); }
        });
    });
});
</script>
@endpush