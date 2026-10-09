@extends('layout.app')

@section('content')
    <div class="container-fluid mt-4">
        <div class="row justify-content-center">
            <div class="col-lg-8 col-md-10 col-12">
                <div class="card shadow-sm border-0 rounded-3">
                    <div class="card-header bg-white border-0 pt-4 pb-0">
                        <h4 class="mb-0 fw-bold text-primary">Add New Phase</h4>
                        <p class="text-muted small">Telecalling ke liye nayi phase details darj karein.</p>
                    </div>

                    <div class="card-body p-4">
                        <form id="phaseForm" action="/api/v1/phases" method="POST" enctype="multipart/form-data">
                            @csrf

                            <div class="row g-3">
                                <div class="col-md-6 col-12">
                                    <label class="form-label fw-semibold">Company</label>
                                    <select name="company_id" id="company_id" class="form-select shadow-none" disabled>
                                        <option value="">Loading...</option>
                                    </select>
                                </div>

                                <div class="col-md-6 col-12">
                                    <label class="form-label fw-semibold">Branch</label>
                                    <select name="branch_id" id="branch_id" class="form-select shadow-none" disabled>
                                        <option value="">Loading...</option>
                                    </select>
                                </div>

                                <div class="col-md-6 col-12">
                                    <label class="form-label fw-semibold">Project</label>
                                    <select name="project_id" id="project_id" class="form-select shadow-none" required>
                                        <option value="">Select Project</option>
                                    </select>
                                </div>

                                <div class="col-md-6 col-12">
                                    <label class="form-label fw-semibold">Phase Name</label>
                                    <input type="text" name="phase_name" class="form-control shadow-none"
                                        placeholder="e.g. Phase 1 - Royal Villas" required>
                                </div>

                                <div class="col-md-6 col-12">
                                    <label class="form-label fw-semibold">Phase Location</label>
                                    <input type="text" name="phase_location" class="form-control shadow-none"
                                        placeholder="Enter full location" required>
                                </div>

                                <div class="col-12">
                                    <label class="form-label fw-semibold">Phase Details</label>
                                    <textarea name="phase_details" class="form-control shadow-none" rows="3"
                                        placeholder="Highlight key features of this phase..." required></textarea>
                                </div>

                                <!-- 🔥 UPDATED: Multiple Images input with Preview Grid 🔥 -->
                                <div class="col-md-12 col-12">
                                    <label class="form-label fw-semibold">Phase Images</label>
                                    <input type="file" id="phase_images" name="phase_images[]"
                                        class="form-control shadow-none" accept="image/*" multiple>
                                    <small class="text-muted">Aap ek sath multiple images select kar sakte hain.</small>

                                    <!-- Previews yahan render honge -->
                                    <div id="imagePreviewContainer" class="mt-3 row g-2"></div>
                                </div>

                                <div class="col-md-6 col-12">
                                    <label class="form-label fw-semibold">Base Map / Khatiyan</label>
                                    <input type="file" class="form-control shadow-none" id="khatiyan_map"
                                        name="khatiyan_map" accept="image/*">
                                    <small class="text-muted">Ye map Unit/Plot distribution ke liye use hoga.</small>
                                </div>

                                <div class="col-md-6 col-12">
                                    <label class="form-label fw-semibold">Google Map URL (Optional)</label>
                                    <input type="url" name="phase_google_map_url" class="form-control shadow-none"
                                        placeholder="https://maps.google.com/...">
                                </div>
                            </div>

                            <div class="mt-4 text-end">
                                <button type="reset" class="btn btn-light me-2" id="resetBtn">Clear Form</button>
                                <button type="submit" class="btn btn-primary px-4" id="submitBtn">Save Phase</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        $(document).ready(function() {
            let currentPortal = "{{ request()->segment(1) }}";

            $.ajax({
                url: '/api/v1/phases/form-data',
                type: 'GET',
                success: function(res) {
                    if (res.success) {
                        let d = res.data;
                        let compSelect = $('#company_id');
                        let branchSelect = $('#branch_id');

                        compSelect.empty();
                        branchSelect.empty();

                        if (d.is_god) {
                            compSelect.prop('disabled', false);
                            compSelect.append('<option value="">Select Company</option>');
                            d.companies.forEach(c => {
                                compSelect.append(
                                    `<option value="${c.id}">${c.company_name}</option>`);
                            });

                            branchSelect.prop('disabled', false);
                            branchSelect.append(
                                '<option value="">Select Branch (Will load on company change)</option>'
                                );

                        } else if (d.is_director) {
                            compSelect.append(
                                `<option value="${d.locked_company_id}" selected>Apni Company (Auto Locked)</option>`
                                );
                            compSelect.prop('disabled', true);

                            branchSelect.prop('disabled', false);
                            branchSelect.append('<option value="">Select Branch</option>');
                            branchSelect.append('<option value="">Head Office</option>');
                            d.branches.forEach(b => {
                                branchSelect.append(
                                    `<option value="${b.id}">${b.branch_name}</option>`);
                            });
                        } else {
                            compSelect.append(
                                `<option value="${d.locked_company_id}" selected>My Company</option>`
                                );
                            compSelect.prop('disabled', true);
                            branchSelect.append(
                                `<option value="${d.locked_branch_id}" selected>My Branch</option>`);
                            branchSelect.prop('disabled', true);
                        }
                    }
                },
                error: function() {
                    Swal.fire('Error', 'Could not load form data. Check your connection.', 'error');
                }
            });

            // ==========================================
            // 🔥 MULTIPLE IMAGE PREVIEW LOGIC 🔥
            // ==========================================
            let fileList = new DataTransfer();

            $('#phase_images').on('change', function(e) {
                let files = e.target.files;
                for (let i = 0; i < files.length; i++) {
                    fileList.items.add(files[i]);
                }
                this.files = fileList.files; // Input ki file list update karein
                renderPreviews();
            });

            function renderPreviews() {
                $('#imagePreviewContainer').empty();
                Array.from(fileList.files).forEach((file, index) => {
                    let reader = new FileReader();
                    reader.onload = function(event) {
                        let html = `
                    <div class="col-auto position-relative preview-item" style="width: 100px;">
                        <img src="${event.target.result}" style="width:100px; height:100px; object-fit:cover;" class="img-thumbnail shadow-sm rounded">
                        <button type="button" class="btn btn-danger btn-sm position-absolute top-0 start-100 translate-middle rounded-circle shadow remove-preview-btn" data-index="${index}" style="width: 20px; height: 20px; padding: 0; line-height: 1;">
                            <i class="fas fa-times" style="font-size: 10px;"></i>
                        </button>
                    </div>`;
                        $('#imagePreviewContainer').append(html);
                    }
                    reader.readAsDataURL(file);
                });
            }

            $(document).on('click', '.remove-preview-btn', function() {
                let index = $(this).data('index');
                let dt = new DataTransfer();
                let files = fileList.files;

                // Jis index par click hua use chhod kar baaki wapas daal dein
                for (let i = 0; i < files.length; i++) {
                    if (i !== parseInt(index)) {
                        dt.items.add(files[i]);
                    }
                }

                fileList = dt;
                $('#phase_images')[0].files = fileList.files; // File input update
                renderPreviews(); // UI refresh
            });

            // Form Clear hone par previews bhi clear karein
            $('#resetBtn').on('click', function() {
                fileList = new DataTransfer();
                $('#imagePreviewContainer').empty();
            });

            // ==========================================
            // 🔹 DEPENDENT DROPDOWN LOGIC
            // ==========================================
            $('#company_id').on('change', function() {
                let companyId = $(this).val();
                let branchSelect = $('#branch_id');

                branchSelect.empty();
                branchSelect.append('<option value="">Select Branch</option>');

                if (companyId) {
                    branchSelect.append('<option value="">Head Office (Auto)</option>');
                    branchSelect.prop('disabled', true);

                    $.ajax({
                        url: '/api/v1/phases/get-branches/' + companyId,
                        type: 'GET',
                        success: function(res) {
                            if (res.success && res.data.length > 0) {
                                res.data.forEach(b => {
                                    branchSelect.append(
                                        `<option value="${b.id}">${b.branch_name}</option>`
                                        );
                                });
                            }
                            branchSelect.prop('disabled', false);
                        },
                        error: function() {
                            branchSelect.prop('disabled', false);
                        }
                    });
                }
            });

            // ==========================================
            // 🔹 AJAX FORM SUBMIT
            // ==========================================
            $('#phaseForm').on('submit', function(e) {
                e.preventDefault();
                let formData = new FormData(this);
                if ($('#company_id').is(':disabled')) formData.append('company_id', $('#company_id').val());
                if ($('#branch_id').is(':disabled')) formData.append('branch_id', $('#branch_id').val());

                $('#submitBtn').prop('disabled', true).text('Saving...');

                $.ajax({
                    url: '/api/v1/phases',
                    type: 'POST',
                    data: formData,
                    processData: false,
                    contentType: false,
                    success: function(response) {
                        Swal.fire('Success', 'Phase created successfully!', 'success').then(
                        () => {
                                window.location.href = '/' + currentPortal + '/phases';
                            });
                    },
                    error: function(xhr) {
                        $('#submitBtn').prop('disabled', false).text('Save Phase');
                        let errorMsg = 'An error occurred';
                        if (xhr.responseJSON && xhr.responseJSON.message) errorMsg = xhr
                            .responseJSON.message;
                        Swal.fire('Error', errorMsg, 'error');
                    }
                });
            });


            // Dependent Dropdown for Projects
// Dependent Dropdown for Projects
$('#branch_id').on('change', function() {
    let branchId = $(this).val();
    // 1. Company ID fetch karein
    let companyId = $('#company_id').val(); 
    let projectSelect = $('#project_id');

    projectSelect.empty().append('<option value="">Loading Projects...</option>');

    let apiParam = branchId ? branchId : 'null'; // Handle Head Office

    $.ajax({
        url: '/api/v1/projects/get-by-branch/' + apiParam,
        type: 'GET',
        // 2. Data parameter mein company_id bhejein
        data: { company_id: companyId }, 
        success: function(res) {
            projectSelect.empty().append('<option value="">Select Project</option>');
            if (res.success && res.data.length > 0) {
                res.data.forEach(p => {
                    projectSelect.append(`<option value="${p.id}">${p.project_name}</option>`);
                });
            } else {
                projectSelect.append('<option value="">No Projects Found</option>');
            }
        },
        error: function() {
            projectSelect.empty().append('<option value="">Select Project</option>');
        }
    });
});


        });
    </script>
@endpush
