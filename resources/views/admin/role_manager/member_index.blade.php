@extends('layout.app')

@section('content')
<div class="container-fluid p-0">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center mb-3 gap-2">
        <div>
            <h4 class="fw-bold text-success mb-0"><i class="fas fa-crown me-2"></i> Member Master Grade Setup</h4>
            <small class="text-muted">Permissions set here automatically apply to all members in that Grade.</small>
        </div>
        <a href="{{ url(request()->segment(1) . '/role-manager/member') }}" class="btn btn-warning btn-sm fw-bold">
            <i class="fas fa-user-shield me-1"></i> Member Exceptions
        </a>
    </div>

    <div class="card shadow-sm border-0 mb-3 rounded-3">
        <div class="card-body bg-light">
            <div class="row g-2 align-items-end">
                <div class="col-12 col-md-4">
                    <label class="form-label fw-bold text-secondary small">Select Member Grade</label>
                    <select id="master_grade_select" class="form-select border-success">
                        <option value="">-- Select Grade --</option>
                        <option value="Member Grade A">Member Grade A</option>
                        <option value="Member Grade B">Member Grade B</option>
                        <option value="Member Grade C">Member Grade C</option>
                    </select>
                </div>
                <div class="col-12 col-md-3">
                    <button type="button" class="btn btn-success w-100 fw-bold" id="load_grade_matrix_btn" disabled>
                        <i class="fas fa-cogs me-1"></i> Load Matrix
                    </button>
                </div>
            </div>
        </div>
    </div>

    <div id="grade_matrix_area" style="display: none;">
        @include('admin.role_manager._matrix_ui')
    </div>
</div>

@push('scripts')
<script>
$(document).ready(function() {
    $('#master_grade_select').on('change', function() {
        $('#load_grade_matrix_btn').prop('disabled', !$(this).val());
    });

    $('#load_grade_matrix_btn').on('click', function() {
        let roleName = $('#master_grade_select').val();
        let btn = $(this), orig = btn.html();
        btn.html('<i class="fas fa-spinner fa-spin"></i> Loading...').prop('disabled', true);

        $.post('/api/v1/role-manager/grade-matrix/load', {
            role_name: roleName,
            _token: $('meta[name="csrf-token"]').attr('content')
        }, function(res) {
            if (res.status === 'success') {
                $('#grade_matrix_area').slideDown();
                window.renderPermissionMatrix(res, {
                    saveBtnId: 'save_grade_btn',
                    saveBtnText: 'Save Member Grade Defaults'
                });
            } else {
                alert(res.message);
            }
        }).always(() => btn.html(orig).prop('disabled', false));
    });

    $(document).on('click', '#save_grade_btn', function() {
        let roleName = $('#master_grade_select').val();
        let selectedPerms = window.getSelectedMatrixPermissions();
        let btn = $(this), orig = btn.html();
        btn.html('<i class="fas fa-spinner fa-spin"></i> Saving...').prop('disabled', true);

        $.post('/api/v1/role-manager/grade-matrix/save', {
            role_name: roleName,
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