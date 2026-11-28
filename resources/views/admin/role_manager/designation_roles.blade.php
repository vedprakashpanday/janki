@extends('layout.app')

@section('content')
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<style>
    .select2-container .select2-selection--single { height: 38px; padding-top: 4px; border-color: #cbd5e1; border-radius: 6px; }
</style>

<div class="container-fluid p-0">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center mb-3 gap-2">
        <div>
            <h4 class="fw-bold mb-0" style="color: var(--sidebar-bg);"><i class="fas fa-id-badge me-2 text-info"></i> Designation-Based Access (DBAC)</h4>
            <small class="text-muted">Permissions set here automatically apply to all employees with that Designation.</small>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ url(request()->segment(1) . '/role-manager') }}" class="btn btn-primary btn-sm fw-bold">
                <i class="fas fa-crown me-1"></i> Grade (GBAC)
            </a>
            <a href="{{ url(request()->segment(1) . '/role-manager/employee') }}" class="btn btn-warning btn-sm fw-bold">
                <i class="fas fa-user-shield me-1"></i> Individual Exceptions
            </a>
        </div>
    </div>

    <div class="card shadow-sm border-0 mb-3 rounded-3">
        <div class="card-body bg-light">
            <div class="row g-2 align-items-end">
                <div class="col-12 col-md-5">
                    <label class="form-label fw-bold text-secondary small">Select Designation</label>
                    <select id="dbac_designation_select" class="form-control"></select>
                </div>
                <div class="col-12 col-md-3">
                    <button type="button" class="btn btn-info text-white w-100 fw-bold" id="load_desig_matrix_btn" disabled>
                        <i class="fas fa-cogs me-1"></i> Load Matrix
                    </button>
                </div>
            </div>
        </div>
    </div>

    <div id="designation_matrix_area" style="display: none;">
        @include('admin.role_manager._matrix_ui')
    </div>
</div>

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
$(document).ready(function() {
    $('#dbac_designation_select').select2({
        placeholder: 'Search Designation...',
        ajax: {
            url: '/api/v1/role-manager/dropdown/designations',
            dataType: 'json',
            delay: 250,
            data: params => ({ q: params.term }),
            processResults: data => ({ results: data.results })
        }
    });

    $('#dbac_designation_select').on('change', function() {
        $('#load_desig_matrix_btn').prop('disabled', !$(this).val());
    });

    $('#load_desig_matrix_btn').on('click', function() {
        let desigId = $('#dbac_designation_select').val();
        let btn = $(this), orig = btn.html();
        btn.html('<i class="fas fa-spinner fa-spin"></i> Loading...').prop('disabled', true);

        $.post('/api/v1/role-manager/designation-matrix/load', {
            designation_id: desigId,
            _token: $('meta[name="csrf-token"]').attr('content')
        }, function(res) {
            if (res.status === 'success') {
                $('#designation_matrix_area').slideDown();
                window.renderPermissionMatrix(res, {
                    saveBtnId: 'save_designation_btn',
                    saveBtnText: 'Save Designation Permissions'
                });
            } else {
                alert(res.message);
            }
        }).always(() => btn.html(orig).prop('disabled', false));
    });

    $(document).on('click', '#save_designation_btn', function() {
        let desigId = $('#dbac_designation_select').val();
        let selectedPerms = window.getSelectedMatrixPermissions();
        let btn = $(this), orig = btn.html();
        btn.html('<i class="fas fa-spinner fa-spin"></i> Saving...').prop('disabled', true);

        $.post('/api/v1/role-manager/designation-matrix/save', {
            designation_id: desigId,
            permissions: selectedPerms,
            _token: $('meta[name="csrf-token"]').attr('content')
        }, function(res) {
            alert((res.status === 'success' ? '✅ ' : '❌ ') + res.message);
        }).always(() => btn.html(orig).prop('disabled', false));
    });
});
</script>
@endpush
@endsection