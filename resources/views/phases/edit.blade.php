@extends('layout.app') 

@section('content')
    <div class="container-fluid">
        <div class="row justify-content-center">
            <div class="col-lg-8 col-md-10 col-12">
                <div class="card shadow-sm border-0 rounded-3">
                    <div class="card-header bg-white border-0 pt-4 pb-0 d-flex justify-content-between align-items-center">
                        <div>
                            <h4 class="mb-0 fw-bold text-warning"><i class="fas fa-edit me-2"></i>Edit Phase</h4>
                            <p class="text-muted small">Phase ki details update karein.</p>
                        </div>
                        <a href="#" id="backBtn" class="btn btn-sm btn-outline-secondary"><i class="fas fa-arrow-left me-1"></i> Back</a>
                    </div>

                    <div class="card-body p-4">
                        <form id="phaseEditForm" enctype="multipart/form-data">
                            @csrf
                            <input type="hidden" name="_method" value="PUT"> 
                            <input type="hidden" id="phase_id" value="{{ $id }}">

                            <div class="text-center mb-3" id="loadingSpinner">
                                <div class="spinner-border text-warning" role="status"></div>
                                <p class="text-muted small mt-2">Loading data...</p>
                            </div>

                           <div class="row g-3 d-none" id="formContent">
                                <div class="col-md-6 col-12">
                                    <label class="form-label fw-semibold">Company</label>
                                    <select name="company_id" id="company_id" class="form-select shadow-none" disabled>
                                        <option value="">Loading...</option>
                                    </select>
                                </div>

                                <div class="col-md-6 col-12">
                                    <label class="form-label fw-semibold">Branch</label>
                                    <select name="branch_id" id="branch_id" class="form-select shadow-none" disabled>
                                        <option value="">Select Branch</option>
                                    </select>
                                </div>

                                <div class="col-md-6 col-12">
                                    <label class="form-label fw-semibold">Project</label>
                                    <select name="project_id" id="project_id" class="form-select shadow-none" required>
                                        <option value="">Loading...</option>
                                    </select>
                                </div>

                                <div class="col-md-6 col-12">
                                    <label class="form-label fw-semibold">Phase Name</label>
                                    <input type="text" id="phase_name" name="phase_name" class="form-control shadow-none" required>
                                </div>

                                <div class="col-md-6 col-12">
                                    <label class="form-label fw-semibold">Phase Location</label>
                                    <input type="text" id="phase_location" name="phase_location" class="form-control shadow-none" required>
                                </div>

                                <div class="col-12">
                                    <label class="form-label fw-semibold">Phase Details</label>
                                    <textarea id="phase_details" name="phase_details" class="form-control shadow-none" rows="3" required></textarea>
                                </div>

                                <!-- 🔥 UPDATED: Multiple Images input with Existing & New Previews 🔥 -->
                                <div class="col-md-12 col-12">
                                    <label class="form-label fw-semibold">Phase Images</label>
                                    <input type="file" id="phase_images" name="phase_images[]" class="form-control shadow-none" accept="image/*" multiple>
                                    
                                    <div class="mt-3">
                                        <!-- Existing Images Container -->
                                        <h6 class="small text-muted mb-2">Existing Images:</h6>
                                        <div id="existingImagePreviewContainer" class="row g-2 mb-3"></div>
                                        
                                        <!-- New Images Container -->
                                        <h6 class="small text-muted mb-2">New Selected Images:</h6>
                                        <div id="newImagePreviewContainer" class="row g-2"></div>
                                    </div>
                                </div>

                                <div class="col-md-6 col-12 mt-3">
                                    <label class="form-label fw-semibold">Base Map / Khatiyan (Optional)</label>
                                    <input type="file" id="khatiyan_map" name="khatiyan_map" class="form-control shadow-none" accept="image/*">
                                    <input type="hidden" name="remove_khatiyan_map" id="remove_khatiyan_map" value="0">
                                    <small class="text-muted">Upload a new map to override the existing one.</small>
                                    
                                    <div id="mapPreviewContainer" class="mt-3 position-relative d-none" style="width: 150px;">
                                        <img id="mapPreview" src="" alt="Map Preview" class="img-thumbnail w-100 shadow-sm rounded">
                                        <button type="button" id="clearMapBtn" class="btn btn-danger btn-sm position-absolute top-0 start-100 translate-middle rounded-circle shadow" style="width: 25px; height: 25px; padding: 0;">
                                            <i class="fas fa-times" style="font-size: 12px;"></i>
                                        </button>
                                    </div>
                                </div>

                                <div class="col-md-6 col-12 mt-3">
                                    <label class="form-label fw-semibold">Google Map URL (Optional)</label>
                                    <input type="url" id="phase_google_map_url" name="phase_google_map_url" class="form-control shadow-none">
                                </div>
                                
                                <div class="col-12 mt-4 text-end">
                                    <button type="submit" class="btn btn-warning px-4 text-white" id="submitBtn">Update Phase</button>
                                </div>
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
        $('#backBtn').attr('href', '/' + currentPortal + '/phases');
        
        let phaseId = $('#phase_id').val();
        let phaseData = null;

        // 1. Dropdown Options load karna
        $.ajax({
            url: '/api/v1/phases/form-data',
            type: 'GET',
            success: function(res) {
                if(res.success) {
                    let d = res.data;
                    let compSelect = $('#company_id');
                    
                    compSelect.empty();

                    if(d.is_god) {
                        compSelect.prop('disabled', false);
                        compSelect.append('<option value="">Select Company</option>');
                        d.companies.forEach(c => {
                            compSelect.append(`<option value="${c.id}">${c.company_name}</option>`);
                        });
                    } else { 
                        compSelect.append(`<option value="${d.locked_company_id}" selected>Apni Company</option>`);
                        compSelect.prop('disabled', true);
                    }

                    loadPhaseData();
                }
            }
        });

        // ==========================================
        // 🔹 MULTIPLE IMAGES LOGIC
        // ==========================================
        let newFileList = new DataTransfer();

        // Specific Phase data load karna
        function loadPhaseData() {
            $.ajax({
                url: '/api/v1/phases/' + phaseId,
                type: 'GET',
                success: function(res) {
                    if(res.success) {
                        phaseData = res.data;
                        
                        // Populate Text Fields
                        $('#phase_name').val(phaseData.phase_name);
                        $('#phase_location').val(phaseData.phase_location);
                        $('#phase_details').val(phaseData.phase_details);
                        $('#phase_google_map_url').val(phaseData.phase_google_map_url);

                        if(phaseData.company_id && !$('#company_id').is(':disabled')) {
                            $('#company_id').val(phaseData.company_id);
                        }
                       loadProjects(phaseData.company_id, phaseData.branch_id, phaseData.project_id);
                        loadBranches(phaseData.company_id, phaseData.branch_id);

                        // 🔥 Existing Images Render Logic 🔥
                        $('#existingImagePreviewContainer').empty();
                        if(phaseData.phase_image) {
                            let images = [];
                            try {
                                let parsed = JSON.parse(phaseData.phase_image);
                                images = Array.isArray(parsed) ? parsed : [phaseData.phase_image];
                            } catch(e) {
                                images = [phaseData.phase_image]; // Backward fallback
                            }

                            images.forEach(img => {
                                if(img.trim() !== '') {
                                    let html = `
                                    <div class="col-auto position-relative existing-preview-item" style="width: 100px;">
                                        <img src="/${img}" style="width:100px; height:100px; object-fit:cover;" class="img-thumbnail rounded shadow-sm">
                                        <button type="button" data-path="${img}" class="btn btn-danger btn-sm position-absolute top-0 start-100 translate-middle rounded-circle shadow remove-existing-btn" style="width: 20px; height: 20px; padding: 0; line-height: 1;">
                                            <i class="fas fa-times" style="font-size: 10px;"></i>
                                        </button>
                                    </div>`;
                                    $('#existingImagePreviewContainer').append(html);
                                }
                            });
                        }

                        // Map Preview Render Logic
                        if(phaseData.khatiyan_map) {
                            $('#mapPreview').attr('src', '/' + phaseData.khatiyan_map);
                            $('#mapPreviewContainer').removeClass('d-none');
                        }

                        $('#loadingSpinner').addClass('d-none');
                        $('#formContent').removeClass('d-none');
                    }
                },
                error: function() {
                    Swal.fire('Error', 'Failed to load phase data', 'error');
                }
            });
        }

        // Remove Existing Image
        $(document).on('click', '.remove-existing-btn', function() {
            let path = $(this).data('path');
            // Form submit hone par backend ko delete command jayega
            $('#phaseEditForm').append(`<input type="hidden" name="removed_existing_images[]" value="${path}">`);
            $(this).closest('.existing-preview-item').remove();
        });

        // New Images Preview & Remove
        $('#phase_images').on('change', function(e) {
            let files = e.target.files;
            for (let i = 0; i < files.length; i++) {
                newFileList.items.add(files[i]);
            }
            this.files = newFileList.files;
            renderNewPreviews();
        });

        function renderNewPreviews() {
            $('#newImagePreviewContainer').empty();
            Array.from(newFileList.files).forEach((file, index) => {
                let reader = new FileReader();
                reader.onload = function(event) {
                    let html = `
                    <div class="col-auto position-relative new-preview-item" style="width: 100px;">
                        <img src="${event.target.result}" style="width:100px; height:100px; object-fit:cover;" class="img-thumbnail shadow-sm rounded">
                        <button type="button" class="btn btn-danger btn-sm position-absolute top-0 start-100 translate-middle rounded-circle shadow remove-new-preview-btn" data-index="${index}" style="width: 20px; height: 20px; padding: 0; line-height: 1;">
                            <i class="fas fa-times" style="font-size: 10px;"></i>
                        </button>
                    </div>`;
                    $('#newImagePreviewContainer').append(html);
                }
                reader.readAsDataURL(file);
            });
        }

        $(document).on('click', '.remove-new-preview-btn', function() {
            let index = $(this).data('index');
            let dt = new DataTransfer();
            let files = newFileList.files;
            for (let i = 0; i < files.length; i++) {
                if (i !== parseInt(index)) {
                    dt.items.add(files[i]);
                }
            }
            newFileList = dt;
            $('#phase_images')[0].files = newFileList.files;
            renderNewPreviews();
        });


        // ==========================================
        // 🔹 BASE MAP LOGIC
        // ==========================================
        $('#khatiyan_map').on('change', function(event) {
            const file = event.target.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    $('#mapPreview').attr('src', e.target.result);
                    $('#mapPreviewContainer').removeClass('d-none');
                };
                reader.readAsDataURL(file);
            }
        });

        $('#clearMapBtn').on('click', function() {
            $('#khatiyan_map').val('');
            $('#mapPreviewContainer').addClass('d-none'); 
            $('#remove_khatiyan_map').val('1'); 
        });

        // ==========================================
// 🔹 DEPENDENT BRANCH DROPDOWN LOGIC
// ==========================================
function loadBranches(companyId, selectedBranchId = null) {
    let branchSelect = $('#branch_id');
    branchSelect.empty();

    if (companyId) {
        // Agar selectedBranchId null ya empty hai, to Head Office ko selected mark karein
        let headOfficeSelected = (selectedBranchId == null || selectedBranchId == '') ? 'selected' : '';
        branchSelect.append(`<option value="" ${headOfficeSelected}>Head Office</option>`);
        
        branchSelect.prop('disabled', true);

        $.ajax({
            url: '/api/v1/phases/get-branches/' + companyId,
            type: 'GET',
            success: function(res) {
                if (res.success && res.data.length > 0) {
                    res.data.forEach(b => {
                        let selected = (selectedBranchId == b.id) ? 'selected' : '';
                        branchSelect.append(`<option value="${b.id}" ${selected}>${b.branch_name}</option>`);
                    });
                }
                branchSelect.prop('disabled', false);
            }
        });
    } else {
        branchSelect.append('<option value="">Select Branch</option>');
    }
}

        $('#company_id').on('change', function() {
            loadBranches($(this).val());
        });

        // ==========================================
        // 🔹 AJAX FORM SUBMIT
        // ==========================================
        $('#phaseEditForm').on('submit', function(e) {
            e.preventDefault();
            let formData = new FormData(this);
            
            if($('#company_id').is(':disabled')) formData.append('company_id', $('#company_id').val() || phaseData.company_id);
            if($('#branch_id').is(':disabled')) formData.append('branch_id', $('#branch_id').val() || phaseData.branch_id);

            $('#submitBtn').prop('disabled', true).text('Updating...');

            $.ajax({
                url: '/api/v1/phases/' + phaseId, // PUT route
                type: 'POST', // Laravel uses POST with _method=PUT inside formData
                data: formData,
                processData: false,
                contentType: false,
                success: function(response) {
                    Swal.fire('Success', 'Phase updated successfully!', 'success').then(() => {
                        window.location.href = '/' + currentPortal + '/phases';
                    });
                },
                error: function(xhr) {
                    $('#submitBtn').prop('disabled', false).text('Update Phase');
                    Swal.fire('Error', xhr.responseJSON.message || 'An error occurred', 'error');
                }
            });
        });

      // Function ko update karein taaki wo companyId bhi le
function loadProjects(companyId, branchId, selectedProjectId = null) {
    let projectSelect = $('#project_id');
    projectSelect.empty().append('<option value="">Loading Projects...</option>');

    let apiParam = branchId ? branchId : 'null';

    $.ajax({
        url: '/api/v1/projects/get-by-branch/' + apiParam,
        type: 'GET',
        // Data me company_id pass karein
        data: { company_id: companyId }, 
        success: function(res) {
            projectSelect.empty().append('<option value="">Select Project</option>');
            if (res.success && res.data.length > 0) {
                res.data.forEach(p => {
                    let selected = (selectedProjectId == p.id) ? 'selected' : '';
                    projectSelect.append(`<option value="${p.id}" ${selected}>${p.project_name}</option>`);
                });
            }
        }
    });
}

// Branch manual change hone par project load ho
$('#branch_id').on('change', function() {
    let companyId = $('#company_id').val(); // Company ID fetch karein
    loadProjects(companyId, $(this).val());
});

// Branch manual change hone par project load ho
$('#branch_id').on('change', function() {
    loadProjects($(this).val());
});



    });
</script>
@endpush