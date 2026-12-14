@extends('layout.app')

@section('title', 'Generate Executive Commission Sheet')

@section('content')
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <link href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css"
        rel="stylesheet" />

    <style>
        .exec-gen-wrap {
            padding: 6px 4px;
        }

        @media (min-width: 768px) {
            .exec-gen-wrap {
                padding: 12px 10px;
            }
        }

        .exec-setup-card {
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            box-shadow: 0 4px 16px rgba(15, 23, 42, 0.06);
            overflow: hidden;
            background: #fff;
        }

        .exec-setup-header {
            background: linear-gradient(135deg, #0f172a 0%, #1d4ed8 100%);
            color: #fff;
            padding: 10px 12px;
        }

        .exec-setup-body {
            padding: 10px 10px 12px;
        }

        @media (min-width: 768px) {
            .exec-setup-header {
                padding: 14px 18px;
            }

            .exec-setup-body {
                padding: 18px;
            }
        }

        .exec-label {
            font-size: 0.82rem;
            font-weight: 600;
            margin-bottom: 4px;
            color: #1e293b;
        }

        .exec-setup-body .form-control,
        .exec-setup-body .form-select {
            min-height: 40px;
            font-size: 0.9rem;
            border-radius: 8px;
            padding: 0.35rem 0.65rem;
        }

        .select2-container--bootstrap-5 .select2-selection {
            min-height: 40px !important;
            padding-top: 0.25rem !important;
            border-radius: 8px !important;
            font-size: 0.9rem;
        }

        .period-toggle-group {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 6px;
        }

        .period-toggle-group .btn {
            border-radius: 8px !important;
            font-weight: 600;
            font-size: 0.8rem;
            padding: 0.45rem 0.35rem;
            white-space: nowrap;
        }
    </style>

    <div class="container-fluid exec-gen-wrap">
        <div class="exec-setup-card w-100">
            <div class="exec-setup-header d-flex align-items-center justify-content-between flex-wrap gap-1">
                <div>
                    <h6 class="mb-0 fw-bold">
                        <i class="fa-solid fa-crown me-1"></i>Generate Executive Commission Sheet
                    </h6>
                    <div class="small opacity-75" style="font-size: 0.76rem;">
                        Founder Member &amp; Above (Position &gt; 12) — Company Collection Statement
                    </div>
                </div>
                <span id="execRoleBadge" class="badge bg-warning text-dark px-2 py-1 rounded-pill d-none"
                    style="font-size: 0.72rem;"></span>
            </div>

            <div class="exec-setup-body">
                <div id="execInitLoader" class="text-center py-4">
                    <div class="spinner-border spinner-border-sm text-primary" role="status"></div>
                    <div class="mt-2 text-muted small">Loading executive access context...</div>
                </div>

                <div id="execSetupError" class="alert alert-danger d-none py-2 px-3 mb-2 rounded-3 small" role="alert">
                </div>

                <form id="execGenerateForm" class="d-none" novalidate>
                    <div class="row g-2 g-md-3">
                        <div class="col-12 col-md-6">
                            <label for="exec_company_id" class="exec-label">
                                Select Company
                                <span id="execCompanyLock" class="badge bg-secondary-subtle text-secondary ms-1 d-none">
                                    <i class="fa-solid fa-lock me-1"></i>Locked
                                </span>
                            </label>
                            <select id="exec_company_id" name="company_id" class="form-select">
                                <option value="">-- All Companies --</option>
                            </select>
                            <div id="execCompanyHelp" class="form-text mt-1" style="font-size: 0.74rem;">
                                Blank chhodne par selected member ki sabhi eligible companies ka sheet banega.
                            </div>
                        </div>

                        <div class="col-12 col-md-6">
                            <label for="exec_member_id" class="exec-label">
                                Select Executive Member (Position &gt; 12) <span class="text-danger">*</span>
                                <span id="execMemberLock" class="badge bg-secondary-subtle text-secondary ms-1 d-none">
                                    <i class="fa-solid fa-lock me-1"></i>Locked
                                </span>
                            </label>
                            <select id="exec_member_id" name="member_id" class="form-select" required>
                                <option value="">Search Founder Member / Executive Director...</option>
                            </select>
                        </div>

                        <div class="col-12 col-lg-5">
                            <label class="exec-label d-block">Period Filter</label>
                            <div class="period-toggle-group" role="group">
                                <input type="radio" class="btn-check" name="period_type" id="ept_all_time"
                                    value="all_time" checked>
                                <label class="btn btn-outline-primary" for="ept_all_time">
                                    <i class="fa-solid fa-infinity me-1"></i>All Time
                                </label>

                                <input type="radio" class="btn-check" name="period_type" id="ept_date_range"
                                    value="date_range">
                                <label class="btn btn-outline-primary" for="ept_date_range">
                                    <i class="fa-regular fa-calendar-days me-1"></i>Date
                                </label>

                                <input type="radio" class="btn-check" name="period_type" id="ept_month_range"
                                    value="month_range">
                                <label class="btn btn-outline-primary" for="ept_month_range">
                                    <i class="fa-solid fa-calendar-week me-1"></i>Month
                                </label>
                            </div>
                        </div>

                        <div class="col-12 col-lg-7 d-flex align-items-end">
                            <div id="execAllTimeBox" class="alert alert-light border py-2 px-2 mb-0 w-100 small text-muted"
                                style="font-size: 0.8rem;">
                                <i class="fa-solid fa-circle-info text-primary me-1"></i>
                                Selected period ke sabhi active receipts par designation commission calculate hoga.
                            </div>

                            <div id="execDateRangeBox" class="row g-2 w-100 m-0 d-none">
                                <div class="col-6 ps-0">
                                    <label for="exec_date_from" class="exec-label">Date From <span
                                            class="text-danger">*</span></label>
                                    <input type="date" id="exec_date_from" name="date_from" class="form-control">
                                </div>
                                <div class="col-6 pe-0">
                                    <label for="exec_date_to" class="exec-label">Date To <span
                                            class="text-danger">*</span></label>
                                    <input type="date" id="exec_date_to" name="date_to" class="form-control">
                                </div>
                            </div>

                            <div id="execMonthRangeBox" class="row g-2 w-100 m-0 d-none">
                                <div class="col-6 ps-0">
                                    <label for="exec_month_from" class="exec-label">Month From <span
                                            class="text-danger">*</span></label>
                                    <input type="month" id="exec_month_from" name="month_from" class="form-control">
                                </div>
                                <div class="col-6 pe-0">
                                    <label for="exec_month_to" class="exec-label">Month To <span
                                            class="text-danger">*</span></label>
                                    <input type="month" id="exec_month_to" name="month_to" class="form-control">
                                </div>
                            </div>
                        </div>

                        <div class="col-12 mt-2 mt-md-3">
                            <div class="d-grid d-md-flex justify-content-md-end">
                                <button type="submit" id="btnExecGenerate"
                                    class="btn btn-primary fw-semibold px-4 py-2 rounded-3">
                                    <i class="fa-solid fa-wand-magic-sparkles me-2"></i>Generate Executive Sheet
                                </button>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    <script>
        (function($) {
            'use strict';

            function getPortalPrefix() {
                const path = window.location.pathname.toLowerCase();
                if (path.startsWith('/member/')) return 'member';
                if (path.startsWith('/employee/')) return 'employee';
                if (path.startsWith('/ceo/')) return 'ceo';
                return 'admin';
            }

            function getAuthToken() {
                const portal = getPortalPrefix();
                if (portal === 'member') return localStorage.getItem('mem_token') || localStorage.getItem(
                    'member_token') || '';
                if (portal === 'employee') return localStorage.getItem('emp_token') || localStorage.getItem(
                    'admin_token') || '';
                return localStorage.getItem('admin_token') || localStorage.getItem('emp_token') || localStorage.getItem(
                    'mem_token') || localStorage.getItem('member_token') || '';
            }



            const portalPrefix = getPortalPrefix();
            const authToken = getAuthToken();

            function showError(msg) {
                $('#execSetupError').text(msg).removeClass('d-none');
            }

            function clearError() {
                $('#execSetupError').addClass('d-none').text('');
            }

            function initExecSelect2() {
                if ($('#exec_member_id').hasClass('select2-hidden-accessible')) {
                    $('#exec_member_id').select2('destroy');
                }

                $('#exec_member_id').select2({
                    theme: 'bootstrap-5',
                    width: '100%',
                    placeholder: 'Search Executive Member (Position > 12)...',
                    allowClear: true,
                    ajax: {
                        url: '/api/v1/executive-commission-sheet/members',
                        dataType: 'json',
                        delay: 250,
                        headers: {
                            'Authorization': 'Bearer ' + authToken,
                            'Accept': 'application/json'
                        },
                        data: function(params) {
                            return {
                                q: params.term || '',
                                company_id: $('#exec_company_id').val() || ''
                            };
                        },
                        processResults: function(res) {
                            return {
                                results: (res && res.results) ? res.results : []
                            };
                        },
                        cache: true
                    }
                });
            }

            $('input[name="period_type"]').on('change', function() {
                const val = $(this).val();
                clearError();
                $('#execAllTimeBox').toggleClass('d-none', val !== 'all_time');
                $('#execDateRangeBox').toggleClass('d-none', val !== 'date_range');
                $('#execMonthRangeBox').toggleClass('d-none', val !== 'month_range');
            });

            $('#exec_company_id').on('change', function() {
                if (!$('#exec_member_id').prop('disabled')) {
                    $('#exec_member_id').val(null).trigger('change');
                }
            });

            $(document).ready(function() {
                if (!authToken) {
                    $('#execInitLoader').addClass('d-none');
                    showError('Session token not found. Please login again.');
                    return;
                }

                const today = new Date();
                const yyyy = today.getFullYear();
                const mm = String(today.getMonth() + 1).padStart(2, '0');
                const dd = String(today.getDate()).padStart(2, '0');
                $('#exec_date_from').val(`${yyyy}-${mm}-01`);
                $('#exec_date_to').val(`${yyyy}-${mm}-${dd}`);
                $('#exec_month_from').val(`${yyyy}-${mm}`);
                $('#exec_month_to').val(`${yyyy}-${mm}`);

                $.ajax({
                    url: '/api/v1/executive-commission-sheet/init-context',
                    method: 'GET',
                    headers: {
                        'Authorization': 'Bearer ' + authToken,
                        'Accept': 'application/json'
                    },
                    success: function(res) {
                        $('#execInitLoader').addClass('d-none');
                        if (!res || res.status !== 'success') {
                            showError((res && res.message) || 'Failed to load setup context.');
                            return;
                        }

                        const ctx = res.data;
                        const $comp = $('#exec_company_id');
                        $comp.empty();
                        if (ctx.can_select_all_companies) {
                            $comp.append('<option value="">-- All Companies --</option>');
                        }
                        (ctx.companies || []).forEach(function(c) {
                            const label = c.company_code ?
                                `${c.company_name} (${c.company_code})` : c.company_name;
                            $comp.append(`<option value="${c.id}">${label}</option>`);
                        });

                        $('#execRoleBadge').text('Position > 12').removeClass('d-none');

                        if (ctx.locked_company_id) {
                            $comp.val(String(ctx.locked_company_id)).prop('disabled', true);
                            $('#execCompanyLock').removeClass('d-none');
                            $('#execCompanyHelp').addClass('d-none');
                        }

                        initExecSelect2();

                        if (ctx.is_member && ctx.locked_member) {
                            const opt = new Option(ctx.locked_member.label, ctx.locked_member
                                .member_id, true, true);
                            $('#exec_member_id').append(opt).trigger('change');
                            $('#exec_member_id').prop('disabled', true);
                            $('#execMemberLock').removeClass('d-none');
                        }

                        $('#execGenerateForm').removeClass('d-none');
                    },
                    error: function(xhr) {
                        $('#execInitLoader').addClass('d-none');
                        showError((xhr.responseJSON && xhr.responseJSON.message) ||
                            'Unable to load setup.');
                    }
                });
            });

            $('#execGenerateForm').on('submit', function(e) {
                e.preventDefault();
                clearError();

                const companyId = $('#exec_company_id').val() || '';
                const memberId = $('#exec_member_id').val() || '';
                const periodType = $('input[name="period_type"]:checked').val() || 'all_time';

                if (!memberId) {
                    showError('Please select an Executive Member.');
                    return;
                }

                const params = new URLSearchParams();
                if (companyId) params.set('company_id', companyId);
                params.set('member_id', memberId);
                params.set('period_type', periodType);

                if (periodType === 'date_range') {
                    const dFrom = $('#exec_date_from').val();
                    const dTo = $('#exec_date_to').val();
                    if (!dFrom || !dTo) return showError('Please select both Date From and Date To.');
                    if (dFrom > dTo) return showError('Date From cannot be greater than Date To.');
                    params.set('date_from', dFrom);
                    params.set('date_to', dTo);
                } else if (periodType === 'month_range') {
                    const mFrom = $('#exec_month_from').val();
                    const mTo = $('#exec_month_to').val();
                    if (!mFrom || !mTo) return showError('Please select both Month From and Month To.');
                    if (mFrom > mTo) return showError('Month From cannot be greater than Month To.');
                    params.set('month_from', mFrom);
                    params.set('month_to', mTo);
                }

                window.location.href = `/${portalPrefix}/executive-commission-sheet/view?${params.toString()}`;
            });
        })(jQuery);
    </script>
@endpush
