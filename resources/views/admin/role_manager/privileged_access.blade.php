@extends('layout.app')
@section('title', 'Delegated Admin Access')


@section('content')
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<style>
    .select2-container .select2-selection--single { height: 38px; padding-top: 4px; }
</style>
<div class="container-fluid">
    <div class="row">
        <!-- Form Section -->
        <div class="col-md-4">
            <div class="card">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0">Grant Privileged Access</h5>
                </div>
                <div class="card-body">
                    <form id="grantAccessForm">
                        <!-- Hidden field jo automatically set ho jayega -->
                        <input type="hidden" id="user_type" name="user_type">
                        
                        <div class="form-group mb-3">
                            <label>Search Employee or Member</label>
                            <!-- Select2 Dropdown -->
                            <select class="form-control" id="user_id" name="user_id" required>
                                <!-- AJAX se data yahan aayega -->
                            </select>
                            <small class="text-muted">Type name or Member ID (Min 3 chars)</small>
                        </div>
                        <button type="submit" class="btn btn-success w-100">Grant Zero-Trust Bypass</button>
                    </form>
                </div>
            </div>
        </div>

        <!-- Table Section (Same as before) -->
        <div class="col-md-8">
            <div class="card">
                <div class="card-header bg-dark text-white">
                    <h5 class="mb-0">Active Privileged Users</h5>
                </div>
                <div class="card-body">
                    <table class="table table-bordered" id="privilegedTable">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Name / Member ID</th>
                                <th>Type</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody id="privilegedTableBody">
                            <!-- Data will be loaded via AJAX -->
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<!-- Agar aapke project me select2 pehle se included nahi hai, to ye CDN add karein -->
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

<script>
$(document).ready(function() {
    // API Setup for Error handling
    $.ajaxSetup({
        headers: {
            'Accept': 'application/json',
            'Authorization': 'Bearer ' + localStorage.getItem('admin_token')
        }
    });

    loadPrivilegedUsers();

    // 🌟 SELECT2 AJAX INITIALIZATION 🌟
    $('#user_id').select2({
        placeholder: 'Search Name or Member ID...',
        minimumInputLength: 3,
        ajax: {
            url: '/api/v1/privileged-access/search', // Naya API Route
            dataType: 'json',
            delay: 250,
            headers: {
                'Authorization': 'Bearer ' + localStorage.getItem('admin_token')
            },
            data: function (params) {
                return {
                    q: params.term // User jo type karega wo 'q' ban kar jayega
                };
            },
            processResults: function (data) {
                return {
                    results: data.results // Data map hoke dropdown me set hoga
                };
            },
            cache: true
        }
    });

    // 🌟 AUTOMATIC TYPE DETECTION 🌟
    // Jab koi user ko select kiya jayega, to uski 'user_type' hidden field me dal denge
    $('#user_id').on('select2:select', function (e) {
        var data = e.params.data;
        $('#user_type').val(data.user_type); // Set hidden field to 'employee' or 'member'
    });

    // Load Data
    function loadPrivilegedUsers() {
        $.ajax({
            url: '/api/v1/privileged-access',
            type: 'GET',
            success: function(res) {
                let html = '';
                if(res.data && res.data.length > 0) {
                    res.data.forEach((item, index) => {
                        html += `<tr>
                            <td>${index + 1}</td>
                            <td>${item.user_name} (${item.member_id})</td>
                            <td><span class="badge bg-info text-dark">${item.user_type.toUpperCase()}</span></td>
                            <td>
                                <button class="btn btn-sm btn-danger revoke-btn" data-id="${item.id}">Revoke Access</button>
                            </td>
                        </tr>`;
                    });
                } else {
                    html = '<tr><td colspan="4" class="text-center">No privileged users found.</td></tr>';
                }
                $('#privilegedTableBody').html(html);
            }
        });
    }

    // Submit Form
    $('#grantAccessForm').submit(function(e) {
        e.preventDefault();
        
        let userId = $('#user_id').val();
        let userType = $('#user_type').val();

        if(!userId || !userType) {
            alert('Please search and select a valid user.');
            return;
        }

        let data = {
            user_id: userId,
            user_type: userType
        };

        $.ajax({
            url: '/api/v1/privileged-access',
            type: 'POST',
            data: data,
            success: function(res) {
                if(res.status === 'success') {
                    alert(res.message);
                    $('#user_id').val(null).trigger('change'); // Clear Select2
                    $('#user_type').val(''); // Clear Hidden Field
                    loadPrivilegedUsers();
                } else {
                    alert(res.message);
                }
            },
            error: function(xhr) {
                alert('Request Failed. Check console for details.');
                console.log(xhr.responseJSON);
            }
        });
    });

    // Revoke Access
    $(document).on('click', '.revoke-btn', function() {
        if(confirm('Are you sure you want to revoke this user\'s privileged access?')) {
            let id = $(this).data('id');
            $.ajax({
                url: '/api/v1/privileged-access/' + id,
                type: 'DELETE',
                success: function(res) {
                    alert(res.message);
                    loadPrivilegedUsers();
                }
            });
        }
    });
});
</script>
@endpush