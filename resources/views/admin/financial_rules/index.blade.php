@extends('layout.app')

@section('content')
<div class="container-fluid">
    <h4 class="mb-4"><i class="fas fa-gavel text-brand-primary"></i> Financial Rules Master</h4>

    <ul class="nav nav-tabs mb-4" id="rulesTab" role="tablist">
        <li class="nav-item"><a class="nav-link active fw-bold" data-bs-toggle="tab" href="#offers">Promo & Offers</a></li>
        <li class="nav-item"><a class="nav-link fw-bold" data-bs-toggle="tab" href="#penalties">Penalty Rules</a></li>
    </ul>

    <div class="tab-content">
        <!-- OFFERS TAB -->
        <div class="tab-pane fade show active" id="offers">
            <div class="card shadow-sm border-0 border-top border-success border-3">
                <div class="card-body row g-3 align-items-end">
                    <div class="col-md-2"><label class="small fw-bold">Offer Code</label><input type="text" id="o_code" class="form-control text-uppercase" placeholder="e.g. DIWALI20"></div>
                    <div class="col-md-2">
                        <label class="small fw-bold">Discount Type</label>
                        <select id="o_type" class="form-select"><option value="flat">Flat Amount (₹)</option><option value="percent">Percentage (%)</option></select>
                    </div>
                    <div class="col-md-2"><label class="small fw-bold">Value</label><input type="number" id="o_val" class="form-control" placeholder="1000"></div>
                    <div class="col-md-2"><label class="small fw-bold">Valid From</label><input type="date" id="o_from" class="form-control"></div>
                    <div class="col-md-2"><label class="small fw-bold">Valid To</label><input type="date" id="o_to" class="form-control"></div>
                    <div class="col-md-2"><button class="btn btn-success w-100" onclick="saveOffer()"><i class="fas fa-plus"></i> Add Offer</button></div>
                </div>
            </div>
            <table class="table table-bordered mt-4 bg-white" id="offersTable">
                <thead class="table-light"><tr><th>Code</th><th>Type</th><th>Value</th><th>Valid Dates</th><th>Action</th></tr></thead>
                <tbody></tbody>
            </table>
        </div>

        <!-- PENALTIES TAB -->
        <div class="tab-pane fade" id="penalties">
            <div class="card shadow-sm border-0 border-top border-danger border-3">
                <div class="card-body row g-3 align-items-end">
                    <div class="col-md-3">
                        <label class="small fw-bold">Penalty Type</label>
                        <select id="p_type" class="form-select">
                            <option value="downpayment_bounce">Downpayment Bounce</option>
                            <option value="emi_bounce">EMI Bounce</option>
                        </select>
                    </div>
                    <div class="col-md-3"><label class="small fw-bold">Grace Period (Days)</label><input type="number" id="p_grace" class="form-control" value="0"></div>
                    <div class="col-md-3"><label class="small fw-bold">Penalty Per Day (₹)</label><input type="number" id="p_amt" class="form-control" placeholder="100"></div>
                    <div class="col-md-3"><button class="btn btn-danger w-100" onclick="savePenalty()"><i class="fas fa-plus"></i> Set Rule</button></div>
                </div>
            </div>
            <table class="table table-bordered mt-4 bg-white" id="penaltiesTable">
                <thead class="table-light"><tr><th>Type</th><th>Grace Period</th><th>Penalty/Day</th><th>Status</th><th>Action</th></tr></thead>
                <tbody></tbody>
            </table>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    $(document).ready(function() { loadOffers(); loadPenalties(); });

    // Offers Logic
    function loadOffers() {
        $.get('/api/v1/financial-rules/offers', res => {
            let rows = '';
            res.data.forEach(r => {
                rows += `<tr><td><span class="badge bg-success">${r.offer_code}</span></td><td>${r.discount_type.toUpperCase()}</td><td>${r.discount_value}</td><td>${r.valid_from} to ${r.valid_to}</td><td><button class="btn btn-sm btn-danger" onclick="delOffer(${r.id})"><i class="fas fa-trash"></i></button></td></tr>`;
            });
            $('#offersTable tbody').html(rows || '<tr><td colspan="5" class="text-center">No offers found.</td></tr>');
        });
    }
    window.saveOffer = function() {
        $.post('/api/v1/financial-rules/offers', {
            offer_code: $('#o_code').val(), discount_type: $('#o_type').val(), discount_value: $('#o_val').val(), valid_from: $('#o_from').val(), valid_to: $('#o_to').val()
        }, res => { Swal.fire('Saved', res.message, 'success'); loadOffers(); });
    }
    window.delOffer = function(id) { $.ajax({url: `/api/v1/financial-rules/offers/${id}`, type: 'DELETE', success: res => loadOffers()}); }

    // Penalty Logic
    function loadPenalties() {
        $.get('/api/v1/financial-rules/penalties', res => {
            let rows = '';
            res.data.forEach(r => {
                rows += `<tr><td><span class="badge bg-danger">${r.penalty_type.toUpperCase().replace('_', ' ')}</span></td><td>${r.grace_period_days} Days</td><td>₹${r.penalty_per_day_amount}</td><td>${r.status}</td><td><button class="btn btn-sm btn-outline-danger" onclick="delPenalty(${r.id})"><i class="fas fa-trash"></i></button></td></tr>`;
            });
            $('#penaltiesTable tbody').html(rows || '<tr><td colspan="5" class="text-center">No penalties found.</td></tr>');
        });
    }
    window.savePenalty = function() {
        $.post('/api/v1/financial-rules/penalties', {
            penalty_type: $('#p_type').val(), grace_period_days: $('#p_grace').val(), penalty_per_day_amount: $('#p_amt').val()
        }, res => { Swal.fire('Saved', res.message, 'success'); loadPenalties(); });
    }
    window.delPenalty = function(id) { $.ajax({url: `/api/v1/financial-rules/penalties/${id}`, type: 'DELETE', success: res => loadPenalties()}); }
</script>
@endpush