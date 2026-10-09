@extends('layout.app')

@section('content')

<style>
        /* Mobile Card Style */
        .mobile-card {
            background: #fff;
            border-left: 4px solid var(--bs-primary);
            border-radius: 8px;
            box-shadow: 0 2px 6px rgba(0,0,0,0.08);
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
            box-shadow: 0 10px 25px rgba(0,0,0,0.2);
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
               <a href="/{{ request()->segment(1) }}/bookings/create" class="btn btn-primary btn-sm px-3 shadow-sm" id="btnNewBooking" style="display:none;"><i class="fas fa-plus me-1"></i> New Booking</a>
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
                            <th>Booking No.</th>
                            <th>Customer Info</th>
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
            <button type="button" id="btnLoadMore" class="btn btn-primary rounded-pill px-4 shadow-sm" style="display: none;">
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

        let table;
        let p = [];
        let isG = false;
        let hasEdit = false,
            hasDelete = false,
            hasAppr = false,
            hasRej = false,
            hasAlt = false;
let currentMobileLimit = 10;
        $(document).ready(function() {

          // 🔥 Checkbox Click: Show Floating Buttons 🔥
            $(document).on('change', '.row-checkbox', function() {
                let checkedCount = $('.row-checkbox:checked').length;
                if (checkedCount > 0) {
                    $('#bulkActions').show().addClass('floating-bulk-actions'); // Float class add ki
                } else {
                    $('#bulkActions').hide().removeClass('floating-bulk-actions');
                }
            });

            $('#btnSelectAll').click(function() {
                let allChecked = $('.row-checkbox').length === $('.row-checkbox:checked').length;
                $('.row-checkbox').prop('checked', !allChecked).trigger('change');
            });
            
            // 🔥 Load More Button Logic 🔥
            $('#btnLoadMore').click(function() {
                currentMobileLimit += 10; // Har click par 10 naye cards add honge
                table.page.len(currentMobileLimit).draw(false);
            });

           // 🔥 STEP 2: FETCH CONTEXT & APPLY PERMISSIONS 🔥
            $.get('/api/v1/context', function(res) {
                let ctx = res || {};
                isG = ctx.is_god === true;
                p = ctx.permissions || [];

                // 🔥 PREFIX FIXED TO 'bookings_' 🔥
                hasEdit = isG || p.includes('bookings_edit');
                hasDelete = isG || p.includes('bookings_delete');
                hasAppr = isG || p.includes('bookings_appr');
                hasRej = isG || p.includes('bookings_rej');
                hasAlt = isG || p.includes('bookings_alt');

                let hasAdd = isG || p.includes('bookings_add_direct') || p.includes('bookings_add_request');
                let canExport = isG || p.includes('bookings_export');
                let canPrint = isG || p.includes('bookings_print');

                // UI Top Buttons Toggle
                if (hasAdd) $('#btnNewBooking').show();
                if (canExport) $('#exportBtn').show();
                if (canPrint) $('#printBtn').show();
                if (hasDelete) $('#btnBulkDelete').show();

                // Initialize Table AFTER permissions are loaded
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
                        data: 'booking_number',
                        render: (data, type, row) => {
                            let tempPlotHtml = row.temp_plot ?
                                `<br><small class="text-info fw-bold"><i class="fas fa-map-pin"></i> ${row.temp_plot}</small>` :
                                '';
                            return `<span class="fw-bold text-primary">${data}</span>${tempPlotHtml}`;
                        }
                    },
                    {
                        data: 'customer',
                        render: function(data) {
                            if (!data) return 'N/A';
                            return `<b>${data.customer_name}</b><br><small class="text-muted"><i class="fas fa-phone"></i> ${data.customer_mobile}</small>`;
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
                            // View Button
                            let btns =
                                `<button class="btn btn-sm btn-outline-primary me-1" onclick="viewBooking(${row.id})" title="View Details"><i class="fas fa-eye"></i></button>`;

                            // Edit Button
                           if (hasEdit) {
    let portal = window.location.pathname.split('/')[1];
    btns += `<a href="/${portal}/bookings/${row.id}/edit" class="btn btn-sm btn-outline-secondary flex-fill"><i class="fas fa-edit"></i></a>`;
}

                            // Pending Mode: Approve / Reject
                            if (row.status === 'pending') {
                                if (hasAppr) btns +=
                                    `<button class="btn btn-sm btn-outline-success me-1" onclick="updateStatus(${row.id}, 'approve')" title="Approve & Confirm"><i class="fas fa-check"></i></button>`;
                                if (hasRej) btns +=
                                    `<button class="btn btn-sm btn-outline-warning me-1" onclick="updateStatus(${row.id}, 'reject')" title="Reject & Free Plot"><i class="fas fa-times"></i></button>`;
                            }

                            // Confirmed Mode: Allotment / Cancel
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

                            // True Delete (Hard/Soft Delete from DB)
                            if (hasDelete && row.status === 'cancelled') {
                                btns +=
                                    `<button class="btn btn-sm btn-danger ms-1" onclick="deleteBooking(${row.id})" title="Delete Record"><i class="fas fa-trash"></i></button>`;
                            }

                            return btns;
                        }
                    }
                ],
               drawCallback: function() {
                    let records = this.api().rows({ page: 'current' }).data();
                    let mobileHtml = records.length === 0 ? `<div class="alert alert-secondary text-center">No Bookings found.</div>` : '';

                    records.each(function(row) {
                        let customerName = row.customer ? row.customer.customer_name : 'N/A';
                        let mobile = row.customer ? row.customer.customer_mobile : 'N/A';
                        let phaseName = row.phase ? row.phase.phase_name : 'N/A';
                        let units = row.booking_units && row.booking_units.length > 0 ? row.booking_units.map(u => u.property_unit ? u.property_unit.unit_number : '').join(', ') : 'N/A';
                        
                        let color = row.status === 'confirmed' ? 'success' : (row.status === 'cancelled' ? 'danger' : (row.status === 'pending' ? 'warning' : 'secondary'));
                        let statusBadge = `<span class="badge bg-${color} text-uppercase">${row.status}</span>`;
                        let typeBadge = `<span class="badge bg-${row.booking_type === 'token' ? 'info' : 'success'} text-uppercase">${row.booking_type}</span>`;

                        // Action Buttons Setup
                        let btns = `<button class="btn btn-sm btn-outline-primary flex-fill" onclick="viewBooking(${row.id})"><i class="fas fa-eye"></i></button>`;

                        if (hasEdit) btns += `<a href="/admin/bookings/${row.id}/edit" class="btn btn-sm btn-outline-secondary flex-fill"><i class="fas fa-edit"></i></a>`;
                        
                        if (row.status === 'pending') {
                            if (hasAppr) btns += `<button class="btn btn-sm btn-outline-success flex-fill" onclick="updateStatus(${row.id}, 'approve')"><i class="fas fa-check"></i></button>`;
                            if (hasRej) btns += `<button class="btn btn-sm btn-outline-warning flex-fill" onclick="updateStatus(${row.id}, 'reject')"><i class="fas fa-times"></i></button>`;
                        }

                        if (row.status === 'confirmed') {
                            if (row.booking_type === 'token' && hasAlt) btns += `<a href="/admin/bookings/convert?id=${row.id}" class="btn btn-sm btn-outline-info flex-fill"><i class="fas fa-exchange-alt"></i></a>`;
                            if (hasDelete) btns += `<button class="btn btn-sm btn-outline-danger flex-fill" onclick="cancelBooking(${row.id})"><i class="fas fa-ban"></i></button>`;
                        }

                        if (hasDelete && row.status === 'cancelled') btns += `<button class="btn btn-sm btn-danger flex-fill" onclick="deleteBooking(${row.id})"><i class="fas fa-trash"></i></button>`;

                        mobileHtml += `
                            <div class="mobile-card d-md-none">
                                <div class="d-flex justify-content-between align-items-start mb-2">
                                    <div class="d-flex align-items-center gap-2">
                                        <!-- Mobile Checkbox -->
                                        <input type="checkbox" class="form-check-input row-checkbox mt-0 border-dark" value="${row.id}">
                                        <div>
                                            <h6 class="fw-bold text-primary mb-0">${row.booking_number}</h6>
                                            <small class="text-muted">${new Date(row.created_at).toLocaleDateString('en-IN')}</small>
                                        </div>
                                    </div>
                                    <div class="text-end">${statusBadge}<br><div class="mt-1">${typeBadge}</div></div>
                                </div>
                                <div class="bg-light p-2 rounded small mb-2 border">
                                    <b><i class="fas fa-user text-secondary"></i> ${customerName}</b> (${mobile})<br>
                                    <i class="fas fa-map-marker-alt text-secondary"></i> ${phaseName} <span class="text-danger fw-bold">(${units})</span><br>
                                    <i class="fas fa-rupee-sign text-secondary"></i> Net Payable: <strong class="text-success fs-6">₹${parseFloat(row.net_payable).toFixed(2)}</strong>
                                </div>
                                <div class="d-flex gap-1 border-top pt-2 mt-2">
                                    ${btns}
                                </div>
                            </div>`;
                    });
                    $('#mobileCardsContainer').html(mobileHtml);

                    // Load More Visibility Logic
                    let info = this.api().page.info();
                    if (info.recordsTotal > currentMobileLimit) {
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

        // VIEW DETAILS LOGIC
        window.viewBooking = function(id) {
            let rowData = table.rows().data().toArray().find(r => r.id === id);
            if (!rowData) return;

            let unitsHtml = rowData.booking_units && rowData.booking_units.length > 0 ? rowData.booking_units.map(u => {
                let unitName = u.property_unit ? u.property_unit.unit_number : 'N/A';
                return `<tr>
                    <td><b>${unitName}</b></td>
                    <td class="text-center">${u.area_taken} SqFt</td>
                    <td class="text-end">₹${parseFloat(u.rate_applied).toFixed(2)}</td>
                    <td class="text-end text-success fw-bold">₹${parseFloat(u.total_amount).toFixed(2)}</td>
                </tr>`;
            }).join('') : `<tr><td colspan="4" class="text-center">Temp Plot / Token Advance Only</td></tr>`;

            let html = `
                <div class="row g-3">
                    <div class="col-md-4">
                        <p class="text-muted small mb-0">Booking Number</p>
                        <h6 class="fw-bold text-primary">${rowData.booking_number}</h6>
                    </div>
                    <div class="col-md-4">
                        <p class="text-muted small mb-0">Booking Date</p>
                        <h6 class="fw-bold">${new Date(rowData.created_at).toLocaleDateString('en-IN', {day:'2-digit', month:'short', year:'numeric'})}</h6>
                    </div>
                    <div class="col-md-4">
                        <p class="text-muted small mb-0">Status & Type</p>
                        <span class="badge bg-${rowData.status === 'confirmed' ? 'success' : (rowData.status === 'cancelled' ? 'danger' : 'warning')} text-uppercase px-2 py-1">${rowData.status}</span>
                        <span class="badge bg-${rowData.booking_type === 'token' ? 'info' : 'success'} text-uppercase px-2 py-1">${rowData.booking_type}</span>
                    </div>
                    
                    <div class="col-12"><hr class="my-1"></div>

                    <div class="col-md-6">
                        <h6 class="fw-bold text-secondary mb-2"><i class="fas fa-user"></i> Customer Info</h6>
                        <div class="bg-light p-2 rounded border">
                            <strong>${rowData.customer ? rowData.customer.customer_name : 'N/A'}</strong><br>
                            <small><i class="fas fa-phone"></i> ${rowData.customer ? rowData.customer.customer_mobile : 'N/A'}</small>
                        </div>
                    </div>
                    
                    <div class="col-md-6">
                        <h6 class="fw-bold text-secondary mb-2"><i class="fas fa-building"></i> Project Info</h6>
                        <div class="bg-light p-2 rounded border">
                            <strong>${rowData.phase ? rowData.phase.phase_name : 'N/A'}</strong><br>
                            <small><i class="fas fa-briefcase"></i> ${rowData.company ? rowData.company.company_name : 'N/A'}</small>
                        </div>
                    </div>

                    <div class="col-12 mt-4">
                        <h6 class="fw-bold text-secondary border-bottom pb-1"><i class="fas fa-vector-square"></i> Allotted Units</h6>
                        <table class="table table-sm table-bordered">
                            <thead class="table-light">
                                <tr><th>Unit Number</th><th class="text-center">Area Taken</th><th class="text-end">Rate Applied</th><th class="text-end">Total Value</th></tr>
                            </thead>
                            <tbody>${unitsHtml}</tbody>
                        </table>
                    </div>

                    <div class="col-12 mt-2">
                        <h6 class="fw-bold text-secondary border-bottom pb-1"><i class="fas fa-rupee-sign"></i> Financial Summary</h6>
                        <table class="table table-sm table-borderless">
                            <tr><th width="70%">Base Amount</th><td class="text-end fw-bold text-dark">₹${parseFloat(rowData.base_amount).toFixed(2)}</td></tr>
                            <tr><th>Total Discount Applied</th><td class="text-end fw-bold text-danger">- ₹${parseFloat(rowData.discount_amount).toFixed(2)}</td></tr>
                            <tr class="border-top"><th class="fs-5">Net Payable Amount</th><td class="text-end fs-5 fw-bold text-success">₹${parseFloat(rowData.net_payable).toFixed(2)}</td></tr>
                        </table>
                    </div>
                </div>
            `;
            $('#bookingDetailsContent').html(html);
            $('#viewBookingModal').modal('show');
        }
    </script>
@endpush
