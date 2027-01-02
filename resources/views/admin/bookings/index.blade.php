@extends('layout.app')

@section('content')
    <style>
        /* Mobile Card Style */
        .mobile-card {
            background: #fff;
            border-left: 4px solid var(--bs-primary);
            border-radius: 8px;
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.08);
            margin-bottom: 15px;
            padding: 15px;
        }

        /* Floating Action Bar (Sticky at bottom) */
        .floating-bulk-actions {
            position: fixed !important;
            bottom: 25px;
            left: 50%;
            transform: translateX(-50%);
            z-index: 1050;
            background: #fff;
            padding: 12px 25px;
            border-radius: 50px;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.2);
            display: flex;
            gap: 12px;
            width: max-content;
            border: 1px solid #e5e7eb;
        }
    </style>




    <div class="container-fluid">
        <div class="row mb-3 align-items-center">
            <div class="col-md-5">
                <h4 class="mb-0"><i class="fas fa-book text-brand-primary"></i> Booking Ledger</h4>
                <p class="text-muted small mb-0">Manage all property bookings, tokens, and cancellations.</p>
            </div>

            <!-- 🔥 STEP 1: DYNAMIC ACTION BUTTONS (Hidden by default, JS will show them) 🔥 -->
            <div class="col-md-7 text-md-end mt-2 mt-md-0 d-flex justify-content-md-end gap-2 flex-wrap">

                <span id="bulkActions" style="display: none;">
                    <button class="btn btn-dark btn-sm px-3 shadow-sm" id="btnSelectAll">Select All</button>
                    <button class="btn btn-danger btn-sm px-3 shadow-sm" id="btnBulkDelete" onclick="bulkDelete()"
                        style="display:none;"><i class="fas fa-trash me-1"></i> Delete Selected</button>
                </span>

                <button class="btn btn-success btn-sm px-3 shadow-sm" id="exportBtn" style="display:none;"><i
                        class="fas fa-file-excel me-1"></i> Export</button>
                <button class="btn btn-secondary btn-sm px-3 shadow-sm" id="printBtn" style="display:none;"><i
                        class="fas fa-print me-1"></i> Print</button>
                <a href="/{{ request()->segment(1) }}/bookings/create" class="btn btn-primary btn-sm px-3 shadow-sm"
                    id="btnNewBooking" style="display:none;"><i class="fas fa-plus me-1"></i> New Booking</a>
            </div>
        </div>

        <!-- 🖥️ Desktop Data Table -->
        <div class="card shadow-sm border-0 d-none d-md-block">
            <div class="card-body">
                <table class="table table-hover table-bordered w-100" id="bookingTable">
                    <thead class="table-light">
                        <tr>
                            <th style="width: 40px;" class="text-center"><i class="fas fa-check-square text-muted"></i></th>
                            <th>Date</th>
                            <th>Customer Info</th>
                            <th>Created By</th>
                            <th>Team Head</th>
                            <th>Phase & Units</th>
                            <th>Type</th>
                            <th>Net Payable (₹)</th>
                            <th>Status</th>
                            <th width="15%">Actions</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
        </div>

        <!-- 📱 Mobile Cards Container -->
        <div class="d-md-none mt-3" id="mobileCardsContainer"></div>

        <!-- 🔥 LOAD MORE BUTTON FOR MOBILE 🔥 -->
        <div class="text-center mt-2 mb-5 d-block d-md-none">
            <button type="button" id="btnLoadMore" class="btn btn-primary rounded-pill px-4 shadow-sm"
                style="display: none;">
                <i class="fas fa-chevron-down me-1"></i> Load More
            </button>
        </div>
    </div>

    <!-- 🟢 VIEW BOOKING MODAL 🟢 -->
    <div class="modal fade" id="viewBookingModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content border-top border-primary border-4">
                <div class="modal-header bg-light pb-2">
                    <h5 class="modal-title fw-bold text-primary"><i class="fas fa-file-invoice me-2"></i> Booking Details
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="bookingDetailsContent"></div>
                <div class="modal-footer bg-light py-2">
                    <button type="button" class="btn btn-secondary btn-sm px-4" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>


  <!-- 🟢 VIEW DECLARATION & CADRE SACRIFICE MODAL 🟢 -->
    <div class="modal fade" id="viewDeclarationModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-fullscreen-md-down modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content border-top border-warning border-4">
                <div class="modal-header bg-light pb-2">
                    <h5 class="modal-title fw-bold text-warning">
                        <i class="fas fa-sitemap me-2"></i> Declaration &amp; Cadre Sacrifice Hierarchy
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover table-bordered mb-0 text-center align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th>Associate Member</th>
                                    <th>From Designation</th>
                                    <th>To Designation</th>
                                    <th class="text-primary">Commission Type</th>
                                    <th class="text-success">Commission (%)</th>
                                    <th class="text-danger">Cadre Sacrifice</th>
                                </tr>
                            </thead>
                            <tbody id="declarationDetailsBody"></tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @include('admin.bookings.partials._unified_declaration_modal')
@endsection
@push('scripts')
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>

    <script>
       // 🔥 STRICT PORTAL-AWARE TOKEN EXTRACTION 🔥
        let currentPortal = window.location.pathname.split('/')[1] || 'admin';
        let apiToken = '';

        if (currentPortal === 'admin' || currentPortal === 'ceo' || currentPortal === 'director') {
            apiToken = localStorage.getItem('admin_token') || '';
        } else if (currentPortal === 'employee') {
            apiToken = localStorage.getItem('emp_token') || '';
        } else if (currentPortal === 'member') {
            apiToken = localStorage.getItem('mem_token') || localStorage.getItem('member_token') || '';
        }

        $.ajaxSetup({
            headers: {
                'Authorization': 'Bearer ' + apiToken,
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            }
        });

        // 🔥 PERSISTENT LEDGER STATE & SCROLL RESTORATION (Desktop + Mobile) 🔥
        const LEDGER_STATE_KEY = 'jv_booking_ledger_state_' + currentPortal;
        if ('scrollRestoration' in history) {
            history.scrollRestoration = 'manual';
        }

        function loadLedgerState() {
            try {
                let raw = sessionStorage.getItem(LEDGER_STATE_KEY);
                return raw ? JSON.parse(raw) : null;
            } catch (e) {
                return null;
            }
        }

        let savedLedgerState = loadLedgerState();
        let isInitialLedgerDraw = true;
        let pendingScrollY = (savedLedgerState && typeof savedLedgerState.scrollY === 'number')
            ? savedLedgerState.scrollY
            : null;
        let pendingFocusBookingId = (savedLedgerState && savedLedgerState.focusId)
            ? savedLedgerState.focusId
            : null;
        let scrollSaveTimer = null;

        function saveLedgerState(override = {}) {
            try {
                let prev = loadLedgerState() || {};
                let dtInfo = (table && typeof table.page === 'function' && !isInitialLedgerDraw)
                    ? table.page.info()
                    : null;

                let payload = {
                    displayStart: (override.displayStart !== undefined)
                        ? override.displayStart
                        : (dtInfo ? dtInfo.start : (prev.displayStart || 0)),
                    pageLength: (override.pageLength !== undefined)
                        ? override.pageLength
                        : (dtInfo ? dtInfo.length : (prev.pageLength || 10)),
                    search: (override.search !== undefined)
                        ? override.search
                        : ((table && !isInitialLedgerDraw) ? table.search() : (prev.search || '')),
                    scrollY: (override.scrollY !== undefined)
                        ? override.scrollY
                        : (window.scrollY || document.documentElement.scrollTop || 0),
                    mobileLimit: currentMobileLimit,
                    focusId: (override.focusId !== undefined) ? override.focusId : (prev.focusId || null),
                    updatedAt: Date.now()
                };
                sessionStorage.setItem(LEDGER_STATE_KEY, JSON.stringify(payload));
            } catch (e) {}
        }

        let globalContext = {};
        let table;
        let p = [];
        let allDesignations = [];
        let isG = false;
        let hasEdit = false,
            hasDelete = false,
            hasAppr = false,
            hasRej = false,
            hasAlt = false;
        let currentMobileLimit = (savedLedgerState && parseInt(savedLedgerState.mobileLimit) >= 10)
            ? parseInt(savedLedgerState.mobileLimit)
            : 10;

        $(document).ready(function() {

            $(document).on('change', '.row-checkbox', function() {
                let checkedCount = $('.row-checkbox:checked').length;
                if (checkedCount > 0) {
                    $('#bulkActions').show().addClass('floating-bulk-actions');
                } else {
                    $('#bulkActions').hide().removeClass('floating-bulk-actions');
                }
            });

            $('#btnSelectAll').click(function() {
                let allChecked = $('.row-checkbox').length === $('.row-checkbox:checked').length;
                $('.row-checkbox').prop('checked', !allChecked).trigger('change');
            });

            $('#btnLoadMore').click(function() {
                currentMobileLimit += 10;
                saveLedgerState();
                table.page.len(currentMobileLimit).draw(false);
            });

            // New Booking / Edit / Convert par click karte hi exact scroll + row ID save karein
            $(document).on('click', '#btnNewBooking, .booking-nav-link', function() {
                let focusId = $(this).data('booking-id') || null;
                saveLedgerState({ focusId: focusId });
            });

            // Live debounced scroll tracking (Back button / refresh dono ke liye)
            $(window).on('scroll', function() {
                clearTimeout(scrollSaveTimer);
                scrollSaveTimer = setTimeout(function() {
                    if (pendingScrollY === null) {
                        saveLedgerState();
                    }
                }, 150);
            });

            window.addEventListener('pagehide', function() {
                saveLedgerState();
            });

            // 🔥 STEP 2: FETCH CONTEXT & APPLY PERMISSIONS 🔥
            $.get('/api/v1/context', function(res) {
                globalContext = res || {};
                let ctx = globalContext;
                isG = ctx.is_god === true;
                p = ctx.permissions || [];

                hasEdit = isG || p.includes('bookings_edit');
                hasDelete = isG || p.includes('bookings_delete');
                hasAppr = isG || p.includes('bookings_appr');
                hasRej = isG || p.includes('bookings_rej');
                hasAlt = isG || p.includes('bookings_alt');

                let hasAdd = isG || p.includes('bookings_add_direct') || p.includes('bookings_add_request');
                let canExport = isG || p.includes('bookings_export');
                let canPrint = isG || p.includes('bookings_print');

                if (hasAdd) $('#btnNewBooking').show();
                if (canExport) $('#exportBtn').show();
                if (canPrint) $('#printBtn').show();
                if (hasDelete) $('#btnBulkDelete').show();

                // 🔥 Designations & Upline Engine
                $.get('/api/v1/declarations/get-all-designations', function(desigRes) {
                    if (desigRes.status === 'success') allDesignations = desigRes.data.sort((a,
                        b) => b.position - a.position);
                });

                if (ctx.role_level === 'member' || ctx.is_member) {
                    $.get(`/api/v1/declarations/get-upline-team-head?member_id=${ctx.profile_id}`, function(
                        thRes) {
                        if (thRes.status === 'success') {
                            loggedInTeamHead = thRes.data.member_id;
                            loggedInTeamHeadDisp =
                                `${thRes.data.member_name} (${thRes.data.member_id})`;
                        }
                    });
                }

                initTable();
            }).fail(function() {
                Swal.fire('Error', 'Failed to authenticate user context!', 'error');
            });
        });

       function initTable() {
            let isMobileViewport = window.innerWidth < 768;
            let restoredLength = isMobileViewport
                ? currentMobileLimit
                : ((savedLedgerState && parseInt(savedLedgerState.pageLength) > 0) ? parseInt(savedLedgerState.pageLength) : 10);
            let restoredStart = isMobileViewport
                ? 0
                : ((savedLedgerState && parseInt(savedLedgerState.displayStart) >= 0) ? parseInt(savedLedgerState.displayStart) : 0);
            let restoredSearch = (savedLedgerState && typeof savedLedgerState.search === 'string')
                ? savedLedgerState.search
                : '';

            table = $('#bookingTable').DataTable({
                processing: true,
                serverSide: true,
                stateSave: false,
                displayStart: restoredStart,
                pageLength: restoredLength,
                search: {
                    search: restoredSearch
                },
                ajax: {
                    url: '/api/v1/bookings',
                    type: 'GET'
                },
                order: [],
                createdRow: function(row, data) {
                    $(row).attr('data-booking-row-id', data.id);
                },
                columns: [{
                        data: 'id',
                        orderable: false,
                        className: 'text-center',
                        render: d =>
                            `<input type="checkbox" class="form-check-input row-checkbox" value="${d}">`
                    },
                    {
                        data: 'created_at',
                        render: data => new Date(data).toLocaleDateString('en-IN', {
                            day: '2-digit',
                            month: 'short',
                            year: 'numeric'
                        })
                    },
                    {
                        data: 'customer',
                        render: function(data, type, row) {
                            if (!data) return 'N/A';
                            let custName = data.customer_name || 'N/A';
                            let custId = data.customer_id || 'N/A';
                            let custCode = data.customer_code ? `(${data.customer_code})` : '';
                            let tempPlotHtml = (row.temp_plot && String(row.temp_plot).trim() !== '' && String(row.temp_plot).trim() !== '0') ?
                                `<br><small class="text-info fw-bold"><i class="fas fa-map-pin"></i> ${row.temp_plot}</small>` :
                                '';
                            return `<div class="fw-bold text-dark">${custName}</div><small class="fw-bold text-primary">${custId}${custCode}</small>${tempPlotHtml}`;
                        }
                    },
                    {
                        data: 'creator',
                        render: function(data, type, row) {
                            if (!data)
                                return `<span class="badge bg-secondary">${row.created_by || 'SYS'}</span>`;
                            let name = data.member_name || data.name || data.full_name || 'Admin';
                            let idStr = data.member_id ? ` (${data.member_id})` : '';
                            return `<span class="badge bg-light text-dark border"><i class="fas fa-user-edit text-primary"></i> ${name}${idStr}</span>`;
                        }
                    },
                    {
                        data: 'customer',
                        render: function(data) {
                            if (!data || !data.team_head) return '<span class="text-muted">N/A</span>';
                            let thName = data.team_head_member ? data.team_head_member.member_name :
                                'Team Head';
                            return `<span class="fw-bold text-dark">${thName}</span><br><small class="text-muted"><i class="fas fa-crown text-warning"></i> ${data.team_head}</small>`;
                        }
                    },
                    {
                        data: null,
                        render: function(data, type, row) {
                            let phaseName = row.phase ? row.phase.phase_name : 'N/A';
                            let units = row.booking_units && row.booking_units.length > 0 ? row
                                .booking_units.map(u => u.property_unit ? u.property_unit.unit_number : '')
                                .join(', ') : 'N/A';
                            return `<b>${phaseName}</b><br><small class="text-muted">Units: ${units}</small>`;
                        }
                    },
                    {
                        data: 'booking_type',
                        render: data =>
                            `<span class="badge bg-${data === 'token' ? 'info' : 'success'} text-uppercase">${data}</span>`
                    },
                    {
                        data: 'net_payable',
                        render: data =>
                            `<span class="fw-bold text-success">₹${parseFloat(data).toFixed(2)}</span>`
                    },
                    {
                        data: 'status',
                        render: data => {
                            let color = data === 'confirmed' ? 'success' : (data === 'cancelled' ?
                                'danger' : (data === 'pending' ? 'warning' : 'secondary'));
                            return `<span class="badge bg-${color} text-uppercase">${data}</span>`;
                        }
                    },
                    {
                        data: null,
                        orderable: false,
                        className: 'text-end text-nowrap',
                        render: function(data, type, row) {
                            let btns =
                                `<button class="btn btn-sm btn-outline-primary me-1" onclick="viewBooking(${row.id})" title="View Details"><i class="fas fa-eye"></i></button>`;

                            if (row.customer) {
                                btns +=
                                    `<button class="btn btn-sm btn-outline-warning me-1" onclick="viewDeclaration(${row.id})" title="View/Edit Declaration Hierarchy"><i class="fas fa-sitemap"></i></button>`;
                            }
                            if (hasEdit) {
                                let portal = window.location.pathname.split('/')[1];
                                btns +=
                                    `<a href="/${portal}/bookings/${row.id}/edit" class="btn btn-sm btn-outline-secondary flex-fill booking-nav-link" data-booking-id="${row.id}"><i class="fas fa-edit"></i></a>`;
                            }
                            if (row.status === 'pending') {
                                if (hasAppr) btns +=
                                    `<button class="btn btn-sm btn-outline-success me-1" onclick="updateStatus(${row.id}, 'approve')" title="Approve & Confirm"><i class="fas fa-check"></i></button>`;
                                if (hasRej) btns +=
                                    `<button class="btn btn-sm btn-outline-warning me-1" onclick="updateStatus(${row.id}, 'reject')" title="Reject & Free Plot"><i class="fas fa-times"></i></button>`;
                            }
                            if (row.status === 'confirmed') {
                                if (row.booking_type === 'token' && hasAlt) {
                                    btns +=
                                        `<a href="/${currentPortal}/bookings/convert?id=${row.id}" class="btn btn-sm btn-outline-info me-1 booking-nav-link" data-booking-id="${row.id}" title="Convert to Allotment"><i class="fas fa-exchange-alt"></i></a>`;
                                }
                                if (hasDelete) {
                                    btns +=
                                        `<button class="btn btn-sm btn-outline-danger me-1" onclick="cancelBooking(${row.id})" title="Cancel Booking & Restore Map"><i class="fas fa-ban"></i></button>`;
                                }
                            }
                            if (hasDelete && row.status === 'cancelled') {
                                btns +=
                                    `<button class="btn btn-sm btn-danger ms-1" onclick="deleteBooking(${row.id})" title="Delete Record"><i class="fas fa-trash"></i></button>`;
                            }
                            return btns;
                        }
                    }
                ],
                drawCallback: function() {
                    let records = this.api().rows({
                        page: 'current'
                    }).data();
                    let mobileHtml = records.length === 0 ?
                        `<div class="alert alert-secondary text-center">No Bookings found.</div>` : '';

                    records.each(function(row) {
                        let customerNameStr = row.customer ? (row.customer.customer_name || 'N/A') : 'N/A';
                        let customerIdStr = row.customer ? (row.customer.customer_id || 'N/A') : 'N/A';
                        let customerCodeStr = (row.customer && row.customer.customer_code) ? `(${row.customer.customer_code})` : '';
                        let customerIdWithCode = `${customerIdStr}${customerCodeStr}`;
                        let phaseName = row.phase ? row.phase.phase_name : 'N/A';
                        let units = row.booking_units && row.booking_units.length > 0 ? row
                            .booking_units.map(u => u.property_unit ? u.property_unit.unit_number : '')
                            .join(', ') : 'N/A';

                        let color = row.status === 'confirmed' ? 'success' : (row.status ===
                            'cancelled' ? 'danger' : (row.status === 'pending' ? 'warning' :
                                'secondary'));
                        let statusBadge =
                            `<span class="badge bg-${color} text-uppercase">${row.status}</span>`;
                        let typeBadge =
                            `<span class="badge bg-${row.booking_type === 'token' ? 'info' : 'success'} text-uppercase">${row.booking_type}</span>`;

                        let btns =
                            `<button class="btn btn-sm btn-outline-primary me-1" onclick="viewBooking(${row.id})" title="View Details"><i class="fas fa-eye"></i></button>`;

                        if (row.customer) btns +=
                            `<button class="btn btn-sm btn-outline-warning me-1" onclick="viewDeclaration(${row.id})" title="View/Edit Declaration Hierarchy"><i class="fas fa-sitemap"></i></button>`;
                     if (hasEdit) {
                            let portal = window.location.pathname.split('/')[1];
                            btns +=
                                `<a href="/${portal}/bookings/${row.id}/edit" class="btn btn-sm btn-outline-secondary flex-fill booking-nav-link" data-booking-id="${row.id}"><i class="fas fa-edit"></i></a>`;
                        }

                        if (row.status === 'pending') {
                            if (hasAppr) btns +=
                                `<button class="btn btn-sm btn-outline-success flex-fill" onclick="updateStatus(${row.id}, 'approve')"><i class="fas fa-check"></i></button>`;
                            if (hasRej) btns +=
                                `<button class="btn btn-sm btn-outline-warning flex-fill" onclick="updateStatus(${row.id}, 'reject')"><i class="fas fa-times"></i></button>`;
                        }
                        if (row.status === 'confirmed') {
                            if (row.booking_type === 'token' && hasAlt) btns +=
                                `<a href="/${currentPortal}/bookings/convert?id=${row.id}" class="btn btn-sm btn-outline-info flex-fill booking-nav-link" data-booking-id="${row.id}"><i class="fas fa-exchange-alt"></i></a>`;
                            if (hasDelete) btns +=
                                `<button class="btn btn-sm btn-outline-danger flex-fill" onclick="cancelBooking(${row.id})"><i class="fas fa-ban"></i></button>`;
                        }
                        if (hasDelete && row.status === 'cancelled') btns +=
                            `<button class="btn btn-sm btn-danger flex-fill" onclick="deleteBooking(${row.id})"><i class="fas fa-trash"></i></button>`;

                        mobileHtml += `
                            <div class="mobile-card d-md-none" data-booking-row-id="${row.id}">
                                <div class="d-flex justify-content-between align-items-start mb-2">
                                    <div class="d-flex align-items-center gap-2">
                                        <input type="checkbox" class="form-check-input row-checkbox mt-0 border-dark" value="${row.id}">
                                        <div>
                                            <h6 class="fw-bold text-primary mb-0">${customerIdStr}</h6>
                                            <small class="text-muted">${new Date(row.created_at).toLocaleDateString('en-IN')}</small>
                                        </div>
                                    </div>
                                    <div class="text-end">${statusBadge}<br><div class="mt-1">${typeBadge}</div></div>
                                </div>
                                <div class="bg-light p-2 rounded small mb-2 border">
                                    <b><i class="fas fa-id-badge text-secondary"></i> Customer ID: ${customerIdStr}</b><br>
                                    <i class="fas fa-map-marker-alt text-secondary"></i> ${phaseName} <span class="text-danger fw-bold">(${units})</span><br>
                                    <i class="fas fa-rupee-sign text-secondary"></i> Net Payable: <strong class="text-success fs-6">₹${parseFloat(row.net_payable).toFixed(2)}</strong>
                                </div>
                                <div class="d-flex gap-1 border-top pt-2 mt-2">${btns}</div>
                            </div>`;
                    });
                    $('#mobileCardsContainer').html(mobileHtml);

                  let api = this.api();
                    let info = api.page.info();

                    // Delete wagairah ke baad agar saved page khali pad jaye to last valid page par le aao
                    if (info.recordsDisplay > 0 && info.start >= info.recordsDisplay) {
                        let lastValidPage = Math.max(0, Math.ceil(info.recordsDisplay / info.length) - 1);
                        isInitialLedgerDraw = false;
                        saveLedgerState({
                            displayStart: lastValidPage * info.length,
                            pageLength: info.length,
                            search: api.search(),
                            scrollY: 0
                        });
                        api.page(lastValidPage).draw(false);
                        return;
                    }

                    isInitialLedgerDraw = false;
                    saveLedgerState({
                        displayStart: info.start,
                        pageLength: info.length,
                        search: api.search()
                    });

                    if (info.recordsDisplay > currentMobileLimit) {
                        $('#btnLoadMore').show();
                    } else {
                        $('#btnLoadMore').hide();
                    }

                    // Wapas aane par exact scroll position + last edited row highlight restore karein
                    if (pendingScrollY !== null) {
                        let targetY = pendingScrollY;
                        let focusId = pendingFocusBookingId;
                        pendingScrollY = null;
                        pendingFocusBookingId = null;

                        requestAnimationFrame(function() {
                            setTimeout(function() {
                                window.scrollTo(0, targetY);
                                if (focusId) {
                                    let $targetEl = $(`[data-booking-row-id="${focusId}"]:visible`).first();
                                    if ($targetEl.length) {
                                        $targetEl.css('transition', 'background-color 0.6s ease')
                                            .addClass('bg-warning-subtle');
                                        setTimeout(() => $targetEl.removeClass('bg-warning-subtle'), 1600);
                                    }
                                }
                            }, 80);
                        });
                    }
                }
            });

            // Page / Search / Length manually change hone par updated page info save karein
            $('#bookingTable').on('page.dt search.dt length.dt', function() {
                pendingScrollY = null;
                setTimeout(function() {
                    let info = table.page.info();
                    saveLedgerState({
                        displayStart: info.start,
                        pageLength: info.length,
                        search: table.search(),
                        scrollY: 0,
                        focusId: null
                    });
                }, 0);
            });
        }
        // ==========================================
        // 🔥 ACTION APIs 🔥
        // ==========================================

        window.updateStatus = function(id, action) {
            Swal.fire({
                title: action === 'approve' ? 'Approve Booking?' : 'Reject Booking?',
                text: action === 'approve' ? 'This will confirm the booking.' :
                    'This will reject the booking and FREE the plot.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: action === 'approve' ? '#28a745' : '#d33',
                confirmButtonText: action === 'approve' ? 'Yes, Approve!' : 'Yes, Reject!'
            }).then((result) => {
                if (result.isConfirmed) {
                    Swal.fire({
                        title: 'Processing...',
                        allowOutsideClick: false,
                        didOpen: () => {
                            Swal.showLoading();
                        }
                    });
                    $.post(`/api/v1/bookings/${id}/status`, {
                        action: action
                    }, function(res) {
                        if (res.success) {
                            Swal.fire('Success!', res.message, 'success');
                            table.ajax.reload(null, false);
                        } else {
                            Swal.fire('Error', res.message, 'error');
                        }
                    }).fail(function(err) {
                        Swal.fire('Error', err.responseJSON?.message || 'Server Error', 'error');
                    });
                }
            });
        };

        window.cancelBooking = function(bookingId) {
            Swal.fire({
                title: 'Cancel Booking?',
                text: "This will permanently cancel the booking and RESTORE original map shapes. You cannot undo this!",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                confirmButtonText: 'Yes, Cancel & Restore!'
            }).then((result) => {
                if (result.isConfirmed) {
                    Swal.fire({
                        title: 'Restoring Map...',
                        allowOutsideClick: false,
                        didOpen: () => {
                            Swal.showLoading();
                        }
                    });
                    $.post(`/api/v1/bookings/${bookingId}/cancel`, function(res) {
                        if (res.success) {
                            Swal.fire('Restored!', res.message, 'success');
                            table.ajax.reload(null, false);
                        } else {
                            Swal.fire('Error', res.message, 'error');
                        }
                    }).fail(function() {
                        Swal.fire('Error', 'Server failed to process cancellation.', 'error');
                    });
                }
            });
        };

        window.bulkDelete = function() {
            let ids = [];
            $('.row-checkbox:checked').each(function() {
                ids.push($(this).val());
            });
            if (ids.length === 0) return Swal.fire('Wait!', 'Please select at least one booking.', 'warning');
            Swal.fire({
                title: `Delete ${ids.length} Bookings?`,
                text: "You won't be able to revert this!",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                confirmButtonText: 'Yes, delete them!'
            }).then((result) => {
                if (result.isConfirmed) {
                    Swal.fire({
                        title: 'Deleting...',
                        allowOutsideClick: false,
                        didOpen: () => {
                            Swal.showLoading();
                        }
                    });
                    $.post('/api/v1/bookings/bulk-delete', {
                        ids: ids
                    }, function(res) {
                        if (res.success) {
                            Swal.fire('Deleted!', res.message, 'success');
                            $('#bulkActions').hide();
                            table.ajax.reload(null, false);
                        } else {
                            Swal.fire('Error', res.message, 'error');
                        }
                    }).fail(function(err) {
                        Swal.fire('Error', err.responseJSON?.message || 'Server Error', 'error');
                    });
                }
            });
        };

        window.deleteBooking = function(id) {
            Swal.fire({
                title: 'Delete Booking?',
                text: "This will remove the record completely.",
                icon: 'error',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                confirmButtonText: 'Yes, Delete!'
            }).then((result) => {
                if (result.isConfirmed) {
                    $.ajax({
                        url: `/api/v1/bookings/${id}`,
                        type: 'DELETE',
                        success: function(res) {
                            if (res.success) {
                                Swal.fire('Deleted!', res.message, 'success');
                                table.ajax.reload(null, false);
                            }
                        }
                    });
                }
            });
        };

        window.viewBooking = function(id) {
            let rowData = table.rows().data().toArray().find(r => r.id === id);
            if (!rowData) return;
            let unitsHtml = rowData.booking_units && rowData.booking_units.length > 0 ? rowData.booking_units.map(u => {
                let unitName = u.property_unit ? u.property_unit.unit_number : 'N/A';
                let finalRateVal = (u.final_rate !== null && u.final_rate !== undefined && u.final_rate !==
                        '') ?
                    parseFloat(u.final_rate) :
                    parseFloat(u.rate_applied || 0);
                let finalTotalVal = (u.final_total_amount !== null && u.final_total_amount !== undefined && u
                        .final_total_amount !== '') ?
                    parseFloat(u.final_total_amount) :
                    parseFloat(u.total_amount || 0);
                return `<tr>
                    <td><b>${unitName}</b></td>
                    <td class="text-center">${u.area_taken} SqFt</td>
                    <td class="text-end">₹${parseFloat(u.rate_applied || 0).toFixed(2)}</td>
                    <td class="text-end text-primary fw-bold">₹${finalRateVal.toFixed(2)}</td>
                    <td class="text-end text-muted">₹${parseFloat(u.total_amount || 0).toFixed(2)}</td>
                    <td class="text-end text-success fw-bold">₹${finalTotalVal.toFixed(2)}</td>
                </tr>`;
            }).join('') : `<tr><td colspan="6" class="text-center">Temp Plot / Token Advance Only</td></tr>`;

            let hasVillaAreas = (rowData.builtup_area !== null && rowData.builtup_area !== undefined && rowData
                    .builtup_area !== '') ||
                (rowData.carpet_area !== null && rowData.carpet_area !== undefined && rowData.carpet_area !== '') ||
                (rowData.super_builtup_area !== null && rowData.super_builtup_area !== undefined && rowData
                    .super_builtup_area !== '') ||
                (rowData.extent !== null && rowData.extent !== undefined && rowData.extent !== '');

            let villaAreaHtml = hasVillaAreas ? `
                <div class="col-12 mt-3">
                    <h6 class="fw-bold text-success border-bottom pb-1"><i class="fas fa-home"></i> Villa Area Details (SqFt)</h6>
                    <div class="row g-2 small">
                        <div class="col-md-3"><div class="bg-light p-2 rounded border text-center"><span class="text-muted d-block">Built-up Area</span><strong>${rowData.builtup_area ?? '-'}</strong></div></div>
                        <div class="col-md-3"><div class="bg-light p-2 rounded border text-center"><span class="text-muted d-block">Carpet Area</span><strong>${rowData.carpet_area ?? '-'}</strong></div></div>
                        <div class="col-md-3"><div class="bg-light p-2 rounded border text-center"><span class="text-muted d-block">Super Built-up</span><strong>${rowData.super_builtup_area ?? '-'}</strong></div></div>
                        <div class="col-md-3"><div class="bg-light p-2 rounded border text-center"><span class="text-muted d-block">Extent</span><strong>${rowData.extent ?? '-'}</strong></div></div>
                    </div>
                </div>` : '';

            let html = `
                <div class="row g-3">
                    <div class="col-md-6"><p class="text-muted small mb-0">Booking Date</p><h6 class="fw-bold">${new Date(rowData.created_at).toLocaleDateString('en-IN', {day:'2-digit', month:'short', year:'numeric'})}</h6></div>
                    <div class="col-md-6"><p class="text-muted small mb-0">Status & Type</p><span class="badge bg-${rowData.status === 'confirmed' ? 'success' : (rowData.status === 'cancelled' ? 'danger' : 'warning')} text-uppercase px-2 py-1">${rowData.status}</span> <span class="badge bg-${rowData.booking_type === 'token' ? 'info' : 'success'} text-uppercase px-2 py-1">${rowData.booking_type}</span></div>
                    <div class="col-12"><hr class="my-1"></div>
                    <div class="col-md-6"><h6 class="fw-bold text-secondary mb-2"><i class="fas fa-user"></i> Customer Info</h6><div class="bg-light p-2 rounded border"><strong class="text-primary">${rowData.customer ? rowData.customer.customer_id : 'N/A'}</strong></div></div>
                    <div class="col-md-6"><h6 class="fw-bold text-secondary mb-2"><i class="fas fa-building"></i> Project Info</h6><div class="bg-light p-2 rounded border"><strong>${rowData.phase ? rowData.phase.phase_name : 'N/A'}</strong><br><small><i class="fas fa-briefcase"></i> ${rowData.company ? rowData.company.company_name : 'N/A'}</small></div></div>
                    ${villaAreaHtml}
                    <div class="col-12 mt-4"><h6 class="fw-bold text-secondary border-bottom pb-1"><i class="fas fa-vector-square"></i> Allotted Units</h6><table class="table table-sm table-bordered"><thead class="table-light"><tr><th>Unit Number</th><th class="text-center">Area Taken</th><th class="text-end">Rate Applied</th><th class="text-end text-primary">Final Rate</th><th class="text-end">Total Value</th><th class="text-end text-success">Final Total</th></tr></thead><tbody>${unitsHtml}</tbody></table></div>
                    <div class="col-12 mt-2"><h6 class="fw-bold text-secondary border-bottom pb-1"><i class="fas fa-rupee-sign"></i> Financial Summary</h6><table class="table table-sm table-borderless"><tr><th width="70%">Base Amount</th><td class="text-end fw-bold text-dark">₹${parseFloat(rowData.base_amount).toFixed(2)}</td></tr><tr><th>Total Discount Applied</th><td class="text-end fw-bold text-danger">- ₹${parseFloat(rowData.discount_amount).toFixed(2)}</td></tr><tr class="border-top"><th class="fs-5">Net Payable Amount</th><td class="text-end fs-5 fw-bold text-success">₹${parseFloat(rowData.net_payable).toFixed(2)}</td></tr></table></div>
                </div>`;
            $('#bookingDetailsContent').html(html);
            $('#viewBookingModal').modal('show');
        }
        // ==============================================================
        // 🔥 NAYA ENGINE: INDEX PAGE DECLARATION (SPLIT COMMISSION & STRICT HIERARCHY) 🔥
        // ==============================================================
        window.currentBookingIsPlot = true;

        // ==============================================================
        // 🔥 UNIFIED DECLARATION MODAL WIRING (SAME RULES AS DECLARATION FORM) 🔥
        // ==============================================================
        window.currentBookingIsPlot = true;

        window.viewDeclaration = function(id) {
            let rowData = table.rows().data().toArray().find(r => r.id === id);
            if (!rowData || !rowData.customer) return;

            window.currentBookingIsPlot = true;
            if (rowData.booking_units && rowData.booking_units.length > 0) {
                rowData.booking_units.forEach(bu => {
                    let u = bu.property_unit;
                    if (u && u.entity_type) {
                        let eType = u.entity_type.toLowerCase();
                        if (eType.includes('villa') || eType.includes('simplex') || eType.includes('duplex') ||
                            eType.includes('house')) {
                            window.currentBookingIsPlot = false;
                        }
                    }
                });
            }

            Swal.fire({
                title: 'Checking Hierarchy...',
                allowOutsideClick: false,
                didOpen: () => Swal.showLoading()
            });

            $.get(`/api/v1/bookings/check-declaration/${rowData.customer_id}?booking_id=${rowData.id}&profile_id=${encodeURIComponent(globalContext.profile_id || '')}`,
                function(res) {
                    Swal.close();
                    let loggedInPos = res.logged_in_position || 12;

                    if (res.success && res.has_declaration && res.forms.length > 0) {
                        let latestForm = res.forms[0];
                        Swal.fire({
                            title: 'Declaration Found',
                            text: 'Kya aap isko sirf View karna chahte hain, ya Edit / Cadre Sacrifice update karna chahte hain?',
                            icon: 'info',
                            showCancelButton: true,
                            showDenyButton: true,
                            confirmButtonText: '<i class="fas fa-eye"></i> View Only',
                            denyButtonText: '<i class="fas fa-edit"></i> Edit / Top-Up',
                            cancelButtonText: 'Cancel',
                            customClass: {
                                actions: 'gap-2'
                            }
                        }).then((result) => {
                            if (result.isConfirmed) {
                                showReadOnlyHierarchy(latestForm.rows || [], loggedInPos, res.team_head, latestForm.cadre_discounts || []);
                            } else if (result.isDenied) {
                                UnifiedDeclModal.open({
                                    title: '<i class="fas fa-sitemap me-2"></i> Edit / Top-Up Declaration & Cadre Sacrifice',
                                    bookingId: rowData.id,
                                    pbNo: (rowData.status !== 'cancelled' && rowData.passbook_no) ? rowData.passbook_no : '',
                                    declarationId: latestForm.id || '',
                                    tokenNo: latestForm.token_no || '',
                                    companyId: rowData.company_id || '',
                                    branchId: rowData.branch_id || '',
                                    customerIds: String(rowData.customer_id),
                                    teamHeadId: res.team_head || '',
                                    teamHeadName: res.team_head_name || '',
                                    existingRows: latestForm.rows || [],
                                    isPlotOnly: !!window.currentBookingIsPlot,
                                    syncExistingBooking: true,
                                    onSaved: function(saveRes) {
                                        let msg = 'Declaration Saved!';
                                        if (saveRes && saveRes.booking_sync && saveRes.booking_sync.synced) {
                                            msg = `Declaration Saved! Booking Net Payable updated to ₹${parseFloat(saveRes.booking_sync.final_net_payable || 0).toFixed(2)}.`;
                                        }
                                        Swal.fire('Success', msg, 'success');
                                        table.ajax.reload(null, false);
                                    }
                                });
                            }
                        });
                    } else {
                        Swal.fire({
                            title: 'No Declaration Found',
                            text: 'Is booking ke liye koi Declaration Form nahi hai. Kya aap abhi banana chahte hain?',
                            icon: 'warning',
                            showCancelButton: true,
                            confirmButtonColor: '#28a745',
                            confirmButtonText: '<i class="fas fa-plus"></i> Create Form',
                            cancelButtonText: 'Cancel'
                        }).then((result) => {
                            if (result.isConfirmed) {
                                UnifiedDeclModal.open({
                                    title: '<i class="fas fa-sitemap me-2"></i> Create Declaration & Cadre Sacrifice',
                                    bookingId: rowData.id,
                                    pbNo: (rowData.status !== 'cancelled' && rowData.passbook_no) ? rowData.passbook_no : '',
                                    companyId: rowData.company_id || '',
                                    branchId: rowData.branch_id || '',
                                    customerIds: String(rowData.customer_id),
                                    teamHeadId: res.team_head || '',
                                    teamHeadName: res.team_head_name || '',
                                    existingRows: [],
                                    isPlotOnly: !!window.currentBookingIsPlot,
                                    syncExistingBooking: true,
                                    onSaved: function(saveRes) {
                                        let msg = 'Declaration Created!';
                                        if (saveRes && saveRes.booking_sync && saveRes.booking_sync.synced) {
                                            msg = `Declaration Created! Booking Net Payable updated to ₹${parseFloat(saveRes.booking_sync.final_net_payable || 0).toFixed(2)}.`;
                                        }
                                        Swal.fire('Success', msg, 'success');
                                        table.ajax.reload(null, false);
                                    }
                                });
                            }
                        });
                    }
                }).fail(function() {
                Swal.fire('Error', 'Network connection failed!', 'error');
            });
        };

        // READ-ONLY VIEW (Commission % + Cadre Sacrifice Mode/Amount + Direct Sacrifice Support)
        function showReadOnlyHierarchy(formRows, loggedInPos, teamHeadId, cadreDiscounts = []) {
            let isMember = (globalContext.is_member === true || globalContext.role_level === 'member');
            let myProfileId = globalContext.profile_id;
            let html = '';

            formRows.forEach(r => {
                let dFrom = allDesignations.find(d => d.id == r.designation_from);
                let dTo = allDesignations.find(d => d.id == r.designation_to);
                let posFrom = dFrom ? parseInt(dFrom.position) : 0;
                let posTo = dTo ? parseInt(dTo.position) : 0;

                if (isMember && posFrom > loggedInPos) return;

                let rawMem = String(r.member_id || '').trim();
                let isDirect = !!r.is_direct_sacrifice || rawMem === '' || rawMem.toUpperCase() === 'DIRECT';
                let isTeamHeadRow = (!isDirect && rawMem === teamHeadId);
                let rowClass = (!isDirect && rawMem === myProfileId) ? 'table-warning fw-bold' : (isDirect ? 'table-light' : '');
                let memberCell = isDirect
                    ? '<span class="badge bg-warning text-dark">Direct Sacrifice (No Member)</span>'
                    : `${rawMem}${isTeamHeadRow ? ' <i class="fas fa-crown text-warning ms-1" title="Team Head"></i>' : ''}`;

                let cType = r.discount_type || 'plot';
                let cTypeText = cType === 'both'
                    ? '<span class="badge bg-primary">Both (Plot+Const)</span>'
                    : (cType === 'construction'
                        ? '<span class="badge bg-info text-dark">Const. Only</span>'
                        : '<span class="badge bg-success">Plot Only</span>');

                let minP = Math.min(posFrom, posTo);
                let maxP = Math.max(posFrom, posTo);
                let plotPct = 0, constPct = 0;

                if (!isDirect) {
                    allDesignations.forEach(d => {
                        let p = parseInt(d.position);
                        if (p >= minP && p <= maxP) {
                            if (cType === 'plot' || cType === 'both') plotPct += parseFloat(d.plot_commission || 0);
                            if (cType === 'construction' || cType === 'both') constPct += parseFloat(d.construction_commission || 0);
                        }
                    });
                }

                let pctBadge = isDirect
                    ? '<span class="text-muted">0.00%</span>'
                    : (cType === 'both'
                        ? `<span class="fw-bold text-success">Plot: ${plotPct.toFixed(2)}% | Const: ${constPct.toFixed(2)}%</span>`
                        : (cType === 'construction'
                            ? `<span class="fw-bold text-info">${constPct.toFixed(2)}%</span>`
                            : `<span class="fw-bold text-success">${plotPct.toFixed(2)}%</span>`));

                // Cadre Sacrifice Cell
                let sacHtml = '<span class="text-muted">-</span>';
                if (r.cadre_sacrifice || isDirect) {
                    let sFrom = allDesignations.find(d => d.id == (r.sacrifice_from || r.designation_from));
                    let sTo = allDesignations.find(d => d.id == (r.sacrifice_to || r.designation_to));
                    let sRange = (sFrom && sTo)
                        ? (sFrom.id == sTo.id ? `${sFrom.designation_code || sFrom.designation_name}` : `${sFrom.designation_code || sFrom.designation_name} - ${sTo.designation_code || sTo.designation_name}`)
                        : 'Sacrificed';
                    let sAmt = parseFloat(r.cadre_discount_amount || 0);
                    sacHtml = sAmt > 0
                        ? `<span class="badge bg-warning text-dark">${sRange} | Flat ₹${sAmt.toLocaleString('en-IN', { minimumFractionDigits: 2 })}</span>`
                        : `<span class="badge bg-danger-subtle text-danger border border-danger-subtle">${sRange} (Cadre %)</span>`;
                }

                html += `<tr class="${rowClass}">
                    <td>${memberCell}</td>
                    <td>${dFrom ? dFrom.designation_name : 'Unknown'} (Pos: ${posFrom})</td>
                    <td>${dTo ? dTo.designation_name : 'Unknown'} (Pos: ${posTo})</td>
                    <td>${cTypeText}</td>
                    <td>${pctBadge}</td>
                    <td>${sacHtml}</td>
                </tr>`;
            });

            if (html === '') {
                html = `<tr><td colspan="6" class="text-center text-muted py-4">You are not authorized to view this hierarchy.</td></tr>`;
            }
            $('#declarationDetailsBody').html(html);
            $('#viewDeclarationModal').modal('show');
        }
    </script>
@endpush
