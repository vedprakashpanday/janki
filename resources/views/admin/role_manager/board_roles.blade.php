@extends('layout.app')

@section('content')
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <style>
        .select2-container--default .select2-selection--multiple {
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            min-height: 38px;
        }

        .filter-label {
            font-size: 12px;
            font-weight: bold;
            color: var(--sidebar-bg);
        }
    </style>

    <div class="container-fluid p-0">
        <div
            class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center mb-3 gap-2">
            <div>
                <h4 class="fw-bold mb-0" style="color: var(--sidebar-bg);">
                    <i class="fas fa-crown me-2 text-warning"></i> CEO &amp; Director Permission Manager
                </h4>
                <small class="text-muted">Assign exact module &amp; page permissions to CEOs (All Companies) and Directors
                    (Own Company).</small>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <a href="{{ url(request()->segment(1) . '/role-manager/employee') }}"
                    class="btn btn-outline-primary btn-sm fw-bold">
                    <i class="fas fa-users me-1"></i> Employee Roles
                </a>
            </div>
        </div>

        <div class="card shadow-sm border-0 mb-3 rounded-3">
            <div class="card-body bg-light">
                <div class="row g-2 align-items-end">
                    <div class="col-12 col-md-3">
                        <label class="filter-label">1. Select Board Role</label>
                       <select id="board_type" class="form-select form-select-sm fw-bold">
                            <option value="ceo">CEO (Super Admin)</option>
                            <option value="director">Company Director</option>
                            <option value="delegated_admin">Special Admin (Delegated Staff)</option>
                        </select>

                    </div>

                    <div class="col-12 col-md-3" id="company_filter_wrap" style="display: none;">
                        <label class="filter-label">2. Filter by Company (Optional)</label>
                        <select id="filter_company" class="form-control select2" multiple="multiple"></select>
                    </div>

                    <div class="col-12 col-md-4">
                        <label class="filter-label" id="target_label">2. Select CEO(s)</label>
                        <select id="filter_board_users" class="form-control select2" multiple="multiple"></select>
                    </div>

                    <div class="col-12 col-md-2 text-end">
                        <button type="button" class="btn btn-primary btn-sm w-100 fw-bold" id="load_permissions_btn"
                            disabled>
                            <i class="fas fa-cogs me-1"></i> Load Matrix
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <div id="permission_matrix_area" style="display: none;">
            @include('admin.role_manager._matrix_ui')
        </div>
    </div>

    @push('scripts')
        <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
        <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
        <script>
            $(document).ready(function() {
                const apiToken = localStorage.getItem('admin_token');
                if (!apiToken) window.location.href = '/admin/login';

                $.ajaxSetup({
                    headers: {
                        'Authorization': 'Bearer ' + apiToken
                    }
                });

                const API_BASE = '/api/v1/role-manager/dropdown';

                function initCompanySelect() {
                    $('#filter_company').select2({
                        width: '100%',
                        placeholder: 'All Companies',
                        ajax: {
                            url: API_BASE + '/companies',
                            dataType: 'json',
                            delay: 250,
                            data: params => ({
                                q: params.term
                            }),
                            processResults: data => ({
                                results: data.results
                            })
                        }
                    });
                }

                function initBoardUsersSelect() {
                    const type = $('#board_type').val();
                    $('#filter_board_users').empty().select2({
                        width: '100%',
                        placeholder: type === 'ceo'
                            ? 'Select CEO(s)...'
                            : (type === 'director' ? 'Select Director(s)...' : 'Select Special Admin User(s)...'),

                        ajax: {
                            url: API_BASE + '/targets',
                            dataType: 'json',
                            delay: 250,
                            data: params => ({
                                type: type,
                                company_ids: type === 'director' ? ($('#filter_company').val() || []) :
                                    [],
                                q: params.term
                            }),
                            processResults: data => ({
                                results: data.results
                            })
                        }
                    });
                }

                initCompanySelect();
                initBoardUsersSelect();

                $('#board_type').on('change', function() {
                    const type = $(this).val();
                    $('#permission_matrix_area').hide();
                    $('#load_permissions_btn').prop('disabled', true);

                  if (type === 'director') {
                        $('#company_filter_wrap').show();
                        $('#target_label').text('3. Select Director(s)');
                    } else if (type === 'delegated_admin') {
                        $('#company_filter_wrap').hide();
                        $('#filter_company').val(null).trigger('change');
                        $('#target_label').text('2. Select Special Admin User(s)');
                    } else {
                        $('#company_filter_wrap').hide();
                        $('#filter_company').val(null).trigger('change');
                        $('#target_label').text('2. Select CEO(s)');
                    }

                    initBoardUsersSelect();
                });

                $('#filter_company').on('change', function() {
                    initBoardUsersSelect();
                });

                $('#filter_board_users').on('change', function() {
                    $('#load_permissions_btn').prop('disabled', !($(this).val() && $(this).val().length > 0));
                });

                $('#load_permissions_btn').on('click', function() {
                    const targetIds = $('#filter_board_users').val();
                    const type = $('#board_type').val();
                    const btn = $(this),
                        orig = btn.html();
                    btn.html('<i class="fas fa-spinner fa-spin"></i> Loading...').prop('disabled', true);

                    $.post('/api/v1/role-manager/matrix/load', {
                        target_ids: targetIds,
                        type: type
                    }, function(res) {
                        if (res.status === 'success') {
                            $('#permission_matrix_area').slideDown();
                            window.renderPermissionMatrix(res, {
                                saveBtnId: 'save_board_perms_btn',
                                saveBtnText: targetIds.length > 1 ? 'Apply Bulk Permissions' :
                                    'Save Permissions'
                            });
                        } else {
                            Swal.fire('Error', res.message, 'error');
                        }
                    }).fail(xhr => {
                        Swal.fire('Error', xhr.responseJSON ? xhr.responseJSON.message :
                            'Failed to load matrix', 'error');
                    }).always(() => btn.html(orig).prop('disabled', false));
                });

                $(document).on('click', '#save_board_perms_btn', function() {
                    const targetIds = $('#filter_board_users').val();
                    const type = $('#board_type').val();
                    const selectedPerms = window.getSelectedMatrixPermissions();
                    const saveMode = targetIds.length > 1 ? $('input[name="bulk_save_mode"]:checked').val() :
                        'replace';

                    const btn = $(this),
                        orig = btn.html();
                    btn.html('<i class="fas fa-spinner fa-spin"></i> Saving...').prop('disabled', true);

                    $.post('/api/v1/role-manager/matrix/save', {
                        target_ids: targetIds,
                        permissions: selectedPerms,
                        save_mode: saveMode,
                        type: type
                    }, function(res) {
                        Swal.fire({
                            icon: 'success',
                            title: 'Saved!',
                            text: res.message,
                            timer: 1800,
                            showConfirmButton: false
                        });
                    }).fail(xhr => {
                        Swal.fire('Error', xhr.responseJSON ? xhr.responseJSON.message :
                            'Failed to save permissions', 'error');
                    }).always(() => btn.html(orig).prop('disabled', false));
                });
            });
        </script>
    @endpush
@endsection
