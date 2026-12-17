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


    <!-- 🟢 NAYA: VIEW CADRE DECLARATION MODAL (SMART HIERARCHY) 🟢 -->
    <div class="modal fade" id="viewDeclarationModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content border-top border-warning border-4">
                <div class="modal-header bg-light pb-2">
                    <h5 class="modal-title fw-bold text-warning"><i class="fas fa-sitemap me-2"></i> Cadre Sacrifice
                        Hierarchy</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover table-bordered mb-0 text-center">
                            <thead class="table-light">
                                <tr>
                                    <th>Associate Member</th>
                                    <th>From Designation</th>
                                    <th>To Designation</th>
                                    <th>Commission Type</th>
                                    <th>Commission (%)</th>
                                </tr>
                            </thead>
                            <tbody id="declarationDetailsBody"></tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <!-- 🟢 NAYA: VIEW DECLARATION MODAL (SMART HIERARCHY) 🟢 -->
    <div class="modal fade" id="viewDeclarationModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content border-top border-warning border-4">
                <div class="modal-header bg-light pb-2">
                    <h5 class="modal-title fw-bold text-warning"><i class="fas fa-sitemap me-2"></i> Declaration Hierarchy
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover table-bordered mb-0 text-center">
                            <thead class="table-light">
                                <tr>
                                    <th>Associate Member</th>
                                    <th>From Designation</th>
                                    <th>To Designation</th>
                                    <th class="text-primary">Commission Type</th>
                                    <th class="text-success">Commission (%)</th>
                                </tr>
                            </thead>
                            <tbody id="declarationDetailsBody"></tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- 🟢 NAYA: CREATE/TOP-UP DECLARATION FORM MODAL FOR INDEX 🟢 -->
    <div class="modal fade" id="declarationModal" tabindex="-1" style="z-index: 1060;" data-bs-backdrop="static">
        <div class="modal-dialog modal-xl modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg">
                <div class="modal-header bg-warning text-dark border-0">
                    <h5 class="modal-title fw-bold"><i class="fas fa-sitemap me-2"></i> Unified Commission Declaration
                        Form</h5>
                    <button type="button" class="btn-close shadow-none" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body bg-light">
                    <!-- Hidden field to map customer from Index page -->
                    <input type="hidden" id="idx_customer_id">

                    <div class="row mb-3 bg-white p-3 rounded shadow-sm border border-warning" id="unified_th_row"
                        style="display: none;">
                        <div class="col-md-6">
                            <label class="form-label fw-bold text-dark mb-1"><i
                                    class="fas fa-crown text-warning me-1"></i> Select Unified Team Head</label>
                            <input type="text" id="unified_team_head_search"
                                class="form-control border-warning fw-bold" list="unifiedTeamHeadList"
                                placeholder="Search Team Head..." autocomplete="off">
                            <datalist id="unifiedTeamHeadList"></datalist>
                            <input type="hidden" id="unified_team_head_id">
                        </div>
                        <div class="col-md-6 d-flex align-items-end">
                            <small class="text-muted fw-bold"><i class="fas fa-info-circle text-primary"></i> Team head
                                select karne ke baad niche hierarchy khud ban jayegi.</small>
                        </div>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-bordered bg-white shadow-sm" id="declarationTable">
                            <thead class="bg-dark text-white">
                                <tr>
                                    <th style="width: 25%;">Select Downline Member</th>
                                    <th style="width: 20%;">Designation From</th>
                                    <th style="width: 20%;">Designation To</th>
                                    <th style="width: 20%;">Commission Type</th>
                                    <th style="width: 15%; text-align: center;">Action</th>
                                </tr>
                            </thead>
                            <tbody id="declarationBody"></tbody>
                        </table>
                    </div>
                </div>
                <div class="modal-footer border-top-0 d-flex justify-content-end">
                    <button type="button" class="btn btn-secondary px-4 fw-bold rounded-pill"
                        data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-success px-5 fw-bold shadow-sm rounded-pill"
                        id="saveQuickDeclarationBtn">Save Declaration</button>
                </div>
            </div>
        </div>
    </div>
@endsection
@push('scripts')
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>

    <script>
        // 🔥 SMART TOKEN EXTRACTION 🔥
        let currentPortal = window.location.pathname.split('/')[1];
        let apiToken = '';

        if (currentPortal === 'admin' || currentPortal === 'ceo') {
            apiToken = localStorage.getItem('admin_token');
        } else if (currentPortal === 'employee') {
            apiToken = localStorage.getItem('emp_token');
        } else if (currentPortal === 'member') {
            apiToken = localStorage.getItem('member_token');
        }

        // 🔥 Global Ajax Setup 🔥
        $.ajaxSetup({
            headers: {
                'Authorization': 'Bearer ' + apiToken,
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            }
        });

        let globalContext = {};
        let table;
        let p = [];
        let allDesignations = [];
        let loggedInTeamHead = null;
        let loggedInTeamHeadDisp = null;
        let unifiedTeamHeadMap = {};
        window.rowCounter = 0;
        let isG = false;
        let hasEdit = false,
            hasDelete = false,
            hasAppr = false,
            hasRej = false,
            hasAlt = false;
        let currentMobileLimit = 10;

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
                table.page.len(currentMobileLimit).draw(false);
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
            table = $('#bookingTable').DataTable({
                processing: true,
                serverSide: true,
                ajax: {
                    url: '/api/v1/bookings',
                    type: 'GET'
                },
                order: [
                    [1, 'desc']
                ],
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
                            let tempPlotHtml = row.temp_plot ?
                                `<br><small class="text-info fw-bold"><i class="fas fa-map-pin"></i> ${row.temp_plot}</small>` :
                                '';
                            return `<span class="fw-bold text-primary">${data.customer_id || 'N/A'}</span>${tempPlotHtml}`;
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
                                    `<a href="/${portal}/bookings/${row.id}/edit" class="btn btn-sm btn-outline-secondary flex-fill"><i class="fas fa-edit"></i></a>`;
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
                                        `<a href="/admin/bookings/convert?id=${row.id}" class="btn btn-sm btn-outline-info me-1" title="Convert to Allotment"><i class="fas fa-exchange-alt"></i></a>`;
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
                        let customerIdStr = row.customer ? row.customer.customer_id : 'N/A';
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
                                `<a href="/${portal}/bookings/${row.id}/edit" class="btn btn-sm btn-outline-secondary flex-fill"><i class="fas fa-edit"></i></a>`;
                        }

                        if (row.status === 'pending') {
                            if (hasAppr) btns +=
                                `<button class="btn btn-sm btn-outline-success flex-fill" onclick="updateStatus(${row.id}, 'approve')"><i class="fas fa-check"></i></button>`;
                            if (hasRej) btns +=
                                `<button class="btn btn-sm btn-outline-warning flex-fill" onclick="updateStatus(${row.id}, 'reject')"><i class="fas fa-times"></i></button>`;
                        }
                        if (row.status === 'confirmed') {
                            if (row.booking_type === 'token' && hasAlt) btns +=
                                `<a href="/admin/bookings/convert?id=${row.id}" class="btn btn-sm btn-outline-info flex-fill"><i class="fas fa-exchange-alt"></i></a>`;
                            if (hasDelete) btns +=
                                `<button class="btn btn-sm btn-outline-danger flex-fill" onclick="cancelBooking(${row.id})"><i class="fas fa-ban"></i></button>`;
                        }
                        if (hasDelete && row.status === 'cancelled') btns +=
                            `<button class="btn btn-sm btn-danger flex-fill" onclick="deleteBooking(${row.id})"><i class="fas fa-trash"></i></button>`;

                        mobileHtml += `
                            <div class="mobile-card d-md-none">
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

                    if (this.api().page.info().recordsTotal > currentMobileLimit) {
                        $('#btnLoadMore').show();
                    } else {
                        $('#btnLoadMore').hide();
                    }
                }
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

        window.viewDeclaration = function(id) {
            let rowData = table.rows().data().toArray().find(r => r.id === id);
            if (!rowData || !rowData.customer) return;

            // 🔥 Auto-detect Plot vs Villa from Booking Units 🔥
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

            $.get(`/api/v1/bookings/check-declaration/${rowData.customer_id}?profile_id=${globalContext.profile_id || ''}`,
                function(res) {
                    Swal.close();
                    let loggedInPos = res.logged_in_position || 12;

                    if (res.success && res.has_declaration && res.forms.length > 0) {
                        Swal.fire({
                            title: 'Declaration Found',
                            text: 'Kya aap isko sirf View karna chahte hain, ya Top-Up/Edit karna chahte hain?',
                            icon: 'info',
                            showCancelButton: true,
                            showDenyButton: true,
                            confirmButtonText: '<i class="fas fa-eye"></i> View Only',
                            denyButtonText: '<i class="fas fa-edit"></i> Top-Up / Edit',
                            cancelButtonText: 'Cancel',
                            customClass: {
                                actions: 'gap-2'
                            }
                        }).then((result) => {
                            if (result.isConfirmed) {
                                showReadOnlyHierarchy(res.forms[0].rows, loggedInPos, res.team_head);
                            } else if (result.isDenied) {
                                $('#idx_customer_id').val(rowData.customer_id);
                                openUnifiedDeclarationModal(res.team_head, res.team_head_name, res.forms[0]
                                    .rows, loggedInPos);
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
                                $('#idx_customer_id').val(rowData.customer_id);
                                openUnifiedDeclarationModal(res.team_head, res.team_head_name, [],
                                    loggedInPos);
                            }
                        });
                    }
                }).fail(function() {
                Swal.fire('Error', 'Network connection failed!', 'error');
            });
        };
        // 1. READ-ONLY VIEW (WITH LIVE COMMISSION % CALCULATION)
        function showReadOnlyHierarchy(formRows, loggedInPos, teamHeadId) {
            let isMember = (globalContext.is_member === true || globalContext.role_level === 'member');
            let myProfileId = globalContext.profile_id;
            let html = '';

            formRows.forEach(r => {
                let dFrom = allDesignations.find(d => d.id == r.designation_from);
                let dTo = allDesignations.find(d => d.id == r.designation_to);
                let posFrom = dFrom ? parseInt(dFrom.position) : 0;
                let posTo = dTo ? parseInt(dTo.position) : 0;

                let showRow = true;
                if (isMember && posFrom > loggedInPos) showRow = false; // Hide Seniors from Juniors

                if (showRow) {
                    let isTeamHeadRow = (r.member_id === teamHeadId);
                    let rowClass = (r.member_id === myProfileId) ? 'table-warning fw-bold' : '';
                    let badge = isTeamHeadRow ? '<i class="fas fa-crown text-warning ms-2" title="Team Head"></i>' :
                        '';
                    let cType = r.discount_type || 'plot';
                    let cTypeText = cType === 'both' ? '<span class="badge bg-primary">Both (Plot+Const)</span>' : (
                        cType === 'construction' ? '<span class="badge bg-info text-dark">Const. Only</span>' :
                        '<span class="badge bg-success">Plot Only</span>');

                    // Calculate Commission % between posTo and posFrom
                    let minP = Math.min(posFrom, posTo);
                    let maxP = Math.max(posFrom, posTo);
                    let plotPct = 0,
                        constPct = 0;

                    allDesignations.forEach(d => {
                        let p = parseInt(d.position);
                        if (p >= minP && p <= maxP) {
                            if (cType === 'plot' || cType === 'both') plotPct += parseFloat(d
                                .plot_commission || 0);
                            if (cType === 'construction' || cType === 'both') constPct += parseFloat(d
                                .construction_commission || 0);
                        }
                    });

                    let pctBadge = '';
                    if (cType === 'both') {
                        pctBadge =
                            `<span class="fw-bold text-success">Plot: ${plotPct.toFixed(2)}% | Const: ${constPct.toFixed(2)}%</span>`;
                    } else if (cType === 'construction') {
                        pctBadge = `<span class="fw-bold text-info">${constPct.toFixed(2)}%</span>`;
                    } else {
                        pctBadge = `<span class="fw-bold text-success">${plotPct.toFixed(2)}%</span>`;
                    }

                    html += `<tr class="${rowClass}">
                   <td>${r.member_id} ${badge}</td>
                   <td>${dFrom ? dFrom.designation_name : 'Unknown'} (Pos: ${posFrom})</td>
                   <td>${dTo ? dTo.designation_name : 'Unknown'} (Pos: ${posTo})</td>
                   <td>${cTypeText}</td>
                   <td>${pctBadge}</td>
               </tr>`;
                }
            });

            if (html === '') html =
                `<tr><td colspan="5" class="text-center text-muted py-4">You are not authorized to view this hierarchy.</td></tr>`;
            $('#declarationDetailsBody').html(html);
            $('#viewDeclarationModal').modal('show');
        }

        // ==============================================================
        // 🔥 SMART PER-COMMISSION-TYPE HIERARCHY & SPLIT ENGINE 🔥
        // ==============================================================
        window.declarationMaxPos = 12; // Global Ceiling for Logged-In User

        // Helper: Upar wali rows ko scan karke specific Commission Type (Plot/Const/Both) ki agli starting position nikalna
        window.getMaxPosForCommissionType = function(currentRow, commType, isFirstHeadRow = false) {
            let ceiling = window.declarationMaxPos || 12;
            if (isFirstHeadRow) return ceiling;

            let minPlotToPos = null;
            let minConstToPos = null;
            let currentMemId = currentRow.find('.dec-member-select').val();

            // Current row se upar wali saari rows (locked + active) check karo
            currentRow.prevAll('tr').not('#topup_btn_row').each(function() {
                let r = $(this);
                let rMemId = r.hasClass('locked-row') ? r.data('member') : r.find('.dec-member-select').val();

                // Agar ye split row hai (same member ki dusri row), toh khud ki pehli row ko skip karo, sirf apne se senior/upline ki limit dekho
                if (currentMemId && rMemId && currentMemId.toString() === rMemId.toString()) {
                    return true; // continue
                }

                let rType = '';
                let rToPos = null;

                if (r.hasClass('locked-row')) {
                    rType = r.data('type') || 'plot';
                    let dToId = r.data('to');
                    let dObj = allDesignations.find(d => d.id == dToId);
                    if (dObj) rToPos = parseInt(dObj.position);
                } else {
                    rType = r.find('.dec-com-type').val() || 'plot';
                    let posAttr = r.find('.dec-desig-to option:selected').data('pos');
                    if (posAttr !== undefined && posAttr !== '') rToPos = parseInt(posAttr);
                }

                if (rToPos !== null && !isNaN(rToPos)) {
                    if (rType === 'plot' || rType === 'both') {
                        if (minPlotToPos === null || rToPos < minPlotToPos) minPlotToPos = rToPos;
                    }
                    if (rType === 'construction' || rType === 'both') {
                        if (minConstToPos === null || rToPos < minConstToPos) minConstToPos = rToPos;
                    }
                }
            });

            let allowedMax = ceiling;
            if (commType === 'plot') {
                if (minPlotToPos !== null) allowedMax = minPlotToPos - 1;
            } else if (commType === 'construction') {
                if (minConstToPos !== null) allowedMax = minConstToPos - 1;
            } else if (commType === 'both') {
                let pLimit = minPlotToPos !== null ? (minPlotToPos - 1) : ceiling;
                let cLimit = minConstToPos !== null ? (minConstToPos - 1) : ceiling;
                allowedMax = Math.min(pLimit, cLimit);
            }

            return Math.min(allowedMax, ceiling);
        };

        // Helper: Kisi bhi row ke 'Designation From' dropdown ko uske Commission Type ke hisaab se refresh karna
        window.refreshRowDesigFrom = function(row) {
            let isFirstHeadRow = (row.attr('data-is-root') === 'true');
            let cType = row.find('.dec-com-type').val() || 'plot';
            let allowedMaxPos = window.getMaxPosForCommissionType(row, cType, isFirstHeadRow);

            let desigFromSelect = row.find('.dec-desig-from');
            let prevVal = desigFromSelect.val();
            let desigFromOptions = '<option value="">-- Select Designation From --</option>';

            allDesignations.forEach(d => {
                if (parseInt(d.position) <= allowedMaxPos) {
                    let sel = (d.id == prevVal) ? 'selected' : '';
                    desigFromOptions +=
                        `<option value="${d.id}" data-pos="${d.position}" ${sel}>${d.designation_name} (Pos: ${d.position})</option>`;
                }
            });

            desigFromSelect.html(desigFromOptions);

            // Agar purani selected value ab valid nahi rahi, toh Designation To ko reset kar do
            if (!desigFromSelect.val()) {
                row.find('.dec-desig-to').empty().append('<option value="">-- Select Designation To --</option>').prop(
                    'disabled', true);
                row.find('.add-dec-row-btn').prop('disabled', true);
            } else {
                desigFromSelect.trigger('change');
            }
        };

        window.declarationRootSponsorId = '';
        window.declarationTopUpMeta = {
            id: '',
            name: ''
        };

        // Direct + Indirect Downline Loader (Member -> Strictly Own Tree | Admin -> Selected Team Head Tree)
        window.populateDeclarationMemberSelect = function($select, rootSponsorId, preselectId = '', preselectLabel = '',
            includeRootAsOption = false) {
            let isMember = (globalContext.is_member === true || globalContext.role_level === 'member' || (
                typeof globalContext.profile_id === 'string' && globalContext.profile_id.includes('-M/')));
            let effectiveRoot = isMember ? globalContext.profile_id : (rootSponsorId || window
                .declarationRootSponsorId || '');

            if (!effectiveRoot) {
                let fallback = '<option value="">-- Select Member --</option>';
                if (preselectId) fallback +=
                    `<option value="${preselectId}" selected>${preselectLabel || preselectId}</option>`;
                $select.html(fallback);
                return $.Deferred().resolve().promise();
            }

            return $.get({
                url: `/api/v1/declarations/get-downline?sponsor_id=${encodeURIComponent(effectiveRoot)}&all_downline=1`,
                headers: {
                    'Authorization': 'Bearer ' + apiToken
                }
            }).done(function(res) {
                let memOpts = '<option value="">-- Select Member --</option>';
                let addedIds = new Set();

                if (includeRootAsOption && effectiveRoot) {
                    let rootLabel = (String(preselectId) === String(effectiveRoot) && preselectLabel) ?
                        preselectLabel :
                        (isMember ? `My Self (${effectiveRoot})` : (preselectLabel || effectiveRoot));
                    let sel = (String(preselectId) === String(effectiveRoot)) ? 'selected' : '';
                    memOpts += `<option value="${effectiveRoot}" ${sel}>${rootLabel}</option>`;
                    addedIds.add(String(effectiveRoot));
                }

                if (res && res.data && res.data.length > 0) {
                    res.data.forEach(m => {
                        if (!addedIds.has(String(m.member_id))) {
                            let sel = (String(preselectId) === String(m.member_id)) ? 'selected' : '';
                            memOpts +=
                                `<option value="${m.member_id}" ${sel}>${m.member_name} (${m.member_id})</option>`;
                            addedIds.add(String(m.member_id));
                        }
                    });
                }

                if (preselectId && !addedIds.has(String(preselectId))) {
                    memOpts +=
                        `<option value="${preselectId}" selected>${preselectLabel || preselectId}</option>`;
                }

                $select.html(memOpts);
            }).fail(function() {
                let fallback = '<option value="">Failed to load downline</option>';
                if (preselectId) fallback =
                    `<option value="${preselectId}" selected>${preselectLabel || preselectId}</option>`;
                $select.html(fallback);
            });
        };

        window.handleDeclarationTopUp = function() {
            $('#topup_btn_row').remove();
            window.addDeclarationRow(window.declarationTopUpMeta.id, window.declarationMaxPos, true, window
                .declarationTopUpMeta.name);
        };

        window.openUnifiedDeclarationModal = function(prefillThId = null, prefillThName = null, existingRows = [],
            loggedInPos = 12) {
            $('#f_declaration_token').val('');
            let isMember = (globalContext.is_member === true || globalContext.role_level === 'member' || (
                typeof globalContext.profile_id === 'string' && globalContext.profile_id.includes('-M/')));
            let myProfileId = globalContext.profile_id;

            window.declarationMaxPos = parseInt(loggedInPos) || 12;
            $('#declarationBody').empty();
            window.rowCounter = 0;

            let selectedCustomersCount = $('#customer_id').val() ? (Array.isArray($('#customer_id').val()) ? $(
                '#customer_id').val().length : 1) : 0;

            if (prefillThId && prefillThName) {
                if (selectedCustomersCount > 1) {
                    $('#unified_th_row').show();
                    $('#unified_team_head_search').val(prefillThName).prop('readonly', false).removeClass('bg-light')
                        .css('pointer-events', 'auto');
                } else {
                    $('#unified_th_row').hide();
                }
                $('#unified_team_head_id').val(prefillThId);
            } else if (isMember && loggedInTeamHead) {
                $('#unified_th_row').show();
                $('#unified_team_head_search').val(loggedInTeamHeadDisp).prop('readonly', true).addClass('bg-light')
                    .css('pointer-events', 'none');
                $('#unified_team_head_id').val(loggedInTeamHead);
            } else {
                $('#unified_th_row').show();
                $('#unified_team_head_search').val('').prop('readonly', false).removeClass('bg-light').css(
                    'pointer-events', 'auto');
                $('#unified_team_head_id').val('');
            }

            // Root Sponsor Lock: Member -> strictly self | Admin/Employee -> selected Team Head
            window.declarationRootSponsorId = isMember ?
                myProfileId :
                (prefillThId || $('#unified_team_head_id').val() || '');

            if (existingRows && existingRows.length > 0) {
                let highestExistingPos = 0;

                existingRows.forEach(r => {
                    window.rowCounter++;
                    let dFromObj = allDesignations.find(d => d.id == r.designation_from);
                    let pFrom = dFromObj ? parseInt(dFromObj.position) : 0;
                    if (pFrom > highestExistingPos) highestExistingPos = pFrom;

                    let fromDesigName = dFromObj?.designation_name || `ID: ${r.designation_from}`;
                    let toDesigName = allDesignations.find(d => d.id == r.designation_to)?.designation_name ||
                        `ID: ${r.designation_to}`;
                    let cType = r.discount_type || 'plot';
                    let cTypeText = cType === 'both' ? 'Both (Plot+Const)' : (cType === 'construction' ?
                        'Const. Only' : 'Plot Only');

                    let isHidden = (isMember && pFrom > window.declarationMaxPos) ? 'd-none' : '';

                    $('#declarationBody').append(`
                    <tr class="bg-light locked-row ${isHidden}" data-member="${r.member_id}" data-from="${r.designation_from}" data-to="${r.designation_to}" data-type="${cType}">
                        <td><input type="text" class="form-control bg-light text-secondary fw-bold border-0" value="${r.member_id}" readonly></td>
                        <td><input type="text" class="form-control bg-light text-secondary border-0" value="${fromDesigName}" readonly></td>
                        <td><input type="text" class="form-control bg-light text-secondary border-0" value="${toDesigName}" readonly></td>
                        <td><input type="text" class="form-control bg-light text-secondary border-0 text-center fw-bold" value="${cTypeText}" readonly></td>
                        <td class="text-center align-middle"><span class="badge bg-secondary"><i class="fas fa-lock"></i> Locked</span></td>
                    </tr>`);
                });

                let canTopUp = (!isMember) ? (highestExistingPos < 12) : (window.declarationMaxPos >
                    highestExistingPos);

                if (canTopUp) {
                    window.declarationTopUpMeta = {
                        id: isMember ? myProfileId : (prefillThId || ''),
                        name: isMember ? `My Self (${myProfileId})` : (prefillThName || '')
                    };

                    $('#declarationBody').prepend(`
                    <tr id="topup_btn_row">
                        <td colspan="5" class="text-center bg-white py-3 border-bottom-0">
                            <button type="button" class="btn btn-outline-success fw-bold px-4 shadow-sm" onclick="window.handleDeclarationTopUp()">
                                <i class="fas fa-arrow-up me-2"></i> Add Senior Hierarchy (Top-Up)
                            </button>
                        </td>
                    </tr>`);
                }
            } else {
                let startId = prefillThId || (isMember ? loggedInTeamHead : '');
                let startName = prefillThName || (isMember ? loggedInTeamHeadDisp : '');
                if (isMember) {
                    startId = myProfileId;
                    startName = `My Self (${myProfileId})`;
                }
                if (startId) window.addDeclarationRow(startId, window.declarationMaxPos, true, startName);
            }

            $('#declarationModal').modal('show');
        };

        window.addDeclarationRow = function(parentSponsorId, maxDesigFromPosition, isFirstRow = false, firstRowName = '',
            forceType = '', isSplitRow = false) {
            window.rowCounter++;
            let rowId = `dec_row_${window.rowCounter}`;

            let defaultType = forceType ? forceType : 'plot';
            let typeOptions = '';
            if (window.currentBookingIsPlot && !forceType) {
                typeOptions = `<option value="plot" selected>Plot Only</option>`;
            } else {
                typeOptions = `
                    <option value="plot" ${defaultType === 'plot' ? 'selected' : ''}>Plot Only</option>
                    <option value="construction" ${defaultType === 'construction' ? 'selected' : ''}>Const. Only</option>
                    <option value="both" ${defaultType === 'both' ? 'selected' : ''}>Both (Plot+Const)</option>
                `;
            }
            let isPlotLocked = (window.currentBookingIsPlot && !forceType);
            let typeDropdown =
                `<select class="form-select border-info fw-bold dec-com-type" required ${isPlotLocked ? 'disabled' : ''}>${typeOptions}</select>`;
            let showSplitBtn = !isPlotLocked && defaultType !== 'both' && !isSplitRow;

            let isRootMember = (isFirstRow && !isSplitRow && $('#declarationBody tr').not('#topup_btn_row').length ===
                0);

            let html = `
                <tr id="${rowId}" data-row="${window.rowCounter}" data-is-root="${isRootMember ? 'true' : 'false'}" data-is-split="${isSplitRow ? 'true' : 'false'}">
                    <td><select class="form-select border-primary fw-bold dec-member-select" required><option value="">Loading...</option></select></td>
                    <td><select class="form-select dec-desig-from" required><option value="">-- Select Designation From --</option></select></td>
                    <td><select class="form-select dec-desig-to" required disabled><option value="">-- Select Designation To --</option></select></td>
                    <td>${typeDropdown}</td>
                    <td class="text-center align-middle text-nowrap">
                        <button type="button" class="btn btn-sm btn-info split-dec-row-btn shadow-sm" style="${showSplitBtn ? '' : 'display:none;'}" title="Split for Const/Plot"><i class="fas fa-code-branch"></i></button>
                        <button type="button" class="btn btn-sm btn-primary add-dec-row-btn shadow-sm" disabled title="Add Downline"><i class="fas fa-plus"></i></button>
                        ${window.rowCounter > 1 ? `<button type="button" class="btn btn-sm btn-danger ms-1 remove-dec-row-btn shadow-sm"><i class="fas fa-trash"></i></button>` : ''}
                    </td>
                </tr>`;

            $('#declarationBody').append(html);
            let newRowObj = $(`#${rowId}`);
            let $memSelect = newRowObj.find('.dec-member-select');

            if (isSplitRow) {
                $memSelect.html(`<option value="${parentSponsorId}" selected>${firstRowName}</option>`)
                    .css('pointer-events', 'none').addClass('bg-light');
                window.refreshRowDesigFrom(newRowObj);
            } else {
                let rootId = window.declarationRootSponsorId || parentSponsorId;
                let preId = isFirstRow ? parentSponsorId : '';
                let preLabel = isFirstRow ? firstRowName : '';
                window.populateDeclarationMemberSelect($memSelect, rootId, preId, preLabel, isFirstRow)
                    .always(function() {
                        window.refreshRowDesigFrom(newRowObj);
                    });
            }
        };

        // 🔥 THE SPLIT BUTTON LOGIC 🔥
        $(document).off('click', '.split-dec-row-btn').on('click', '.split-dec-row-btn', function() {
            let currentRow = $(this).closest('tr');
            let sponsorId = currentRow.find('.dec-member-select').val();
            let sponsorName = currentRow.find('.dec-member-select option:selected').text();
            let currentType = currentRow.find('.dec-com-type').val();

            if (!sponsorId) return Swal.fire('Error', 'Please select a member first.', 'warning');
            if (currentType === 'both') return Swal.fire('Info',
                'Commission is already set to Both. No need to split.', 'info');

            let newType = (currentType === 'plot') ? 'construction' : 'plot';

            // Hide both Split and '+' button on the first row of this member so '+' moves to the split row
            $(this).hide();
            currentRow.find('.add-dec-row-btn').hide();

            window.addDeclarationRow(sponsorId, window.declarationMaxPos, true, sponsorName, newType, true);
        });

        // Jab Downline Member change ho, ya Commission Type change ho, toh Designation From ke options us type ke hisaab se refresh karo
        $(document).off('change', '.dec-member-select').on('change', '.dec-member-select', function() {
            let row = $(this).closest('tr');
            window.refreshRowDesigFrom(row);
        });

        $(document).off('change', '.dec-com-type').on('change', '.dec-com-type', function() {
            let row = $(this).closest('tr');
            let isSplitRow = (row.attr('data-is-split') === 'true');
            if ($(this).val() === 'both' || isSplitRow) row.find('.split-dec-row-btn').hide();
            else if (!window.currentBookingIsPlot) row.find('.split-dec-row-btn').show();

            // Refresh Designation From options according to newly selected Commission Type (Plot vs Const)
            window.refreshRowDesigFrom(row);
        });

        $(document).off('change', '.dec-desig-from').on('change', '.dec-desig-from', function() {
            let row = $(this).closest('tr');
            let selectedPos = $(this).find('option:selected').data('pos');
            let desigToSelect = row.find('.dec-desig-to');
            let prevToVal = desigToSelect.val();

            desigToSelect.empty().append('<option value="">-- Select Designation To --</option>').prop('disabled',
                true);
            row.find('.add-dec-row-btn').prop('disabled', true);

            if (selectedPos !== undefined && selectedPos !== '') {
                allDesignations.forEach(d => {
                    if (parseInt(d.position) <= parseInt(selectedPos)) {
                        let sel = (d.id == prevToVal) ? 'selected' : '';
                        desigToSelect.append(
                            `<option value="${d.id}" data-pos="${d.position}" ${sel}>${d.designation_name} (Pos: ${d.position})</option>`
                        );
                    }
                });
                desigToSelect.prop('disabled', false);
                if (desigToSelect.val()) desigToSelect.trigger('change');
            }
        });

        $(document).off('change', '.dec-desig-to').on('change', '.dec-desig-to', function() {
            let row = $(this).closest('tr');
            let dToVal = $(this).val();
            let cTypeVal = row.find('.dec-com-type').val();

            if (dToVal !== '' && (window.currentBookingIsPlot || (!window.currentBookingIsPlot && cTypeVal !==
                    ''))) {
                row.find('.add-dec-row-btn').prop('disabled', false);
            } else {
                row.find('.add-dec-row-btn').prop('disabled', true);
            }
        });

        $(document).off('click', '.add-dec-row-btn').on('click', '.add-dec-row-btn', function() {
            let currentRow = $(this).closest('tr');
            let selectedMember = currentRow.find('.dec-member-select').val();
            if (!selectedMember) {
                alert('Select a member first!');
                return;
            }

            $(this).hide();
            currentRow.find('.split-dec-row-btn').hide();
            let rootSponsor = window.declarationRootSponsorId || selectedMember;
            window.addDeclarationRow(rootSponsor, window.declarationMaxPos, false);
        });

        $(document).off('click', '.remove-dec-row-btn').on('click', '.remove-dec-row-btn', function() {
            let row = $(this).closest('tr');
            let prevRow = row.prev('tr');
            prevRow.find('.add-dec-row-btn').show();
            if (!window.currentBookingIsPlot && prevRow.find('.dec-com-type').val() !== 'both' && prevRow.attr(
                    'data-is-split') !== 'true') {
                prevRow.find('.split-dec-row-btn').show();
            }
            row.remove();
        });

        $('#unified_team_head_search').on('input change', function() {
            let val = $(this).val();
            if (unifiedTeamHeadMap[val]) {
                let selectedData = unifiedTeamHeadMap[val];
                $('#unified_team_head_id').val(selectedData.id);
                window.declarationRootSponsorId = selectedData.id;
                $('#declarationBody').empty();
                window.rowCounter = 0;
                window.addDeclarationRow(selectedData.id, window.declarationMaxPos || 12, true, val);
                return;
            }
            if (val.length >= 3) {
                let roleLvl = globalContext.role_level || (globalContext.is_member ? 'member' : 'employee');
                $.get(`/api/v1/declarations/search-team-heads?q=${val}&role_level=${roleLvl}&profile_id=${globalContext.profile_id||''}`,
                    function(res) {
                        let options = '';
                        unifiedTeamHeadMap = {};
                        res.data.forEach(m => {
                            let disp = `${m.member_name} (${m.member_id})`;
                            options += `<option value="${disp}">`;
                            unifiedTeamHeadMap[disp] = {
                                id: m.member_id,
                                pos: m.position
                            };
                        });
                        $('#unifiedTeamHeadList').html(options);
                    });
            }
        });

        // 4. SAVE FINAL FORM TO DB (JSON MEIN DISCOUNT_TYPE BHI JAYEGA)
        $('#saveQuickDeclarationBtn').off('click').on('click', function() {
            let isValid = true;
            let declarationData = [];

            $('#declarationBody tr').not('.locked-row').not('#topup_btn_row').each(function() {
                let memId = $(this).find('.dec-member-select').val();
                let dFrom = $(this).find('.dec-desig-from').val();
                let dTo = $(this).find('.dec-desig-to').val();
                let cType = $(this).find('.dec-com-type').val() || 'plot';

                if (!memId || !dFrom || !dTo || !cType) isValid = false;
                else declarationData.push({
                    member_id: memId,
                    designation_from: dFrom,
                    designation_to: dTo,
                    discount_type: cType
                });
            });

            $('#declarationBody tr.locked-row').each(function() {
                declarationData.push({
                    member_id: $(this).data('member'),
                    designation_from: $(this).data('from'),
                    designation_to: $(this).data('to'),
                    discount_type: $(this).data('type') || 'plot'
                });
            });

            if (!isValid) return Swal.fire('Error', 'Please fill all required fields.', 'error');
            if (declarationData.length === 0) return Swal.fire('Error', 'No data to save.', 'error');

            let custIdString = $('#idx_customer_id').val();
            let thId = $('#unified_team_head_id').val();

            let btn = $(this);
            btn.text('Saving...').prop('disabled', true);
            $.post('/api/v1/declarations/save-declaration', {
                rows: declarationData,
                customer_ids: custIdString,
                team_head_id: thId,
                _token: $('meta[name="csrf-token"]').attr('content')
            }, function(res) {
                if (res.status === 'success') {
                    $('#declarationModal').modal('hide');
                    Swal.fire('Success', 'Declaration Saved!', 'success').then(() => {
                        table.ajax.reload(null, false);
                    });
                } else {
                    Swal.fire('Error', res.message || 'Saving failed', 'error');
                }
            }).always(function() {
                btn.text('Save Declaration').prop('disabled', false);
            });
        });
    </script>
@endpush
