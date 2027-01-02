@extends('layout.app')

@section('title', 'Customer Passbook Ledger')

@section('content')
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">
    <style>
        /* Max screen utilization */
        .app-main {
            padding: 10px !important;
        }

        @media (max-width: 767.98px) {
            .app-main {
                padding: 66px 8px 80px 8px !important;
            }
        }

        .pb-filter-card .form-label {
            font-size: 11.5px;
            font-weight: 600;
            color: #475569;
            margin-bottom: 2px;
        }

        .pb-filter-card .form-control,
        .pb-filter-card .form-select {
            font-size: 12.5px;
            min-height: 32px;
            padding: 3px 8px;
        }

        /* Summary Strip */
        .pb-stat-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 8px 12px;
            height: 100%;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.04);
        }

        .pb-stat-label {
            font-size: 11px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.3px;
            color: #64748b;
            margin-bottom: 2px;
        }

        .pb-stat-value {
            font-size: 16px;
            font-weight: 700;
            line-height: 1.2;
            white-space: nowrap;
        }

        /* Compact Full-Width DataTable */
        #passbookLedgerTable {
            font-size: 12px;
            border-collapse: collapse;
        }

        #passbookLedgerTable thead th {
            background: #1A365D;
            color: #ffffff;
            font-size: 11.5px;
            font-weight: 600;
            white-space: nowrap;
            padding: 8px 7px;
            border-color: #2c4a75;
            vertical-align: middle;
        }

        #passbookLedgerTable tbody td {
            padding: 6px 7px;
            vertical-align: middle;
            white-space: nowrap;
            border-color: #e2e8f0;
        }

        #passbookLedgerTable tbody td.wrap-cell {
            white-space: normal;
            min-width: 145px;
            max-width: 210px;
            line-height: 1.25;
        }

        #passbookLedgerTable tbody tr:hover {
            background-color: #f8fafc;
        }

        .pb-badge-done {
            background: #dcfce7;
            color: #166534;
            border: 1px solid #86efac;
            font-size: 11px;
            font-weight: 600;
            padding: 2px 7px;
            border-radius: 50px;
            display: inline-block;
        }

        .pb-badge-not-done {
            background: #fee2e2;
            color: #991b1b;
            border: 1px solid #fca5a5;
            font-size: 11px;
            font-weight: 600;
            padding: 2px 7px;
            border-radius: 50px;
            display: inline-block;
        }

        .pb-badge-pending {
            background: #fef3c7;
            color: #92400e;
            border: 1px solid #fcd34d;
            font-size: 11px;
            font-weight: 600;
            padding: 2px 7px;
            border-radius: 50px;
            display: inline-block;
        }

        /* Mobile Expand/Collapse Cards */
        .pb-mobile-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-left: 4px solid #1A365D;
            border-radius: 8px;
            margin-bottom: 8px;
            box-shadow: 0 1px 4px rgba(0, 0, 0, 0.05);
            overflow: hidden;
        }

        .pb-mobile-card .pb-m-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 6px 10px;
        }

        .pb-mobile-card .pb-m-item {
            background: #f8fafc;
            border: 1px solid #eef2f7;
            border-radius: 6px;
            padding: 5px 8px;
        }

        .pb-mobile-card .pb-m-item.full-span {
            grid-column: span 2;
        }

        .pb-mobile-card .pb-m-lbl {
            font-size: 10.5px;
            color: #64748b;
            font-weight: 600;
            display: block;
            line-height: 1.2;
        }

        .pb-mobile-card .pb-m-val {
            font-size: 12px;
            color: #0f172a;
            font-weight: 600;
            word-break: break-word;
        }

        .pb-collapse-btn .fa-chevron-down {
            transition: transform 0.2s ease;
        }

        .pb-collapse-btn[aria-expanded="true"] .fa-chevron-down {
            transform: rotate(180deg);
        }

        .dataTables_wrapper .dataTables_length,
        .dataTables_wrapper .dataTables_filter {
            font-size: 12.5px;
            margin-bottom: 6px;
        }

        .dataTables_wrapper .dataTables_info,
        .dataTables_wrapper .dataTables_paginate {
            font-size: 12px;
            margin-top: 6px;
        }
    </style>

    <div class="container-fluid px-0">
        <!-- Top Header & Print / Export Buttons -->
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
            <div>
                <h5 class="fw-bold mb-0 text-dark">
                    <i class="fas fa-book-open text-primary me-1"></i>Customer Passbook Ledger
                </h5>
                <small class="text-muted d-none d-sm-inline">Passbook-wise consolidated summary with booking, allotment,
                    agreement, registry &amp; deposit details</small>
            </div>
            <div class="d-flex gap-2">
                <button type="button" class="btn btn-dark btn-sm fw-semibold shadow-sm" id="btnPrintLedger">
                    <i class="fas fa-print me-1"></i> Print
                </button>
                <button type="button" class="btn btn-success btn-sm fw-semibold shadow-sm" id="btnExportExcel">
                    <i class="fas fa-file-excel me-1"></i> Export Excel
                </button>
            </div>
        </div>

        <!-- Filters Card -->
        <div class="card border-0 shadow-sm mb-2 pb-filter-card">
            <div class="card-body p-2">
                <div class="row g-2 align-items-end">
                    <div class="col-6 col-sm-4 col-lg-2">
                        <label class="form-label" for="filterCompany">Company</label>
                        <select id="filterCompany" class="form-select form-select-sm">
                            <option value="">Loading...</option>
                        </select>
                    </div>

                    <div class="col-6 col-sm-4 col-lg-2">
                        <label class="form-label" for="filterPassbook">Passbook No.</label>
                        <input type="text" id="filterPassbook" class="form-control form-control-sm"
                            placeholder="e.g. 166 (Blank = All)" autocomplete="off">
                    </div>

                    <div class="col-6 col-sm-4 col-lg-1-5" style="flex: 1 0 125px;">
                        <label class="form-label" for="filterFromDate">From Date</label>
                        <input type="date" id="filterFromDate" class="form-control form-control-sm">
                    </div>

                    <div class="col-6 col-sm-4 col-lg-1-5" style="flex: 1 0 125px;">
                        <label class="form-label" for="filterToDate">To Date</label>
                        <input type="date" id="filterToDate" class="form-control form-control-sm">
                    </div>

                    <div class="col-6 col-sm-4 col-lg-1-5" style="flex: 1 0 130px;">
                        <label class="form-label" for="filterFromMonth">From Month</label>
                        <input type="month" id="filterFromMonth" class="form-control form-control-sm">
                    </div>

                    <div class="col-6 col-sm-4 col-lg-1-5" style="flex: 1 0 130px;">
                        <label class="form-label" for="filterToMonth">To Month</label>
                        <input type="month" id="filterToMonth" class="form-control form-control-sm">
                    </div>

                    <div class="col-12 col-sm-12 col-lg-auto d-flex gap-1 justify-content-end">
                        <button type="button" class="btn btn-primary btn-sm fw-semibold flex-fill flex-lg-grow-0 px-3"
                            id="btnApplyFilters">
                            <i class="fas fa-search me-1"></i> Search
                        </button>
                        <button type="button" class="btn btn-outline-secondary btn-sm flex-fill flex-lg-grow-0 px-2"
                            id="btnResetFilters">
                            <i class="fas fa-rotate-left me-1"></i> Reset
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Live Summary KPI Strip (Strictly Admin Only — Hidden by default) -->
        <div class="row g-2 mb-2 d-none" id="pbSummaryStrip">
            <div class="col-6 col-md-4 col-xl">
                <div class="pb-stat-card border-start border-primary border-4">
                    <div class="pb-stat-label">Total Passbooks</div>
                    <div class="pb-stat-value text-primary" id="statTotalPb">0</div>
                </div>
            </div>
            <div class="col-6 col-md-4 col-xl">
                <div class="pb-stat-card border-start border-dark border-4">
                    <div class="pb-stat-label">Total Unit Cost</div>
                    <div class="pb-stat-value text-dark" id="statUnitCost">₹0</div>
                </div>
            </div>
            <div class="col-6 col-md-4 col-xl">
                <div class="pb-stat-card border-start border-success border-4">
                    <div class="pb-stat-label">Total Deposit</div>
                    <div class="pb-stat-value text-success" id="statDeposit">₹0</div>
                </div>
            </div>
            <div class="col-6 col-md-6 col-xl">
                <div class="pb-stat-card border-start border-danger border-4">
                    <div class="pb-stat-label">Total Remaining</div>
                    <div class="pb-stat-value text-danger" id="statRemaining">₹0</div>
                </div>
            </div>
            <div class="col-12 col-md-6 col-xl">
                <div class="pb-stat-card border-start border-info border-4">
                    <div class="pb-stat-label">Total Discount</div>
                    <div class="pb-stat-value text-info" id="statDiscount">₹0</div>
                </div>
            </div>
        </div>

        <!-- DESKTOP DATATABLE VIEW (EXACT 19 COLUMNS) -->
        <div class="card border-0 shadow-sm d-none d-md-block">
            <div class="card-body p-2">
                <div class="table-responsive">
                    <table id="passbookLedgerTable" class="table table-bordered table-hover align-middle w-100 mb-0">
                        <thead>
                            <tr>
                                <th class="text-center">Sl No</th>
                                <th>PB No</th>
                                <th>Customer Name</th>
                                <th>Date of Booking</th>
                                <th>Plot No</th>
                                <th class="text-end">Extent</th>
                                <th class="text-center">Booking Status</th>
                                <th class="text-center">Allotment</th>
                                <th class="text-center">Agreement</th>
                                <th class="text-center">Registry</th>
                                <th class="text-end">Total Unit Cost</th>
                                <th class="text-end">Deposit Amount</th>
                                <th class="text-end">Remaining Amount</th>
                                <th class="text-end">Total Discount</th>
                                <th>Payment Term</th>
                                <th>Phase</th>
                                <th>Property Type</th>
                                <th>MD</th>
                                <th>Associate Member</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- MOBILE EXPAND/COLLAPSE CARD VIEW -->
        <div class="d-block d-md-none">
            <div class="input-group input-group-sm mb-2 shadow-sm">
                <span class="input-group-text bg-white border-end-0"><i class="fas fa-search text-muted"></i></span>
                <input type="text" id="mobileSearchInput" class="form-control border-start-0"
                    placeholder="Quick search PB, customer, plot, phase, MD...">
                <button class="btn btn-outline-secondary" type="button" id="btnMobileSearchClear" title="Clear">
                    <i class="fas fa-times"></i>
                </button>
            </div>

            <div id="mobileCardsContainer">
                <div class="text-center py-4 text-muted small">Loading passbook ledger...</div>
            </div>

            <div class="text-center my-2 d-none" id="mobileLoadMoreWrap">
                <button type="button" class="btn btn-outline-primary btn-sm px-4 rounded-pill fw-semibold"
                    id="btnMobileLoadMore">
                    <i class="fas fa-chevron-down me-1"></i> Load More
                </button>
            </div>
        </div>
    </div>

    <!-- Print Column Selection Modal -->
    <div class="modal fade" id="printColumnsModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content border-0 shadow">
                <div class="modal-header py-2 px-3" style="background: #1A365D; color: #fff;">
                    <h6 class="modal-title fw-bold mb-0">
                        <i class="fas fa-columns me-1 text-warning"></i> Select Columns for Print
                    </h6>
                    <button type="button" class="btn-close btn-close-white btn-sm" data-bs-dismiss="modal"
                        aria-label="Close"></button>
                </div>
                <div class="modal-body p-3">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2 pb-2 border-bottom">
                        <small class="text-muted">Jo column print me nahi chahiye use uncheck kar dein:</small>
                        <div class="d-flex align-items-center gap-2">
                            <span class="badge bg-primary" id="printColsCountBadge">19 / 19 Selected</span>
                            <button type="button" class="btn btn-outline-primary btn-sm py-0 px-2"
                                id="btnSelectAllPrintCols" style="font-size: 11.5px;">Select All</button>
                            <button type="button" class="btn btn-outline-secondary btn-sm py-0 px-2"
                                id="btnUnselectAllPrintCols" style="font-size: 11.5px;">Unselect All</button>
                        </div>
                    </div>

                    @php
                        $printColumnOptions = [
                            'sl_no'            => 'Sl No',
                            'passbook_no'      => 'PB No',
                            'customer_name'    => 'Customer Name',
                            'date_of_booking'  => 'Date of Booking',
                            'plot_no'          => 'Plot No',
                            'extent'           => 'Extent',
                            'booking_status'   => 'Booking Status',
                            'allotment_status' => 'Allotment',
                            'agreement_status' => 'Agreement',
                            'registry_status'  => 'Registry',
                            'total_unit_cost'  => 'Total Unit Cost',
                            'deposit_amount'   => 'Deposit Amount',
                            'remaining_amount' => 'Remaining Amount',
                            'total_discount'   => 'Total Discount',
                            'payment_term'     => 'Payment Term',
                            'phase'            => 'Phase',
                            'property_type'    => 'Property Type',
                            'md_name'          => 'MD',
                            'associate_member' => 'Associate Member',
                        ];
                    @endphp

                    <div class="row g-2">
                        @foreach ($printColumnOptions as $colKey => $colLabel)
                            <div class="col-6 col-sm-4">
                                <label class="d-flex align-items-center gap-2 p-2 border rounded bg-light-subtle mb-0"
                                    style="cursor: pointer; font-size: 12.5px;">
                                    <input type="checkbox" class="form-check-input mt-0 print-col-chk"
                                        value="{{ $colKey }}" checked>
                                    <span class="fw-medium text-dark">{{ $colLabel }}</span>
                                </label>
                            </div>
                        @endforeach
                    </div>
                </div>
                <div class="modal-footer py-2 px-3 bg-light">
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-dark btn-sm fw-semibold px-3" id="btnConfirmPrintCols">
                        <i class="fas fa-print me-1"></i> Print Selected Columns
                    </button>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>
    <script>
        (function() {
            const pathParts = window.location.pathname.split('/').filter(Boolean);
            const portalPrefix = ['admin', 'employee', 'ceo', 'director', 'member'].includes(pathParts[0]) ?
                pathParts[0] :
                'admin';

            function getAuthToken() {
                const tokenMap = {
                    admin: 'admin_token',
                    employee: 'emp_token',
                    member: 'mem_token',
                    ceo: 'ceo_token',
                    director: 'directors_token'
                };
                const primaryKey = tokenMap[portalPrefix] || 'admin_token';
                return localStorage.getItem(primaryKey) ||
                    localStorage.getItem('admin_token') ||
                    localStorage.getItem('emp_token') ||
                    localStorage.getItem('mem_token') ||
                    localStorage.getItem('ceo_token') ||
                    localStorage.getItem('directors_token') ||
                    localStorage.getItem('token') ||
                    '';
            }

            const activeToken = getAuthToken();
            if (activeToken) {
                $.ajaxSetup({
                    headers: {
                        'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content'),
                        'Authorization': 'Bearer ' + activeToken
                    }
                });
            }

            function escHtml(str) {
                if (str === null || str === undefined) return '';
                return String(str)
                    .replace(/&/g, '&amp;')
                    .replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;')
                    .replace(/"/g, '&quot;')
                    .replace(/'/g, '&#39;');
            }

            function renderDocStatusPill(status) {
                if (status === 'Done') {
                    return '<span class="pb-badge-done">Done</span>';
                }
                if (status === '-' || !status) {
                    return '<span class="text-muted fw-bold">-</span>';
                }
                return '<span class="pb-badge-not-done">Not Done</span>';
            }

            function renderBookingStatusPill(status) {
                const s = String(status || '').toLowerCase();
                if (s === 'confirmed') {
                    return '<span class="pb-badge-done">Confirmed</span>';
                }
                if (s === 'pending') {
                    return '<span class="pb-badge-pending">Pending</span>';
                }
                if (s === 'cancelled') {
                    return '<span class="pb-badge-not-done">Cancelled</span>';
                }
                return '<span class="text-muted fw-bold">-</span>';
            }

            function isMobileViewport() {
                return window.innerWidth < 768;
            }

            let desktopTable = null;
            let mobilePage = 1;
            let mobileLoadedOnce = false;
            let mobileSearchTimer = null;
            let canSelectAllCompanies = false;
            let canViewSummary = false;
            let defaultCompanyId = '';

            function getFilterPayload() {
                return {
                    company_id: $('#filterCompany').val() || '',
                    passbook_no: ($('#filterPassbook').val() || '').trim(),
                    from_date: $('#filterFromDate').val() || '',
                    to_date: $('#filterToDate').val() || '',
                    from_month: $('#filterFromMonth').val() || '',
                    to_month: $('#filterToMonth').val() || ''
                };
            }

            function updateSummaryCards(summary, allowedFlag = null) {
                if (allowedFlag !== null) {
                    canViewSummary = !!allowedFlag;
                }
                if (!canViewSummary || !summary) {
                    $('#pbSummaryStrip').addClass('d-none');
                    return;
                }
                $('#pbSummaryStrip').removeClass('d-none');
                $('#statTotalPb').text(summary.total_passbooks ?? 0);
                $('#statUnitCost').text('₹' + (summary.total_unit_cost || '0'));
                $('#statDeposit').text('₹' + (summary.total_deposit || '0'));
                $('#statRemaining').text('₹' + (summary.total_remaining || '0'));
                $('#statDiscount').text('₹' + (summary.total_discount || '0'));
            }

            // Mutual exclusivity between Date Range and Month Range
            $('#filterFromDate, #filterToDate').on('change', function() {
                if ($('#filterFromDate').val() || $('#filterToDate').val()) {
                    $('#filterFromMonth, #filterToMonth').val('');
                }
            });

            $('#filterFromMonth, #filterToMonth').on('change', function() {
                if ($('#filterFromMonth').val() || $('#filterToMonth').val()) {
                    $('#filterFromDate, #filterToDate').val('');
                }
            });

            // ========================================================
            // 1. INIT CONTEXT (COMPANY DROPDOWN & SUMMARY FLAG)
            // ========================================================
            function loadInitContext() {
                $.get('/api/v1/payments/passbook-ledger/init-context', function(res) {
                    if (res.status !== 'success' || !res.data) return;

                    canSelectAllCompanies = !!res.data.can_select_all_companies;
                    canViewSummary = !!res.data.can_view_summary;
                    defaultCompanyId = res.data.default_company_id ? String(res.data.default_company_id) : '';
                    const companies = res.data.companies || [];

                    if (!canViewSummary) {
                        $('#pbSummaryStrip').addClass('d-none');
                    }

                    let html = '';
                    if (canSelectAllCompanies) {
                        html = '<option value="">All Companies</option>';
                    } else if (companies.length > 1) {
                        html = '<option value="">All Assigned Companies</option>';
                    }

                    companies.forEach(c => {
                        const label = c.company_code ?
                            `${escHtml(c.company_name)} (${escHtml(c.company_code)})` :
                            escHtml(c.company_name);
                        html += `<option value="${c.id}">${label}</option>`;
                    });

                    $('#filterCompany').html(html);
                    if (defaultCompanyId) {
                        $('#filterCompany').val(defaultCompanyId);
                    }
                    $('#filterCompany').prop('disabled', !canSelectAllCompanies && companies.length <= 1);

                    if (isMobileViewport()) {
                        loadMobileCards(true);
                    } else {
                        initDesktopDataTable();
                    }
                }).fail(function(xhr) {
                    Swal.fire('Error', xhr.responseJSON?.message || 'Unable to load passbook ledger context.',
                        'error');
                });
            }

            // ========================================================
            // 2. DESKTOP DATATABLE (EXACT 19 COLUMNS)
            // ========================================================
            function initDesktopDataTable() {
                if (desktopTable) {
                    desktopTable.ajax.reload();
                    return;
                }

                desktopTable = $('#passbookLedgerTable').DataTable({
                    processing: true,
                    serverSide: true,
                    ordering: false,
                    pageLength: 25,
                    lengthMenu: [
                        [10, 25, 50, 100, -1],
                        [10, 25, 50, 100, 'All']
                    ],
                    ajax: {
                        url: '/api/v1/payments/passbook-ledger/list',
                        type: 'GET',
                        data: function(d) {
                            Object.assign(d, getFilterPayload());
                        },
                        dataSrc: function(json) {
                            updateSummaryCards(json.summary, json.can_view_summary);
                            return json.data || [];
                        }
                    },
                    columns: [{
                            data: 'sl_no',
                            className: 'text-center fw-semibold text-muted'
                        },
                        {
                            data: 'passbook_no',
                            render: (val, _, row) => {
                                const compTag = !$('#filterCompany').val() && row.company_code && row
                                    .company_code !== '-' ?
                                    `<span class="badge bg-light text-secondary border ms-1" style="font-size:10px;">${escHtml(row.company_code)}</span>` :
                                    '';
                                return `<span class="fw-bold text-primary">${escHtml(val)}</span>${compTag}`;
                            }
                        },
                        {
                            data: 'customer_name',
                            className: 'fw-semibold wrap-cell',
                            render: val => escHtml(val)
                        },
                        {
                            data: 'date_of_booking',
                            render: val => escHtml(val)
                        },
                        {
                            data: 'plot_no',
                            className: 'fw-semibold',
                            render: val => escHtml(val)
                        },
                        {
                            data: 'extent',
                            className: 'text-end',
                            render: val => escHtml(val)
                        },
                        {
                            data: 'booking_status',
                            className: 'text-center',
                            render: val => renderBookingStatusPill(val)
                        },
                        {
                            data: 'allotment_status',
                            className: 'text-center',
                            render: val => renderDocStatusPill(val)
                        },
                        {
                            data: 'agreement_status',
                            className: 'text-center',
                            render: val => renderDocStatusPill(val)
                        },
                        {
                            data: 'registry_status',
                            className: 'text-center',
                            render: val => renderDocStatusPill(val)
                        },
                        {
                            data: 'total_unit_cost',
                            className: 'text-end fw-semibold',
                            render: val => '₹' + escHtml(val)
                        },
                        {
                            data: 'deposit_amount',
                            className: 'text-end fw-bold text-success',
                            render: val => '₹' + escHtml(val)
                        },
                        {
                            data: 'remaining_amount',
                            className: 'text-end fw-bold text-danger',
                            render: val => '₹' + escHtml(val)
                        },
                        {
                            data: 'total_discount',
                            className: 'text-end text-info fw-semibold',
                            render: val => '₹' + escHtml(val)
                        },
                        {
                            data: 'payment_term',
                            render: val => escHtml(val)
                        },
                        {
                            data: 'phase',
                            className: 'wrap-cell',
                            render: val => escHtml(val)
                        },
                        {
                            data: 'property_type',
                            render: val => escHtml(val)
                        },
                        {
                            data: 'md_name',
                            className: 'wrap-cell',
                            render: val => escHtml(val)
                        },
                        {
                            data: 'associate_member',
                            className: 'wrap-cell',
                            render: val => escHtml(val)
                        }
                    ]
                });
            }

            // ========================================================
            // 3. MOBILE EXPAND / COLLAPSE CARDS
            // ========================================================
            function loadMobileCards(reset = false) {
                mobileLoadedOnce = true;

                if (reset) {
                    mobilePage = 1;
                    $('#mobileCardsContainer').html(
                        '<div class="text-center py-4 text-muted small"><i class="fas fa-spinner fa-spin me-1"></i> Loading records...</div>'
                    );
                }

                const params = Object.assign(getFilterPayload(), {
                    is_mobile: 'true',
                    page: mobilePage,
                    limit: 15,
                    mobile_search: ($('#mobileSearchInput').val() || '').trim()
                });

                $.get('/api/v1/payments/passbook-ledger/list', params, function(res) {
                    if (res.status !== 'success') {
                        $('#mobileCardsContainer').html(
                            '<div class="text-center py-4 text-danger small">Failed to load data.</div>');
                        return;
                    }

                    updateSummaryCards(res.summary, res.can_view_summary);
                    const rows = res.data || [];

                    if (reset) {
                        $('#mobileCardsContainer').empty();
                    }

                    if (reset && rows.length === 0) {
                        $('#mobileCardsContainer').html(`
                            <div class="text-center py-5 text-muted">
                                <i class="fas fa-book-open fs-2 mb-2 opacity-50 d-block"></i>
                                No passbook records found for selected filters.
                            </div>
                        `);
                        $('#mobileLoadMoreWrap').addClass('d-none');
                        return;
                    }

                    let html = '';
                    rows.forEach((r, idx) => {
                        const collapseId = `pbMobCard_${mobilePage}_${idx}_${r.sl_no}`;
                        const compBadge = !$('#filterCompany').val() && r.company_code && r
                            .company_code !== '-' ?
                            `<span class="badge bg-light text-secondary border" style="font-size:10px;">${escHtml(r.company_code)}</span>` :
                            '';

                        html += `
                            <div class="pb-mobile-card">
                                <div class="p-2">
                                    <div class="d-flex justify-content-between align-items-start gap-2">
                                        <div class="overflow-hidden">
                                            <div class="d-flex align-items-center gap-1 flex-wrap mb-1">
                                                <span class="badge bg-dark" style="font-size:10px;">#${r.sl_no}</span>
                                                <span class="badge bg-primary" style="font-size:11px;">PB: ${escHtml(r.passbook_no)}</span>
                                                ${compBadge}
                                                ${renderBookingStatusPill(r.booking_status)}
                                            </div>
                                            <div class="fw-bold text-dark text-truncate" style="font-size:13px;">${escHtml(r.customer_name)}</div>
                                            <div class="d-flex flex-wrap gap-2 mt-1" style="font-size:11.5px;">
                                                <span class="text-success fw-bold">Dep: ₹${escHtml(r.deposit_amount)}</span>
                                                <span class="text-danger fw-bold">Rem: ₹${escHtml(r.remaining_amount)}</span>
                                            </div>
                                            <div class="d-flex gap-1 mt-1 flex-wrap align-items-center" style="font-size:11px;">
                                                <span class="text-muted">Al:</span> ${renderDocStatusPill(r.allotment_status)}
                                                <span class="text-muted ms-1">Ag:</span> ${renderDocStatusPill(r.agreement_status)}
                                                <span class="text-muted ms-1">Reg:</span> ${renderDocStatusPill(r.registry_status)}
                                            </div>
                                        </div>
                                        <button type="button" class="btn btn-sm btn-light border pb-collapse-btn flex-shrink-0"
                                            data-bs-toggle="collapse" data-bs-target="#${collapseId}" aria-expanded="false"
                                            title="Expand / Collapse">
                                            <i class="fas fa-chevron-down small"></i>
                                        </button>
                                    </div>

                                    <div class="collapse mt-2 pt-2 border-top" id="${collapseId}">
                                        <div class="pb-m-grid">
                                            <div class="pb-m-item">
                                                <span class="pb-m-lbl">Date of Booking</span>
                                                <span class="pb-m-val">${escHtml(r.date_of_booking)}</span>
                                            </div>
                                            <div class="pb-m-item">
                                                <span class="pb-m-lbl">Plot No</span>
                                                <span class="pb-m-val">${escHtml(r.plot_no)}</span>
                                            </div>
                                            <div class="pb-m-item">
                                                <span class="pb-m-lbl">Extent</span>
                                                <span class="pb-m-val">${escHtml(r.extent)}</span>
                                            </div>
                                            <div class="pb-m-item">
                                                <span class="pb-m-lbl">Booking Status</span>
                                                <span class="pb-m-val">${renderBookingStatusPill(r.booking_status)}</span>
                                            </div>
                                            <div class="pb-m-item">
                                                <span class="pb-m-lbl">Allotment</span>
                                                <span class="pb-m-val">${renderDocStatusPill(r.allotment_status)}</span>
                                            </div>
                                            <div class="pb-m-item">
                                                <span class="pb-m-lbl">Agreement</span>
                                                <span class="pb-m-val">${renderDocStatusPill(r.agreement_status)}</span>
                                            </div>
                                            <div class="pb-m-item">
                                                <span class="pb-m-lbl">Registry</span>
                                                <span class="pb-m-val">${renderDocStatusPill(r.registry_status)}</span>
                                            </div>
                                            <div class="pb-m-item">
                                                <span class="pb-m-lbl">Payment Term</span>
                                                <span class="pb-m-val">${escHtml(r.payment_term)}</span>
                                            </div>
                                            <div class="pb-m-item">
                                                <span class="pb-m-lbl">Total Unit Cost</span>
                                                <span class="pb-m-val">₹${escHtml(r.total_unit_cost)}</span>
                                            </div>
                                            <div class="pb-m-item">
                                                <span class="pb-m-lbl">Deposit Amount</span>
                                                <span class="pb-m-val text-success">₹${escHtml(r.deposit_amount)}</span>
                                            </div>
                                            <div class="pb-m-item">
                                                <span class="pb-m-lbl">Remaining Amount</span>
                                                <span class="pb-m-val text-danger">₹${escHtml(r.remaining_amount)}</span>
                                            </div>
                                            <div class="pb-m-item">
                                                <span class="pb-m-lbl">Total Discount</span>
                                                <span class="pb-m-val text-info">₹${escHtml(r.total_discount)}</span>
                                            </div>
                                            <div class="pb-m-item">
                                                <span class="pb-m-lbl">Phase</span>
                                                <span class="pb-m-val">${escHtml(r.phase)}</span>
                                            </div>
                                            <div class="pb-m-item">
                                                <span class="pb-m-lbl">Property Type</span>
                                                <span class="pb-m-val">${escHtml(r.property_type)}</span>
                                            </div>
                                            <div class="pb-m-item full-span">
                                                <span class="pb-m-lbl">MD (Team Head)</span>
                                                <span class="pb-m-val">${escHtml(r.md_name)}</span>
                                            </div>
                                            <div class="pb-m-item full-span">
                                                <span class="pb-m-lbl">Associate Member</span>
                                                <span class="pb-m-val">${escHtml(r.associate_member)}</span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        `;
                    });

                    $('#mobileCardsContainer').append(html);
                    $('#mobileLoadMoreWrap').toggleClass('d-none', !res.has_more);
                }).fail(function(xhr) {
                    $('#mobileCardsContainer').html(
                        `<div class="text-center py-4 text-danger small">${escHtml(xhr.responseJSON?.message || 'Failed to load data.')}</div>`
                    );
                });
            }

            function reloadActiveView() {
                if (isMobileViewport()) {
                    loadMobileCards(true);
                } else {
                    if (desktopTable) {
                        desktopTable.ajax.reload();
                    } else {
                        initDesktopDataTable();
                    }
                }
            }

            function buildExportPrintQuery(selectedCols = null) {
                const f = getFilterPayload();
                const searchVal = isMobileViewport() ?
                    ($('#mobileSearchInput').val() || '').trim() :
                    (desktopTable ? (desktopTable.search() || '').trim() : '');

                const params = {
                    token: getAuthToken(),
                    company_id: f.company_id,
                    passbook_no: f.passbook_no,
                    from_date: f.from_date,
                    to_date: f.to_date,
                    from_month: f.from_month,
                    to_month: f.to_month,
                    search_text: searchVal
                };

                if (Array.isArray(selectedCols) && selectedCols.length > 0) {
                    params.cols = selectedCols.join(',');
                }

                return new URLSearchParams(params).toString();
            }

            // ========================================================
            // 4. FILTER, SEARCH, PRINT & EXPORT EVENTS
            // ========================================================
            $('#btnApplyFilters').on('click', reloadActiveView);

            $('#filterPassbook').on('keydown', function(e) {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    reloadActiveView();
                }
            });

            $('#btnResetFilters').on('click', function() {
                if (canSelectAllCompanies) {
                    $('#filterCompany').val('');
                } else {
                    $('#filterCompany').val(defaultCompanyId);
                }
                $('#filterPassbook').val('');
                $('#filterFromDate').val('');
                $('#filterToDate').val('');
                $('#filterFromMonth').val('');
                $('#filterToMonth').val('');
                $('#mobileSearchInput').val('');

                if (desktopTable) {
                    desktopTable.search('');
                }
                reloadActiveView();
            });

            $('#btnMobileLoadMore').on('click', function() {
                mobilePage++;
                loadMobileCards(false);
            });

            $('#mobileSearchInput').on('input', function() {
                clearTimeout(mobileSearchTimer);
                mobileSearchTimer = setTimeout(() => loadMobileCards(true), 350);
            });

            $('#btnMobileSearchClear').on('click', function() {
                $('#mobileSearchInput').val('');
                loadMobileCards(true);
            });

            $('#btnExportExcel').on('click', function() {
                window.location.href =
                    `/${portalPrefix}/payments/passbook-ledger/export-excel?${buildExportPrintQuery()}`;
            });

           function updatePrintColsBadge() {
                const total = $('.print-col-chk').length;
                const checked = $('.print-col-chk:checked').length;
                $('#printColsCountBadge').text(`${checked} / ${total} Selected`);
            }

            $(document).on('change', '.print-col-chk', updatePrintColsBadge);

            $('#btnSelectAllPrintCols').on('click', function() {
                $('.print-col-chk').prop('checked', true);
                updatePrintColsBadge();
            });

            $('#btnUnselectAllPrintCols').on('click', function() {
                $('.print-col-chk').prop('checked', false);
                updatePrintColsBadge();
            });

            $('#btnPrintLedger').on('click', function() {
                updatePrintColsBadge();
                bootstrap.Modal.getOrCreateInstance(document.getElementById('printColumnsModal')).show();
            });

            $('#btnConfirmPrintCols').on('click', function() {
                const selectedCols = $('.print-col-chk:checked').map(function() {
                    return $(this).val();
                }).get();

                if (selectedCols.length === 0) {
                    Swal.fire('Warning', 'Kam se kam 1 column select karna zaroori hai.', 'warning');
                    return;
                }

                bootstrap.Modal.getOrCreateInstance(document.getElementById('printColumnsModal')).hide();
                window.open(
                    `/${portalPrefix}/payments/passbook-ledger/print?${buildExportPrintQuery(selectedCols)}`,
                    '_blank'
                );
            });

            let resizeTimer = null;
            $(window).on('resize', function() {
                clearTimeout(resizeTimer);
                resizeTimer = setTimeout(function() {
                    if (isMobileViewport() && !mobileLoadedOnce) {
                        loadMobileCards(true);
                    } else if (!isMobileViewport() && !desktopTable) {
                        initDesktopDataTable();
                    }
                }, 250);
            });

            $(document).ready(function() {
                loadInitContext();
            });
        })();
    </script>
@endpush
