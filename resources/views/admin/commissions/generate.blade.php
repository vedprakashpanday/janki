@extends('layout.app')

@section('title', 'Generate Associate Member Commission Sheet')

@section('content')
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <link href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css"
        rel="stylesheet" />

    <style>
        .cs-gen-wrap {
            padding: 6px 4px;
        }

        @media (min-width: 768px) {
            .cs-gen-wrap {
                padding: 12px 10px;
            }
        }

        .cs-setup-card {
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            box-shadow: 0 4px 16px rgba(15, 23, 42, 0.06);
            overflow: hidden;
            background: #fff;
        }

        .cs-setup-header {
            background: linear-gradient(135deg, #0f172a 0%, #1e3a8a 100%);
            color: #fff;
            padding: 10px 12px;
        }

        .cs-setup-body {
            padding: 10px 10px 12px;
        }

        @media (min-width: 768px) {
            .cs-setup-header {
                padding: 14px 18px;
            }

            .cs-setup-body {
                padding: 18px;
            }
        }

        .cs-label {
            font-size: 0.82rem;
            font-weight: 600;
            margin-bottom: 4px;
            color: #1e293b;
        }

        .cs-setup-body .form-control,
        .cs-setup-body .form-select {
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

        .sheet-type-tabs {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 6px;
            background: #f1f5f9;
            padding: 4px;
            border-radius: 10px;
            border: 1px solid #cbd5e1;
        }

        .sheet-type-tabs .btn {
            border: none !important;
            border-radius: 7px !important;
            font-weight: 700;
            font-size: 0.82rem;
            padding: 0.5rem 0.35rem;
            color: #334155;
            background: transparent;
            transition: all 0.15s ease;
        }

        .sheet-type-tabs .btn-check:checked+.btn {
            background: #1e3a8a;
            color: #ffffff;
            box-shadow: 0 2px 6px rgba(30, 58, 138, 0.28);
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

        .locked-badge {
            font-size: 0.68rem;
            vertical-align: middle;
        }
    </style>

    <div class="container-fluid cs-gen-wrap">
        <div class="cs-setup-card w-100">
            <div class="cs-setup-header d-flex align-items-center justify-content-between flex-wrap gap-1">
                <div>
                    <h6 class="mb-0 fw-bold">
                        <i class="fa-solid fa-file-invoice-dollar me-1"></i>Generate Commission Sheet
                    </h6>
                    <div class="small opacity-75" style="font-size: 0.76rem;">
                        Associate Member Commission &amp; Site Visit Statement
                    </div>
                </div>
                <span id="roleBadge" class="badge bg-light text-dark px-2 py-1 rounded-pill d-none"
                    style="font-size: 0.72rem;"></span>
            </div>

            <div class="cs-setup-body">
                {{-- Loading State --}}
                <div id="initLoader" class="text-center py-4">
                    <div class="spinner-border spinner-border-sm text-primary" role="status"></div>
                    <div class="mt-2 text-muted small">Loading access context...</div>
                </div>

                {{-- Error Alert --}}
                <div id="setupErrorAlert" class="alert alert-danger d-none py-2 px-3 mb-2 rounded-3 small" role="alert">
                </div>

                {{-- Filter Form --}}
                <form id="commissionGenerateForm" class="d-none" novalidate>

                    {{-- 3 Selection Tabs: Combined | Plot | Construction (Admin, Privileged Employee, Director, CEO ONLY) --}}
                    <div id="sheetTypeTabsWrap" class="mb-3 d-none">
                        <label class="form-label cs-label d-block">Sheet Type</label>
                        <div class="sheet-type-tabs" role="group" aria-label="Commission Sheet Type">
                            <input type="radio" class="btn-check" name="sheet_type" id="st_combined" value="combined">
                            <label class="btn" for="st_combined">
                                <i class="fa-solid fa-layer-group me-1"></i>Combined
                            </label>

                            <input type="radio" class="btn-check" name="sheet_type" id="st_plot" value="plot" checked>
                            <label class="btn" for="st_plot">
                                <i class="fa-solid fa-map-location-dot me-1"></i>Plot
                            </label>

                            <input type="radio" class="btn-check" name="sheet_type" id="st_construction"
                                value="construction">
                            <label class="btn" for="st_construction">
                                <i class="fa-solid fa-helmet-safety me-1"></i>Construction
                            </label>
                        </div>
                    </div>

                    <div class="row g-2 g-md-3">
                        {{-- 1. Select Company --}}
                        <div class="col-12 col-md-6">
                            <label for="company_id" class="form-label cs-label">
                                Select Company
                                <span id="companyLockBadge"
                                    class="badge bg-secondary-subtle text-secondary locked-badge ms-1 d-none">
                                    <i class="fa-solid fa-lock me-1"></i>Locked
                                </span>
                            </label>
                            <select id="company_id" name="company_id" class="form-select">
                                <option value="">-- All Companies (Company-Wise Sheet) --</option>
                            </select>
                            <div id="companyHelpText" class="form-text mt-1" style="font-size: 0.74rem;">
                                Blank chhodne par member ki saari registered companies ka company-wise sheet banega.
                            </div>
                        </div>

                        {{-- 2. Select Associate Member (Select2) --}}
                        <div class="col-12 col-md-6">
                            <label for="member_id" class="form-label cs-label">
                                Select Associate Member <span class="text-danger">*</span>
                                <span id="memberLockBadge"
                                    class="badge bg-secondary-subtle text-secondary locked-badge ms-1 d-none">
                                    <i class="fa-solid fa-lock me-1"></i>Locked
                                </span>
                            </label>
                            <select id="member_id" name="member_id" class="form-select" required>
                                <option value="">Search by Name, Member ID or Mobile...</option>
                            </select>
                        </div>

                        {{-- 3. Period Filter Toggle --}}
                        <div class="col-12 col-lg-5">
                            <label class="form-label cs-label d-block">Period Filter</label>
                            <div class="period-toggle-group" role="group" aria-label="Period Filter Type">
                                <input type="radio" class="btn-check" name="period_type" id="pt_all_time" value="all_time"
                                    checked>
                                <label class="btn btn-outline-primary" for="pt_all_time">
                                    <i class="fa-solid fa-infinity me-1"></i>All Time
                                </label>

                                <input type="radio" class="btn-check" name="period_type" id="pt_date_range"
                                    value="date_range">
                                <label class="btn btn-outline-primary" for="pt_date_range">
                                    <i class="fa-regular fa-calendar-days me-1"></i>Date
                                </label>

                                <input type="radio" class="btn-check" name="period_type" id="pt_month_range"
                                    value="month_range">
                                <label class="btn btn-outline-primary" for="pt_month_range">
                                    <i class="fa-solid fa-calendar-week me-1"></i>Month
                                </label>
                            </div>
                        </div>

                        {{-- 4. Dynamic Period Inputs --}}
                        <div class="col-12 col-lg-7 d-flex align-items-end">
                            <div id="allTimeBox" class="alert alert-light border py-2 px-2 mb-0 w-100 small text-muted"
                                style="font-size: 0.8rem;">
                                <i class="fa-solid fa-circle-info text-primary me-1"></i>
                                Complete <strong>All-Time</strong> commission &amp; site visit statement generate hoga.
                            </div>

                            <div id="dateRangeBox" class="row g-2 w-100 m-0 d-none">
                                <div class="col-6 ps-0">
                                    <label for="date_from" class="form-label cs-label">Date From <span
                                            class="text-danger">*</span></label>
                                    <input type="date" id="date_from" name="date_from" class="form-control">
                                </div>
                                <div class="col-6 pe-0">
                                    <label for="date_to" class="form-label cs-label">Date To <span
                                            class="text-danger">*</span></label>
                                    <input type="date" id="date_to" name="date_to" class="form-control">
                                </div>
                            </div>

                            <div id="monthRangeBox" class="row g-2 w-100 m-0 d-none">
                                <div class="col-6 ps-0">
                                    <label for="month_from" class="form-label cs-label">Month From <span
                                            class="text-danger">*</span></label>
                                    <input type="month" id="month_from" name="month_from" class="form-control">
                                </div>
                                <div class="col-6 pe-0">
                                    <label for="month_to" class="form-label cs-label">Month To <span
                                            class="text-danger">*</span></label>
                                    <input type="month" id="month_to" name="month_to" class="form-control">
                                </div>
                            </div>
                        </div>

                        {{-- 5. Generate Button --}}
                        <div class="col-12 mt-2 mt-md-3">
                            <div class="d-grid d-md-flex justify-content-md-end">
                                <button type="submit" id="btnGenerateSheet"
                                    class="btn btn-primary fw-semibold px-4 py-2 rounded-3">
                                    <i class="fa-solid fa-wand-magic-sparkles me-2"></i>Generate Commission Sheet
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
            let canSwitchTabs = false;

            function showError(msg) {
                $('#setupErrorAlert').text(msg).removeClass('d-none');
            }

            function clearError() {
                $('#setupErrorAlert').addClass('d-none').text('');
            }

            function initMemberSelect2() {
                if ($('#member_id').hasClass('select2-hidden-accessible')) {
                    $('#member_id').select2('destroy');
                }

                $('#member_id').select2({
                    theme: 'bootstrap-5',
                    width: '100%',
                    placeholder: 'Search Associate Member by Name or ID...',
                    allowClear: true,
                    ajax: {
                        url: '/api/v1/commission-sheet/members',
                        dataType: 'json',
                        delay: 250,
                        headers: {
                            'Authorization': 'Bearer ' + authToken,
                            'Accept': 'application/json'
                        },
                        data: function(params) {
                            return {
                                q: params.term || '',
                                company_id: $('#company_id').val() || ''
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
                $('#allTimeBox').toggleClass('d-none', val !== 'all_time');
                $('#dateRangeBox').toggleClass('d-none', val !== 'date_range');
                $('#monthRangeBox').toggleClass('d-none', val !== 'month_range');
            });

            $('#company_id').on('change', function() {
                if (!$('#member_id').prop('disabled')) {
                    $('#member_id').val(null).trigger('change');
                }
            });

            $(document).ready(function() {
                if (!authToken) {
                    $('#initLoader').addClass('d-none');
                    showError('Session token not found. Please login again.');
                    return;
                }

                const today = new Date();
                const yyyy = today.getFullYear();
                const mm = String(today.getMonth() + 1).padStart(2, '0');
                const dd = String(today.getDate()).padStart(2, '0');
                $('#date_from').val(`${yyyy}-${mm}-01`);
                $('#date_to').val(`${yyyy}-${mm}-${dd}`);
                $('#month_from').val(`${yyyy}-${mm}`);
                $('#month_to').val(`${yyyy}-${mm}`);

                $.ajax({
                    url: '/api/v1/commission-sheet/init-context',
                    method: 'GET',
                    headers: {
                        'Authorization': 'Bearer ' + authToken,
                        'Accept': 'application/json'
                    },
                    success: function(res) {
                        $('#initLoader').addClass('d-none');
                        if (!res || res.status !== 'success') {
                            showError((res && res.message) || 'Failed to load setup context.');
                            return;
                        }

                        const ctx = res.data;
                        canSwitchTabs = !!ctx.can_switch_sheet_type;

                        if (canSwitchTabs) {
                            $('#sheetTypeTabsWrap').removeClass('d-none');
                        }

                        const $company = $('#company_id');
                        $company.empty();

                        if (ctx.can_select_all_companies) {
                            $company.append(
                                '<option value="">-- All Companies (Company-Wise Sheet) --</option>'
                            );
                        }

                        (ctx.companies || []).forEach(function(c) {
                            const label = c.company_code ?
                                `${c.company_name} (${c.company_code})` :
                                c.company_name;
                            $company.append(`<option value="${c.id}">${label}</option>`);
                        });

                        if (ctx.is_member) {
                            $('#roleBadge').text('Associate Member').removeClass('d-none');
                        } else if (ctx.is_admin_or_privileged) {
                            $('#roleBadge').text('Admin / Privileged').removeClass('d-none');
                        } else {
                            $('#roleBadge').text('Staff Portal').removeClass('d-none');
                        }

                        if (ctx.locked_company_id) {
                            $company.val(String(ctx.locked_company_id)).prop('disabled', true);
                            $('#companyLockBadge').removeClass('d-none');
                            $('#companyHelpText').addClass('d-none');
                        }

                        initMemberSelect2();

                        if (ctx.is_member && ctx.locked_member) {
                            const opt = new Option(ctx.locked_member.label, ctx.locked_member
                                .member_id, true, true);
                            $('#member_id').append(opt).trigger('change');
                            $('#member_id').prop('disabled', true);
                            $('#memberLockBadge').removeClass('d-none');
                        }

                        $('#commissionGenerateForm').removeClass('d-none');
                    },
                    error: function(xhr) {
                        $('#initLoader').addClass('d-none');
                        const msg = (xhr.responseJSON && xhr.responseJSON.message) ?
                            xhr.responseJSON.message :
                            'Unable to load Commission Sheet setup. Please refresh or re-login.';
                        showError(msg);
                    }
                });
            });

            $('#commissionGenerateForm').on('submit', function(e) {
                e.preventDefault();
                clearError();

                const companyId = $('#company_id').val() || '';
                const memberId = $('#member_id').val() || '';
                const periodType = $('input[name="period_type"]:checked').val() || 'all_time';
                const sheetType = canSwitchTabs ?
                    ($('input[name="sheet_type"]:checked').val() || 'plot') :
                    'combined';

                if (!memberId) {
                    showError('Please select an Associate Member.');
                    return;
                }

                const params = new URLSearchParams();
                if (companyId) params.set('company_id', companyId);
                params.set('member_id', memberId);
                params.set('period_type', periodType);
                params.set('sheet_type', sheetType);

                if (periodType === 'date_range') {
                    const dFrom = $('#date_from').val();
                    const dTo = $('#date_to').val();
                    if (!dFrom || !dTo) {
                        showError('Please select both Date From and Date To.');
                        return;
                    }
                    if (dFrom > dTo) {
                        showError('Date From cannot be greater than Date To.');
                        return;
                    }
                    params.set('date_from', dFrom);
                    params.set('date_to', dTo);
                } else if (periodType === 'month_range') {
                    const mFrom = $('#month_from').val();
                    const mTo = $('#month_to').val();
                    if (!mFrom || !mTo) {
                        showError('Please select both Month From and Month To.');
                        return;
                    }
                    if (mFrom > mTo) {
                        showError('Month From cannot be greater than Month To.');
                        return;
                    }
                    params.set('month_from', mFrom);
                    params.set('month_to', mTo);
                }

                window.location.href = `/${portalPrefix}/commission-sheet/view?${params.toString()}`;
            });

        })(jQuery);
    </script>
@endpush
