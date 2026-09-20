@extends('layout.app')

@section('content')
    <style>
        .dynamic-attr-box {
            background: #f8f9fa;
            border-left: 4px solid #0d6efd;
            padding: 15px;
            border-radius: 5px;
        }

        .desktop-view {
            display: block;
        }

        .mobile-view {
            display: none;
        }

        .quick-add-icon {
            cursor: pointer;
            color: #198754;
            font-size: 14px;
            margin-left: 5px;
            transition: transform 0.2s;
        }

        .quick-add-icon:hover {
            transform: scale(1.2);
        }

        @media (max-width: 768px) {
            .desktop-view {
                display: none !important;
            }

            .mobile-view {
                display: block;
            }

            .stock-card {
                background: #fff;
                border-radius: 8px;
                padding: 15px;
                margin-bottom: 15px;
                border: 1px solid #e2e8f0;
                position: relative;
            }

            .stock-card .card-checkbox {
                position: absolute;
                top: 15px;
                right: 15px;
                transform: scale(1.3);
            }

            .stock-card-actions {
                margin-top: 10px;
                border-top: 1px solid #edf2f7;
                padding-top: 10px;
                display: flex;
                justify-content: flex-end;
                gap: 8px;
            }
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
        }

        @media (min-width: 768px) {
            #floatingActionBar {
                bottom: 30px;
            }
        }
    </style>

    <div class="container-fluid">
        <div class="d-flex align-items-center mb-4">
            <h4 class="mb-0 fw-bold text-dark"><i class="fas fa-cart-plus text-success me-2"></i> Daily Stock Entry</h4>
        </div>

        <!-- 🟢 SMART ENTRY FORM 🟢 -->
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white pt-3 pb-2 border-bottom">
                <h6 class="fw-bold mb-0">New Stock Inward</h6>
            </div>
            <div class="card-body">
                <form id="stockEntryForm">
                    <div class="row g-3">
                        <div class="col-md-3">
                            <label class="form-label small text-muted">Company <span class="text-danger">*</span></label>
                            <select class="form-select select2-setup" id="company_id" name="company_id" required>
                                <option value="">Select...</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small text-muted">Branch</label>
                            <select class="form-select select2-setup" id="branch_id" name="branch_id">
                                <option value="">Select Company First...</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small text-muted">Stock Incharge <span
                                    class="text-danger">*</span></label>
                            <select class="form-select select2-setup" id="incharge_id" name="incharge_id" required>
                                <option value="">Search Employee...</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small text-muted">Purchase Date <span
                                    class="text-danger">*</span></label>
                            <input type="date" class="form-control" name="purchase_date" id="purchase_date" required
                                value="{{ date('Y-m-d') }}">
                        </div>

                        <!-- 🟢 Quick Add Hierarchy 🟢 -->
                        <div class="col-md-3">
                            <label class="form-label small text-muted">Purchase Store <i
                                    class="fas fa-plus-circle quick-add-icon" data-bs-toggle="modal"
                                    data-bs-target="#modalQuickStore" title="Add Store"></i></label>
                            <select class="form-select select2-setup" id="purchase_store_id" name="purchase_store_id">
                                <option value="">Select Store...</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small text-muted">Category <span class="text-danger">*</span> <i
                                    class="fas fa-plus-circle quick-add-icon" data-bs-toggle="modal"
                                    data-bs-target="#modalQuickCategory" title="Add Category"></i></label>
                            <select class="form-select select2-setup" id="category_id" name="category_id" required>
                                <option value="">Select Category...</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small text-muted">Item Type <i
                                    class="fas fa-plus-circle quick-add-icon" data-bs-toggle="modal"
                                    data-bs-target="#modalQuickType" title="Add Type"></i></label>
                            <select class="form-select select2-setup" id="type_id" name="type_id">
                                <option value="">Select Category First...</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small text-muted">Brand / Make <i
                                    class="fas fa-plus-circle quick-add-icon" data-bs-toggle="modal"
                                    data-bs-target="#modalQuickBrand" title="Add Brand"></i></label>
                            <select class="form-select select2-setup" id="brand_id" name="brand_id">
                                <option value="">Select Type First...</option>
                            </select>
                        </div>

                        <!-- 🔴 DYNAMIC SPECIFICATIONS CONTAINER 🔴 -->
                        <div class="col-12" id="dynamicAttributesWrapper" style="display: none;">
                            <div class="dynamic-attr-box">
                                <h6 class="fw-bold text-primary mb-3"><i class="fas fa-sliders-h me-1"></i> Item
                                    Specifications</h6>
                                <div class="row g-3" id="dynamicAttributesRow"></div>
                            </div>
                        </div>

                        <!-- 🟢 Electronics, Price & Images 🟢 -->
                        <div class="col-md-3">
                            <label class="form-label small text-muted">Item Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="item_name" placeholder="e.g. Galaxy S24 Ultra"
                                required>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small text-muted">Model Number</label>
                            <input type="text" class="form-control" name="model_number" placeholder="e.g. SM-S928B">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small text-muted">Serial Number (SN)</label>
                            <input type="text" class="form-control" name="serial_number" placeholder="Optional">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small text-muted">Total Qty <span
                                    class="text-danger">*</span></label>
                            <input type="number" class="form-control" name="total_quantity" required value="1"
                                min="1">
                        </div>

                        <div class="col-md-3">
                            <label class="form-label small text-muted">IMEI 1</label>
                            <input type="text" class="form-control" name="imei1" placeholder="Optional">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small text-muted">IMEI 2</label>
                            <input type="text" class="form-control" name="imei2" placeholder="Optional">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small text-muted">Unit Price (₹)</label>
                            <input type="number" step="0.01" class="form-control" name="price"
                                id="entry_unit_price" placeholder="0.00">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small text-muted">Paid Price (₹)</label>
                            <input type="number" step="0.01" class="form-control" name="paid_price"
                                id="entry_paid_price" placeholder="0.00">
                            <div class="form-check mt-1">
                                <input class="form-check-input" type="checkbox" id="checkSamePrice">
                                <label class="form-check-label small text-muted" for="checkSamePrice"
                                    style="font-size: 11px;">Same as Unit Price</label>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label small text-muted">Upload Images (Multiple)</label>
                            <input type="file" class="form-control" name="images[]" id="imageUploader"
                                accept="image/*" multiple>
                            <div id="imagePreviewContainer" class="d-flex flex-wrap gap-2 mt-2"></div>
                        </div>

                        <div class="col-md-2">
                            <label class="form-label small text-muted">Condition</label>
                            <select class="form-select" name="condition">
                                <option value="New">New</option>
                                <option value="Refurbished">Refurbished</option>
                                <option value="Used">Used</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label small text-muted">Warranty (Months)</label>
                            <input type="number" class="form-control" name="warranty_months" value="0"
                                min="0">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label small text-muted">Remarks</label>
                            <input type="text" class="form-control" name="remarks" placeholder="Details...">
                        </div>

                        <div class="col-12 text-end mt-4">
                            <button type="button" class="btn btn-light me-2"
                                onclick="document.getElementById('stockEntryForm').reset(); $('.select2-setup').val('').trigger('change'); $('#dynamicAttributesWrapper').slideUp(); $('#imagePreviewContainer').empty();">Clear</button>
                            <button type="submit" class="btn btn-success px-4" id="btnSaveEntry"
                                style="display: none;"><i class="fas fa-check-circle me-1"></i> <span
                                    id="btnSaveText">Save Entry</span></button>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <!-- 🟢 TODAY'S ENTRIES TABLE 🟢 -->
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white pt-3 pb-2 border-bottom d-flex justify-content-between align-items-center">
                <h6 class="fw-bold mb-0 text-primary"><i class="fas fa-clock me-1"></i> Today's Entries
                    ({{ date('d-M-Y') }})</h6>
            </div>
            <div class="card-body p-0 p-md-3">
                <div class="desktop-view table-responsive">
                    <table class="table table-hover align-middle w-100" id="todayTable">
                        <thead class="table-light">
                            <tr>
                                <th style="width: 40px;"><input type="checkbox"
                                        class="form-check-input select-all-desktop"></th>
                                <th>Item Details</th>
                                <th>Hierarchy</th>
                                <th>Store & Qty</th>
                                <th>Pricing</th>
                                <th>Status</th>
                                <th class="text-end">Action</th>
                            </tr>
                        </thead>
                    </table>
                </div>
                <div class="mobile-view p-3">
                    <div class="d-flex mb-2"><input class="form-check-input select-all-mobile me-2"
                            type="checkbox"><label class="fw-bold">Select All</label></div>
                    <div id="mobileCards"></div>
                </div>
            </div>
        </div>
    </div>

    <!-- 🔥 EXACT SAME AS INSERTION: 4-COLUMN EDIT MODAL 🔥 -->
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
                                <div class="dynamic-attr-box"
                                    style="background: #f8f9fa; border-left: 4px solid #0d6efd; padding: 15px; border-radius: 5px; margin-bottom: 10px;">
                                    <h6 class="fw-bold text-primary mb-3"><i class="fas fa-sliders-h me-1"></i> Item
                                        Specifications</h6>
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

    <!-- QUICK ADD MODALS -->
    <!-- Store -->
    <div class="modal fade" id="modalQuickStore" tabindex="-1">
        <div class="modal-dialog modal-sm">
            <div class="modal-content">
                <div class="modal-body">
                    <h6 class="fw-bold">Quick Add Store</h6>
                    <form id="formQuickStore"><input type="text" class="form-control mb-2" id="qs_name"
                            placeholder="Store Name" required>
                        <textarea class="form-control mb-2" id="qs_address" placeholder="Address" rows="2"></textarea><button class="btn btn-success w-100 btn-sm">Save</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
    <!-- Category -->
    <div class="modal fade" id="modalQuickCategory" tabindex="-1">
        <div class="modal-dialog modal-sm">
            <div class="modal-content">
                <div class="modal-body">
                    <h6 class="fw-bold">Quick Add Category</h6>
                    <form id="formQuickCategory"><input type="text" class="form-control mb-2" id="qc_name"
                            placeholder="Category Name" required><button
                            class="btn btn-success w-100 btn-sm">Save</button></form>
                </div>
            </div>
        </div>
    </div>
    <!-- Type -->
    <div class="modal fade" id="modalQuickType" tabindex="-1">
        <div class="modal-dialog modal-sm">
            <div class="modal-content">
                <div class="modal-body">
                    <h6 class="fw-bold">Quick Add Type</h6>
                    <form id="formQuickType"><select class="form-select mb-2" id="qt_cat" required>
                            <option value="">Loading...</option>
                        </select><input type="text" class="form-control mb-2" id="qt_name" placeholder="Type Name"
                            required><button class="btn btn-success w-100 btn-sm">Save</button></form>
                </div>
            </div>
        </div>
    </div>
    <!-- Brand -->
    <div class="modal fade" id="modalQuickBrand" tabindex="-1">
        <div class="modal-dialog modal-sm">
            <div class="modal-content">
                <div class="modal-body">
                    <h6 class="fw-bold">Quick Add Brand</h6>
                    <form id="formQuickBrand"><select class="form-select mb-2" id="qb_type" required>
                            <option value="">Loading...</option>
                        </select><input type="text" class="form-control mb-2" id="qb_name" placeholder="Brand Name"
                            required><button class="btn btn-success w-100 btn-sm">Save</button></form>
                </div>
            </div>
        </div>
    </div>

    <div id="floatingActionBar">
        <span class="fw-bold"><span id="selectedCount">0</span> Selected</span>
        <button class="btn btn-sm btn-danger rounded-pill px-3" id="btnBulkDelete"><i class="fas fa-trash me-1"></i>
            Delete</button>
        <button class="btn btn-sm btn-light rounded-circle" id="btnClearSelection"
            style="width:30px;height:30px;padding:0;"><i class="fas fa-times text-dark"></i></button>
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
        $(document).ready(function() {
            $('.select2-setup').select2({
                theme: 'bootstrap-5',
                width: '100%'
            });
            // Fix Edit Modal Select2 Dropdown issue
            $('#editModal').on('shown.bs.modal', function() {
                $('#editModal .select2-setup').select2({
                    theme: 'bootstrap-5',
                    width: '100%',
                    dropdownParent: $('#editModal')
                });
            });

            let permissions = {};
            let selectedIds = new Set();
            let todayTable;

            // 🟢 IMAGE ZOOM-IN LIGHTBOX HTML INJECTION 🟢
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

            // 🟢 PERMISSIONS 🟢
            $.get('/api/v1/context', function(res) {
                let perms = res.permissions || [];
                let isAdmin = res.is_god || res.is_admin;
                let canAddDirect = isAdmin || perms.includes('stock_daily_add_direct');
                let canAddRequest = isAdmin || perms.includes('stock_daily_add_request');
                if (canAddDirect) {
                    $('#btnSaveEntry').show();
                    $('#btnSaveText').text('Save Entry');
                } else if (canAddRequest) {
                    $('#btnSaveEntry').show().removeClass('btn-success').addClass('btn-warning text-dark');
                    $('#btnSaveEntry i').removeClass('fa-check-circle').addClass('fa-paper-plane');
                    $('#btnSaveText').text('Submit Request');
                } else {
                    $('#stockEntryForm input, #stockEntryForm select, #stockEntryForm textarea, #stockEntryForm button')
                        .prop('disabled', true);
                }
            });

            // 🟢 AUTO FILL PRICE LOGIC 🟢
            $('#checkSamePrice').change(function() {
                if ($(this).is(':checked')) $('#entry_paid_price').val($('#entry_unit_price').val());
                else $('#entry_paid_price').val('');
            });
            $('#entry_unit_price').on('input', function() {
                if ($('#checkSamePrice').is(':checked')) $('#entry_paid_price').val($(this).val());
            });

            $('#edit_checkSamePrice').change(function() {
                if ($(this).is(':checked')) $('#edit_paid_price').val($('#edit_price').val());
                else $('#edit_paid_price').val('');
            });
            $('#edit_price').on('input', function() {
                if ($('#edit_checkSamePrice').is(':checked')) $('#edit_paid_price').val($(this).val());
            });

            // 🟢 IMAGE PREVIEWS (INSERT) 🟢
            let mainDt = new DataTransfer();
            $('#imageUploader').on('change', function(e) {
                for (let i = 0; i < this.files.length; i++) {
                    mainDt.items.add(this.files[i]);
                }
                this.files = mainDt.files;
                renderImagePreviews();
            });

            function renderImagePreviews() {
                let container = $('#imagePreviewContainer');
                container.empty();
                let files = document.getElementById('imageUploader').files;
                for (let i = 0; i < files.length; i++) {
                    let reader = new FileReader();
                    reader.onload = function(e) {
                        container.append(`
                            <div class="position-relative border rounded p-1" style="width: 60px; height: 60px;">
                                <img src="${e.target.result}" class="zoomable-img" style="width: 100%; height: 100%; object-fit: cover; border-radius: 4px; cursor:pointer;">
                                <button type="button" class="btn btn-danger btn-sm position-absolute rounded-circle btn-remove-img" data-idx="${i}" style="top:-5px; right:-5px; width:18px; height:18px; padding:0; line-height:10px; font-size:10px;">&times;</button>
                            </div>
                        `);
                    }
                    reader.readAsDataURL(files[i]);
                }
            }

            $(document).on('click', '.btn-remove-img', function() {
                let idx = $(this).data('idx');
                let currentFiles = document.getElementById('imageUploader').files;
                mainDt = new DataTransfer();
                for (let i = 0; i < currentFiles.length; i++) {
                    if (i !== idx) mainDt.items.add(currentFiles[i]);
                }
                document.getElementById('imageUploader').files = mainDt.files;
                renderImagePreviews();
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

            // 🟢 HELPER: LOAD INCHARGE (DEPENDENT) 🟢
            function loadEmployees(companyId, branchId, targetSelector) {
                if (!companyId) {
                    $(targetSelector).html('<option value="">Select Company First...</option>');
                    return;
                }
                $(targetSelector).html('<option value="">Loading...</option>');
                $.get('/api/v1/entry/employees', {
                    company_id: companyId,
                    branch_id: branchId
                }, res => {
                    let html = '<option value="">Search Employee...</option>';
                    (res.data || []).forEach(e => html +=
                        `<option value="${e.id}">${e.full_name} (${e.member_id})</option>`);
                    $(targetSelector).html(html);
                });
            }

            // 🟢 INITIAL LOADERS (INSERT FORM) 🟢
            function loadDropdowns() {
                $.get('/api/v1/stocks/search-companies', res => {
                    let html = '<option value="">Select Company...</option>';
                    (res.data || []).forEach(c => html +=
                        `<option value="${c.id}">${c.company_name}</option>`);
                    $('#company_id').html(html);
                });
                $.get('/api/v1/entry/stores', res => {
                    let html = '<option value="">Select Store...</option>';
                    (res.data || []).forEach(s => html += `<option value="${s.id}">${s.name}</option>`);
                    $('#purchase_store_id').html(html);
                });
                $.get('/api/v1/stocks/masters/dropdown-categories', res => {
                    let html = '<option value="">Select Category...</option>';
                    let list = Array.isArray(res.data || res) ? (res.data || res) : [];
                    list.forEach(c => html += `<option value="${c.id}">${c.name}</option>`);
                    $('#category_id, #qt_cat').html(html);
                });
            }
            loadDropdowns();

            // 🟢 INSERT FORM CASCADING LOGIC 🟢
            $('#company_id').change(function() {
                let compId = $(this).val();
                $('#branch_id').html('<option value="">Loading...</option>');
                $('#incharge_id').html('<option value="">Select Company First...</option>');
                if (compId) {
                    $.get('/api/v1/stocks/search-branches', {
                        company_id: compId
                    }, res => {
                        let html = '<option value="">Select Branch...</option>';
                        (res.data || []).forEach(b => html +=
                            `<option value="${b.id}">${b.branch_name}</option>`);
                        $('#branch_id').html(html);
                    });
                    loadEmployees(compId, '', '#incharge_id');
                }
            });

            $('#branch_id').change(function() {
                loadEmployees($('#company_id').val(), $(this).val(), '#incharge_id');
            });

            $('#category_id').change(function() {
                $('#brand_id').html('<option value="">Select Type First...</option>');
                if (!$(this).val()) return $('#type_id').html(
                    '<option value="">Select Category First...</option>');
                $('#type_id').html('<option value="">Loading...</option>');
                $.get(`/api/v1/entry/types/${$(this).val()}`, res => {
                    let html = '<option value="">Select Type...</option>';
                    (res.data || []).forEach(t => html +=
                        `<option value="${t.id}">${t.name}</option>`);
                    $('#type_id').html(html);
                });
            });

            $('#type_id').change(function() {
                if (!$(this).val()) return $('#brand_id').html(
                    '<option value="">Select Type First...</option>');
                $('#brand_id').html('<option value="">Loading...</option>');
                $.get(`/api/v1/entry/type-dependencies/${$(this).val()}`, res => {
                    let bHtml = '<option value="">Select Brand...</option>';
                    (res.brands || res.data || []).forEach(b => bHtml +=
                        `<option value="${b.id}">${b.name}</option>`);
                    $('#brand_id').html(bHtml);

                    let attrWrapper = $('#dynamicAttributesWrapper');
                    let attrRow = $('#dynamicAttributesRow');
                    if ((res.attributes || []).length > 0) {
                        let aHtml = '';
                        res.attributes.forEach(attr => {
                            // 🟢 Select2 with Tags (Typing capability)
                            aHtml +=
                                `<div class="col-md-3"><label class="form-label small fw-bold">${attr.name}</label><select class="form-select select2-dynamic-attr" name="attributes[${attr.id}]"><option value="">Select or Type...</option>`;
                            (attr.options || []).forEach(opt => {
                                aHtml +=
                                    `<option value="${opt.id}">${opt.value}</option>`;
                            });
                            aHtml += `</select></div>`;
                        });
                        attrRow.html(aHtml);
                        attrWrapper.slideDown();

                        // 🔥 Yahan Tags:true on kar diya hai manual type karne ke liye 🔥
                        $('.select2-dynamic-attr').select2({
                            theme: 'bootstrap-5',
                            width: '100%',
                            tags: true,
                            createTag: function(params) {
                                var term = $.trim(params.term);
                                if (term === '') {
                                    return null;
                                }
                                return {
                                    id: term,
                                    text: term,
                                    newTag: true
                                }
                            }
                        });
                    } else {
                        attrWrapper.slideUp();
                        attrRow.empty();
                    }
                });
            });

            // 🟢 EDIT FORM CASCADING LOGIC 🟢
            $('#edit_company_id').off('change').on('change', function(e) {
                if (e.originalEvent === undefined) return; // Prevent AJAX during autofill
                let compId = $(this).val();
                $('#edit_branch_id').html('<option value="">Loading...</option>');
                $('#edit_incharge_id').html('<option value="">Select Company First...</option>');
                if (compId) {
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
                        company_id: compId
                    }, res => {
                        let html = '<option value="">Search Employee...</option>';
                        (res.data || []).forEach(emp => html +=
                            `<option value="${emp.id}">${emp.full_name} (${emp.member_id})</option>`
                            );
                        $('#edit_incharge_id').html(html).trigger('change.select2');
                    });
                }
            });

            $('#edit_branch_id').off('change').on('change', function(e) {
                if (e.originalEvent === undefined) return;
                let compId = $('#edit_company_id').val();
                let branchId = $(this).val();
                if (compId) {
                    $('#edit_incharge_id').html('<option value="">Loading...</option>');
                    $.get('/api/v1/entry/employees', {
                        company_id: compId,
                        branch_id: branchId
                    }, res => {
                        let html = '<option value="">Search Employee...</option>';
                        (res.data || []).forEach(emp => html +=
                            `<option value="${emp.id}">${emp.full_name} (${emp.member_id})</option>`
                            );
                        $('#edit_incharge_id').html(html).trigger('change.select2');
                    });
                }
            });

            $('#edit_category_id').off('change').on('change', function(e) {
                if (e.originalEvent === undefined) return;
                let catId = $(this).val();
                $('#edit_type_id').html('<option value="">Loading...</option>');
                $('#edit_brand_id').html('<option value="">Select Type First...</option>');
                if (catId) {
                    $.get(`/api/v1/entry/types/${catId}`, res => {
                        let html = '<option value="">Select Type...</option>';
                        (res.data || []).forEach(t => html +=
                            `<option value="${t.id}">${t.name}</option>`);
                        $('#edit_type_id').html(html).trigger('change.select2');
                    });
                }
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

            // 🟢 HELPER: RENDER EDIT ATTRIBUTES WITH SAVED DATA 🟢
            function renderEditAttributes(attributesFromApi, savedValues = []) {
                let attrWrapper = $('#editDynamicAttributesWrapper');
                let attrRow = $('#editDynamicAttributesRow');

                if ((attributesFromApi || []).length > 0) {
                    let aHtml = '';
                    attributesFromApi.forEach(attr => {
                        // Check if we have a saved value for this attribute from DB
                        let savedOptId = '';
                        if (savedValues && savedValues.length > 0) {
                            let savedAttr = savedValues.find(x => x.attribute_id == attr.id);
                            if (savedAttr) savedOptId = savedAttr.attribute_option_id;
                        }

                        aHtml +=
                            `<div class="col-md-3"><label class="form-label small fw-bold">${attr.name}</label><select class="form-select select2-edit-dynamic-attr" name="attributes[${attr.id}]"><option value="">Select or Type...</option>`;

                        let optionExists = false;
                        (attr.options || []).forEach(opt => {
                            let isSelected = (opt.id == savedOptId) ? 'selected' : '';
                            if (isSelected) optionExists = true;
                            aHtml +=
                            `<option value="${opt.id}" ${isSelected}>${opt.value}</option>`;
                        });

                        // If user typed custom text previously, add it manually to dropdown so it selects properly
                        if (savedOptId && !optionExists) {
                            let savedAttrData = savedValues.find(x => x.attribute_id == attr.id);
                            let valText = savedAttrData?.option?.value || savedAttrData?.value ||
                            savedOptId;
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
                        createTag: function(params) {
                            var term = $.trim(params.term);
                            if (term === '') {
                                return null;
                            }
                            return {
                                id: term,
                                text: term,
                                newTag: true
                            }
                        }
                    });
                } else {
                    attrWrapper.slideUp();
                    attrRow.empty();
                }
            }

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
                let row = todayTable.rows().data().toArray().find(x => x.id == id);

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
                        $('#edit_company_id').html(h);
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
                            $('#edit_branch_id').html(h);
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
                            $('#edit_incharge_id').html(h);
                        });
                    }
                    $.get('/api/v1/entry/stores', res => {
                        let h = '<option value="">Select Store...</option>';
                        (res.data || []).forEach(s => {
                            h +=
                            `<option value="${s.id}" ${s.id == row.purchase_store_id ? 'selected' : ''}>${s.name}</option>`;
                        });
                        $('#edit_purchase_store_id').html(h);
                    });
                    $.get('/api/v1/stocks/masters/dropdown-categories', res => {
                        let h = '<option value="">Select Category...</option>';
                        let list = Array.isArray(res.data || res) ? (res.data || res) : [];
                        list.forEach(c => {
                            h +=
                            `<option value="${c.id}" ${c.id == row.category_id ? 'selected' : ''}>${c.name}</option>`;
                        });
                        $('#edit_category_id').html(h);
                    });
                    if (row.category_id) {
                        $.get(`/api/v1/entry/types/${row.category_id}`, res => {
                            let h = '<option value="">Select Type...</option>';
                            (res.data || []).forEach(t => {
                                h +=
                                `<option value="${t.id}" ${t.id == row.type_id ? 'selected' : ''}>${t.name}</option>`;
                            });
                            $('#edit_type_id').html(h);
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

                    // 3. Images Setup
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
                        todayTable.draw(false);
                        btn.prop('disabled', false).html(origHtml);
                    },
                    error: function(err) {
                        btn.prop('disabled', false).html(origHtml);
                        Swal.fire('Error', err.responseJSON?.message ||
                            'Failed to update entry', 'error');
                    }
                });
            });

            // 🟢 INSERT SUBMIT 🟢
            $('#stockEntryForm').submit(function(e) {
                e.preventDefault();
                let btn = $('#btnSaveEntry');
                let orig = btn.html();
                btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Processing...');
                let formData = new FormData(this);
                $.ajax({
                    url: '/api/v1/entry/store',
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
                        $('#stockEntryForm')[0].reset();
                        $('.select2-setup').val('').trigger('change');
                        $('#dynamicAttributesWrapper').slideUp();
                        $('#imagePreviewContainer').empty();
                        mainDt = new DataTransfer();
                        todayTable.draw();
                        btn.prop('disabled', false).html(orig);
                    },
                    error: function(err) {
                        btn.prop('disabled', false).html(orig);
                        Swal.fire('Error', err.responseJSON?.message || 'Check fields',
                        'error');
                    }
                });
            });

            // 🟢 QUICK ADD CALLS 🟢
            function handleQuickAdd(formId, modalId, url, data, successCallback) {
                $(formId).submit(function(e) {
                    e.preventDefault();
                    let btn = $(this).find('button');
                    btn.prop('disabled', true);
                    $.post(url, data(), function(res) {
                        Swal.fire({
                            toast: true,
                            position: 'top-end',
                            icon: 'success',
                            title: 'Added',
                            showConfirmButton: false,
                            timer: 1500
                        });
                        $(formId)[0].reset();
                        $(modalId).modal('hide');
                        successCallback(res.data);
                        btn.prop('disabled', false);
                    }).fail(err => {
                        btn.prop('disabled', false);
                        Swal.fire('Error', 'Failed', 'error');
                    });
                });
            }

            handleQuickAdd('#formQuickStore', '#modalQuickStore', '/api/v1/entry/quick-add/store', () => ({
                name: $('#qs_name').val(),
                address: $('#qs_address').val()
            }), (data) => {
                loadDropdowns();
                setTimeout(() => $('#purchase_store_id').val(data.id).trigger('change'), 500);
            });
            handleQuickAdd('#formQuickCategory', '#modalQuickCategory', '/api/v1/entry/quick-add/category', () => ({
                name: $('#qc_name').val()
            }), (data) => {
                loadDropdowns();
                setTimeout(() => $('#category_id').val(data.id).trigger('change'), 500);
            });
            handleQuickAdd('#formQuickType', '#modalQuickType', '/api/v1/entry/quick-add/type', () => ({
                category_id: $('#qt_cat').val(),
                name: $('#qt_name').val()
            }), (data) => {
                $('#category_id').trigger('change');
                setTimeout(() => $('#type_id').val(data.id).trigger('change'), 800);
            });
            handleQuickAdd('#formQuickBrand', '#modalQuickBrand', '/api/v1/entry/quick-add/brand', () => ({
                type_id: $('#qb_type').val(),
                name: $('#qb_name').val()
            }), (data) => {
                $('#type_id').trigger('change');
                setTimeout(() => $('#brand_id').val(data.id).trigger('change'), 800);
            });

            $('#modalQuickType').on('show.bs.modal', function() {
                let catId = $('#category_id').val();
                if (catId) {
                    $('#qt_cat').html(
                        `<option value="${catId}" selected>${$('#category_id option:selected').text()}</option>`
                        );
                } else loadDropdowns();
            });
            $('#modalQuickBrand').on('show.bs.modal', function() {
                let typeId = $('#type_id').val();
                if (typeId) {
                    $('#qb_type').html(
                        `<option value="${typeId}" selected>${$('#type_id option:selected').text()}</option>`
                        );
                } else $('#qb_type').html('<option value="">Select Type First</option>');
            });

            // 🟢 DATATABLE INITIALIZATION 🟢
            todayTable = $('#todayTable').DataTable({
                language: {
                    infoFiltered: ""
                },
                processing: true,
                serverSide: true,
                searching: false,
                lengthChange: false,
                ajax: {
                    url: '/api/v1/entry/today',
                    type: "GET",
                    dataSrc: function(json) {
                        permissions = json.permissions;
                        return json.data;
                    }
                },
                columns: [{
                        data: 'id',
                        orderable: false,
                        render: d =>
                            `<input type="checkbox" class="form-check-input row-checkbox" value="${d}" ${selectedIds.has(d)?'checked':''}>`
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
                            let sn = r.serial_number ? `SN: ${r.serial_number}` : '';
                            let imei1 = r.imei1 ? ` | IMEI1: ${r.imei1}` : '';
                            return `<div class="d-flex align-items-center"><div class="position-relative me-2"><img src="${firstImg}" class="zoomable-img" style="width:45px; height:45px; object-fit:cover; border-radius:5px; cursor:pointer;">${badge}</div><div><strong>${d}</strong><br><small class="text-muted">${model}${sn}${imei1}</small></div></div>`;
                        }
                    },
                    {
                        data: 'category_id',
                        render: (d, t, r) => {
                            let c = r.category?.name || '-';
                            let ty = r.type?.name || '';
                            let b = r.brand?.name || '';
                            return `<span class="fw-bold text-primary">${c}</span><br><small class="text-muted">${ty} ${b ? '• '+b : ''}</small>`;
                        }
                    },
                    {
                        data: 'purchase_store_id',
                        render: (d, t, r) => {
                            let s = r.purchase_store?.name || '-';
                            return `<span class="badge bg-light text-dark border">Qty: ${r.total_quantity}</span><br><small class="text-muted"><i class="fas fa-store"></i> ${s}</small>`;
                        }
                    },
                    {
                        data: 'price',
                        render: (d, t, r) => {
                            let paid = r.paid_price ?
                                `<br><small class="text-success fw-bold">Paid: ₹${r.paid_price}</small>` :
                                '';
                            return `Unit: ₹${d} ${paid}`;
                        }
                    },
                    {
                        data: 'status',
                        render: d =>
                            `<span class="badge bg-${d==='active'?'success':(d==='pending'?'warning text-dark':'danger')}">${d.toUpperCase()}</span>`
                    },
                    {
                        data: 'id',
                        orderable: false,
                        className: 'text-end',
                        render: (d, t, r) => {
                            let btns = '';
                            if (r.status === 'pending') {
                                if (permissions.can_appr) btns +=
                                    `<button class="btn btn-sm btn-success btn-action me-1" data-id="${d}" data-action="approve"><i class="fas fa-check"></i></button>`;
                                if (permissions.can_rej) btns +=
                                    `<button class="btn btn-sm btn-danger btn-action me-1" data-id="${d}" data-action="reject"><i class="fas fa-times"></i></button>`;
                            }
                            if (permissions.can_edit) btns +=
                                `<button class="btn btn-sm btn-light text-primary btn-edit me-1" data-id="${d}"><i class="fas fa-edit"></i></button>`;
                            if (permissions.can_delete) btns +=
                                `<button class="btn btn-sm btn-light text-danger btn-delete" data-id="${d}"><i class="fas fa-trash"></i></button>`;
                            return btns || '-';
                        }
                    }
                ],
                drawCallback: function() {
                    let data = this.api().rows({
                        page: 'current'
                    }).data().toArray();
                    let html = data.length === 0 ?
                        '<div class="text-center text-muted">No entries today</div>' : '';
                    data.forEach(r => {
                        let images = [];
                        try {
                            images = typeof r.images === 'string' ? JSON.parse(r.images) : (r
                                .images || []);
                        } catch (e) {}
                        let firstImg = images.length > 0 ? `/${images[0]}` :
                            'https://via.placeholder.com/40';
                        let checked = selectedIds.has(r.id) ? 'checked' : '';
                        let btns = '';
                        if (r.status === 'pending') {
                            if (permissions.can_appr) btns +=
                                `<button class="btn btn-sm btn-success btn-action me-1" data-id="${r.id}" data-action="approve">Approve</button>`;
                            if (permissions.can_rej) btns +=
                                `<button class="btn btn-sm btn-danger btn-action me-1" data-id="${r.id}" data-action="reject">Reject</button>`;
                        }
                        if (permissions.can_edit) btns +=
                            `<button class="btn btn-sm btn-outline-primary btn-edit me-1" data-id="${r.id}">Edit</button>`;
                        if (permissions.can_delete) btns +=
                            `<button class="btn btn-sm btn-outline-danger btn-delete" data-id="${r.id}">Delete</button>`;

                        let imgGrid = '';
                        if (images.length > 0) {
                            imgGrid = '<div class="d-flex gap-1 mt-2 mb-2 overflow-auto">';
                            images.forEach(img => {
                                imgGrid +=
                                    `<img src="/${img}" class="zoomable-img" style="width: 45px; height: 45px; object-fit: cover; border-radius: 4px; border: 1px solid #ddd; cursor:pointer;">`;
                            });
                            imgGrid += '</div>';
                        }

                        html += `
                        <div class="stock-card">
                            <input type="checkbox" class="form-check-input row-checkbox card-checkbox" value="${r.id}" ${checked}>
                            <div class="d-flex align-items-center mb-2"><img src="${firstImg}" class="zoomable-img" style="width:40px; height:40px; object-fit:cover; border-radius:5px; margin-right:10px; cursor:pointer;"><div><h6 class="fw-bold mb-0">${r.item_name}</h6><small class="text-muted">${r.model_number ? 'M: '+r.model_number : ''} ${r.imei1 ? '| I1: '+r.imei1 : ''}</small></div></div>
                            ${imgGrid}
                            <div class="small text-muted mb-1">Qty: ${r.total_quantity} | Store: ${r.purchase_store?.name || '-'}</div>
                            <div class="d-flex justify-content-between mb-2 small"><span>Unit: ₹${r.price}</span> <span class="text-success fw-bold">Paid: ₹${r.paid_price||'0.00'}</span></div>
                            <div class="mb-2"><span class="badge bg-${r.status==='active'?'success':(r.status==='pending'?'warning text-dark':'danger')}">${r.status.toUpperCase()}</span></div>
                            <div class="stock-card-actions">${btns}</div>
                        </div>`;
                    });
                    $('#mobileCards').html(html);
                    syncCheckboxes();
                }
            });

            $(document).on('change', '.row-checkbox', function() {
                let id = parseInt($(this).val());
                $(this).is(':checked') ? selectedIds.add(id) : selectedIds.delete(id);
                syncCheckboxes();
            });
            $('.select-all-desktop, .select-all-mobile').change(function() {
                let isChecked = $(this).is(':checked');
                $('.row-checkbox').each(function() {
                    let id = parseInt($(this).val());
                    isChecked ? selectedIds.add(id) : selectedIds.delete(id);
                });
                syncCheckboxes();
            });
            $('#btnClearSelection').click(() => {
                selectedIds.clear();
                syncCheckboxes();
            });

            $('#btnBulkDelete').click(function() {
                let ids = Array.from(selectedIds);
                Swal.fire({
                    title: 'Delete Selected?',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#d33',
                    confirmButtonText: 'Yes, delete!'
                }).then((res) => {
                    if (res.isConfirmed) {
                        $.post('/api/v1/entry/bulk-delete', {
                            ids: ids
                        }, function(res) {
                            Swal.fire('Deleted!', res.message, 'success');
                            selectedIds.clear();
                            syncCheckboxes();
                            todayTable.draw(false);
                        }).fail(() => Swal.fire('Error', 'Failed to delete', 'error'));
                    }
                });
            });

            function syncCheckboxes() {
                $('.row-checkbox').each(function() {
                    $(this).prop('checked', selectedIds.has(parseInt($(this).val())));
                });
                let count = selectedIds.size;
                $('#selectedCount').text(count);
                if (count > 0) $('#floatingActionBar').css('display', 'flex');
                else $('#floatingActionBar').css('display', 'none');
                let total = $('.row-checkbox').length;
                $('.select-all-desktop, .select-all-mobile').prop('checked', total > 0 && total === count);
            }
            $(document).on('click', '.btn-delete', function() {
                let id = $(this).data('id');
                Swal.fire({
                    title: 'Delete Entry?',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#d33'
                }).then((res) => {
                    if (res.isConfirmed) {
                        $.post('/api/v1/entry/bulk-delete', {
                            ids: [id]
                        }, () => {
                            Swal.fire('Deleted!', '', 'success');
                            todayTable.draw(false);
                        });
                    }
                });
            });
            $(document).on('click', '.btn-action', function() {
                let id = $(this).data('id');
                let action = $(this).data('action');
                $.post(`/api/v1/entry/${id}/status`, {
                    action: action
                }, res => {
                    Swal.fire({
                        toast: true,
                        position: 'top-end',
                        icon: 'success',
                        title: res.message,
                        showConfirmButton: false,
                        timer: 1500
                    });
                    todayTable.draw(false);
                });
            });
        });
    </script>
@endpush
