@extends('layout.app')

@section('content')
<style>
    /* 🔥 NAYA: Floating Action Bar ka CSS */
    .floating-action-bar {
        position: fixed;
        bottom: 30px;
        left: 50%;
        transform: translateX(-50%);
        background: #fff;
        padding: 12px 25px;
        border-radius: 50px;
        box-shadow: 0 10px 30px rgba(0,0,0,0.2);
        display: none; /* Default hidden */
        z-index: 1050;
        gap: 15px;
        align-items: center;
        border: 2px solid var(--brand-primary);
    }
</style>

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

<!-- 🔥 NAYA: Floating Action Bar HTML -->
<div class="floating-action-bar" id="floatingActionBar">
    <span class="fw-bold text-dark me-2"><span id="selectedCount" class="text-primary fs-5">0</span> Selected</span>
    <button class="btn btn-sm btn-outline-primary fw-bold rounded-pill px-3 shadow-sm" id="btnSelectAll">Select All</button>
    <button class="btn btn-sm btn-danger fw-bold rounded-pill px-3 shadow-sm" id="btnDeleteSelected"><i class="fas fa-trash me-1"></i> Delete</button>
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
            fetchAlerts($(this).val());$('#floatingActionBar').hide(); // Hide floating bar on month change
        });

        // 🔥 NAYA: Floating bar show/hide control logic
        function toggleFloatingBar() {
            let checkedCount = $('.alert-checkbox:checked').length;
            if (checkedCount > 0) {
                $('#selectedCount').text(checkedCount);
                $('#floatingActionBar').css('display', 'flex').hide().fadeIn(200);
            } else {
                $('#floatingActionBar').fadeOut(200);
                $('#btnSelectAll').text('Select All');
            }
        }

        // Checkbox par click karne ka event
        $(document).on('change', '.alert-checkbox', function() {
            toggleFloatingBar();
        });

        // Select All Button
        $('#btnSelectAll').click(function() {
            let allCheckboxes = $('.alert-checkbox');
            let isAllChecked = allCheckboxes.length === $('.alert-checkbox:checked').length;
            
            allCheckboxes.prop('checked', !isAllChecked);
            $(this).text(!isAllChecked ? 'Deselect All' : 'Select All');
            toggleFloatingBar();
        });

        // Delete Selected Button
        $('#btnDeleteSelected').click(function() {
            let selectedIds = [];
            $('.alert-checkbox:checked').each(function() {
                selectedIds.push($(this).val());
            });

            if (selectedIds.length === 0) return;

            Swal.fire({
                title: 'Delete Notifications?',
                text: "You are about to delete " + selectedIds.length + " notification(s).",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6',
                confirmButtonText: 'Yes, delete them!'
            }).then((result) => {
                if (result.isConfirmed) {
                    $.ajax({
                        url: '/api/v1/my-alerts/bulk-delete',
                        type: 'POST',
                        headers: { 'Authorization': 'Bearer ' + empToken },
                        data: { ids: selectedIds },
                        success: function(res) {
                            Swal.fire('Deleted!', 'Notifications have been deleted.', 'success');
                            $('#floatingActionBar').fadeOut();
                            fetchAlerts($('#alertMonthSelector').val()); // Refresh table
                        },
                        error: function() {
                            Swal.fire('Error!', 'Failed to delete notifications.', 'error');
                        }
                    });
                }
            });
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

                            // 🔥 FIX: Card HTML me Checkbox laga diya gaya hai top-right corner par
                            html += `
                            <div class="col-md-6 col-lg-4 position-relative">
                                <div class="card shadow-sm border-0 h-100" style="border-radius: 10px; border-left: 4px solid var(--brand-primary);">
                                    
                                    <!-- NAYA: Checkbox -->
                                    <div class="position-absolute" style="top: 15px; right: 15px; z-index: 10;">
                                        <input class="form-check-input alert-checkbox border-secondary" type="checkbox" value="${notif.id}" style="width: 1.2rem; height: 1.2rem; cursor: pointer;">
                                    </div>

                                    <div class="card-body p-3 d-flex flex-column justify-content-between">
                                        <div>
                                            <div class="d-flex justify-content-between align-items-center mb-2 pe-4">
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