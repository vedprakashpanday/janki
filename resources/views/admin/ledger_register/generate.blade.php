@extends('layout.app')

@section('content')
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />

    <style>
        .min-w-0 {
            min-width: 0 !important;
        }

        .lr-gen-wrap {
            width: 100%;
            max-width: 1040px;
            margin: 0 auto;
            overflow-x: hidden;
            box-sizing: border-box;
            color: #0f172a;
            padding: 6px 8px;
        }

        .lr-gen-wrap *,
        .lr-gen-wrap *::before,
        .lr-gen-wrap *::after {
            box-sizing: border-box;
        }

        /* Compact Sticky Top Header */
        .lr-gen-header {
            background: linear-gradient(135deg, #0f2a52 0%, #1e40af 100%);
            color: #ffffff;
            border-radius: 12px;
            padding: 10px 14px;
            margin-bottom: 10px;
            box-shadow: 0 3px 12px rgba(15, 42, 82, 0.14);
        }

        .lr-gen-header-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            flex-wrap: nowrap;
        }

        .lr-gen-title {
            font-size: 1rem;
            font-weight: 800;
            margin: 0;
            line-height: 1.25;
            word-break: break-word;
        }

        .lr-gen-sub {
            font-size: 11px;
            opacity: 0.85;
            margin-top: 2px;
            line-height: 1.3;
        }

        .lr-chip-row {
            display: flex;
            flex-wrap: wrap;
            gap: 5px;
            margin-top: 7px;
        }

        .lr-hdr-chip {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            background: rgba(255, 255, 255, 0.96);
            color: #0f2a52;
            border-radius: 20px;
            padding: 2.5px 9px;
            font-size: 11px;
            font-weight: 700;
            white-space: nowrap;
        }

        /* Crisp Icon-Only Buttons */
        .lr-icon-btn {
            width: 32px;
            height: 32px;
            padding: 0 !important;
            border-radius: 8px !important;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 13px;
            flex-shrink: 0;
            transition: all 0.15s ease;
        }

        .lr-icon-btn:hover {
            transform: translateY(-1px);
        }

        /* Collapsible Filter Cards */
        .lr-acc-card {
            background: #ffffff;
            border: 1px solid #cbd5e1;
            border-radius: 10px;
            box-shadow: 0 1px 6px rgba(15, 23, 42, 0.04);
            overflow: hidden;
            margin-bottom: 10px;
        }

        .lr-acc-head {
            background: linear-gradient(135deg, #f8fafc 0%, #eff6ff 100%);
            border-bottom: 1px solid #e2e8f0;
            padding: 9px 12px;
            cursor: pointer;
            user-select: none;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            flex-wrap: nowrap;
        }

        .lr-acc-head:hover {
            background: linear-gradient(135deg, #f1f5f9 0%, #e0edff 100%);
        }

        .lr-acc-title {
            font-size: 12px;
            font-weight: 800;
            color: #0f2a52;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            line-height: 1.25;
        }

        .lr-acc-body {
            padding: 12px;
        }

        .lr-toggle-badge {
            width: 24px;
            height: 24px;
            border-radius: 6px;
            background: #e2e8f0;
            color: #0f2a52;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 11px;
            flex-shrink: 0;
        }

        .lr-field-label {
            font-size: 11.5px;
            font-weight: 700;
            color: #334155;
            margin-bottom: 4px;
            display: block;
        }

        .lr-field-hint {
            font-size: 10.5px;
            color: #64748b;
            margin-top: 3px;
            line-height: 1.3;
        }

        /* Select2 Zero-Overflow Responsive Styling */
        .lr-s2-wrap {
            min-width: 0;
            width: 100%;
        }

        .select2-container {
            width: 100% !important;
            max-width: 100% !important;
        }

        .select2-container .select2-selection--single {
            height: 36px !important;
            border: 1px solid #cbd5e1 !important;
            border-radius: 8px !important;
            display: flex;
            align-items: center;
            background-color: #ffffff;
        }

        .select2-container--default .select2-selection--single .select2-selection__rendered {
            line-height: 34px !important;
            padding-left: 10px !important;
            padding-right: 28px !important;
            font-size: 13px;
            color: #0f172a;
        }

        .select2-container--default .select2-selection--single .select2-selection__arrow {
            height: 34px !important;
        }

        .select2-container--default.select2-container--disabled .select2-selection--single {
            background-color: #f1f5f9 !important;
        }

        .lr-gen-wrap .form-select,
        .lr-gen-wrap .form-control {
            height: 36px;
            font-size: 13px;
            border-radius: 8px;
            border-color: #cbd5e1;
        }

        .lr-rule-strip {
            background: #f8fafc;
            border: 1px dashed #cbd5e1;
            border-radius: 8px;
            padding: 6px 10px;
            font-size: 11px;
            color: #475569;
            margin-top: 10px;
            line-height: 1.35;
        }

        /* Bottom Action Bar */
        .lr-action-bar {
            background: #ffffff;
            border: 1px solid #cbd5e1;
            border-radius: 10px;
            padding: 10px 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            box-shadow: 0 2px 8px rgba(15, 23, 42, 0.04);
        }

        .lr-btn-generate {
            background: linear-gradient(135deg, #1d4ed8 0%, #0f2a52 100%);
            border: none;
            color: #ffffff;
            font-weight: 700;
            font-size: 13.5px;
            padding: 9px 26px;
            border-radius: 25px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 7px;
            box-shadow: 0 4px 12px rgba(29, 78, 216, 0.25);
            transition: transform 0.15s ease, filter 0.15s ease;
        }

        .lr-btn-generate:hover {
            filter: brightness(1.06);
            transform: translateY(-1px);
            color: #ffffff;
        }

        /* Mobile Edge-to-Edge Tight Layout */
        @media (max-width: 767.98px) {

            main,
            .main-content,
            .content-wrapper,
            .page-content,
            .app-content {
                padding-left: 5px !important;
                padding-right: 5px !important;
                padding-top: 5px !important;
            }

            .lr-gen-wrap {
                padding: 0 !important;
                max-width: 100%;
            }

            .lr-gen-header {
                padding: 8px 9px;
                margin-bottom: 6px;
                border-radius: 8px;
            }

            .lr-gen-title {
                font-size: 0.9rem;
            }

            .lr-gen-sub {
                font-size: 10.5px;
            }

            .lr-hdr-chip {
                font-size: 10px;
                padding: 2px 7px;
            }

            .lr-icon-btn {
                width: 29px;
                height: 29px;
                font-size: 12px;
                border-radius: 7px !important;
            }

            .lr-acc-card {
                margin-bottom: 6px;
                border-radius: 8px;
            }

            .lr-acc-head {
                padding: 7px 9px;
            }

            .lr-acc-title {
                font-size: 11px;
            }

            .lr-acc-body {
                padding: 8px;
            }

            .lr-field-label {
                font-size: 11px;
                margin-bottom: 3px;
            }

            .lr-field-hint {
                font-size: 10px;
            }

            .lr-gen-wrap .form-select,
            .lr-gen-wrap .form-control,
            .select2-container .select2-selection--single {
                height: 34px !important;
                font-size: 12.5px;
            }

            .select2-container--default .select2-selection--single .select2-selection__rendered {
                line-height: 32px !important;
                font-size: 12.5px;
            }

            .select2-container--default .select2-selection--single .select2-selection__arrow {
                height: 32px !important;
            }

            .lr-toggle-badge {
                width: 22px;
                height: 22px;
                font-size: 10px;
            }

            .lr-action-bar {
                padding: 8px;
                border-radius: 8px;
            }

            .lr-btn-generate {
                flex-grow: 1;
                padding: 8px 14px;
                font-size: 13px;
            }
        }
    </style>

    <div class="lr-gen-wrap secured-item" data-permission="ledger_reg_view">

        <!-- COMPACT HEADER BAR -->
        <div class="lr-gen-header">
            <div class="lr-gen-header-row">
                <div class="min-w-0 flex-grow-1">
                    <h5 class="lr-gen-title">
                        <i class="fas fa-book-open text-warning me-1"></i> Generate Ledger / Register
                    </h5>
                    <div class="lr-gen-sub">
                        All Expense, HOA, Child Ledger, Person, Landowner, Agent &amp; Customer
                    </div>
                </div>

                <div class="d-flex align-items-center gap-1 flex-shrink-0">
                    <button type="button" id="btnToggleFilterCards" class="btn btn-light text-dark lr-icon-btn"
                        data-expanded="1" onclick="toggleAllFilterCards()" title="Collapse All Sections">
                        <i class="fas fa-compress-alt"></i>
                    </button>
                    <button type="button" id="btnResetFiltersTop" class="btn btn-warning text-dark lr-icon-btn"
                        title="Reset All Filters">
                        <i class="fas fa-undo"></i>
                    </button>
                </div>
            </div>

            <div class="lr-chip-row">
                <span class="lr-hdr-chip" id="lrDetectedModeBadge">
                    <i class="fas fa-layer-group text-primary"></i> Mode: All Expense Register
                </span>
                <span class="lr-hdr-chip" id="lrPeriodPreview">
                    <i class="far fa-clock text-primary"></i> All Time
                </span>
            </div>
        </div>

        <form id="ledgerRegisterFilterForm" action="javascript:void(0);">

            <!-- SECTION 1: COMPANY, ACCOUNT & PERSON FILTERS -->
            <div class="lr-acc-card">
                <div class="lr-acc-head" onclick="toggleFilterCard(this)">
                    <div class="d-flex align-items-center gap-2 min-w-0">
                        <i class="fas fa-filter text-primary flex-shrink-0"></i>
                        <span class="lr-acc-title text-truncate">1. Company, Account &amp; Person</span>
                    </div>
                    <span class="lr-toggle-badge"><i class="fas fa-minus lr-f-icon"></i></span>
                </div>

                <div class="lr-acc-body">
                    <div class="row g-2 g-md-3">
                        <!-- Select Company -->
                        <div class="col-12 col-md-6 min-w-0">
                            <label class="lr-field-label" for="f_company_id">Select Company</label>
                            <select id="f_company_id" name="company_id" class="form-select">
                                <option value="">All Companies</option>
                            </select>
                            <div class="lr-field-hint">
                                Blank = All allowed companies (alag section / page par).
                            </div>
                        </div>

                        <!-- Select Head of Account -->
                        <div class="col-12 col-md-6 lr-s2-wrap">
                            <label class="lr-field-label" for="f_head_of_account_id">Select Head of Account</label>
                            <select id="f_head_of_account_id" name="head_of_account_id" class="form-select">
                                <option value="">All Head of Accounts...</option>
                            </select>
                            <div class="lr-field-hint">
                                Selected company ke Head of Accounts load honge.
                            </div>
                        </div>

                        <!-- Select Child Ledger (Strictly Dependent on HOA) -->
                        <div class="col-12 col-md-6 lr-s2-wrap">
                            <label class="lr-field-label" for="f_tbl_ledger_id">Select Ledger</label>
                            <select id="f_tbl_ledger_id" name="tbl_ledger_id" class="form-select" disabled>
                                <option value="">Select Head of Account first...</option>
                            </select>
                            <div class="lr-field-hint">
                                Head of Account select hone ke baad hi enable hoga.
                            </div>
                        </div>

                        <!-- Select Person -->
                        <div class="col-12 col-md-6 lr-s2-wrap">
                            <label class="lr-field-label" for="f_person">Select Person</label>
                            <select id="f_person" name="person" class="form-select">
                                <option value="">Search Employee, Member, Vendor, Landowner, Agent, Customer...
                                </option>
                            </select>
                            <div class="lr-field-hint">
                                Employee, Member, Customer, Landowner, Agent, Vendor, CEO &amp; Director.
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- SECTION 2: TIME RANGE FILTERS -->
            <div class="lr-acc-card">
                <div class="lr-acc-head" onclick="toggleFilterCard(this)">
                    <div class="d-flex align-items-center gap-2 min-w-0">
                        <i class="far fa-calendar-alt text-primary flex-shrink-0"></i>
                        <span class="lr-acc-title text-truncate">2. Time Range (Optional)</span>
                    </div>
                    <span class="lr-toggle-badge"><i class="fas fa-minus lr-f-icon"></i></span>
                </div>

                <div class="lr-acc-body">
                    <div class="row g-2 g-md-3">
                        <div class="col-6 col-md-3">
                            <label class="lr-field-label" for="f_date_from">Date From</label>
                            <input type="date" id="f_date_from" name="date_from" class="form-control">
                        </div>
                        <div class="col-6 col-md-3">
                            <label class="lr-field-label" for="f_date_to">Date To</label>
                            <input type="date" id="f_date_to" name="date_to" class="form-control">
                        </div>
                        <div class="col-6 col-md-3">
                            <label class="lr-field-label" for="f_month_from">Month From</label>
                            <input type="month" id="f_month_from" name="month_from" class="form-control">
                        </div>
                        <div class="col-6 col-md-3">
                            <label class="lr-field-label" for="f_month_to">Month To</label>
                            <input type="month" id="f_month_to" name="month_to" class="form-control">
                        </div>
                    </div>

                    <div class="lr-rule-strip">
                        <i class="fas fa-info-circle text-primary me-1"></i>
                        <strong>Blank:</strong> All Time &bull;
                        <strong>Only From:</strong> From se Aaj tak &bull;
                        <strong>Only To:</strong> First Entry se To tak.
                    </div>
                </div>
            </div>

            <!-- CENTERED GENERATE ACTION BAR -->
            <div class="lr-action-bar">
                <button type="button" class="btn btn-light border text-secondary lr-icon-btn" id="btnResetFilters"
                    title="Reset Filters">
                    <i class="fas fa-undo"></i>
                </button>
                <button type="submit" class="btn lr-btn-generate" id="btnGenerateLedger">
                    <i class="fas fa-file-invoice"></i>
                    <span>Generate Ledger / Register</span>
                </button>
            </div>

        </form>
    </div>
@endsection

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        window.toggleFilterCard = function(headEl) {
            var body = jQuery(headEl).next('.lr-acc-body');
            var icon = jQuery(headEl).find('.lr-f-icon').first();
            if (body.is(':visible')) {
                body.slideUp(150);
                icon.removeClass('fa-minus').addClass('fa-plus');
            } else {
                body.slideDown(150);
                icon.removeClass('fa-plus').addClass('fa-minus');
            }
        };

        window.toggleAllFilterCards = function() {
            var btn = jQuery('#btnToggleFilterCards');
            var isExpanded = btn.attr('data-expanded') === '1';
            if (isExpanded) {
                jQuery('.lr-acc-body').slideUp(150);
                jQuery('.lr-f-icon').removeClass('fa-minus').addClass('fa-plus');
                btn.attr('data-expanded', '0').attr('title', 'Expand All Sections')
                    .html('<i class="fas fa-expand-alt"></i>');
            } else {
                jQuery('.lr-acc-body').slideDown(150);
                jQuery('.lr-f-icon').removeClass('fa-plus').addClass('fa-minus');
                btn.attr('data-expanded', '1').attr('title', 'Collapse All Sections')
                    .html('<i class="fas fa-compress-alt"></i>');
            }
        };

        jQuery(document).ready(function() {
            var currentPortal = window.location.pathname.split('/')[1] || 'admin';
            var token = localStorage.getItem('admin_token') ||
                localStorage.getItem('emp_token') ||
                localStorage.getItem('token') ||
                sessionStorage.getItem('token') ||
                '';
            var authHeaders = token ? {
                'Authorization': 'Bearer ' + token
            } : {};

            function updateDetectedMode() {
                var hoa = jQuery('#f_head_of_account_id').val();
                var child = jQuery('#f_tbl_ledger_id').val();
                var person = jQuery('#f_person').val() || '';

                var modeLabel = 'All Expense Register';
                if (person) {
                    var parts = person.split('|');
                    var role = (parts[0] || 'person').toLowerCase();
                    if (role === 'landowner') {
                        modeLabel = 'Landowner Payment Details';
                    } else if (role === 'agent') {
                        modeLabel = 'Agent Payment Details';
                    } else if (role === 'customer') {
                        modeLabel = 'Customer Ledger Statement';
                    } else {
                        modeLabel = role.charAt(0).toUpperCase() + role.slice(1) + ' Payment Ledger';
                    }
                } else if (child) {
                    modeLabel = 'Child Ledger Register';
                } else if (hoa) {
                    modeLabel = 'Head of Account Ledger';
                }

                jQuery('#lrDetectedModeBadge').html(
                    '<i class="fas fa-layer-group text-primary"></i> Mode: ' + modeLabel
                );
            }

            function updatePeriodPreview() {
                var df = jQuery('#f_date_from').val();
                var dt = jQuery('#f_date_to').val();
                var mf = jQuery('#f_month_from').val();
                var mt = jQuery('#f_month_to').val();

                var text = 'All Time';
                if (df || dt) {
                    if (df && dt) {
                        text = df + ' to ' + dt;
                    } else if (df) {
                        text = df + ' to Today';
                    } else {
                        text = 'Start to ' + dt;
                    }
                } else if (mf || mt) {
                    if (mf && mt) {
                        text = mf + ' to ' + mt;
                    } else if (mf) {
                        text = mf + ' to Now';
                    } else {
                        text = 'Start to ' + mt;
                    }
                }

                jQuery('#lrPeriodPreview').html('<i class="far fa-clock text-primary"></i> ' + text);
            }

            function resetAllFilters() {
                if (!jQuery('#f_company_id').prop('disabled')) {
                    jQuery('#f_company_id').val('');
                }
                jQuery('#f_head_of_account_id').val(null).trigger('change');
                jQuery('#f_tbl_ledger_id')
                    .html('<option value="">Select Head of Account first...</option>')
                    .val(null)
                    .prop('disabled', true)
                    .trigger('change');
                jQuery('#f_person').val(null).trigger('change');
                jQuery('#f_date_from, #f_date_to, #f_month_from, #f_month_to').val('');
                updateDetectedMode();
                updatePeriodPreview();
            }

            // 1. Load Init Context (Companies)
            jQuery.ajax({
                url: '/api/v1/ledger-register/init-context',
                type: 'GET',
                headers: authHeaders,
                success: function(res) {
                    if (res.status !== 'success') return;
                    var d = res.data || {};
                    var opts = d.can_select_all_companies ? '<option value="">All Companies</option>' :
                        '';
                    (d.companies || []).forEach(function(c) {
                        var code = c.company_code ? ' (' + c.company_code + ')' : '';
                        opts += '<option value="' + c.id + '">' + c.company_name + code +
                            '</option>';
                    });
                    jQuery('#f_company_id').html(opts);
                    if (d.locked_company_id) {
                        jQuery('#f_company_id').val(String(d.locked_company_id)).prop('disabled', true);
                    }
                },
                error: function(xhr) {
                    var msg = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON
                        .message : 'Unauthorized';
                    Swal.fire('Access Denied', msg, 'error');
                }
            });

            // 2. Select2: Head of Account (Dependent on Company)
            jQuery('#f_head_of_account_id').select2({
                placeholder: 'Select Head of Account (Optional)...',
                allowClear: true,
                width: '100%',
                ajax: {
                    url: '/api/v1/ledger-register/head-of-accounts',
                    dataType: 'json',
                    delay: 200,
                    headers: authHeaders,
                    data: function(params) {
                        return {
                            q: (params.term || '').trim(),
                            company_id: jQuery('#f_company_id').val() || ''
                        };
                    },
                    processResults: function(res) {
                        return {
                            results: res.results || []
                        };
                    },
                    cache: false
                }
            });

            // 3. Select2: Child Ledger (Strictly Dependent on HOA)
            jQuery('#f_tbl_ledger_id').select2({
                placeholder: 'Select Head of Account first...',
                allowClear: true,
                width: '100%'
            });

            // 4. Select2: Person (Dependent on Company -> HOA -> Child Ledger, 20 per page scroll)
            jQuery('#f_person').select2({
                placeholder: 'Select Person (Optional)...',
                allowClear: true,
                width: '100%',
                ajax: {
                    url: '/api/v1/ledger-register/persons',
                    dataType: 'json',
                    delay: 250,
                    headers: authHeaders,
                    data: function(params) {
                        var hoaId = jQuery('#f_head_of_account_id').val() || '';
                        return {
                            q: (params.term || '').trim(),
                            page: params.page || 1,
                            company_id: jQuery('#f_company_id').val() || '',
                            head_of_account_id: hoaId,
                            tbl_ledger_id: hoaId ? (jQuery('#f_tbl_ledger_id').val() || '') : ''
                        };
                    },
                    processResults: function(res) {
                        return {
                            results: res.results || [],
                            pagination: {
                                more: Boolean(res.pagination && res.pagination.more)
                            }
                        };
                    },
                    cache: false
                }
            });

            // Company change -> reset dependent dropdowns
            jQuery('#f_company_id').on('change', function() {
                jQuery('#f_head_of_account_id').val(null).trigger('change');
                jQuery('#f_tbl_ledger_id')
                    .html('<option value="">Select Head of Account first...</option>')
                    .val(null)
                    .prop('disabled', true)
                    .trigger('change');
                jQuery('#f_person').val(null).trigger('change');
                updateDetectedMode();
            });

            // HOA change -> load dependent Child Ledgers & reset Person
            jQuery('#f_head_of_account_id').on('change', function() {
                var hoaId = jQuery(this).val();
                jQuery('#f_person').val(null).trigger('change');

                if (!hoaId) {
                    jQuery('#f_tbl_ledger_id')
                        .html('<option value="">Select Head of Account first...</option>')
                        .val(null)
                        .prop('disabled', true)
                        .trigger('change');
                    updateDetectedMode();
                    return;
                }

                jQuery('#f_tbl_ledger_id')
                    .html('<option value="">Loading ledgers...</option>')
                    .prop('disabled', true)
                    .trigger('change');

                jQuery.ajax({
                    url: '/api/v1/ledger-register/child-ledgers',
                    type: 'GET',
                    headers: authHeaders,
                    data: {
                        head_of_account_id: hoaId
                    },
                    success: function(res) {
                        var list = res.results || [];
                        var opts = '<option value="">All Ledgers under this Head</option>';
                        list.forEach(function(item) {
                            opts += '<option value="' + item.id + '">' + item.text +
                                '</option>';
                        });
                        jQuery('#f_tbl_ledger_id')
                            .html(opts)
                            .val('')
                            .prop('disabled', list.length === 0)
                            .trigger('change');
                    }
                });

                updateDetectedMode();
            });

            // Child Ledger change -> reset Person & update mode
            jQuery('#f_tbl_ledger_id').on('change', function() {
                jQuery('#f_person').val(null).trigger('change');
                updateDetectedMode();
            });

            jQuery('#f_person').on('change', updateDetectedMode);

            // Date vs Month mutual clear
            jQuery('#f_date_from, #f_date_to').on('change', function() {
                if (jQuery('#f_date_from').val() || jQuery('#f_date_to').val()) {
                    jQuery('#f_month_from, #f_month_to').val('');
                }
                updatePeriodPreview();
            });

            jQuery('#f_month_from, #f_month_to').on('change', function() {
                if (jQuery('#f_month_from').val() || jQuery('#f_month_to').val()) {
                    jQuery('#f_date_from, #f_date_to').val('');
                }
                updatePeriodPreview();
            });

            jQuery('#btnResetFilters, #btnResetFiltersTop').on('click', resetAllFilters);

            // Submit -> Navigate to Result View Page
            jQuery('#ledgerRegisterFilterForm').on('submit', function(e) {
                e.preventDefault();

                var df = jQuery('#f_date_from').val();
                var dt = jQuery('#f_date_to').val();
                var mf = jQuery('#f_month_from').val();
                var mt = jQuery('#f_month_to').val();

                if (df && dt && df > dt) {
                    return Swal.fire('Invalid Date Range', 'Date From cannot be greater than Date To.',
                        'warning');
                }
                if (mf && mt && mf > mt) {
                    return Swal.fire('Invalid Month Range', 'Month From cannot be greater than Month To.',
                        'warning');
                }

                var params = new URLSearchParams();
                var compId = jQuery('#f_company_id').val();
                var hoaId = jQuery('#f_head_of_account_id').val();
                var childId = jQuery('#f_tbl_ledger_id').val();
                var person = jQuery('#f_person').val();

                if (compId) params.set('company_id', compId);
                if (hoaId) params.set('head_of_account_id', hoaId);
                if (hoaId && childId) params.set('tbl_ledger_id', childId);
                if (person) params.set('person', person);
                if (df) params.set('date_from', df);
                if (dt) params.set('date_to', dt);
                if (mf) params.set('month_from', mf);
                if (mt) params.set('month_to', mt);

                window.location.href = '/' + currentPortal + '/ledger-register/view?' + params.toString();
            });
        });
    </script>
@endpush
