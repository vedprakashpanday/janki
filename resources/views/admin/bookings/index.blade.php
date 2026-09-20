@extends('layout.app')

@section('content')
    <div class="container-fluid">
        <div class="row mb-3 align-items-center">
            <div class="col-md-6">
                <h4 class="mb-0"><i class="fas fa-book text-brand-primary"></i> Booking Ledger</h4>
                <p class="text-muted small mb-0">Manage all property bookings, tokens, and cancellations.</p>
            </div>
            <div class="col-md-6 text-md-end mt-2 mt-md-0">
                <a href="/admin/bookings/create" class="btn btn-primary shadow-sm"><i class="fas fa-plus"></i> New Booking</a>
            </div>
        </div>

        <!-- 🖥️ Desktop Data Table -->
        <div class="card shadow-sm border-0 d-none d-md-block">
            <div class="card-body">
                <table class="table table-hover table-bordered w-100" id="bookingTable">
                    <thead class="table-light">
                        <tr>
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
                <div class="modal-body" id="bookingDetailsContent">
                    <!-- Dynamic Details Loaded Here -->
                </div>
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
        let table;
        $(document).ready(function() {
            table = $('#bookingTable').DataTable({
                processing: true,
                serverSide: true,
                ajax: {
                    url: '/api/v1/bookings',
                    type: 'GET'
                },
                order: [
                    [0, 'desc']
                ],
                columns: [{
                        data: 'created_at',
                        render: data => new Date(data).toLocaleDateString('en-IN', {
                            day: '2-digit',
                            month: 'short',
                            year: 'numeric'
                        })
                    },
                    {
                        data: 'booking_number',
                        render: data => `<span class="fw-bold text-primary">${data}</span>`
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
                            let units = row.booking_units ? row.booking_units.map(u => u
                                    .property_unit ? u.property_unit.unit_number : '').join(', ') :
                                'N/A';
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
                        render: data =>
                            `<span class="badge bg-${data === 'confirmed' ? 'success' : (data === 'cancelled' ? 'danger' : 'warning')} text-uppercase">${data}</span>`
                    },
                    {
                        data: null,
                        orderable: false,
                        render: function(data, type, row) {
                            // 🔥 FIX: Added View Button Onclick Logic 🔥
                            let buttons =
                                `<button class="btn btn-sm btn-outline-primary me-1" onclick="viewBooking(${row.id})" title="View Details"><i class="fas fa-eye"></i></button>`;

                            if (row.status === 'confirmed') {
                                if (row.booking_type === 'token') {
                                    buttons +=
                                        `<button class="btn btn-sm btn-outline-info me-1" onclick="window.location.href='/admin/bookings/convert?id=${row.id}'" title="Convert to Allotment"><i class="fas fa-exchange-alt"></i></button>`;
                                }
                                buttons +=
                                    `<button class="btn btn-sm btn-outline-danger" onclick="cancelBooking(${row.id})" title="Cancel Booking & Restore Map"><i class="fas fa-ban"></i></button>`;
                            }
                            return buttons;
                        }
                    }
                ],
                // 🔥 NAYA: Mobile Card Generator Engine 🔥
                drawCallback: function(settings) {
                    let records = this.api().rows({
                        page: 'current'
                    }).data();
                    let mobileHtml = records.length === 0 ?
                        `<div class="alert alert-secondary text-center">No Bookings found.</div>` : '';

                    records.each(function(row) {
                        let customerName = row.customer ? row.customer.customer_name : 'N/A';
                        let phaseName = row.phase ? row.phase.phase_name : 'N/A';
                        let units = row.booking_units ? row.booking_units.map(u => u
                                .property_unit ? u.property_unit.unit_number : '').join(', ') :
                            'N/A';
                        let statusBadge =
                            `<span class="badge bg-${row.status === 'confirmed' ? 'success' : (row.status === 'cancelled' ? 'danger' : 'warning')} text-uppercase">${row.status}</span>`;
                        let typeBadge =
                            `<span class="badge bg-${row.booking_type === 'token' ? 'info' : 'success'} text-uppercase">${row.booking_type}</span>`;

                        let buttons =
                            `<button class="btn btn-sm btn-outline-primary me-1" onclick="viewBooking(${row.id})"><i class="fas fa-eye"></i> View</button>`;
                        if (row.status === 'confirmed') {
                            if (row.booking_type === 'token') {
                                buttons +=
                                    `<button class="btn btn-sm btn-outline-info me-1" onclick="window.location.href='/admin/bookings/convert?id=${row.id}'" title="Convert"><i class="fas fa-exchange-alt"></i></button>`;
                            }
                            buttons +=
                                `<button class="btn btn-sm btn-outline-danger" onclick="cancelBooking(${row.id})" title="Cancel"><i class="fas fa-ban"></i></button>`;
                        }

                        mobileHtml += `
                            <div class="card shadow-sm border-0 mb-3 border-start border-primary border-4">
                                <div class="card-body p-3">
                                    <div class="d-flex justify-content-between align-items-start mb-2">
                                        <div>
                                            <h6 class="fw-bold text-primary mb-1">${row.booking_number}</h6>
                                            <small class="text-muted"><i class="far fa-calendar-alt"></i> ${new Date(row.created_at).toLocaleDateString('en-IN')}</small>
                                        </div>
                                        <div class="text-end">${statusBadge}<br>${typeBadge}</div>
                                    </div>
                                    <div class="bg-light p-2 rounded small mb-3">
                                        <b><i class="fas fa-user text-secondary"></i> ${customerName}</b><br>
                                        <i class="fas fa-map-marker-alt text-secondary"></i> ${phaseName} <span class="text-danger fw-bold">(${units})</span><br>
                                        <i class="fas fa-rupee-sign text-secondary"></i> Net Payable: <strong class="text-success fs-6">₹${parseFloat(row.net_payable).toFixed(2)}</strong>
                                    </div>
                                    <div class="d-flex justify-content-end border-top pt-2">
                                        ${buttons}
                                    </div>
                                </div>
                            </div>`;
                    });
                    $('#mobileCardsContainer').html(mobileHtml);
                }
            });
        });

        // 🔥 NAYA: View Booking Details Logic 🔥
        window.viewBooking = function(id) {
            let rowData = table.rows().data().toArray().find(r => r.id === id);
            if (!rowData) return;

            let unitsHtml = rowData.booking_units.map(u => {
                let unitName = u.property_unit ? u.property_unit.unit_number : 'N/A';
                return `<tr>
                    <td><b>${unitName}</b></td>
                    <td class="text-center">${u.area_taken} SqFt</td>
                    <td class="text-end">₹${parseFloat(u.rate_applied).toFixed(2)}</td>
                    <td class="text-end text-success fw-bold">₹${parseFloat(u.total_amount).toFixed(2)}</td>
                </tr>`;
            }).join('');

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
                        <p class="text-muted small mb-0">Status</p>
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

                    $.post(`/api/v1/bookings/${bookingId}/cancel`, {
                        _token: $('meta[name="csrf-token"]').attr('content')
                    }, function(res) {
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
        }

        window.convertToken = function(bookingId) {
            Swal.fire('Coming Next', 'Token Conversion Map Engine is pending...', 'info');
        }
    </script>
@endpush
