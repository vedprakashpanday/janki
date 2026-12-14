@extends('layout.app')

@section('content')
    <div class="container-fluid px-2 px-md-4" id="tdsMainContainer" style="display: none;">
        <!-- Header -->
        <div
            class="d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-center gap-2 mb-4">
            <div>
                <h4 class="fw-bold mb-1" style="color: #1A365D;">
                    <i class="fas fa-sliders-h text-warning me-2"></i> TDS & Site Visit Master
                </h4>
                <p class="text-muted small mb-0">Configure date-wise TDS percentage & Site Visit payout rules (Admin Only)
                </p>
            </div>
        </div>

        <div class="row g-3 g-lg-4">
            <!-- Form Card (Mobile First) -->
            <div class="col-12 col-lg-4" id="tdsFormCard">
                <div class="card border-0 shadow-sm rounded-3">
                    <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
                        <h6 class="fw-bold mb-0 text-dark" id="formTitle">
                            <i class="fas fa-plus-circle text-primary me-1"></i> Add New Rule
                        </h6>
                        <span class="badge bg-warning-subtle text-dark border d-none" id="editingBadge">Editing</span>
                    </div>
                    <div class="card-body">
                        <form id="tdsForm">
                            <input type="hidden" id="tds_id">

                            <!-- Section 1: TDS Settings -->
                            <div class="p-3 rounded-3 mb-3" style="background-color: #F8FAFC; border: 1px solid #E2E8F0;">
                                <div class="fw-bold small text-uppercase text-primary mb-2" style="letter-spacing: 0.5px;">
                                    <i class="fas fa-percent me-1"></i> 1. TDS Configuration
                                </div>

                                <div class="mb-3">
                                    <label class="form-label fw-semibold small mb-1">TDS Percent (%) <span
                                            class="text-danger">*</span></label>
                                    <div class="input-group">
                                        <input type="number" step="0.01" min="0" max="100"
                                            class="form-control" id="tds_percent" placeholder="e.g. 5.00" required>
                                        <span class="input-group-text bg-white fw-bold">%</span>
                                    </div>
                                </div>

                                <div class="row g-2">
                                    <div class="col-12 col-sm-6">
                                        <label class="form-label fw-semibold small mb-1">Date From</label>
                                        <input type="date" class="form-control form-control-sm" id="date_from">
                                        <div class="form-text" style="font-size: 10px;">Khali = Shuru se</div>
                                    </div>
                                    <div class="col-12 col-sm-6">
                                        <label class="form-label fw-semibold small mb-1">Date To</label>
                                        <input type="date" class="form-control form-control-sm" id="date_to">
                                        <div class="form-text" style="font-size: 10px;">Khali = Aaj tak</div>
                                    </div>
                                </div>
                            </div>

                            <!-- Section 2: Site Visit Amount Settings -->
                            <div class="p-3 rounded-3 mb-4" style="background-color: #FFFBEB; border: 1px solid #FDE68A;">
                                <div class="fw-bold small text-uppercase text-warning-emphasis mb-2"
                                    style="letter-spacing: 0.5px;">
                                    <i class="fas fa-car-side me-1"></i> 2. Site Visit Amount
                                </div>

                                <div class="mb-3">
                                    <label class="form-label fw-semibold small mb-1">Site Visit Amount (₹)</label>
                                    <div class="input-group">
                                        <span class="input-group-text bg-white fw-bold">₹</span>
                                        <input type="number" step="0.01" min="0" class="form-control"
                                            id="site_visit_amount" placeholder="e.g. 500.00">
                                    </div>
                                </div>

                                <div class="row g-2">
                                    <div class="col-12 col-sm-6">
                                        <label class="form-label fw-semibold small mb-1">Date From</label>
                                        <input type="date" class="form-control form-control-sm" id="sv_date_from">
                                        <div class="form-text" style="font-size: 10px;">Khali = Shuru se</div>
                                    </div>
                                    <div class="col-12 col-sm-6">
                                        <label class="form-label fw-semibold small mb-1">Date To</label>
                                        <input type="date" class="form-control form-control-sm" id="sv_date_to">
                                        <div class="form-text" style="font-size: 10px;">Khali = Aaj tak</div>
                                    </div>
                                </div>
                            </div>

                            <div class="d-grid d-sm-flex gap-2">
                                <button type="submit" class="btn text-white fw-medium flex-grow-1 py-2"
                                    style="background-color: #1A365D;" id="btnSaveTds">
                                    <i class="fas fa-save me-1"></i> Save Rule
                                </button>
                                <button type="button" class="btn btn-light border py-2 d-none" id="btnCancelEdit"
                                    onclick="resetForm()">
                                    Cancel
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <!-- List Section (Desktop Table + Mobile Cards) -->
            <div class="col-12 col-lg-8">
                <div class="card border-0 shadow-sm rounded-3">
                    <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
                        <h6 class="fw-bold mb-0 text-dark">Configured Rules</h6>
                        <span class="badge bg-primary-subtle text-primary border" id="totalCountBadge">0 Rules</span>
                    </div>

                    <!-- DESKTOP TABLE VIEW (lg and up) -->
                    <div class="card-body p-0 d-none d-lg-block">
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th class="ps-3" width="50">#</th>
                                        <th>TDS % & Validity</th>
                                        <th>Site Visit Amount & Validity</th>
                                        <th class="text-end pe-3" width="110">Actions</th>
                                    </tr>
                                </thead>
                                <tbody id="tdsDesktopTableBody">
                                    <tr>
                                        <td colspan="4" class="text-center py-4 text-muted">Loading rules...</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- MOBILE & TABLET CARD VIEW (below lg) -->
                    <div class="card-body p-2 p-sm-3 d-block d-lg-none bg-light" id="tdsMobileCardList">
                        <div class="text-center py-4 text-muted">Loading rules...</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        $(document).ready(function() {
            let authCheckInterval = setInterval(function() {
                if (typeof window.userGodMode !== 'undefined') {
                    clearInterval(authCheckInterval);
                    if (!window.userGodMode || !window.location.pathname.startsWith('/admin')) {
                        Swal.fire({
                            icon: 'error',
                            title: 'Access Denied',
                            text: 'Only Admin can access this page.',
                            allowOutsideClick: false
                        }).then(() => {
                            window.location.href = '/admin/dashboard';
                        });
                    } else {
                        $('#tdsMainContainer').fadeIn();
                        loadTdsRules();
                    }
                }
            }, 150);

            $('#tdsForm').on('submit', function(e) {
                e.preventDefault();

                let id = $('#tds_id').val();
                let url = id ? `/api/v1/tds-settings/${id}` : '/api/v1/tds-settings';
                let method = id ? 'PUT' : 'POST';

                let payload = {
                    tds_percent: $('#tds_percent').val(),
                    date_from: $('#date_from').val() || null,
                    date_to: $('#date_to').val() || null,
                    site_visit_amount: $('#site_visit_amount').val() || null,
                    sv_date_from: $('#sv_date_from').val() || null,
                    sv_date_to: $('#sv_date_to').val() || null
                };

                $('#btnSaveTds').prop('disabled', true).html(
                    '<i class="fas fa-spinner fa-spin me-1"></i> Saving...');

                $.ajax({
                    url: url,
                    type: method,
                    data: payload,
                    success: function(res) {
                        Swal.fire({
                            icon: 'success',
                            title: 'Success',
                            text: res.message,
                            timer: 1500,
                            showConfirmButton: false
                        });
                        resetForm();
                        loadTdsRules();
                    },
                    error: function(xhr) {
                        let msg = xhr.responseJSON?.message || 'Something went wrong!';
                        Swal.fire('Error', msg, 'error');
                    },
                    complete: function() {
                        let isEditing = $('#tds_id').val() !== '';
                        $('#btnSaveTds').prop('disabled', false).html(
                            isEditing ? '<i class="fas fa-check me-1"></i> Update Rule' :
                            '<i class="fas fa-save me-1"></i> Save Rule'
                        );
                    }
                });
            });
        });

        function loadTdsRules() {
            $.get('/api/v1/tds-settings', function(res) {
                let desktopRows = '';
                let mobileCards = '';
                let list = res.data || [];

                $('#totalCountBadge').text(`${list.length} Rules`);

                if (list.length === 0) {
                    desktopRows =
                        `<tr><td colspan="4" class="text-center py-4 text-muted">No rules configured yet.</td></tr>`;
                    mobileCards =
                        `<div class="text-center py-4 text-muted bg-white rounded-3 border">No rules configured yet.</div>`;
                } else {
                    list.forEach((item, index) => {
                        let tdsFrom = item.date_from ? formatDate(item.date_from) : 'Beginning';
                        let tdsTo = item.date_to ? formatDate(item.date_to) : 'Present';
                        let tdsActive = !item.date_to || new Date(item.date_to) >= new Date(new Date()
                            .toDateString());

                        let svAmountHtml = item.site_visit_amount !== null ?
                            `<span class="fw-bold text-success fs-6">₹${parseFloat(item.site_visit_amount).toLocaleString('en-IN', {minimumFractionDigits: 2})}</span>` :
                            `<span class="text-muted fst-italic small">Not Set</span>`;

                        let svFrom = item.sv_date_from ? formatDate(item.sv_date_from) : 'Beginning';
                        let svTo = item.sv_date_to ? formatDate(item.sv_date_to) : 'Present';
                        let svActive = !item.sv_date_to || new Date(item.sv_date_to) >= new Date(new Date()
                            .toDateString());

                        let itemJson = JSON.stringify(item).replace(/'/g, "&#39;");

                        // 1. Desktop Table Row
                        desktopRows += `
                        <tr>
                            <td class="ps-3 text-muted fw-semibold">${index + 1}</td>
                            <td>
                                <div class="d-flex align-items-center gap-2 mb-1">
                                    <span class="fw-bold fs-6 text-primary">${parseFloat(item.tds_percent).toFixed(2)}%</span>
                                    ${tdsActive ? '<span class="badge bg-success-subtle text-success border" style="font-size:10px;">Active</span>' : '<span class="badge bg-secondary-subtle text-secondary border" style="font-size:10px;">Expired</span>'}
                                </div>
                                <div class="small text-muted">
                                    <i class="far fa-calendar-alt me-1"></i> ${tdsFrom} <i class="fas fa-arrow-right mx-1" style="font-size:10px;"></i> ${tdsTo}
                                </div>
                            </td>
                            <td>
                                <div class="d-flex align-items-center gap-2 mb-1">
                                    ${svAmountHtml}
                                    ${item.site_visit_amount !== null ? (svActive ? '<span class="badge bg-success-subtle text-success border" style="font-size:10px;">Active</span>' : '<span class="badge bg-secondary-subtle text-secondary border" style="font-size:10px;">Expired</span>') : ''}
                                </div>
                                ${item.site_visit_amount !== null ? `
                                        <div class="small text-muted">
                                            <i class="far fa-calendar-alt me-1"></i> ${svFrom} <i class="fas fa-arrow-right mx-1" style="font-size:10px;"></i> ${svTo}
                                        </div>
                                    ` : ''}
                            </td>
                            <td class="text-end pe-3">
                                <button class="btn btn-sm btn-outline-primary me-1" onclick='editTds(${itemJson})' title="Edit">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <button class="btn btn-sm btn-outline-danger" onclick="deleteTds(${item.id})" title="Delete">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </td>
                        </tr>
                    `;

                        // 2. Mobile Responsive Card
                        mobileCards += `
                        <div class="card border shadow-none rounded-3 mb-2 bg-white">
                            <div class="card-body p-3">
                                <div class="d-flex justify-content-between align-items-center border-bottom pb-2 mb-2">
                                    <span class="badge bg-light text-dark border">#${index + 1}</span>
                                    <div class="d-flex gap-2">
                                        <button class="btn btn-sm btn-outline-primary px-3" onclick='editTds(${itemJson})'>
                                            <i class="fas fa-edit me-1"></i> Edit
                                        </button>
                                        <button class="btn btn-sm btn-outline-danger px-3" onclick="deleteTds(${item.id})">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </div>
                                </div>

                                <div class="row g-2">
                                    <div class="col-6 border-end">
                                        <div class="text-muted" style="font-size: 11px;">TDS PERCENT</div>
                                        <div class="fw-bold text-primary fs-5">${parseFloat(item.tds_percent).toFixed(2)}%</div>
                                        <div class="small text-muted mt-1" style="font-size: 11px;">
                                            ${tdsFrom} → ${tdsTo}
                                        </div>
                                    </div>
                                    <div class="col-6 ps-3">
                                        <div class="text-muted" style="font-size: 11px;">SITE VISIT AMT</div>
                                        <div>${svAmountHtml}</div>
                                        ${item.site_visit_amount !== null ? `
                                                <div class="small text-muted mt-1" style="font-size: 11px;">
                                                    ${svFrom} → ${svTo}
                                                </div>
                                            ` : ''}
                                    </div>
                                </div>
                            </div>
                        </div>
                    `;
                    });
                }

                $('#tdsDesktopTableBody').html(desktopRows);
                $('#tdsMobileCardList').html(mobileCards);
            }).fail(function(xhr) {
                if (xhr.status === 403) {
                    window.location.href = '/admin/dashboard';
                }
            });
        }

        function editTds(item) {
            $('#tds_id').val(item.id);
            $('#tds_percent').val(item.tds_percent);
            $('#date_from').val(item.date_from ? item.date_from.substring(0, 10) : '');
            $('#date_to').val(item.date_to ? item.date_to.substring(0, 10) : '');

            $('#site_visit_amount').val(item.site_visit_amount !== null ? item.site_visit_amount : '');
            $('#sv_date_from').val(item.sv_date_from ? item.sv_date_from.substring(0, 10) : '');
            $('#sv_date_to').val(item.sv_date_to ? item.sv_date_to.substring(0, 10) : '');

            $('#formTitle').html('<i class="fas fa-edit text-warning me-1"></i> Edit Rule #' + item.id);
            $('#editingBadge').removeClass('d-none');
            $('#btnSaveTds').html('<i class="fas fa-check me-1"></i> Update Rule');
            $('#btnCancelEdit').removeClass('d-none');

            // Mobile par smooth scroll karke form par le jaye
            $('html, body').animate({
                scrollTop: $('#tdsFormCard').offset().top - 80
            }, 300);
        }

        function resetForm() {
            $('#tdsForm')[0].reset();
            $('#tds_id').val('');
            $('#formTitle').html('<i class="fas fa-plus-circle text-primary me-1"></i> Add New Rule');
            $('#editingBadge').addClass('d-none');
            $('#btnSaveTds').html('<i class="fas fa-save me-1"></i> Save Rule');
            $('#btnCancelEdit').addClass('d-none');
        }

        function deleteTds(id) {
            Swal.fire({
                title: 'Delete Rule?',
                text: "Are you sure you want to remove this entry?",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#E53E3E',
                confirmButtonText: 'Yes, Delete'
            }).then((result) => {
                if (result.isConfirmed) {
                    $.ajax({
                        url: `/api/v1/tds-settings/${id}`,
                        type: 'DELETE',
                        success: function(res) {
                            Swal.fire('Deleted!', res.message, 'success');
                            loadTdsRules();
                        },
                        error: function(xhr) {
                            Swal.fire('Error', xhr.responseJSON?.message || 'Delete failed', 'error');
                        }
                    });
                }
            });
        }

        function formatDate(dateStr) {
            let d = new Date(dateStr);
            return d.toLocaleDateString('en-IN', {
                day: '2-digit',
                month: 'short',
                year: 'numeric'
            });
        }
    </script>
@endpush
