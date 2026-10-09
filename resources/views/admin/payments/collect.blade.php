@extends('layout.app')

@section('content')
    @php
        // Detect prefix dynamically based on route to handle RBAC
        $prefix = $view_type === 'directory' ? 'recp_dir_' : 'recp_';
    @endphp

    <div class="container-fluid">
        <!-- TOP SECTION: Add New Button & Form -->
        <div class="row mb-3 align-items-center">
            <div class="col-md-6">
                <h4 class="mb-0"><i class="fas fa-file-invoice-dollar text-brand-primary"></i> Receipt Vouchers
                    {{ $view_type === 'directory' ? '(All Time)' : '(Today)' }}</h4>
            </div>
            <div class="col-md-6 text-md-end mt-2 mt-md-0">
                <button class="btn btn-primary shadow-sm secured-item" data-permission="{{ $prefix }}add_direct"
                    onclick="toggleForm()"><i class="fas fa-plus"></i> New Receipt Voucher</button>
            </div>
        </div>

        <!-- 🟢 FORM SECTION 🟢 -->
        <div id="paymentFormContainer" style="display: none;">
            <div class="card shadow-sm border-0 border-top border-primary border-4">
                <div class="card-header bg-white pb-0">
                    <h5 class="mb-0 fw-bold text-primary"><i class="fas fa-file-invoice-dollar me-2"></i> Collect Payment &
                        Generate Receipt</h5>
                </div>
                <div class="card-body">
                    <form id="paymentForm">
                        <!-- STEP 1: Identification -->
                        <div class="row g-3">
                            <div class="col-md-3">
                                <label class="form-label small fw-bold">Company <span class="text-danger">*</span></label>
                                <select id="company_id" name="company_id" class="form-select" required>
                                    <option value="">Loading...</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-bold">Branch</label>
                                <select id="branch_id" name="branch_id" class="form-select">
                                    <option value="">Select Company First</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-bold">Select Customer <span
                                        class="text-danger">*</span></label>
                                <select id="booking_id" name="booking_id" class="form-select select2" required disabled>
                                    <option value="">Select Company/Branch First</option>
                                </select>
                            </div>
                        </div>

                        <!-- STEP 2: Smart Booking Summary & Overrides -->
                        <div id="bookingSummaryBox" class="mt-4 p-3 bg-light border rounded shadow-sm"
                            style="display:none;">
                            <h6 class="fw-bold text-secondary border-bottom pb-2"><i class="fas fa-info-circle"></i> Booking
                                Summary & Adjustments</h6>

                            <div class="row mb-3">
                                <div class="col-md-12">
                                    <p class="mb-1"><strong>Phase:</strong> <span id="summary_phase"
                                            class="text-primary"></span> | <strong>Plots:</strong> <span id="summary_plots"
                                            class="text-primary"></span></p>
                                    <p class="mb-0">
                                        <strong>Net Payable:</strong> <span id="summary_net" class="text-dark"></span> |
                                        <strong>Total Paid (Principal):</strong> <span id="summary_paid"
                                            class="text-success"></span> |
                                        <strong>Balance:</strong> <span id="summary_balance"
                                            class="text-danger fw-bold"></span>
                                    </p>
                                </div>
                            </div>

                            <div class="row g-3">
                                <div class="col-md-3">
                                    <label class="form-label small fw-bold text-danger">Pending Penalty (₹)</label>
                                    <input type="text" id="display_pending_penalty"
                                        class="form-control bg-light text-danger fw-bold" readonly value="0">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label small fw-bold text-success">Unclaimed Cashback/Offer
                                        (₹)</label>
                                    <div class="input-group">
                                        <input type="text" id="display_unclaimed_offer"
                                            class="form-control bg-light text-success fw-bold" readonly value="0">
                                        <div class="input-group-text bg-white">
                                            <input class="form-check-input mt-0" type="checkbox" id="apply_offer"
                                                name="apply_offer" value="1">
                                            <label class="form-check-label small ms-1" for="apply_offer">Apply</label>
                                        </div>
                                    </div>
                                    <input type="hidden" id="offer_amount" name="offer_amount" value="0">
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label small fw-bold">Receipt No. <span
                                            class="text-danger">*</span></label>
                                    <input type="number" id="receipt_no" name="receipt_no"
                                        class="form-control bg-white border-primary fw-bold text-primary" required>
                                </div>
                                <div class="col-md-3" id="passbook_container" style="display:none;">
                                    <label class="form-label small fw-bold text-warning">Passbook No. <span
                                            class="text-danger">*</span></label>
                                    <input type="text" id="passbook_no" name="passbook_no"
                                        class="form-control border-warning fw-bold">
                                </div>
                            </div>
                        </div>

                        <!-- STEP 3: Payment Details -->
                        <div class="row g-3 mt-3">
                            <div class="col-md-3">
                                <label class="form-label small fw-bold">Amount Received (₹) <span
                                        class="text-danger">*</span></label>
                                <input type="number" id="amount_received"
                                    class="form-control fs-5 fw-bold override-calc" required>
                            </div>

                            <div class="col-md-3">
                                <label class="form-label small fw-bold text-primary">Effective Receipt Amount (₹)</label>
                                <input type="text" id="effective_amount" name="amount"
                                    class="form-control fs-5 fw-bold bg-white text-primary" readonly value="0">
                            </div>

                            <div class="col-md-6 d-flex align-items-end">
                                <div id="split_display" class="alert alert-info w-100 mb-0 py-2 d-none border-info">
                                    <strong>Auto-Split Preview:</strong> <br><span id="split_details_html"></span>
                                </div>
                            </div>

                            <div class="col-md-3">
                                <label class="form-label small fw-bold">Receipt Date <span
                                        class="text-danger">*</span></label>
                                <input type="date" name="receipt_date" class="form-control"
                                    value="{{ date('Y-m-d') }}" required>
                            </div>

                            <div class="col-md-3">
                                <label class="form-label small fw-bold">Payment Mode <span
                                        class="text-danger">*</span></label>
                                <select id="payment_mode" name="payment_mode" class="form-select" required>
                                    <option value="Cash">Cash</option>
                                    <option value="Cheque">Cheque</option>
                                    <option value="NEFT/RTGS">NEFT/RTGS</option>
                                    <option value="UPI">UPI</option>
                                </select>
                            </div>

                            <div class="col-md-3 bank-details d-none">
                                <label class="form-label small fw-bold">Bank Name</label>
                                <input type="text" name="bank_name" class="form-control">
                            </div>
                            <div class="col-md-3 bank-details d-none">
                                <label class="form-label small fw-bold">Trxn / Cheque No.</label>
                                <input type="text" name="chq_no" class="form-control">
                            </div>
                            <div class="col-md-3 bank-details d-none">
                                <label class="form-label small fw-bold">Trxn Date</label>
                                <input type="date" name="chq_date" class="form-control">
                            </div>
                        </div>

                        <!-- STEP 4: Signatories -->
                        <div class="row g-3 mt-3 border-top pt-3">
                            <div class="col-md-6">
                                <label class="form-label small fw-bold">Authorised Signatory <span
                                        class="text-danger">*</span></label>
                                <select id="auth_signatory_select" name="auth_signatory_id" class="form-select d-none">
                                    <option value="">Loading...</option>
                                </select>
                                <input type="text" id="auth_signatory_name" class="form-control bg-light" readonly>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-bold">Managing Director <span
                                        class="text-danger">*</span></label>
                                <select id="managing_director_id" name="managing_director_id" class="form-select"
                                    required>
                                    <option value="">Select Company First</option>
                                </select>
                            </div>
                        </div>

                        <div class="text-end mt-4">
                            <button type="submit" class="btn btn-success px-5 fw-bold shadow-sm"><i
                                    class="fas fa-save me-2"></i> Process Payment</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- 🖥️ DESKTOP DATATABLES -->
        <div class="card shadow-sm border-0 d-none d-md-block mt-3">
            <div class="card-body">
                <button class="btn btn-danger btn-sm mb-3 secured-item" data-permission="{{ $prefix }}delete"
                    id="bulkDeleteBtn" style="display:none;"><i class="fas fa-trash"></i> Delete Selected</button>
                <table class="table table-hover table-bordered w-100" id="receiptsTable">
                    <thead class="table-light">
                        <tr>
                            <th width="5%"><input type="checkbox" id="selectAll"></th>
                            <th>Date</th>
                            <th>Receipt No.</th>
                            <th>Customer</th>
                            <th>Amount (₹)</th>
                            <th>Status</th>
                            <th width="15%">Actions</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
        </div>

        <!-- 📱 MOBILE CARDS CONTAINER -->
        <div class="d-md-none mt-3" id="mobileCardsContainer"></div>
        <div class="text-center d-md-none mt-2">
            <button id="loadMoreBtn" class="btn btn-outline-primary rounded-pill px-4" style="display: none;"
                onclick="loadMobileData()">Load More</button>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>
    <script>
        let table;
        let mobilePage = 1;
        const viewType = "{{ $view_type }}";
        const pfx = "{{ $prefix }}";

       // 1. API Token Setup
const apiToken = localStorage.getItem('admin_token') || 
                 localStorage.getItem('emp_token') || 
                 localStorage.getItem('mem_token') || 
                 localStorage.getItem('api_token');

// 2. Client-Side Authentication Check
if (!apiToken) {
    // Agar koi token nahi hai, toh forcefully login par bhej dein
    window.location.replace('/login'); // Apna exact login URL yahan dalein
} else {
    // 3. Agar token hai toh AJAX calls ke liye header set karein
    $.ajaxSetup({
        headers: {
            'Authorization': `Bearer ${apiToken}`
        }
    });
}


        // Global Math Variables
        window.bookingTotalPaidAll = 0;
        window.bookingTotalPaidPrincipal = 0;
        window.bookingNetPayable = 0;
        window.bookingPendingPenalty = 0;
        window.bookingHasAdmission = false;
        window.bookingCurrentPassbook = null;

        $(document).ready(function() {
            // Init Datatables
            table = $('#receiptsTable').DataTable({
                processing: true,
                serverSide: true,
                ajax: {
                    url: `/api/v1/payments?view_type=${viewType}`,
                    type: 'GET'
                },
                order: [
                    [1, 'desc']
                ],
                columns: [{
                        data: 'id',
                        orderable: false,
                        render: data => `<input type="checkbox" class="row-checkbox" value="${data}">`
                    },
                    {
                        data: 'created_at',
                        render: data => new Date(data).toLocaleDateString('en-IN')
                    },
                    {
                        data: 'receipt_no',
                        render: data => `<span class="fw-bold text-primary">${data}</span>`
                    },
                    {
                        data: 'booking',
                        render: data => `<b>${data?.customer?.customer_name || 'N/A'}</b>`
                    },
                    {
                        data: 'amount',
                        render: data => `<span class="fw-bold text-success">₹${data}</span>`
                    },
                    {
                        data: 'status',
                        render: data => {
                            let c = data === 'active' ? 'success' : (data === 'cancelled' ?
                                'danger' : 'warning');
                            return `<span class="badge bg-${c} text-uppercase">${data}</span>`;
                        }
                    },
                    {
                        data: null,
                        orderable: false,
                        render: function(data, type, row) {
                            let btns = '';
                            let isGod = window.userGodMode || false;
                            let perms = window.userPerms || [];

                            if (isGod || perms.includes(`${pfx}print`)) btns +=
                                `<button class="btn btn-sm btn-outline-secondary me-1" onclick="printReceipt(${row.id})"><i class="fas fa-print"></i></button>`;
                            if (row.status !== 'cancelled' && (isGod || perms.includes(
                                    `${pfx}cancel`))) btns +=
                                `<button class="btn btn-sm btn-outline-danger me-1" onclick="cancelReceipt(${row.id})" title="Cancel"><i class="fas fa-ban"></i></button>`;
                            return btns;
                        }
                    }
                ]
            });

            if ($(window).width() < 768) {
                loadMobileData();
            }
            $('#selectAll').on('change', function() {
                $('.row-checkbox').prop('checked', $(this).prop('checked'));
                toggleBulkDeleteBtn();
            });
            $('#receiptsTable').on('change', '.row-checkbox', toggleBulkDeleteBtn);

            // 1. Initial Data Fetch (Companies)
            $.get('/api/v1/get-active-companies', function(res) {
                let opts = '<option value="">Select Company</option>';
                if (res.data) res.data.forEach(c => {
                    opts += `<option value="${c.id}">${c.company_name}</option>`;
                });
                $('#company_id').html(opts);
            });

            // 2. Cascade Company -> Branches & Reset
            $('#company_id').on('change', function() {
                let companyId = $(this).val();
                $('#branch_id').html('<option value="">Loading...</option>');
                $('#booking_id').html('<option value="">Select Branch First</option>').prop('disabled',
                    true);
                if (!companyId) return;

                $.post('/api/v1/get-branches-by-companies', {
                    company_ids: [companyId]
                }, function(res) {
                    let opts = '<option value="">Head Office (No Branch)</option>';
                    if (res.data) res.data.forEach(b => {
                        opts += `<option value="${b.id}">${b.branch_name}</option>`;
                    });
                    $('#branch_id').html(opts);
                    loadPendingCustomers();
                });
            });

            $('#branch_id').on('change', function() {
                loadPendingCustomers();
            });

            // 3. Main Data Fetch (Booking Selected)
            $('#booking_id').on('change', function() {
                let bookingId = $(this).val();
                let companyId = $('#company_id').val();
                let branchId = $('#branch_id').val() || '';
                if (!bookingId) return;

                // Fetch Form Dependencies (MDs & Accounts Staff)
                $.get(`/api/v1/payments/form-dependencies?company_id=${companyId}&branch_id=${branchId}`,
                    function(res) {
                        if (res.status === 'success') {
                            let mdOpts = '<option value="">Select Managing Director</option>';
                            res.data.md_options.forEach(md => {
                                mdOpts += `<option value="${md.id}">${md.display}</option>`;
                            });
                            $('#managing_director_id').html(mdOpts);

                            let isGod = window.userGodMode || false; // Set via app layout globally
                            if (isGod || res.data.accounts_staff.length > 0) {
                                $('#auth_signatory_name').addClass('d-none').prop('disabled', true);
                                $('#auth_signatory_select').removeClass('d-none').prop('disabled',
                                    false).prop('required', true);
                                let accOpts = '<option value="">Select Accounts Staff</option>';
                                res.data.accounts_staff.forEach(st => {
                                    accOpts +=
                                    `<option value="${st.id}">${st.display}</option>`;
                                });
                                $('#auth_signatory_select').html(accOpts);
                            } else {
                                $('#auth_signatory_select').addClass('d-none').prop('disabled', true);
                                $('#auth_signatory_name').removeClass('d-none').val(
                                    "{{ auth()->user()->name ?? 'Self' }} (Auto)").prop('disabled',
                                    false);
                            }
                        }
                    });

                // Fetch Booking Math
                $.get(`/api/v1/payments/booking-details/${bookingId}`, function(res) {
                    if (res.status === 'success') {
                        let d = res.data;
                        window.bookingTotalPaidAll = parseFloat(d.total_paid_all || 0);
                        window.bookingTotalPaidPrincipal = parseFloat(d.total_paid_principal || 0);
                        window.bookingNetPayable = parseFloat(d.net_payable || 0);
                        window.bookingPendingPenalty = parseFloat(d.pending_penalty || 0);
                        window.bookingHasAdmission = d.has_admission;
                        window.bookingCurrentPassbook = d.current_passbook_no;

                        $('#summary_phase').text(d.phase_name);
                        $('#summary_plots').text(d.plot_details);
                        $('#summary_net').text('₹' + window.bookingNetPayable.toFixed(2));
                        $('#summary_paid').text('₹' + window.bookingTotalPaidPrincipal.toFixed(2));
                        $('#summary_balance').text('₹' + parseFloat(d.balance || 0).toFixed(2));

                        $('#display_pending_penalty').val(window.bookingPendingPenalty.toFixed(2));
                        $('#display_unclaimed_offer').val(parseFloat(d.unclaimed_offer || 0)
                            .toFixed(2));
                        $('#offer_amount').val(d.unclaimed_offer);
                        $('#receipt_no').val(d.suggested_receipt_no);

                        $('#passbook_container').hide();
                        $('#passbook_no').val('').prop('required', false);
                        $('#bookingSummaryBox').slideDown();

                        $('#amount_received').val('').trigger('input');
                        $('#apply_offer').prop('checked', false);
                    }
                });
            });

            // 4. Waterfall & Passbook Logic Engine
            $('#amount_received').on('input', function() {
                let amount = parseFloat($(this).val()) || 0;
                $('#effective_amount').val(amount.toFixed(2));

                // Passbook Threshold Check (Total >= 16100)
                if (amount > 0) {
                    let predictedTotal = window.bookingTotalPaidAll + amount;
                    if (predictedTotal >= 16100 && !window.bookingCurrentPassbook) {
                        $('#passbook_container').slideDown();
                        $('#passbook_no').prop('required', true);
                    } else {
                        $('#passbook_container').slideUp();
                        $('#passbook_no').prop('required', false).val('');
                    }
                } else {
                    $('#passbook_container').slideUp();
                }

                let currentPaid = window.bookingTotalPaidPrincipal;
                let netPayable = window.bookingNetPayable;
                let pendingPenalty = window.bookingPendingPenalty;

                let displayHtml = '';
                let rem = amount;

                if (pendingPenalty > 0 && rem > 0) {
                    let pDeduct = Math.min(rem, pendingPenalty);
                    displayHtml +=
                        `<span class="badge bg-danger me-1 mb-1">Penalty: ₹${pDeduct.toFixed(2)}</span>`;
                    rem -= pDeduct;
                }

                let allotmentCap = Math.max(0, (netPayable * 0.25) - 16100);
                let buckets = [];

                // Skip Admission if Already Paid
                if (!window.bookingHasAdmission) buckets.push({
                    name: 'Admission',
                    cap: 1100,
                    color: 'primary'
                });
                buckets.push({
                    name: 'Enrollment',
                    cap: 15000,
                    color: 'info text-dark'
                });
                buckets.push({
                    name: 'Allotment',
                    cap: allotmentCap,
                    color: 'warning text-dark'
                });

                buckets.forEach(b => {
                    if (rem <= 0) return;
                    let alreadyFilled = Math.min(currentPaid, b.cap);
                    let spaceLeft = b.cap - alreadyFilled;
                    currentPaid -= alreadyFilled;

                    if (spaceLeft > 0) {
                        let fill = Math.min(rem, spaceLeft);
                        displayHtml +=
                            `<span class="badge bg-${b.color} me-1 mb-1">${b.name}: ₹${fill.toFixed(2)}</span>`;
                        rem -= fill;
                    }
                });

                if (rem > 0) {
                    displayHtml += `<span class="badge bg-success mb-1">Premium: ₹${rem.toFixed(2)}</span>`;
                }

                if (amount > 0) {
                    $('#split_details_html').html(displayHtml);
                    $('#split_display').removeClass('d-none');
                } else {
                    $('#split_display').addClass('d-none');
                }
            });

            // 5. Utilities & Submissions
            $('#payment_mode').on('change', function() {
                if ($(this).val() === 'Cash') {
                    $('.bank-details').addClass('d-none');
                    $('.bank-details input').prop('required', false).val('');
                } else {
                    $('.bank-details').removeClass('d-none');
                    $('input[name="chq_no"], input[name="chq_date"]').prop('required', true);
                }
            });

            $('#apply_offer').on('change', function() {
                if ($(this).is(':checked')) {
                    Swal.fire({
                        toast: true,
                        position: 'top-end',
                        icon: 'success',
                        title: 'Offer Applied! Virtual voucher will be generated.',
                        showConfirmButton: false,
                        timer: 3000
                    });
                }
            });

            $('#paymentForm').on('submit', function(e) {
                e.preventDefault();
                let submitBtn = $(this).find('button[type="submit"]');
                submitBtn.prop('disabled', true).html(
                    '<i class="fas fa-spinner fa-spin"></i> Processing...');

                $.ajax({
                    url: '/api/v1/payments/store',
                    type: 'POST',
                    data: $(this).serialize(),
                    success: function(res) {
                        if (res.status === 'success') {
                            Swal.fire('Success', res.message, 'success');
                            $('#paymentForm')[0].reset();
                            $('#bookingSummaryBox').slideUp();
                            $('#split_display').addClass('d-none');
                            $('#booking_id').val(null).trigger('change');
                            table.ajax.reload(null, false);
                            toggleForm();
                        } else {
                            Swal.fire('Error', res.message, 'error');
                        }
                    },
                    error: function(err) {
                        Swal.fire('Error', err.responseJSON?.message || 'Something went wrong',
                            'error');
                    },
                    complete: function() {
                        submitBtn.prop('disabled', false).html(
                            '<i class="fas fa-save me-2"></i> Process Payment');
                    }
                });
            });
        });

        function loadPendingCustomers() {
            let cid = $('#company_id').val();
            let bid = $('#branch_id').val() || '';
            if (!cid) return;

            $('#booking_id').html('<option value="">Loading...</option>').prop('disabled', false);
            $.get(`/api/v1/payments/pending-customers?company_id=${cid}&branch_id=${bid}`, function(res) {
                let opts = '<option value="">Search & Select Customer...</option>';
                if (res.data && Array.isArray(res.data)) {
                    res.data.forEach(b => {
                        let cName = b.customer?.customer_name || 'Unknown Customer';
                        let dRef = (b.passbook_no && b.passbook_no !== null && b.passbook_no.toString()
                            .trim() !== '') ? b.passbook_no : b.booking_number;
                        opts += `<option value="${b.id}">${cName} (${dRef})</option>`;
                    });
                } else {
                    opts = '<option value="">No Bookings Found</option>';
                }

                $('#booking_id').html(opts);
                if ($('.select2').length) $('.select2').select2({
                    theme: 'bootstrap-5'
                });
            }).fail(function() {
                $('#booking_id').html('<option value="">Error loading data</option>');
            });
        }

        function toggleForm() {
            $('#paymentFormContainer').slideToggle();
        }

        function toggleBulkDeleteBtn() {
            $('#bulkDeleteBtn').toggle($('.row-checkbox:checked').length > 0);
        }

        function loadMobileData() {
            $.ajax({
                url: `/api/v1/payments?view_type=${viewType}&is_mobile=true&page=${mobilePage}`,
                success: function(res) {
                    let html = '';
                    res.data.forEach(row => {
                        let sc = row.status === 'active' ? 'success' : (row.status === 'cancelled' ?
                            'danger' : 'warning');
                        html += `
                    <div class="card shadow-sm border-0 mb-3 border-start border-${sc} border-4">
                        <div class="card-body p-3">
                            <div class="d-flex justify-content-between">
                                <div><h6 class="fw-bold mb-1">${row.receipt_no}</h6><small class="text-muted">${new Date(row.created_at).toLocaleDateString('en-IN')}</small></div>
                                <div class="text-end"><span class="badge bg-${sc}">${row.status.toUpperCase()}</span><br><strong class="text-success">₹${row.amount}</strong></div>
                            </div>
                           <div class="bg-light p-2 mt-2 rounded small"><b>${row.booking?.customer?.customer_name || 'N/A'}</b></div>
                            <div class="mt-2 text-end"><button class="btn btn-sm btn-outline-secondary" onclick="printReceipt(${row.id})">Print</button></div>
                        </div>
                    </div>`;
                    });
                    $('#mobileCardsContainer').append(html);
                    if (res.has_more) {
                        $('#loadMoreBtn').show();
                        mobilePage++;
                    } else {
                        $('#loadMoreBtn').hide();
                    }
                }
            });
        }

        window.cancelReceipt = function(id) {
            Swal.fire({
                title: 'Cancel Receipt?',
                text: "Permanent Cancellation",
                icon: 'warning',
                showCancelButton: true
            }).then((result) => {
                if (result.isConfirmed) {
                    $.post(`/api/v1/payments/cancel/${id}`, function(res) {
                        Swal.fire('Cancelled!', res.message, 'success');
                        table.ajax.reload(null, false);
                    });
                }
            });
        }

        window.printReceipt = function(id) {
            let p = window.location.pathname.split('/')[1];
            window.open(`/${p}/payments/print/${id}?token=${apiToken}`, '_blank');
        }
    </script>
@endpush
