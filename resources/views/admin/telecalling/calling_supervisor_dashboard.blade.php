@extends('layout.app')

@section('content')
<style>
    .nav-pills-custom .nav-link { color: #495057; font-weight: 600; padding: 12px 20px; border-radius: 8px; margin-right: 10px; background: #fff; border: 1px solid #dee2e6; }
    .nav-pills-custom .nav-link.active.bg-danger { background-color: #dc3545 !important; color: white; border-color: #dc3545; }
    .nav-pills-custom .nav-link.active.bg-primary { background-color: #0d6efd !important; color: white; border-color: #0d6efd; }
    .nav-pills-custom .nav-link.active.bg-warning { background-color: #ffc107 !important; color: #000; border-color: #ffc107; }
    .alert-card { border-left: 4px solid; border-radius: 8px; box-shadow: 0 4px 6px rgba(0,0,0,0.05); }
    .border-danger-left { border-left-color: #dc3545; }
    .border-primary-left { border-left-color: #0d6efd; }
    .border-warning-left { border-left-color: #ffc107; }
</style>

<div class="container-fluid py-4">
    <h4 class="fw-bold mb-4 text-dark"><i class="fas fa-user-shield text-primary me-2"></i> Management & Escalation Command Center</h4>

    <!-- TABS -->
    <ul class="nav nav-pills nav-pills-custom mb-4" id="pills-tab" role="tablist">
        <li class="nav-item" role="presentation">
            <button class="nav-link active bg-danger shadow-sm" id="pills-escalated-tab" data-bs-toggle="pill" data-bs-target="#pills-escalated" type="button">
                🚨 Escalated Leads <span class="badge bg-light text-danger ms-1" id="countEscalated">0</span>
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link bg-primary shadow-sm" id="pills-registry-tab" data-bs-toggle="pill" data-bs-target="#pills-registry" type="button">
                🏛️ Registry & Docs Pending <span class="badge bg-light text-primary ms-1" id="countRegistry">0</span>
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link bg-warning shadow-sm" id="pills-approvals-tab" data-bs-toggle="pill" data-bs-target="#pills-approvals" type="button">
                ⚠️ Cancellations / Refunds <span class="badge bg-dark ms-1" id="countApprovals">0</span>
            </button>
        </li>
    </ul>

    <!-- TAB CONTENTS -->
    <div class="tab-content" id="pills-tabContent">
        
        <!-- 1. ESCALATED LEADS -->
        <div class="tab-pane fade show active" id="pills-escalated" role="tabpanel">
            <div class="card border-0 shadow-sm alert-card border-danger-left">
                <div class="card-body">
                    <h6 class="fw-bold text-danger mb-3">Customers who didn't answer 3 consecutive times</h6>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th>Customer Name</th>
                                    <th>Mobile</th>
                                    <th>Assigned Telecaller</th>
                                    <th>Last Called At</th>
                                    <th>Remarks</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody id="tbodyEscalated"></tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- 2. REGISTRY PENDING -->
        <div class="tab-pane fade" id="pills-registry" role="tabpanel">
            <div class="card border-0 shadow-sm alert-card border-primary-left">
                <div class="card-body">
                    <h6 class="fw-bold text-primary mb-3">Registry, Allotment and Documentation Queue</h6>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th>Customer Name</th>
                                    <th>Current Status</th>
                                    <th>Assigned Telecaller</th>
                                    <th>Last Updated</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody id="tbodyRegistry"></tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- 3. APPROVALS PENDING -->
        <div class="tab-pane fade" id="pills-approvals" role="tabpanel">
            <div class="card border-0 shadow-sm alert-card border-warning-left">
                <div class="card-body">
                    <h6 class="fw-bold text-warning mb-3" style="color: #d97706 !important;">Legal, Refund & Cancellation Requests</h6>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th>Customer Name</th>
                                    <th>Red Flag Status</th>
                                    <th>Assigned Telecaller</th>
                                    <th>Telecaller Remarks</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody id="tbodyApprovals"></tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

    </div>
</div>

@push('scripts')
<script>
$(document).ready(function() {
    // API URL ko apne route ke hisab se adjust kar lena
    $.get('/api/v1/calling-portal/supervisor-dashboard', function(res) {
        if(res.status === 'success') {
            let data = res.data;
            
            // Render Escalated
            $('#countEscalated').text(data.escalated.length);
            let escHtml = '';
            data.escalated.forEach(item => {
                escHtml += `<tr>
                    <td class="fw-bold">${item.customer.customer_name}</td>
                    <td><a href="tel:${item.customer.customer_mobile}">${item.customer.customer_mobile}</a></td>
                    <td>${item.employee.full_name ?? item.employee.name}</td>
                    <td><span class="badge bg-secondary">${item.called_at}</span></td>
                    <td class="small text-muted">${item.remarks}</td>
                    <td><button class="btn btn-sm btn-outline-danger">Re-Assign</button></td>
                </tr>`;
            });
            $('#tbodyEscalated').html(escHtml || '<tr><td colspan="6" class="text-center py-3 text-muted">No escalated leads right now. Good job!</td></tr>');

            // Render Registry
            $('#countRegistry').text(data.registry.length);
            let regHtml = '';
            data.registry.forEach(item => {
                regHtml += `<tr>
                    <td class="fw-bold">${item.customer.customer_name}</td>
                    <td><span class="badge bg-primary">${item.followup_status}</span></td>
                    <td>${item.employee.full_name ?? item.employee.name}</td>
                    <td>${item.called_at}</td>
                    <td><button class="btn btn-sm btn-success">Update Status</button></td>
                </tr>`;
            });
            $('#tbodyRegistry').html(regHtml || '<tr><td colspan="5" class="text-center py-3 text-muted">No pending registries.</td></tr>');

            // Render Approvals
            $('#countApprovals').text(data.approvals.length);
            let appHtml = '';
            data.approvals.forEach(item => {
                appHtml += `<tr>
                    <td class="fw-bold">${item.customer.customer_name}</td>
                    <td><span class="badge bg-warning text-dark">${item.followup_status}</span></td>
                    <td>${item.employee.full_name ?? item.employee.name}</td>
                    <td class="small text-danger">${item.remarks}</td>
                    <td><button class="btn btn-sm btn-dark">Review Request</button></td>
                </tr>`;
            });
            $('#tbodyApprovals').html(appHtml || '<tr><td colspan="5" class="text-center py-3 text-muted">No pending approvals or disputes.</td></tr>');
        }
    });
});
</script>
@endpush
@endsection