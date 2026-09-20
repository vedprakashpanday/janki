@extends('layout.app')

@section('content')
    <style>
        #stockTableContainer {
            display: block;
        }

        #mobileCardsContainer {
            display: none;
        }

        @media (max-width: 768px) {
            #stockTableContainer {
                display: none !important;
            }

            #mobileCardsContainer {
                display: block;
            }

            .stock-card {
                background: #fff;
                border-radius: 8px;
                padding: 15px;
                margin-bottom: 15px;
                box-shadow: 0 2px 5px rgba(0, 0, 0, 0.05);
                border: 1px solid #e2e8f0;
                position: relative;
            }

            .stock-card .card-checkbox {
                position: absolute;
                top: 15px;
                right: 15px;
                transform: scale(1.3);
            }

            .stock-card-title {
                font-weight: 600;
                font-size: 16px;
                color: #2d3748;
                margin-bottom: 5px;
                padding-right: 30px;
            }

            .stock-card-detail {
                font-size: 13px;
                color: #718096;
                margin-bottom: 3px;
            }

            .stock-card-actions {
                margin-top: 10px;
                border-top: 1px solid #edf2f7;
                padding-top: 10px;
                display: flex;
                justify-content: flex-end;
                gap: 10px;
            }
        }

        .select2-container {
            width: 100% !important;
        }

        .select2-container .select2-selection--single {
            height: 38px !important;
            border: 1px solid #ced4da !important;
            border-radius: 0.375rem !important;
        }

        .select2-container--default .select2-selection--single .select2-selection__rendered {
            line-height: 36px !important;
            padding-left: 12px !important;
            color: #212529 !important;
        }

        .select2-container--default .select2-selection--single .select2-selection__arrow {
            top: 6px !important;
            right: 8px !important;
        }

        #floatingActionBar {
            position: fixed;
            bottom: 80px;
            left: 50%;
            transform: translateX(-50%);
            background: #1A365D;
            color: white;
            padding: 10px 25px;
            border-radius: 30px;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.2);
            display: none;
            z-index: 1050;
            align-items: center;
            gap: 15px;
            transition: all 0.3s ease;
        }

        @media (min-width: 768px) {
            #floatingActionBar {
                bottom: 30px;
            }
        }
    </style>

    <div class="container-fluid">
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3">
            <h4 class="mb-0 fw-bold text-dark"><i class="fas fa-boxes text-warning me-2"></i> Stock Directory</h4>
            <div class="d-flex gap-2">
                <button class="btn btn-success d-none" id="btnExportExcel"><i class="fas fa-file-excel me-1"></i>
                    Export</button>
                <button class="btn btn-secondary d-none" id="btnPrint"><i class="fas fa-print me-1"></i> Print</button>
                <a href="/admin/stock-entry" class="btn btn-primary d-none" id="btnAddStock"><i
                        class="fas fa-plus me-1"></i> Add
                    Stock</a>
            </div>
        </div>

        <div class="card border-0 shadow-sm mb-4">
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-3">
                        <label class="form-label small text-muted">Company</label>
                        <select id="filterCompany" class="form-select select2-dynamic">
                            <option value="">Search Company...</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small text-muted">Branch</label>
                        <select id="filterBranch" class="form-select select2-branch">
                            <option value="">Select Company First</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small text-muted">Category</label>
                        <select id="filterCategory" class="form-select">
                            <option value="">All Categories</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small text-muted">Purchase Store</label>
                        <select id="filterStore" class="form-select">
                            <option value="">All Stores</option>
                        </select>
                    </div>
                    <div class="col-md-2 d-flex align-items-end gap-2">
                        <button class="btn btn-dark w-100" id="btnFilter" title="Apply Filter"><i
                                class="fas fa-filter me-1"></i> Filter</button>
                    </div>
                </div>
            </div>
        </div>

        <div class="card border-0 shadow-sm">
            <div class="card-body p-0 p-md-3">
                <div id="stockTableContainer" class="table-responsive">
                    <table class="table table-hover align-middle w-100" id="stockTable">
                        <thead class="table-light">
                            <tr>
                                <th style="width: 40px;"><input type="checkbox" class="form-check-input"
                                        id="selectAllDesktop"></th>
                                <th>Item Details</th>
                                <th>Hierarchy / Store</th>
                                <th>Incharge</th>
                                <th>Pricing & Qty</th>
                                <th>Status</th>
                                <th class="text-end">Action</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>
                <div id="mobileCardsContainer" class="p-3">
                    <div class="d-flex justify-content-between align-items-center mb-3 border-bottom pb-2">
                        <div class="form-check"><input class="form-check-input" type="checkbox" id="selectAllMobile"><label
                                class="form-check-label fw-bold" for="selectAllMobile">Select All</label></div>
                    </div>
                    <div id="cardsWrapper"></div>
                </div>
            </div>
        </div>
    </div>

    <div id="floatingActionBar">
        <span class="fw-bold"><span id="selectedCount">0</span> Selected</span>
        <button class="btn btn-sm btn-danger rounded-pill px-3" id="btnBulkDelete"><i class="fas fa-trash me-1"></i>
            Delete</button>
        <button class="btn btn-sm btn-light rounded-circle" id="btnClearSelection"
            style="width: 30px; height: 30px; padding: 0;"><i class="fas fa-times text-dark"></i></button>
    </div>

    <!-- 🔥 EXACT SAME 4-COLUMN EDIT MODAL AS INSERTION 🔥 -->
    <div class="modal fade" id="editModal" tabindex="-1">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header border-0 pb-0">
                    <h5 class="modal-title fw-bold text-primary">Edit Stock Entry</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4">
                    <form id="editEntryForm">
                        <input type="hidden" id="edit_id" name="id">

                        <div class="row g-3">
                            <div class="col-md-3">
                                <label class="form-label small fw-bold">Company <span class="text-danger">*</span></label>
                                <select class="form-select select2-setup" id="edit_company_id" name="company_id"
                                    required></select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-bold">Branch</label>
                                <select class="form-select select2-setup" id="edit_branch_id" name="branch_id"></select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-bold">Stock Incharge <span
                                        class="text-danger">*</span></label>
                                <select class="form-select select2-setup" id="edit_incharge_id" name="incharge_id"
                                    required></select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-bold">Purchase Date <span
                                        class="text-danger">*</span></label>
                                <input type="date" class="form-control" name="purchase_date" id="edit_purchase_date"
                                    required>
                            </div>

                            <div class="col-md-3">
                                <label class="form-label small fw-bold">Purchase Store</label>
                                <select class="form-select select2-setup" id="edit_purchase_store_id"
                                    name="purchase_store_id"></select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-bold">Category <span
                                        class="text-danger">*</span></label>
                                <select class="form-select select2-setup" id="edit_category_id" name="category_id"
                                    required></select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-bold">Item Type</label>
                                <select class="form-select select2-setup" id="edit_type_id" name="type_id"></select>
                            </div>
                            <!-- 🔴 EDIT DYNAMIC SPECIFICATIONS CONTAINER 🔴 -->
                            <div class="col-12" id="editDynamicAttributesWrapper" style="display: none;">
                                <div class="dynamic-attr-box" style="background: #f8f9fa; border-left: 4px solid #0d6efd; padding: 15px; border-radius: 5px; margin-bottom: 10px;">
                                    <h6 class="fw-bold text-primary mb-3"><i class="fas fa-sliders-h me-1"></i> Item Specifications</h6>
                                    <div class="row g-3" id="editDynamicAttributesRow"></div>
                                </div>
                            </div>

                            <div class="col-md-3">
                                <label class="form-label small fw-bold">Brand / Make</label>
                                <select class="form-select select2-setup" id="edit_brand_id" name="brand_id"></select>
                            </div>

                            <div class="col-md-3">
                                <label class="form-label small fw-bold">Item Name <span
                                        class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="edit_item_name" name="item_name"
                                    required>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-bold">Model Number</label>
                                <input type="text" class="form-control" id="edit_model_number" name="model_number">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-bold">Serial Number (SN)</label>
                                <input type="text" class="form-control" id="edit_serial_number" name="serial_number">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-bold">Total Qty <span
                                        class="text-danger">*</span></label>
                                <input type="number" class="form-control" id="edit_total_quantity"
                                    name="total_quantity" required>
                            </div>

                            <div class="col-md-3">
                                <label class="form-label small fw-bold">IMEI 1</label>
                                <input type="text" class="form-control" id="edit_imei1" name="imei1">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-bold">IMEI 2</label>
                                <input type="text" class="form-control" id="edit_imei2" name="imei2">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-bold">Unit Price (₹)</label>
                                <input type="number" step="0.01" class="form-control" id="edit_price"
                                    name="price">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-bold">Paid Price (₹)</label>
                                <input type="number" step="0.01" class="form-control" id="edit_paid_price"
                                    name="paid_price">
                                <div class="form-check mt-1">
                                    <input class="form-check-input" type="checkbox" id="edit_checkSamePrice">
                                    <label class="form-check-label small text-muted" for="edit_checkSamePrice"
                                        style="font-size: 11px;">Same as Unit Price</label>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label small fw-bold">Upload Images (Multiple)</label>
                                <input type="file" class="form-control" name="images[]" id="edit_imageUploader"
                                    accept="image/*" multiple>
                                <input type="hidden" name="retained_images" id="retained_images">
                                <div id="editImagePreviewContainer" class="d-flex flex-wrap gap-2 mt-2"></div>
                            </div>

                            <div class="col-md-2">
                                <label class="form-label small fw-bold">Condition</label>
                                <select class="form-select" id="edit_condition" name="condition">
                                    <option value="New">New</option>
                                    <option value="Refurbished">Refurbished</option>
                                    <option value="Used">Used</option>
                                </select>
                            </div>
                            <div class="col-md-2">
                                <label class="form-label small fw-bold">Warranty (Months)</label>
                                <input type="number" class="form-control" id="edit_warranty_months"
                                    name="warranty_months">
                            </div>
                            <div class="col-md-2">
                                <label class="form-label small fw-bold">Remarks</label>
                                <input type="text" class="form-control" id="edit_remarks" name="remarks">
                            </div>
                        </div>

                        <button type="submit" class="btn btn-primary w-100 mt-4"><i class="fas fa-save me-1"></i> Update
                            Entry</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="viewStockModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header border-0 pb-0">
                    <h5 class="modal-title fw-bold">Stock Details</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="viewStockDetails"></div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <link href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css"
        rel="stylesheet" />
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <script>
        let stockTable;
        let selectedStockIds = new Set();
        let currentPermissions = {};

        $(document).ready(function() {
            // Select2 Initialization
            $('.select2-setup').select2({
                theme: 'bootstrap-5',
                width: '100%',
                dropdownParent: $('#editModal')
            });

            // 🟢 IMAGE ZOOM-IN LIGHTBOX 🟢
            $('body').append(`
                <div id="imgZoomOverlay" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.85); z-index:10000; justify-content:center; align-items:center; flex-direction:column;">
                    <span id="closeImgZoom" style="position:absolute; top:20px; right:30px; font-size:40px; color:white; cursor:pointer;">&times;</span>
                    <div style="overflow:auto; max-width:100%; max-height:90vh; text-align:center; display:flex; justify-content:center; align-items:center;">
                        <img id="zoomedImgTarget" style="max-width:90vw; max-height:90vh; transition:transform 0.2s ease; cursor:grab;">
                    </div>
                    <div class="text-white mt-3 small fw-bold"><i class="fas fa-search-plus"></i> Scroll mouse wheel to zoom in/out</div>
                </div>
            `);

            let currentScale = 1;
            $(document).on('click', '.zoomable-img', function() {
                $('#zoomedImgTarget').attr('src', $(this).attr('src'));
                currentScale = 1;
                $('#zoomedImgTarget').css('transform', `scale(${currentScale})`);
                $('#imgZoomOverlay').css('display', 'flex');
            });
            $('#closeImgZoom').click(function() {
                $('#imgZoomOverlay').hide();
            });
            $('#imgZoomOverlay').click(function(e) {
                if (e.target.id !== 'zoomedImgTarget') $('#imgZoomOverlay').hide();
            });
            $('#zoomedImgTarget').on('wheel', function(e) {
                e.preventDefault();
                if (e.originalEvent.deltaY < 0) currentScale += 0.15;
                else currentScale -= 0.15;
                currentScale = Math.max(0.5, Math.min(currentScale, 5));
                $(this).css('transform', `scale(${currentScale})`);
            });

            // 🟢 INITIAL FILTER LOADERS 🟢
            function loadFilters() {
                $.get('/api/v1/stocks/masters/dropdown-categories', res => {
                    let html = '<option value="">All Categories</option>';
                    (res.data || res || []).forEach(c => html +=
                        `<option value="${c.id}">${c.name}</option>`);
                    $('#filterCategory').html(html);
                });
                $.get('/api/v1/entry/stores', res => {
                    let html = '<option value="">All Stores</option>';
                    (res.data || []).forEach(s => html += `<option value="${s.id}">${s.name}</option>`);
                    $('#filterStore').html(html);
                });
            }
            loadFilters();

            // 🟢 HELPER: RENDER EDIT ATTRIBUTES WITH SAVED DATA 🟢
            function renderEditAttributes(attributesFromApi, savedValues = []) {
                let attrWrapper = $('#editDynamicAttributesWrapper');
                let attrRow = $('#editDynamicAttributesRow');

                if ((attributesFromApi || []).length > 0) {
                    let aHtml = '';
                    attributesFromApi.forEach(attr => {
                        // Check if we have a saved value for this attribute from DB
                        let savedOptId = '';
                        if(savedValues && savedValues.length > 0) {
                            let savedAttr = savedValues.find(x => x.attribute_id == attr.id);
                            if(savedAttr) savedOptId = savedAttr.attribute_option_id;
                        }

                        aHtml += `<div class="col-md-3"><label class="form-label small fw-bold">${attr.name}</label><select class="form-select select2-edit-dynamic-attr" name="attributes[${attr.id}]"><option value="">Select or Type...</option>`;
                        
                        let optionExists = false;
                        (attr.options || []).forEach(opt => { 
                            let isSelected = (opt.id == savedOptId) ? 'selected' : '';
                            if(isSelected) optionExists = true;
                            aHtml += `<option value="${opt.id}" ${isSelected}>${opt.value}</option>`; 
                        });
                        
                        // If user typed custom text previously, add it manually to dropdown so it selects properly
                        if (savedOptId && !optionExists) {
                            let savedAttrData = savedValues.find(x => x.attribute_id == attr.id);
                            let valText = savedAttrData?.option?.value || savedAttrData?.value || savedOptId;
                            aHtml += `<option value="${savedOptId}" selected>${valText}</option>`;
                        }

                        aHtml += `</select></div>`;
                    });
                    
                    attrRow.html(aHtml); 
                    attrWrapper.slideDown(); 
                    
                    // Allow Tagging (Manual Typing) in Edit Modal too
                    $('.select2-edit-dynamic-attr').select2({ 
                        theme: 'bootstrap-5', 
                        width: '100%',
                        dropdownParent: $('#editModal'),
                        tags: true,
                        createTag: function (params) {
                            var term = $.trim(params.term);
                            if (term === '') { return null; }
                            return { id: term, text: term, newTag: true }
                        }
                    });
                } else { 
                    attrWrapper.slideUp(); 
                    attrRow.empty(); 
                }
            }

            function initCascadingDropdowns(compSelector, branchSelector) {
                $(compSelector).select2({
                    theme: 'bootstrap-5',
                    width: '100%',
                    placeholder: 'Search Company...',
                    ajax: {
                        url: '/api/v1/stocks/search-companies',
                        dataType: 'json',
                        delay: 250,
                        data: p => ({
                            q: p.term
                        }),
                        processResults: d => ({
                            results: $.map(d.data, item => ({
                                text: item.company_name,
                                id: item.id
                            }))
                        })
                    }
                });
                $(compSelector).on('select2:select', function(e) {
                    $(branchSelector).html('<option value="">Loading...</option>');
                    $.get('/api/v1/stocks/search-branches', {
                        company_id: e.params.data.id
                    }, res => {
                        $(branchSelector).empty();
                        res.data.forEach(b => $(branchSelector).append(new Option(b.branch_name, b
                            .id)));
                        $(branchSelector).trigger('change');
                    });
                });
            }
            initCascadingDropdowns('#filterCompany', '#filterBranch');

            // 🟢 EDIT MODAL CASCADING EVENTS 🟢
            $('#edit_company_id').on('change', function(e) {
                if (e.originalEvent === undefined) return; // Ignore programmatic changes
                let compId = $(this).val();
                if (!compId) return;

                $('#edit_branch_id').html('<option value="">Loading...</option>').trigger('change.select2');
                $('#edit_incharge_id').html('<option value="">Select Company First...</option>').trigger(
                    'change.select2');

                $.get('/api/v1/stocks/search-branches', {
                    company_id: compId
                }, res => {
                    let html = '<option value="">Head Office</option>';
                    (res.data || []).forEach(b => {
                        if (b.id) html +=
                            `<option value="${b.id}">${b.branch_name}</option>`;
                    });
                    $('#edit_branch_id').html(html).trigger('change.select2');
                });

                $.get('/api/v1/entry/employees', {
                    company_id: compId,
                    branch_id: ''
                }, res => {
                    let html = '<option value="">Search Employee...</option>';
                    (res.data || []).forEach(e => html +=
                        `<option value="${e.id}">${e.full_name} (${e.member_id})</option>`);
                    $('#edit_incharge_id').html(html).trigger('change.select2');
                });
            });

            $('#edit_branch_id').on('change', function(e) {
                if (e.originalEvent === undefined) return;
                let compId = $('#edit_company_id').val();
                let branchId = $(this).val();
                if (compId) {
                    $('#edit_incharge_id').html('<option value="">Loading...</option>').trigger(
                        'change.select2');
                    $.get('/api/v1/entry/employees', {
                        company_id: compId,
                        branch_id: branchId
                    }, res => {
                        let html = '<option value="">Search Employee...</option>';
                        (res.data || []).forEach(e => html +=
                            `<option value="${e.id}">${e.full_name} (${e.member_id})</option>`);
                        $('#edit_incharge_id').html(html).trigger('change.select2');
                    });
                }
            });

            $('#edit_category_id').on('change', function(e) {
                if (e.originalEvent === undefined) return;
                let catId = $(this).val();
                if (!catId) return;
                $('#edit_type_id').html('<option value="">Loading...</option>').trigger('change.select2');
                $('#edit_brand_id').html('<option value="">Select Type First...</option>').trigger(
                    'change.select2');

                $.get(`/api/v1/entry/types/${catId}`, res => {
                    let html = '<option value="">Select Type...</option>';
                    (res.data || []).forEach(t => html +=
                        `<option value="${t.id}">${t.name}</option>`);
                    $('#edit_type_id').html(html).trigger('change.select2');
                });
            });

           $('#edit_type_id').off('change').on('change', function(e) {
                if(e.originalEvent === undefined) return;
                let typeId = $(this).val();
                $('#edit_brand_id').html('<option value="">Loading...</option>');
                $('#editDynamicAttributesWrapper').slideUp(); // Hide specs temporarily
                
                if (typeId) {
                    $.get(`/api/v1/entry/type-dependencies/${typeId}`, res => {
                        let bHtml = '<option value="">Select Brand...</option>';
                        (res.brands || res.data || []).forEach(b => bHtml += `<option value="${b.id}">${b.name}</option>`);
                        $('#edit_brand_id').html(bHtml).trigger('change.select2');
                        
                        // Render Blank Attributes for the new Type
                        renderEditAttributes(res.attributes, []);
                    });
                }
            });

            $('#edit_checkSamePrice').change(function() {
                if ($(this).is(':checked')) $('#edit_paid_price').val($('#edit_price').val());
                else $('#edit_paid_price').val('');
            });
            $('#edit_price').on('input', function() {
                if ($('#edit_checkSamePrice').is(':checked')) $('#edit_paid_price').val($(this).val());
            });

            // 🟢 IMAGE PREVIEWS (EDIT) 🟢
            let editRetainedImages = [];
            let editMainDt = new DataTransfer();

            function renderEditImagePreviews() {
                let container = $('#editImagePreviewContainer');
                container.empty();
                editRetainedImages.forEach((img, idx) => {
                    container.append(`
                        <div class="position-relative border rounded p-1" style="width: 60px; height: 60px;">
                            <img src="/${img}" class="zoomable-img" style="width: 100%; height: 100%; object-fit: cover; border-radius: 4px; cursor:pointer;">
                            <button type="button" class="btn btn-danger btn-sm position-absolute rounded-circle btn-remove-retained-img" data-idx="${idx}" style="top:-5px; right:-5px; width:18px; height:18px; padding:0; line-height:10px; font-size:10px;">&times;</button>
                        </div>
                    `);
                });
                let files = document.getElementById('edit_imageUploader').files;
                for (let i = 0; i < files.length; i++) {
                    let reader = new FileReader();
                    reader.onload = function(e) {
                        container.append(`
                            <div class="position-relative border border-primary rounded p-1" style="width: 60px; height: 60px;">
                                <img src="${e.target.result}" class="zoomable-img" style="width: 100%; height: 100%; object-fit: cover; border-radius: 4px; cursor:pointer;">
                                <button type="button" class="btn btn-danger btn-sm position-absolute rounded-circle btn-remove-edit-new-img" data-idx="${i}" style="top:-5px; right:-5px; width:18px; height:18px; padding:0; line-height:10px; font-size:10px;">&times;</button>
                            </div>
                        `);
                    }
                    reader.readAsDataURL(files[i]);
                }
            }

            $(document).on('click', '.btn-remove-retained-img', function() {
                let idx = $(this).data('idx');
                editRetainedImages.splice(idx, 1);
                $('#retained_images').val(JSON.stringify(editRetainedImages));
                renderEditImagePreviews();
            });
            $(document).on('click', '.btn-remove-edit-new-img', function() {
                let idx = $(this).data('idx');
                let currentFiles = document.getElementById('edit_imageUploader').files;
                editMainDt = new DataTransfer();
                for (let i = 0; i < currentFiles.length; i++) {
                    if (i !== idx) editMainDt.items.add(currentFiles[i]);
                }
                document.getElementById('edit_imageUploader').files = editMainDt.files;
                renderEditImagePreviews();
            });
            $('#edit_imageUploader').on('change', function(e) {
                for (let i = 0; i < this.files.length; i++) {
                    editMainDt.items.add(this.files[i]);
                }
                this.files = editMainDt.files;
                renderEditImagePreviews();
            });

            // 🟢 EXACT AUTOFILL FOR EDIT MODAL (100% BLANK ISSUE FIXED) 🟢
            function injectOption(selector, id, text, defaultText) {
                let el = $(selector);
                if (!id) el.html(`<option value="">${defaultText}</option>`);
                else el.html(
                    `<option value="">${defaultText}</option><option value="${id}" selected>${text}</option>`);
                el.trigger('change.select2'); // Change visual ONLY, DO NOT FIRE AJAX events
            }

            $(document).on('click', '.btn-edit', function() {
                let id = $(this).data('id');
                let row = stockTable.rows().data().toArray().find(x => x.id == id);
                if (row) {
                    $('#edit_id').val(row.id);
                    $('#edit_item_name').val(row.item_name);
                    $('#edit_model_number').val(row.model_number);
                    $('#edit_serial_number').val(row.serial_number);
                    $('#edit_imei1').val(row.imei1);
                    $('#edit_imei2').val(row.imei2);
                    $('#edit_price').val(row.price);
                    $('#edit_paid_price').val(row.paid_price);
                    $('#edit_total_quantity').val(row.total_quantity);
                    $('#edit_remarks').val(row.remarks);
                    $('#edit_condition').val(row.condition || 'New');
                    $('#edit_warranty_months').val(row.warranty_months || 0);
                    $('#edit_purchase_date').val(row.purchase_date || row.entry_date);

                    // 1. Instant Data Injection (Fast UI load, NO Blanks)
                    injectOption('#edit_company_id', row.company_id, row.company?.company_name,
                        'Select Company...');
                    injectOption('#edit_branch_id', row.branch_id || '', row.branch?.branch_name ||
                        'Head Office', 'Head Office');
                    injectOption('#edit_incharge_id', row.incharge_id, row.incharge?.full_name,
                        'Search Employee...');
                    injectOption('#edit_purchase_store_id', row.purchase_store_id, row.purchase_store?.name,
                        'Select Store...');
                    injectOption('#edit_category_id', row.category_id, row.category?.name,
                        'Select Category...');
                    injectOption('#edit_type_id', row.type_id, row.type?.name, 'Select Type...');
                    injectOption('#edit_brand_id', row.brand_id, row.brand?.name, 'Select Brand...');

                    // 2. Silently fetch remaining options in the background so user can change them if they want
                    $.get('/api/v1/stocks/search-companies', res => {
                        let h = '<option value="">Select Company...</option>';
                        (res.data || []).forEach(c => {
                            h +=
                            `<option value="${c.id}" ${c.id == row.company_id ? 'selected' : ''}>${c.company_name}</option>`;
                        });
                        $('#edit_company_id').html(h).trigger('change.select2');
                    });
                    if (row.company_id) {
                        $.get('/api/v1/stocks/search-branches', {
                            company_id: row.company_id
                        }, res => {
                            let h = '<option value="">Head Office</option>';
                            (res.data || []).forEach(b => {
                                if (b.id) h +=
                                    `<option value="${b.id}" ${b.id == row.branch_id ? 'selected' : ''}>${b.branch_name}</option>`;
                            });
                            $('#edit_branch_id').html(h).trigger('change.select2');
                        });
                        $.get('/api/v1/entry/employees', {
                            company_id: row.company_id,
                            branch_id: row.branch_id || ''
                        }, res => {
                            let h = '<option value="">Search Employee...</option>';
                            (res.data || []).forEach(e => {
                                h +=
                                `<option value="${e.id}" ${e.id == row.incharge_id ? 'selected' : ''}>${e.full_name} (${e.member_id})</option>`;
                            });
                            $('#edit_incharge_id').html(h).trigger('change.select2');
                        });
                    }
                    $.get('/api/v1/entry/stores', res => {
                        let h = '<option value="">Select Store...</option>';
                        (res.data || []).forEach(s => {
                            h +=
                            `<option value="${s.id}" ${s.id == row.purchase_store_id ? 'selected' : ''}>${s.name}</option>`;
                        });
                        $('#edit_purchase_store_id').html(h).trigger('change.select2');
                    });
                    $.get('/api/v1/stocks/masters/dropdown-categories', res => {
                        let h = '<option value="">Select Category...</option>';
                        let list = Array.isArray(res.data || res) ? (res.data || res) : [];
                        list.forEach(c => {
                            h +=
                            `<option value="${c.id}" ${c.id == row.category_id ? 'selected' : ''}>${c.name}</option>`;
                        });
                        $('#edit_category_id').html(h).trigger('change.select2');
                    });
                    if (row.category_id) {
                        $.get(`/api/v1/entry/types/${row.category_id}`, res => {
                            let h = '<option value="">Select Type...</option>';
                            (res.data || []).forEach(t => {
                                h +=
                                `<option value="${t.id}" ${t.id == row.type_id ? 'selected' : ''}>${t.name}</option>`;
                            });
                            $('#edit_type_id').html(h).trigger('change.select2');
                        });
                    }
                   if(row.type_id) { 
                        $.get(`/api/v1/entry/type-dependencies/${row.type_id}`, res => { 
                            let h = '<option value="">Select Brand...</option>'; 
                            (res.brands||res.data||[]).forEach(b => { h += `<option value="${b.id}" ${b.id == row.brand_id ? 'selected' : ''}>${b.name}</option>`; }); 
                            $('#edit_brand_id').html(h); 
                            
                            // 🔥 POPULATE SAVED DYNAMIC SPECS IN EDIT MODAL 🔥
                            let savedAttrList = row.attribute_values || row.attributeValues || [];
                            renderEditAttributes(res.attributes, savedAttrList);
                        }); 
                    } else {
                        $('#editDynamicAttributesWrapper').slideUp();
                        $('#editDynamicAttributesRow').empty();
                    }

                    // Images Setup
                    let images = [];
                    try {
                        images = typeof row.images === 'string' ? JSON.parse(row.images) : (row.images ||
                        []);
                    } catch (e) {}
                    editRetainedImages = [...images];
                    $('#retained_images').val(JSON.stringify(editRetainedImages));
                    editMainDt = new DataTransfer();
                    document.getElementById('edit_imageUploader').files = editMainDt.files;
                    renderEditImagePreviews();

                    $('#editModal').modal('show');
                }
            });

            $('#editEntryForm').submit(function(e) {
                e.preventDefault();
                let id = $('#edit_id').val();
                let btn = $(this).find('button[type="submit"]');
                let origHtml = btn.html();
                btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Updating...');
                let formData = new FormData(this);
                formData.append('_method', 'PUT');
                $.ajax({
                    url: `/api/v1/entry/${id}`,
                    type: 'POST',
                    data: formData,
                    processData: false,
                    contentType: false,
                    success: function(res) {
                        Swal.fire({
                            toast: true,
                            position: 'top-end',
                            icon: 'success',
                            title: res.message,
                            showConfirmButton: false,
                            timer: 2000
                        });
                        $('#editModal').modal('hide');
                        stockTable.draw(false);
                        btn.prop('disabled', false).html(origHtml);
                    },
                    error: function(err) {
                        btn.prop('disabled', false).html(origHtml);
                        Swal.fire('Error', err.responseJSON?.message ||
                            'Failed to update entry', 'error');
                    }
                });
            });

            // 🟢 DATATABLE INITIALIZATION 🟢
            stockTable = $('#stockTable').DataTable({
                language: {
                    infoFiltered: ""
                },
                processing: true,
                serverSide: true,
                ajax: {
                    url: "/api/v1/stocks",
                    type: "GET",
                    data: function(d) {
                        d.company_id = $('#filterCompany').val();
                        d.branch_id = $('#filterBranch').val();
                        d.category_id = $('#filterCategory').val();
                        d.purchase_store_id = $('#filterStore').val();
                    },
                    dataSrc: function(json) {
                        currentPermissions = json.permissions || {};
                        applyUIPermissions();
                        return json.data;
                    }
                },
                columns: [{
                        data: 'id',
                        orderable: false,
                        render: d =>
                            `<input type="checkbox" class="form-check-input row-checkbox" value="${d}" ${selectedStockIds.has(d)?'checked':''}>`
                    },
                    {
                        data: 'item_name',
                        render: (d, t, r) => {
                            let images = [];
                            try {
                                images = typeof r.images === 'string' ? JSON.parse(r.images) : (r
                                    .images || []);
                            } catch (e) {}
                            let firstImg = images.length > 0 ? `/${images[0]}` :
                                'https://via.placeholder.com/40';
                            let badge = images.length > 1 ?
                                `<span class="position-absolute badge rounded-pill bg-dark" style="bottom:-5px; right:-5px; font-size:9px;">+${images.length-1}</span>` :
                                '';
                            let model = r.model_number ? `Model: ${r.model_number}<br>` : '';
                            let sn = r.serial_number ? `SN: ${r.serial_number}<br>` : '';
                            let imei1 = r.imei1 ? `IMEI1: ${r.imei1}` : '';
                            let cond = r.condition ?
                                `<span class="badge bg-light text-dark border me-1">${r.condition}</span>` :
                                '';
                            return `<div class="d-flex align-items-center"><div class="position-relative me-2"><img src="${firstImg}" class="zoomable-img" style="width:45px; height:45px; object-fit:cover; border-radius:5px; cursor:pointer;">${badge}</div><div><strong>${d}</strong><br><small class="text-muted">${model}${sn}${imei1}</small><br>${cond}</div></div>`;
                        }
                    },
                    {
                        data: 'category_id',
                        render: (d, t, r) => {
                            let c = r.category?.name || '-';
                            let ty = r.type?.name || '';
                            let b = r.brand?.name || '';
                            let s = r.purchase_store?.name || '-';
                            return `<span class="fw-bold text-primary">${c}</span><br><small class="text-muted">${ty} ${b ? '• '+b : ''}</small><br><span class="badge bg-light text-dark border mt-1"><i class="fas fa-store"></i> ${s}</span>`;
                        }
                    },
                    {
                        data: 'incharge_id',
                        render: (d, t, r) =>
                            `<div class="fw-bold">${r.incharge?.full_name || 'N/A'}</div><small class="text-muted"><i class="fas fa-calendar"></i> ${r.entry_date}</small>`
                    },
                    {
                        data: 'price',
                        render: (d, t, r) =>
                            `Unit: ₹${d} / Qty: ${r.total_quantity} ${r.paid_price ? `<br><small class="text-success fw-bold">Paid: ₹${r.paid_price}</small>` : ''}`
                    },
                    {
                        data: 'status',
                        render: d =>
                            `<span class="badge bg-${d==='active'?'success':(d==='pending'?'warning':'danger')}">${d.toUpperCase()}</span>`
                    },
                    {
                        data: 'id',
                        orderable: false,
                        className: 'text-end',
                        render: d => {
                            let btns =
                                `<button class="btn btn-sm btn-light text-info btn-view me-1" data-id="${d}"><i class="fas fa-eye"></i></button>`;
                            if (currentPermissions.can_edit) btns +=
                                `<button class="btn btn-sm btn-light text-primary btn-edit me-1" data-id="${d}"><i class="fas fa-edit"></i></button>`;
                            if (currentPermissions.can_delete) btns +=
                                `<button class="btn btn-sm btn-light text-danger btn-delete" data-id="${d}"><i class="fas fa-trash"></i></button>`;
                            return btns;
                        }
                    }
                ],
                drawCallback: function() {
                    renderMobileCards(this.api().rows({
                        page: 'current'
                    }).data().toArray());
                    updateSelectAllState();
                }
            });

            $('#btnFilter').click(() => stockTable.draw());

            function renderMobileCards(data) {
                let html = data.length === 0 ? '<div class="text-center text-muted py-4">No data available</div>' :
                    '';
                data.forEach(r => {
                    let images = [];
                    try {
                        images = typeof r.images === 'string' ? JSON.parse(r.images) : (r.images || []);
                    } catch (e) {}
                    let firstImg = images.length > 0 ? `/${images[0]}` : 'https://via.placeholder.com/40';

                    let actionBtns =
                        `<button class="btn btn-sm btn-outline-info btn-view" data-id="${r.id}">View</button>`;
                    if (currentPermissions.can_edit) actionBtns +=
                        `<button class="btn btn-sm btn-outline-primary btn-edit" data-id="${r.id}">Edit</button>`;
                    if (currentPermissions.can_delete) actionBtns +=
                        `<button class="btn btn-sm btn-outline-danger btn-delete" data-id="${r.id}">Delete</button>`;

                    let imgGrid = '';
                    if (images.length > 0) {
                        imgGrid = '<div class="d-flex gap-1 mt-2 mb-2 overflow-auto">';
                        images.forEach(img => {
                            imgGrid +=
                                `<img src="/${img}" class="zoomable-img" style="width: 50px; height: 50px; object-fit: cover; border-radius: 4px; border: 1px solid #ddd; cursor:pointer;">`;
                        });
                        imgGrid += '</div>';
                    }

                    html += `
                    <div class="stock-card">
                        <input type="checkbox" class="form-check-input row-checkbox card-checkbox" value="${r.id}" ${selectedStockIds.has(r.id)?'checked':''}>
                        <div class="d-flex align-items-center mb-2 border-bottom pb-2"><img src="${firstImg}" class="zoomable-img" style="width:40px; height:40px; object-fit:cover; border-radius:5px; margin-right:10px; cursor:pointer;"><div><h6 class="fw-bold mb-0">${r.item_name}</h6><div class="small text-muted">${r.model_number ? 'M: '+r.model_number : ''} ${r.imei1 ? '| I1: '+r.imei1 : ''}</div></div></div>
                        ${imgGrid}
                        <div class="stock-card-detail"><i class="fas fa-tag fa-fw"></i> ${r.category?.name || '-'} / ${r.type?.name || '-'}</div>
                        <div class="stock-card-detail"><i class="fas fa-store fa-fw"></i> ${r.purchase_store?.name || '-'}</div>
                        <div class="stock-card-detail"><i class="fas fa-user fa-fw"></i> ${r.incharge?.full_name || 'N/A'}</div>
                        <div class="stock-card-detail d-flex justify-content-between"><span><i class="fas fa-rupee-sign fa-fw"></i> Unit: ${r.price} (Qty: ${r.total_quantity})</span><span class="text-success fw-bold">Paid: ₹${r.paid_price || '0.00'}</span></div>
                        <div class="stock-card-detail mt-1">Status: <span class="badge bg-${r.status==='active'?'success':'warning'}">${r.status.toUpperCase()}</span></div>
                        <div class="stock-card-actions">${actionBtns}</div>
                    </div>`;
                });
                $('#cardsWrapper').html(html);
            }

            function applyUIPermissions() {
                if (currentPermissions.can_add_direct || currentPermissions.can_add_request) $('#btnAddStock')
                    .removeClass('d-none');
                if (currentPermissions.can_export) $('#btnExportExcel').removeClass('d-none');
                if (currentPermissions.can_print) $('#btnPrint').removeClass('d-none');
            }

            $(document).on('change', '.row-checkbox', function() {
                let id = parseInt($(this).val());
                $(this).is(':checked') ? selectedStockIds.add(id) : selectedStockIds.delete(id);
                updateFloatingBar();
                syncCheckboxes();
            });
            $('#selectAllDesktop, #selectAllMobile').change(function() {
                let isChecked = $(this).is(':checked');
                $('.row-checkbox').each(function() {
                    $(this).prop('checked', isChecked);
                    let id = parseInt($(this).val());
                    isChecked ? selectedStockIds.add(id) : selectedStockIds.delete(id);
                });
                updateFloatingBar();
                syncCheckboxes();
            });

            function updateFloatingBar() {
                let count = selectedStockIds.size;
                $('#selectedCount').text(count);
                if (count > 0 && currentPermissions.can_delete) $('#floatingActionBar').css('display', 'flex');
                else $('#floatingActionBar').css('display', 'none');
            }

            function syncCheckboxes() {
                $('.row-checkbox').each(function() {
                    $(this).prop('checked', selectedStockIds.has(parseInt($(this).val())));
                });
                updateSelectAllState();
            }

            function updateSelectAllState() {
                let tot = $('.row-checkbox').length;
                $('#selectAllDesktop, #selectAllMobile').prop('checked', tot > 0 && tot === $(
                    '.row-checkbox:checked').length);
            }
            $('#btnClearSelection').click(function() {
                selectedStockIds.clear();
                syncCheckboxes();
                updateFloatingBar();
            });

            $('#btnBulkDelete').click(function() {
                Swal.fire({
                    title: 'Are you sure?',
                    text: "You won't be able to revert this!",
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#d33',
                    confirmButtonText: 'Yes, delete it!'
                }).then((res) => {
                    if (res.isConfirmed) {
                        $.post('/api/v1/stocks/bulk-delete', {
                            ids: Array.from(selectedStockIds)
                        }, function(res) {
                            Swal.fire('Deleted!', res.message, 'success');
                            selectedStockIds.clear();
                            updateFloatingBar();
                            stockTable.draw(false);
                        }).fail(xhr => Swal.fire('Error!', xhr.responseJSON?.message ||
                            'Something went wrong.', 'error'));
                    }
                });
            });

            $(document).on('click', '.btn-delete', function() {
                let id = $(this).data('id');
                Swal.fire({
                    title: 'Delete Entry?',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#d33'
                }).then((res) => {
                    if (res.isConfirmed) {
                        $.post('/api/v1/stocks/bulk-delete', {
                            ids: [id]
                        }, () => {
                            Swal.fire('Deleted!', '', 'success');
                            stockTable.draw(false);
                        });
                    }
                });
            });

           // 🟢 MODERN DASHBOARD CARD VIEW MODAL (FULL WIDTH SPECS) 🟢
            $(document).on('click', '.btn-view', function() {
                let id = $(this).data('id');
                // Support both index page (stockTable) and daily_entry page (todayTable)
                let row = null;
                if (typeof stockTable !== 'undefined') row = stockTable.rows().data().toArray().find(x => x.id == id);
                if (!row && typeof todayTable !== 'undefined') row = todayTable.rows().data().toArray().find(x => x.id == id);
                
                if (row) {
                    let images = []; try { images = typeof row.images === 'string' ? JSON.parse(row.images) : (row.images || []); } catch(e){}
                    let imgHtml = '';
                    if(images.length > 0) {
                        images.forEach(img => { imgHtml += `<img src="/${img}" class="zoomable-img rounded border p-1 me-2 mb-2 shadow-sm" style="width: 75px; height: 75px; object-fit: cover; cursor:pointer; background: #fff;">`; });
                    } else {
                        imgHtml = `<div class="text-muted small w-100 py-3"><i class="fas fa-image fa-2x mb-2 d-block text-center"></i><div class="text-center">No Images Uploaded</div></div>`;
                    }

                    // 🔥 DYNAMIC SPECIFICATIONS HTML GENERATOR (FULL WIDTH GRID) 🔥
                    let specsHtml = '';
                    let attrList = row.attribute_values || row.attributeValues || []; 
                    
                    if(attrList.length > 0) {
                        specsHtml = `<h6 class="fw-bold text-muted mb-3 mt-4"><i class="fas fa-sliders-h text-primary"></i> Item Specifications</h6>
                                     <div class="row g-3 mb-4">`;
                        attrList.forEach((av) => {
                            let attrName = av.attribute?.name || 'Specification';
                            let optVal = av.option?.value || av.value || '-';
                            specsHtml += `
                                <div class="col-md-3 col-sm-6">
                                    <div class="border rounded p-2 bg-light shadow-sm h-100">
                                        <small class="text-muted d-block text-uppercase" style="font-size: 10px;">${attrName}</small>
                                        <strong class="text-dark d-block mt-1" style="word-break: break-word;">${optVal}</strong>
                                    </div>
                                </div>`;
                        });
                        specsHtml += `</div>`;
                    }

                    let companyName = row.company?.company_name || '<span class="text-danger">Not Assigned</span>';
                    let branchName = row.branch?.branch_name || '<span class="text-primary fw-bold">Head Office</span>';
                    let inchargeName = row.incharge?.full_name || 'N/A';
                    let storeName = row.purchase_store?.name || 'Any/Other';
                    let hierarchy = `${row.category?.name || '-'} / ${row.type?.name || '-'} / ${row.brand?.name || '-'}`;
                    let statusBadge = `<span class="badge bg-${row.status==='active'?'success':(row.status==='pending'?'warning text-dark':'danger')} px-3 py-2 fs-6 shadow-sm">${row.status.toUpperCase()}</span>`;

                    let html = `
                        <div class="row g-4">
                            <!-- 1. Header Area -->
                            <div class="col-12 d-flex flex-wrap justify-content-between align-items-center border-bottom pb-3">
                                <div>
                                    <h4 class="fw-bold mb-1 text-dark">${row.item_name}</h4>
                                    <span class="badge bg-secondary me-1 shadow-sm"><i class="fas fa-tag"></i> ${hierarchy}</span>
                                    <span class="badge bg-info text-dark shadow-sm"><i class="fas fa-store"></i> ${storeName}</span>
                                </div>
                                <div class="mt-2 mt-md-0">${statusBadge}</div>
                            </div>
                            
                            <!-- 2. Product Images (Left side - Upper half) -->
                            <div class="col-md-5 border-end-md">
                                <h6 class="fw-bold text-muted mb-3"><i class="fas fa-images text-primary"></i> Product Images</h6>
                                <div class="d-flex flex-wrap bg-light p-2 rounded justify-content-center align-items-center shadow-sm h-100" style="min-height: 150px;">
                                    ${imgHtml}
                                </div>
                            </div>
                            
                            <!-- 3. Business & Commercial Details (Right side - Upper half) -->
                            <div class="col-md-7 ps-md-3">
                                <h6 class="fw-bold text-muted mb-3"><i class="fas fa-building text-primary"></i> Placement Details</h6>
                               <div class="row mb-4 bg-light p-3 rounded shadow-sm mx-0 border">
                                    <div class="col-6 mb-3"><small class="text-muted d-block text-uppercase" style="font-size: 11px;">Company</small><strong class="text-dark">${companyName}</strong></div>
                                    <div class="col-6 mb-3"><small class="text-muted d-block text-uppercase" style="font-size: 11px;">Branch</small><strong class="text-dark">${branchName}</strong></div>
                                    <div class="col-6 mb-3"><small class="text-muted d-block text-uppercase" style="font-size: 11px;">Responsible Person</small><strong class="text-dark"><i class="fas fa-user-circle text-primary"></i> ${inchargeName}</strong></div>
                                    <div class="col-6 mb-3"><small class="text-muted d-block text-uppercase" style="font-size: 11px;">Entry Date</small><strong class="text-dark"><i class="fas fa-calendar-alt text-success"></i> ${row.entry_date}</strong></div>
                                    <div class="col-12 pt-2 mt-1 border-top">
                                        <small class="text-muted d-block text-uppercase" style="font-size: 11px;">Created By</small>
                                        <strong class="text-info"><i class="fas fa-edit"></i> ${row.created_by || 'System'}</strong>
                                    </div>
                                </div>
                                
                                <h6 class="fw-bold text-muted mb-3"><i class="fas fa-rupee-sign text-primary"></i> Commercial Details</h6>
                                <div class="row g-2 mb-3">
                                    <div class="col-4"><div class="border rounded p-2 text-center bg-white shadow-sm"><small class="text-muted d-block text-uppercase" style="font-size: 10px;">Total Qty</small><h5 class="fw-bold mb-0 text-primary">${row.total_quantity}</h5></div></div>
                                    <div class="col-4"><div class="border rounded p-2 text-center bg-white shadow-sm"><small class="text-muted d-block text-uppercase" style="font-size: 10px;">Unit Price</small><h5 class="fw-bold mb-0 text-dark">₹${row.price}</h5></div></div>
                                    <div class="col-4"><div class="border rounded p-2 text-center bg-white shadow-sm"><small class="text-muted d-block text-uppercase" style="font-size: 10px;">Paid Price</small><h5 class="fw-bold mb-0 text-success">₹${row.paid_price || '0.00'}</h5></div></div>
                                </div>
                                
                                <div class="d-flex justify-content-between align-items-center border rounded p-3 bg-light shadow-sm mb-3">
                                    <div><small class="text-muted d-block text-uppercase" style="font-size: 11px;">Condition</small><span class="fw-bold text-dark">${row.condition || 'New'}</span></div>
                                    <div class="text-end"><small class="text-muted d-block text-uppercase" style="font-size: 11px;">Warranty</small><span class="fw-bold text-dark">${row.warranty_months ? row.warranty_months + ' Months' : 'N/A'}</span></div>
                                </div>
                            </div>

                            <!-- 🔥 4. FULL WIDTH Technical & Specifications (Lower half) 🔥 -->
                            <div class="col-12 mt-4 pt-4 border-top">
                                <h6 class="fw-bold text-muted mb-3"><i class="fas fa-microchip text-primary"></i> Technical Details</h6>
                                <div class="row g-3 mb-4">
                                    <div class="col-md-3 col-sm-6">
                                        <div class="border rounded p-2 bg-light shadow-sm h-100">
                                            <small class="text-muted d-block text-uppercase" style="font-size: 10px;">Model No</small>
                                            <strong class="text-dark d-block mt-1" style="word-break: break-word;">${row.model_number || '-'}</strong>
                                        </div>
                                    </div>
                                    <div class="col-md-3 col-sm-6">
                                        <div class="border rounded p-2 bg-light shadow-sm h-100">
                                            <small class="text-muted d-block text-uppercase" style="font-size: 10px;">Serial No</small>
                                            <strong class="text-dark d-block mt-1" style="word-break: break-word;">${row.serial_number || '-'}</strong>
                                        </div>
                                    </div>
                                    <div class="col-md-3 col-sm-6">
                                        <div class="border rounded p-2 bg-light shadow-sm h-100">
                                            <small class="text-muted d-block text-uppercase" style="font-size: 10px;">IMEI 1</small>
                                            <strong class="text-dark d-block mt-1" style="word-break: break-word;">${row.imei1 || '-'}</strong>
                                        </div>
                                    </div>
                                    <div class="col-md-3 col-sm-6">
                                        <div class="border rounded p-2 bg-light shadow-sm h-100">
                                            <small class="text-muted d-block text-uppercase" style="font-size: 10px;">IMEI 2</small>
                                            <strong class="text-dark d-block mt-1" style="word-break: break-word;">${row.imei2 || '-'}</strong>
                                        </div>
                                    </div>
                                </div>

                                <!-- Dynamic Specs -->
                                ${specsHtml}

                                <!-- Remarks -->
                                ${row.remarks ? `
                                <div class="bg-white border-start border-4 border-warning p-3 rounded shadow-sm mt-4">
                                    <small class="text-muted d-block fw-bold mb-1">Remarks / Notes</small>
                                    <em class="text-dark">"${row.remarks}"</em>
                                </div>` : ''}
                            </div>
                        </div>`;
                    
                    $('#viewStockDetails').html(html);
                    $('#viewStockModal').modal('show');
                }
            });


            // 🟢 EXPORT & PRINT LOGIC 🟢
            $('#btnPrint').click(function() {
                let comp = $('#filterCompany').val() || '';
                let branch = $('#filterBranch').val() || '';
                let cat = $('#filterCategory').val() || '';
                let store = $('#filterStore').val() || '';
                let portal = window.location.pathname.split('/')[1];
                let t = localStorage.getItem('token') || localStorage.getItem('admin_token') || localStorage
                    .getItem('emp_token') || '';
                window.open(
                    `/${portal}/stocks/print?company_id=${comp}&branch_id=${branch}&category_id=${cat}&purchase_store_id=${store}&token=${t}`,
                    '_blank');
            });

            $('#btnExportExcel').click(function() {
                let comp = $('#filterCompany').val() || '';
                let branch = $('#filterBranch').val() || '';
                let cat = $('#filterCategory').val() || '';
                let store = $('#filterStore').val() || '';
                let search = stockTable.search() || '';
                Swal.fire({
                    title: 'Generating Excel...',
                    allowOutsideClick: false,
                    didOpen: () => {
                        Swal.showLoading();
                    }
                });
                $.ajax({
                    url: `/api/v1/stocks?export=true&company_id=${comp}&branch_id=${branch}&category_id=${cat}&purchase_store_id=${store}&search[value]=${search}`,
                    type: 'GET',
                    success: function(res) {
                        Swal.close();
                        let csv =
                            'Sl No,Responsible,Company,Branch,Store,Category,Type,Brand,Item Name,Model Number,IMEI 1,IMEI 2,Serial Number,Entry Date,Unit Price,Paid Price,Total Qty,Condition,Warranty(Months),Images Count,Remarks\n';
                        let slNo = 1;
                        res.data.forEach(r => {
                            let emp = r.incharge ? r.incharge.full_name.replace(/,/g,
                                '') : '';
                            let cName = r.company ? r.company.company_name.replace(/,/g,
                                '') : '';
                            let bName = r.branch ? r.branch.branch_name.replace(/,/g,
                                '') : 'Head Office';
                            let sName = r.purchase_store ? r.purchase_store.name
                                .replace(/,/g, '') : '';
                            let cat = r.category ? r.category.name.replace(/,/g, '') :
                                '';
                            let type = r.type ? r.type.name.replace(/,/g, '') : '';
                            let brand = r.brand ? r.brand.name.replace(/,/g, '') : '';
                            let iName = r.item_name ? r.item_name.replace(/,/g, '') :
                            '';
                            let rem = r.remarks ? r.remarks.replace(/,/g, ' ') : '';
                            let images = [];
                            try {
                                images = typeof r.images === 'string' ? JSON.parse(r
                                    .images) : (r.images || []);
                            } catch (e) {}
                            csv +=
                                `${slNo++},${emp},${cName},${bName},${sName},${cat},${type},${brand},${iName},${r.model_number||''},${r.imei1||''},${r.imei2||''},${r.serial_number||''},${r.entry_date},${r.price},${r.paid_price||'0.00'},${r.total_quantity},${r.condition||''},${r.warranty_months||0},${images.length},${rem}\n`;
                        });
                        let blob = new Blob([csv], {
                            type: 'text/csv'
                        });
                        let link = document.createElement('a');
                        link.href = window.URL.createObjectURL(blob);
                        link.download = `Stock_Directory_${new Date().getTime()}.csv`;
                        link.click();
                    },
                    error: function() {
                        Swal.fire('Error', 'Failed to generate export', 'error');
                    }
                });
            });

        });
    </script>
@endpush
