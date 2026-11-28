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
            <h4 class="fw-bold mb-0" style="color: var(--sidebar-bg);"><i class="fas fa-user-shield me-2 text-primary"></i> Employee Role &amp; Exception Manager</h4>
            <small class="text-muted">View combined Grade + Designation + Individual permissions or apply bulk permissions.</small>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ url(request()->segment(1) . '/role-manager') }}" class="btn btn-primary btn-sm fw-bold"><i class="fas fa-crown me-1"></i> Grade</a>
            <a href="{{ url(request()->segment(1) . '/role-manager/designation') }}" class="btn btn-info btn-sm text-white fw-bold"><i class="fas fa-id-badge me-1"></i> Designation</a>
        </div>
    </div>

    <div class="card shadow-sm border-0 mb-3 rounded-3">
        <div class="card-body bg-light">
            <h6 class="mb-3 text-primary border-bottom pb-2 small fw-bold"><i class="fas fa-filter me-1"></i> Target Employee Selection</h6>
            <div class="row g-2">
                <div class="col-12 col-sm-6 col-lg-2">
                    <div class="d-flex justify-content-between"><label class="filter-label">1. Company</label><div class="action-links"><a href="#" class="text-success fw-bold select-all-btn" data-target="#filter_company" data-endpoint="/companies">All</a>|<a href="#" class="text-danger clear-all-btn" data-target="#filter_company">Clear</a></div></div>
                    <select id="filter_company" class="form-control select2" multiple="multiple"></select>
                </div>
                <div class="col-12 col-sm-6 col-lg-2">
                    <div class="d-flex justify-content-between"><label class="filter-label">2. Branch</label><div class="action-links"><a href="#" class="text-success fw-bold select-all-btn" data-target="#filter_branch" data-endpoint="/branches">All</a>|<a href="#" class="text-danger clear-all-btn" data-target="#filter_branch">Clear</a></div></div>
                    <select id="filter_branch" class="form-control select2" multiple="multiple" disabled></select>
                </div>
                <div class="col-12 col-sm-6 col-lg-3">
                    <div class="d-flex justify-content-between"><label class="filter-label">3. Department</label><div class="action-links"><a href="#" class="text-success fw-bold select-all-btn" data-target="#filter_department" data-endpoint="/departments">All</a>|<a href="#" class="text-danger clear-all-btn" data-target="#filter_department">Clear</a></div></div>
                    <select id="filter_department" class="form-control select2" multiple="multiple" disabled></select>
                </div>
                <div class="col-12 col-sm-6 col-lg-2">
                    <div class="d-flex justify-content-between"><label class="filter-label">4. Designation</label><div class="action-links"><a href="#" class="text-success fw-bold select-all-btn" data-target="#filter_designation" data-endpoint="/designations">All</a>|<a href="#" class="text-danger clear-all-btn" data-target="#filter_designation">Clear</a></div></div>
                    <select id="filter_designation" class="form-control select2" multiple="multiple" disabled></select>
                </div>
                <div class="col-12 col-lg-3">
                    <div class="d-flex justify-content-between"><label class="filter-label">5. Employee(s)</label><div class="action-links"><a href="#" class="text-success fw-bold select-all-btn" data-target="#filter_employee" data-endpoint="/targets">All</a>|<a href="#" class="text-danger clear-all-btn" data-target="#filter_employee">Clear</a></div></div>
                    <select id="filter_employee" class="form-control select2" multiple="multiple" disabled></select>
                </div>
            </div>
            <div class="mt-3 text-end">
                <button type="button" class="btn btn-warning btn-sm fw-bold" id="reset_filters"><i class="fas fa-sync me-1"></i> Reset</button>
                <button type="button" class="btn btn-primary btn-sm px-4 fw-bold" id="load_permissions_btn" disabled><i class="fas fa-cogs me-1"></i> Load Permissions</button>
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
    const PAGE_TYPE = 'employee';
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
        $('#filter_department, #filter_designation, #filter_employee').empty().prop('disabled', true);
        initSelect2('#filter_branch', '/branches');
    });
    $('#filter_branch').on('change', function() {
        $('#filter_department').empty().prop('disabled', false);
        $('#filter_designation, #filter_employee').empty().prop('disabled', true);
        initSelect2('#filter_department', '/departments');
    });
    $('#filter_department').on('change', function() {
        $('#filter_designation').empty().prop('disabled', false);
        $('#filter_employee').empty().prop('disabled', true);
        initSelect2('#filter_designation', '/designations');
    });
    $('#filter_designation').on('change', function() {
        $('#filter_employee').empty().prop('disabled', false);
        initSelect2('#filter_employee', '/targets');
    });
    $('#filter_employee').on('change', function() {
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
        let el = $($(this).data('target'));
        if (!el.prop('disabled')) el.val(null).trigger('change');
    });
    $('#reset_filters').on('click', () => $('#filter_company').val(null).trigger('change'));

    $('#load_permissions_btn').on('click', function() {
        let employeeIds = $('#filter_employee').val();
        let btn = $(this), orig = btn.html();
        btn.html('<i class="fas fa-spinner fa-spin"></i> Loading...').prop('disabled', true);

        $.post('/api/v1/role-manager/matrix/load', {
            employee_ids: employeeIds,
            type: PAGE_TYPE,
            _token: $('meta[name="csrf-token"]').attr('content')
        }, function(res) {
            if (res.status === 'success') {
                $('#permission_matrix_area').slideDown();
                window.renderPermissionMatrix(res, {
                    saveBtnId: 'save_exceptions_btn',
                    saveBtnText: employeeIds.length > 1 ? 'Apply Bulk Permissions' : 'Save Employee Permissions'
                });
            } else {
                alert('❌ ' + res.message);
            }
        }).always(() => btn.html(orig).prop('disabled', false));
    });

    $(document).on('click', '#save_exceptions_btn', function() {
        let employeeIds = $('#filter_employee').val();
        let selectedPerms = window.getSelectedMatrixPermissions();
        let saveMode = employeeIds.length > 1 ? $('input[name="bulk_save_mode"]:checked').val() : 'replace';
        let btn = $(this), orig = btn.html();
        btn.html('<i class="fas fa-spinner fa-spin"></i> Saving...').prop('disabled', true);

        $.post('/api/v1/role-manager/matrix/save', {
            employee_ids: employeeIds,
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