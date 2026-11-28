@extends('layout.app')

@section('content')
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h4 class="fw-bold text-dark"><i class="fas fa-trash-restore text-danger me-2"></i> Garbage Collection Settings</h4>
        <button class="btn btn-primary shadow-sm" id="saveSettingsBtn">
            <i class="fas fa-save me-1"></i> Save Configurations
        </button>
    </div>

    <div class="card border-0 shadow-sm rounded-3">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0" id="garbageSettingsTable">
                    <thead class="bg-light">
                        <tr>
                            <th class="text-secondary py-3 px-4">Database Table</th>
                            <th class="text-secondary py-3">Model Class</th>
                            <th class="text-secondary py-3 px-4">Auto-Delete Period (After Soft Delete)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <!-- Rows injected via JS -->
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
$(document).ready(function() {
    // Define the tables and models you want to track
    const systemTables = [
        { table: 'customers', model: 'App\\Models\\Customer', name: 'Customers' },
        { table: 'employees', model: 'App\\Models\\Employee', name: 'Employees' },
        { table: 'members', model: 'App\\Models\\Member', name: 'Members' },
        { table: 'agents', model: 'App\\Models\\Agent', name: 'Agents' },
        { table: 'interested_customers', model: 'App\\Models\\InterestedCustomer', name: 'Leads (Interested Customers)' },
        { table: 'tasks', model: 'App\\Models\\Task', name: 'Tasks' },
        { table: 'bookings', model: 'App\\Models\\Booking', name: 'Bookings' }
    ];

    const periodOptions = [
        { val: 'never', text: 'Never (Keep Forever)' },
        { val: 'daily', text: 'Daily (After 24 Hours)' },
        { val: 'weekly', text: 'Weekly (After 7 Days)' },
        { val: 'half_monthly', text: '15 Days' },
        { val: 'monthly', text: 'Monthly (30 Days)' },
        { val: 'half_yearly', text: '6 Months' },
        { val: 'yearly', text: 'Yearly (365 Days)' }
    ];

    // Load Existing Settings
    $.ajax({
        url: '/api/v1/garbage-settings',
        type: 'GET',
        success: function(response) {
            let savedSettings = response.data || [];
            let tbody = $('#garbageSettingsTable tbody');
            tbody.empty();

            systemTables.forEach((item, index) => {
                let saved = savedSettings.find(s => s.table_name === item.table);
                let currentPeriod = saved ? saved.retention_period : 'never';

                let optionsHtml = periodOptions.map(opt => {
                    let selected = (opt.val === currentPeriod) ? 'selected' : '';
                    return `<option value="${opt.val}" ${selected}>${opt.text}</option>`;
                }).join('');

                let tr = `
                    <tr class="setting-row" data-table="${item.table}" data-model="${item.model}">
                        <td class="px-4 fw-medium text-dark">${item.name} <br><small class="text-muted">${item.table}</small></td>
                        <td class="text-muted"><code class="bg-light p-1 rounded">${item.model}</code></td>
                        <td class="px-4">
                            <select class="form-select form-select-sm period-select w-75 shadow-none border-secondary-subtle">
                                ${optionsHtml}
                            </select>
                        </td>
                    </tr>
                `;
                tbody.append(tr);
            });
        }
    });

    // Save Settings
    $('#saveSettingsBtn').on('click', function() {
        let payload = [];
        $('.setting-row').each(function() {
            payload.push({
                table_name: $(this).data('table'),
                model_class: $(this).data('model'),
                retention_period: $(this).find('.period-select').val()
            });
        });

        let btn = $(this);
        let originalText = btn.html();
        btn.html('<i class="fas fa-spinner fa-spin"></i> Saving...').prop('disabled', true);

        $.ajax({
            url: '/api/v1/garbage-settings/update',
            type: 'POST',
            data: { settings: payload },
            success: function(res) {
                Swal.fire({ icon: 'success', title: 'Saved!', text: res.message, timer: 2000, showConfirmButton: false });
                btn.html(originalText).prop('disabled', false);
            },
            error: function(err) {
                Swal.fire({ icon: 'error', title: 'Error', text: 'Failed to save settings.' });
                btn.html(originalText).prop('disabled', false);
            }
        });
    });
});
</script>
@endpush
@endsection