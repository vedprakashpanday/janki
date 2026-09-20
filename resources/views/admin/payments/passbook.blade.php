@extends('layout.app')

@section('content')
<div class="container-fluid">
    <div class="row mb-4 align-items-center">
        <div class="col-md-6">
            <h4 class="mb-0"><i class="fas fa-book-open text-brand-primary"></i> Customer Passbook Ledger</h4>
        </div>
        <div class="col-md-6">
            <div class="input-group shadow-sm">
                <input type="text" id="search_passbook" class="form-control border-primary" placeholder="Enter Passbook No. (e.g. 1001)">
                <button class="btn btn-primary fw-bold px-4" onclick="fetchPassbook()"><i class="fas fa-search"></i> Search</button>
            </div>
        </div>
    </div>

    <div id="passbookContainer" style="display: none;">
        <!-- Financial Summary Cards -->
        <div class="row g-3 mb-4">
            <div class="col-md-3">
                <div class="card shadow-sm border-0 border-start border-dark border-4">
                    <div class="card-body">
                        <p class="text-muted small mb-1 fw-bold">Net Payable</p>
                        <h4 class="mb-0 text-dark" id="pb_payable">₹0.00</h4>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card shadow-sm border-0 border-start border-success border-4">
                    <div class="card-body">
                        <p class="text-muted small mb-1 fw-bold">Total Principal Paid</p>
                        <h4 class="mb-0 text-success" id="pb_paid">₹0.00</h4>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card shadow-sm border-0 border-start border-danger border-4">
                    <div class="card-body">
                        <p class="text-muted small mb-1 fw-bold">Balance Remaining</p>
                        <h4 class="mb-0 text-danger" id="pb_balance">₹0.00</h4>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card shadow-sm border-0 bg-light">
                    <div class="card-body">
                        <p class="mb-1 small fw-bold text-danger"><i class="fas fa-exclamation-circle"></i> Pending Penalty: <span id="pb_penalty">₹0</span></p>
                        <p class="mb-0 small fw-bold text-success"><i class="fas fa-gift"></i> Unclaimed Offer: <span id="pb_offer">₹0</span></p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Receipt History Table -->
        <div class="card shadow-sm border-0 border-top border-primary border-3">
            <div class="card-header bg-white pb-0">
                <h6 class="fw-bold text-primary"><i class="fas fa-history me-2"></i> Transaction History</h6>
            </div>
            <div class="card-body">
                <table class="table table-hover table-bordered w-100">
                    <thead class="table-light">
                        <tr>
                            <th>Date</th>
                            <th>Receipt/Admin No.</th>
                            <th>Type</th>
                            <th>Payment Mode</th>
                            <th>Amount (₹)</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody id="receiptHistoryBody"></tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    function fetchPassbook() {
        let pbNo = $('#search_passbook').val();
        if(!pbNo) return Swal.fire('Error', 'Please enter a Passbook Number', 'warning');

        Swal.fire({ title: 'Fetching Ledger...', allowOutsideClick: false, didOpen: () => { Swal.showLoading(); }});

        $.get(`/api/v1/payments/passbook-data/${pbNo}`, function(res) {
            Swal.close();
            if(res.status === 'success') {
                let f = res.data.financials;
                
                $('#pb_payable').text('₹' + parseFloat(f.net_payable).toFixed(2));
                $('#pb_paid').text('₹' + parseFloat(f.total_paid).toFixed(2));
                $('#pb_balance').text('₹' + parseFloat(f.balance).toFixed(2));
                $('#pb_penalty').text('₹' + parseFloat(f.pending_penalty).toFixed(2));
                $('#pb_offer').text('₹' + parseFloat(f.unclaimed_offer).toFixed(2));

                let rows = '';
                res.data.receipts.forEach(r => {
                    let rNo = r.receipt_type === 'Admission' ? (r.admission_no || 'N/A') : r.receipt_no;
                    let statColor = r.status === 'active' ? 'success' : (r.status === 'cancelled' ? 'danger' : 'warning');
                    
                    rows += `<tr>
                        <td>${new Date(r.created_at).toLocaleDateString('en-IN')}</td>
                        <td class="fw-bold text-primary">${rNo}</td>
                        <td><span class="badge bg-secondary">${r.receipt_type}</span></td>
                        <td>${r.payment_mode}</td>
                        <td class="fw-bold text-success">₹${parseFloat(r.amount).toFixed(2)}</td>
                        <td><span class="badge bg-${statColor} text-uppercase">${r.status}</span></td>
                    </tr>`;
                });

                if(rows === '') rows = '<tr><td colspan="6" class="text-center text-muted">No transactions found.</td></tr>';
                $('#receiptHistoryBody').html(rows);
                $('#passbookContainer').slideDown();
            } else {
                Swal.fire('Error', res.message, 'error');
                $('#passbookContainer').slideUp();
            }
        });
    }
</script>
@endpush