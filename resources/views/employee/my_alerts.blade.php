@extends('layout.app')

@section('content')
<div class="container-fluid mb-5">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-3">
        <h5 class="fw-bold mb-0" style="color: var(--sidebar-bg);">
            <i class="fas fa-bell text-primary me-2"></i> System Alerts & Notifications
        </h5>
        <!-- Month & Year Filter -->
        <div class="d-flex align-items-center gap-2">
            <input type="month" id="alertMonthSelector" class="form-control form-control-sm border-primary fw-bold" style="width: auto;">
        </div>
    </div>

    <div class="row g-3" id="alertsListContainer">
        <div class="col-12 text-center p-5" id="loadingAlerts">
            <i class="fas fa-spinner fa-spin fa-3x text-primary mb-3"></i>
            <p class="mt-2 text-muted fw-bold">Loading your notifications...</p>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    $(document).ready(function() {
        let empToken = localStorage.getItem('emp_token') || localStorage.getItem('admin_token') || localStorage.getItem('mem_token');
        
        // Default current month set karein
        let today = new Date();
        let currentMonthVal = `${today.getFullYear()}-${String(today.getMonth() + 1).padStart(2, '0')}`;
        $('#alertMonthSelector').val(currentMonthVal);

        fetchAlerts(currentMonthVal);

        $('#alertMonthSelector').on('change', function() {
            fetchAlerts($(this).val());
        });

        function fetchAlerts(yearMonth) {
            $('#loadingAlerts').show();
            $('#alertsListContainer').html(`
                <div class="col-12 text-center p-5" id="loadingAlerts">
                    <i class="fas fa-spinner fa-spin fa-3x text-primary mb-3"></i>
                    <p class="mt-2 text-muted fw-bold">Loading alerts for ${yearMonth}...</p>
                </div>
            `);

            // API call to fetch notifications filtered by month
            $.ajax({
                url: `/api/v1/my-alerts?month=${yearMonth}`,
                type: 'GET',
                headers: { 'Authorization': 'Bearer ' + empToken },
                success: function(res) {
                    let html = '';
                    let notifications = res.data || [];

                    if(notifications.length === 0) {
                        html = `<div class="col-12 text-center p-5">
                                    <img src="https://cdn-icons-png.flaticon.com/512/7486/7486744.png" width="90" class="mb-3 opacity-50">
                                    <h5 class="text-muted fw-bold">No notifications found for this month.</h5>
                                </div>`;
                    } else {
                        notifications.forEach(notif => {
                            let data = notif.data || {};
                            let title = data.title || 'System Alert';
                            let message = data.message || '';
                            let icon = data.icon || 'fa-info-circle';
                            let colorClass = data.colorClass || 'text-primary';
                            let dateStr = new Date(notif.created_at).toLocaleString();
                            let isRead = notif.read_at ? '<span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25" style="font-size:9px;">Read</span>' : '<span class="badge bg-danger bg-opacity-10 text-danger border border-danger border-opacity-25" style="font-size:9px;">New</span>';

                            html += `
                            <div class="col-md-6 col-lg-4">
                                <div class="card shadow-sm border-0 h-100" style="border-radius: 10px; border-left: 4px solid var(--brand-primary);">
                                    <div class="card-body p-3 d-flex flex-column justify-content-between">
                                        <div>
                                            <div class="d-flex justify-content-between align-items-center mb-2">
                                                <span class="small text-muted"><i class="far fa-clock"></i> ${dateStr}</span>
                                                ${isRead}
                                            </div>
                                            <h6 class="fw-bold text-dark mb-1"><i class="fas ${icon} ${colorClass} me-2"></i> ${title}</h6>
                                            <p class="text-muted small mb-3" style="font-size: 12px; line-height: 1.4;">${message}</p>
                                        </div>
                                        ${data.url ? `<a href="${data.url}" class="btn btn-sm btn-outline-primary fw-bold py-1 w-100"><i class="fas fa-external-link-alt me-1"></i> View Action</a>` : ''}
                                    </div>
                                </div>
                            </div>`;
                        });
                    }
                    $('#alertsListContainer').html(html);
                },
                error: function() {
                    $('#alertsListContainer').html('<div class="col-12 text-center text-danger p-5"><i class="fas fa-exclamation-triangle fa-2x mb-2"></i><br>Failed to load alerts.</div>');
                }
            });
        }
    });
</script>
@endpush