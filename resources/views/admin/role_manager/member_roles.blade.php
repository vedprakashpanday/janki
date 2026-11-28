@extends('layout.app')

@section('content')
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<style>
    .select2-container--default .select2-selection--multiple { border: 1px solid #cbd5e1; border-radius: 6px; min-height: 38px; }
    .filter-label { font-size: 12px; font-weight: bold; color: var(--sidebar-bg); }
    .action-links a { text-decoration: none; font-size: 11px; margin-left: 4px; }
</style>

<div class="container-fluid p-0">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center mb-3 gap-2">
        <div>
            <h4 class="fw-bold text-success mb-0"><i class="fas fa-users-cog me-2"></i> Member Role &amp; Exception Manager</h4>
            <small class="text-muted">View combined permissions or assign bulk exceptions to Members.</small>
        </div>
        <a href="{{ url(request()->segment(1) . '/role-manager/member-grades') }}" class="btn btn-success btn-sm fw-bold">
            <i class="fas fa-crown me-1"></i> Member Grades
        </a>
    </div>

    <div class="card shadow-sm border-0 mb-3 rounded-3">
        <div class="card-body bg-light">
            <h6 class="mb-3 text-success border-bottom pb-2 small fw-bold"><i class="fas fa-filter me-1"></i> Target Member Selection</h6>
            <div class="row g-2">
                <div class="col-12 col-sm-6 col-lg-2"><label class="filter-label">1. Company</label><select id="filter_company" class="form-control select2" multiple="multiple"></select></div>
                <div class="col-12 col-sm-6 col-lg-2"><label class="filter-label">2. Branch</label><select id="filter_branch" class="form-control select2" multiple="multiple" disabled></select></div>
                <div class="col-12 col-sm-6 col-lg-3"><label class="filter-label">3. Department</label><select id="filter_department" class="form-control select2" multiple="multiple" disabled></select></div>
                <div class="col-12 col-sm-6 col-lg-2"><label class="filter-label">4. Designation</label><select id="filter_designation" class="form-control select2" multiple="multiple" disabled></select></div>
                <div class="col-12 col-lg-3">
                    <div class="d-flex justify-content-between"><label class="filter-label">5. Member(s)</label><div class="action-links"><a href="#" class="text-success fw-bold select-all-btn" data-target="#filter_member" data-endpoint="/targets">All</a>|<a href="#" class="text-danger clear-all-btn" data-target="#filter_member">Clear</a></div></div>
                    <select id="filter_member" class="form-control select2" multiple="multiple" disabled></select>
                </div>
            </div>
            <div class="mt-3 text-end">
                <button type="button" class="btn btn-warning btn-sm fw-bold" id="reset_filters"><i class="fas fa-sync me-1"></i> Reset</button>
                <button type="button" class="btn btn-success btn-sm px-4 fw-bold" id="load_permissions_btn" disabled><i class="fas fa-cogs me-1"></i> Load Permissions</button>
            </div>
        </div>
    </div>

    <div id="permission_matrix_area" style="display: none;">
        @include('admin.role_manager._matrix_ui')
    </div>
</div>

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
$(document).ready(function() {
    const PAGE_TYPE = 'member';
    const API_BASE = '/api/v1/role-manager/dropdown';

    function getParams() {
        return {
            type: PAGE_TYPE,
            company_ids: $('#filter_company').val() || [],
            branch_ids: $('#filter_branch').val() || [],
            department_ids: $('#filter_department').val() || [],
            designation_ids: $('#filter_designation').val() || []
        };
    }

    function initSelect2(id, endpoint) {
        $(id).select2({
            width: '100%',
            ajax: {
                url: API_BASE + endpoint, dataType: 'json', delay: 250,
                data: params => { let d = getParams(); d.q = params.term; return d; },
                processResults: data => ({ results: data.results })
            }
        });
    }

    initSelect2('#filter_company', '/companies');

    $('#filter_company').on('change', function() {
        $('#filter_branch').empty().prop('disabled', false);
        $('#filter_department, #filter_designation, #filter_member').empty().prop('disabled', true);
        initSelect2('#filter_branch', '/branches');
    });
    $('#filter_branch').on('change', function() {
        $('#filter_department').empty().prop('disabled', false);
        $('#filter_designation, #filter_member').empty().prop('disabled', true);
        initSelect2('#filter_department', '/departments');
    });
    $('#filter_department').on('change', function() {
        $('#filter_designation').empty().prop('disabled', false);
        $('#filter_member').empty().prop('disabled', true);
        initSelect2('#filter_designation', '/designations');
    });
    $('#filter_designation').on('change', function() {
        $('#filter_member').empty().prop('disabled', false);
        initSelect2('#filter_member', '/targets');
    });
    $('#filter_member').on('change', function() {
        $('#load_permissions_btn').prop('disabled', !($(this).val() && $(this).val().length > 0));
    });

    $('.select-all-btn').on('click', function(e) {
        e.preventDefault();
        let selectEl = $($(this).data('target'));
        if (selectEl.prop('disabled')) return;
        let link = $(this), orig = link.text(); link.text('...');
        $.get(API_BASE + $(this).data('endpoint'), getParams(), function(res) {
            if (res && res.results) {
                selectEl.empty();
                res.results.forEach(item => selectEl.append(new Option(item.text, item.id, true, true)));
                selectEl.trigger('change');
            }
        }).always(() => link.text(orig));
    });

    $('.clear-all-btn').on('click', function(e) {
        e.preventDefault();
        $($(this).data('target')).val(null).trigger('change');
    });
    $('#reset_filters').on('click', () => $('#filter_company').val(null).trigger('change'));

    $('#load_permissions_btn').on('click', function() {
        let targetIds = $('#filter_member').val();
        let btn = $(this), orig = btn.html();
        btn.html('<i class="fas fa-spinner fa-spin"></i> Loading...').prop('disabled', true);

        $.post('/api/v1/role-manager/matrix/load', {
            target_ids: targetIds,
            type: PAGE_TYPE,
            _token: $('meta[name="csrf-token"]').attr('content')
        }, function(res) {
            if (res.status === 'success') {
                $('#permission_matrix_area').slideDown();
                window.renderPermissionMatrix(res, {
                    saveBtnId: 'save_exceptions_btn',
                    saveBtnText: targetIds.length > 1 ? 'Apply Bulk Permissions' : 'Save Member Permissions'
                });
            } else {
                alert('❌ ' + res.message);
            }
        }).always(() => btn.html(orig).prop('disabled', false));
    });

    $(document).on('click', '#save_exceptions_btn', function() {
        let targetIds = $('#filter_member').val();
        let selectedPerms = window.getSelectedMatrixPermissions();
        let saveMode = targetIds.length > 1 ? $('input[name="bulk_save_mode"]:checked').val() : 'replace';
        let btn = $(this), orig = btn.html();
        btn.html('<i class="fas fa-spinner fa-spin"></i> Saving...').prop('disabled', true);

        $.post('/api/v1/role-manager/matrix/save', {
            target_ids: targetIds,
            permissions: selectedPerms,
            save_mode: saveMode,
            type: PAGE_TYPE,
            _token: $('meta[name="csrf-token"]').attr('content')
        }, function(res) {
            alert((res.status === 'success' ? '✅ ' : '❌ ') + res.message);
        }).always(() => btn.html(orig).prop('disabled', false));
    });
});
</script>
@endpush
@endsection