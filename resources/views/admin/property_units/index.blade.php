@extends('layout.app')

@section('content')
    <div class="container-fluid">
        <div class="row mb-3 align-items-center">
            <div class="col-md-5">
                <h4 class="mb-0"><i class="fas fa-home text-brand-primary"></i> Property Units / Plots</h4>
            </div>
            <div class="col-md-7 text-md-end mt-2 mt-md-0 d-flex gap-2 justify-content-md-end flex-wrap">
                <button class="btn btn-success secured-item" data-permission="p_unit_export" id="exportBtn"><i
                        class="fas fa-file-excel"></i> Export</button>
                <button class="btn btn-info secured-item text-white" data-permission="p_unit_print" id="printBtn"><i
                        class="fas fa-print"></i> Print</button>

                <button class="btn btn-dark" onclick="openVisualBuilder()"><i
                        class="fas fa-map-marked-alt text-warning"></i> Open Map Builder</button>
                <button class="btn btn-dark" onclick="openMasterMap()"><i class="fas fa-map text-success"></i> View Master
                    Map</button>

                <button class="btn btn-primary secured-item" data-permission="p_unit_add_direct"
                    onclick="openModal('direct')"><i class="fas fa-plus"></i> Add Unit Manually</button>
                <button class="btn btn-warning secured-item" data-permission="p_unit_add_request"
                    onclick="openModal('request')"><i class="fas fa-paper-plane"></i> Request</button>
                <button class="btn btn-danger secured-item" data-permission="p_unit_delete" id="bulkDeleteBtn"
                    style="display:none;"><i class="fas fa-trash"></i> Delete Selected</button>
            </div>
        </div>

        <!-- Data Table -->
        <div class="card shadow-sm border-0 d-none d-md-block">
            <div class="card-body">
                <table class="table table-hover table-bordered w-100" id="propertyUnitsTable">
                    <thead class="table-light">
                        <tr>
                            <th width="5%"><input type="checkbox" id="selectAll"></th>
                            <th>Unit Number</th>
                            <th>Company Name</th>
                            <th>Project & Phase</th>
                            <th>Category / Area</th>
                            <th>Additional Charges</th>
                            <th>Availability</th>
                            <th>Status</th>
                            <th width="12%">Actions</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
        </div>

        <div class="d-md-none mt-3" id="mobileCardsContainer"></div>
        <div class="position-fixed bottom-0 start-50 translate-middle-x mb-5 pb-4 z-3" id="mobileFloatingAction"
            style="display: none; width: max-content;">
            <button class="btn btn-danger rounded-pill shadow-lg secured-item px-4" data-permission="p_unit_delete"
                id="mobileBulkDeleteBtn"><i class="fas fa-trash me-2"></i> Delete (<span
                    id="mobileSelectedCount">0</span>)</button>
        </div>
    </div>

    <!-- ============================================================== -->
    <!-- 🟢 STANDARD FORM MODAL (MANUAL ENTRY) 🟢 -->
    <!-- ============================================================== -->
    <div class="modal fade" id="propertyUnitModal" tabindex="-1" data-bs-backdrop="static">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <form id="propertyUnitForm">
                    <div class="modal-header">
                        <h5 class="modal-title" id="modalTitle">Add Unit</h5><button type="button" class="btn-close"
                            data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" id="edit_id" name="id">

                        <div id="scopeContainer" class="row">
                            <div class="col-md-6 mb-3 secured-item" data-permission="public" id="companyWrapper"
                                style="display:none;">
                                <label class="form-label mb-0">Company</label>
                                <select class="form-control select2-modal" id="company_id" name="company_id"
                                    style="width:100%;"></select>
                            </div>
                            <div class="col-md-6 mb-3 secured-item" data-permission="public" id="branchWrapper"
                                style="display:none;">
                                <label class="form-label mb-0">Branch</label>
                                <select class="form-control select2-modal" id="branch_id" name="branch_id"
                                    style="width:100%;"></select>
                            </div>
                            <div class="col-md-12 mb-3 secured-item" data-permission="public" id="projectWrapper"
                                style="display:none;">
                                <label class="form-label mb-0">Project</label>
                                <!-- 👈 FIX: yahan name="project_id" add kiya gaya hai -->
                                <select class="form-control select2-modal" id="project_id" name="project_id"
                                    style="width:100%;"></select>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label mb-0">Phase</label>
                                <select class="form-control select2-modal" id="phase_id" style="width:100%;"></select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label mb-0">Property Type</label>
                                <select class="form-control select2-modal" id="property_type_id"
                                    style="width:100%;"></select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label mb-0">Category</label>
                                <select class="form-control select2-modal" id="property_category_id"
                                    style="width:100%;"></select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label mb-0">Area <span class="text-danger">*</span></label>
                                <select class="form-control select2-modal" id="property_area_id" name="property_area_id"
                                    required style="width:100%;"></select>
                            </div>
                        </div>

                        <hr>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Entity Type <span class="text-danger">*</span></label>
                                <select class="form-control select2-modal" id="entity_type" name="entity_type" required
                                    style="width:100%;">
                                    <option value="">Select Type</option>
                                    <!-- Options will be populated by API -->
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Unit / Plot Number <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="unit_number" name="unit_number"
                                    placeholder="e.g., Plot-101" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Additional Facing Charges</label>
                                <select class="form-control select2-modal" id="charge_ids" name="charge_ids[]"
                                    multiple="multiple" style="width:100%;"></select>
                            </div>
                        </div>

                        <h6 class="mt-2 fw-bold border-bottom pb-2">Boundaries (JSON Logic)</h6>
                        <div class="row">
                            <div class="col-md-3 mb-3">
                                <label class="form-label">East</label>
                                <input type="text" class="form-control" id="bound_east" name="boundaries[east]"
                                    placeholder="e.g., Road 30ft">
                            </div>
                            <div class="col-md-3 mb-3">
                                <label class="form-label">West</label>
                                <input type="text" class="form-control" id="bound_west" name="boundaries[west]"
                                    placeholder="e.g., Plot 102">
                            </div>
                            <div class="col-md-3 mb-3">
                                <label class="form-label">North</label>
                                <input type="text" class="form-control" id="bound_north" name="boundaries[north]"
                                    placeholder="e.g., Park">
                            </div>
                            <div class="col-md-3 mb-3">
                                <label class="form-label">South</label>
                                <input type="text" class="form-control" id="bound_south" name="boundaries[south]"
                                    placeholder="e.g., Main Road">
                            </div>
                        </div>
                        <div class="mb-3 mt-2" id="statusWrapper" style="display: none;">
                            <label class="form-label">Status <span class="text-danger">*</span></label>
                            <select class="form-select" id="status" name="status">
                                <option value="active">Active</option>
                                <option value="inactive">Inactive</option>
                                <option value="pending">Pending</option>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer"><button type="button" class="btn btn-secondary"
                            data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-primary"
                            id="saveBtn">Save</button></div>
                </form>
            </div>
        </div>
    </div>

    <!-- ============================================================== -->
    <!-- 🟢 VISUAL MAP BUILDER MODAL (Full Screen) 🟢 -->
    <!-- ============================================================== -->
    <div class="modal fade" id="mapBuilderModal" tabindex="-1" aria-hidden="true" data-bs-backdrop="static">
        <div class="modal-dialog modal-fullscreen">
            <div class="modal-content bg-light">
                <div class="modal-header bg-dark text-white py-2">
                    <h5 class="modal-title"><i class="fas fa-map-marked-alt text-warning"></i> Visual Layout Builder <span
                            id="builderPhaseName" class="fs-6 ms-2 text-info"></span></h5>
                    <div>
                        <button class="btn btn-sm btn-outline-info me-3" onclick="addCompass()"><i
                                class="fas fa-compass"></i> Add Compass</button>
                        {{-- <button class="btn btn-sm btn-outline-warning me-3" onclick="saveLayoutAsImage()"><i
                                class="fas fa-camera"></i> Save as Base Map</button> --}}
                        <button class="btn btn-sm btn-outline-light me-2" onclick="activateDrawMode()"><i
                                class="fas fa-draw-polygon"></i> Draw Custom Shape</button>
                        <button class="btn btn-sm btn-outline-light me-2" onclick="activateSelectMode()"><i
                                class="fas fa-hand-pointer"></i> Select/Move</button>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"
                            aria-label="Close"></button>
                    </div>
                </div>

                <div class="bg-white p-2 border-bottom d-flex gap-2 align-items-end flex-wrap" id="shapeGeneratorTool">
                    <div>
                        <label class="small text-muted mb-0">Auto Shape</label>
                        <select id="gen_shape" class="form-select form-select-sm">
                            <option value="rectangle">Rectangle / Square</option>
                            <option value="polygon">Custom Polygon (Draw)</option>
                        </select>
                    </div>
                    <div class="gen-rect-inputs">
                        <label class="small text-muted mb-0">Width (L)</label>
                        <input type="number" id="gen_w" class="form-control form-control-sm" placeholder="Width"
                            value="50" style="width: 70px;">
                    </div>
                    <div class="gen-rect-inputs">
                        <label class="small text-muted mb-0">Height (B)</label>
                        <input type="number" id="gen_h" class="form-control form-control-sm" placeholder="Height"
                            value="100" style="width: 70px;">
                    </div>
                    <div class="gen-rect-inputs">
                        <label class="small text-muted mb-0">Qty</label>
                        <input type="number" id="gen_qty" class="form-control form-control-sm" placeholder="Qty"
                            value="1" style="width: 60px;">
                    </div>
                    <div>
                        <button class="btn btn-sm btn-primary" onclick="generateShapes()"><i class="fas fa-magic"></i>
                            Generate</button>
                    </div>

                    <!-- 🔥 NAYA: Copy / Paste Buttons 🔥 -->
                    <div class="border-start ps-2 ms-1 d-flex gap-1">
                        <button class="btn btn-sm btn-outline-secondary fw-bold" onclick="copyEntity()"
                            title="Copy (Ctrl+C)"><i class="fas fa-copy"></i> Copy</button>
                        <button class="btn btn-sm btn-outline-secondary fw-bold" onclick="pasteEntity()"
                            title="Paste (Ctrl+V)"><i class="fas fa-paste"></i> Paste</button>
                    </div>

                    <div class="ms-auto d-flex gap-2 align-items-end border-start ps-3">
                        <div>
                            <label class="small text-muted mb-0">Canvas Width</label>
                            <input type="number" id="map_w" class="form-control form-control-sm border-info"
                                value="2000" style="width: 80px;">
                        </div>
                        <div>
                            <label class="small text-muted mb-0">Canvas Height</label>
                            <input type="number" id="map_h" class="form-control form-control-sm border-info"
                                value="1500" style="width: 80px;">
                        </div>
                        <div>
                            <button class="btn btn-sm btn-outline-info" onclick="resizeArtboard()"><i
                                    class="fas fa-expand-arrows-alt"></i> Update Size</button>
                        </div>
                    </div>
                </div>

                <div class="modal-body p-0 d-flex overflow-hidden">
                    <div class="flex-grow-1 position-relative" id="canvasContainer"
                        style="overflow: auto; background: #d6d8db; cursor: crosshair;">
                        <canvas id="mapCanvas"></canvas>

                        <div class="position-absolute bottom-0 start-0 m-3 bg-white p-2 rounded shadow border"
                            style="z-index: 10; opacity: 0.95; font-size: 11px;">
                            <h6 class="fw-bold mb-2 border-bottom pb-1" style="font-size: 12px;">Map Legend</h6>
                            <div class="d-flex align-items-center mb-1"><span class="border me-2"
                                    style="width:15px; height:15px; background:rgba(255, 255, 255, 1); border-color:#28a745 !important;"></span>
                                Residential Plot</div>
                            <div class="d-flex align-items-center mb-1"><span class="border me-2"
                                    style="width:15px; height:15px; background:rgba(255, 193, 7, 1); border-color:#e0a800 !important;"></span>
                                Commercial</div>
                            <div class="d-flex align-items-center mb-1"><span class="border me-2"
                                    style="width:15px; height:15px; background:rgba(100, 100, 100, 1); border-color:#000000 !important;"></span>
                                Road</div>
                            <div class="d-flex align-items-center mb-1"><span class="border me-2"
                                    style="width:15px; height:15px; background:rgba(40, 167, 69, 1); border-color:#1e7e34 !important;"></span>
                                Park / Garden</div>
                            <div class="d-flex align-items-center mb-1"><span class="border me-2"
                                    style="width:15px; height:15px; background:rgba(253, 126, 20, 1); border-color:#d39e00 !important;"></span>
                                Temple</div>
                            <div class="d-flex align-items-center mb-1"><span class="border me-2"
                                    style="width:15px; height:15px; background:rgba(32, 201, 151, 1); border-color:#17a2b8 !important;"></span>
                                Mosque</div>
                            <div class="d-flex align-items-center"><span class="border me-2"
                                    style="width:15px; height:15px; background:rgba(220, 220, 220, 1); border-style:dashed !important;"></span>
                                Future Extension</div>
                        </div>
                    </div>

                    <div class="bg-white border-start shadow-sm p-3" style="width: 350px; overflow-y: auto;"
                        id="builderRightPanel">
                        <h6 class="fw-bold border-bottom pb-2 mb-3">Entity Properties</h6>

                        <form id="visualUnitForm" style="display:none;">
                            <input type="hidden" id="v_edit_id" name="v_edit_id">
                            <input type="hidden" id="v_map_coordinates" name="map_coordinates">

                            <div class="mb-2">
                                <label class="form-label small fw-bold mb-1">Entity Type <span
                                        class="text-danger">*</span></label>
                                <select class="form-select form-select-sm" id="v_entity_type" name="entity_type" required
                                    onchange="toggleEntityFields()">
                                    <option value="">Loading...</option>
                                </select>
                            </div>

                            <div class="mb-2">
                                <label class="form-label small fw-bold mb-1" id="lbl_unit_number">Plot No / Name <span
                                        class="text-danger">*</span></label>
                                <input type="text" class="form-control form-control-sm" id="v_unit_number"
                                    name="unit_number" placeholder="e.g., Plot-156 or 30ft Road" required>
                            </div>

                            <div class="p-2 mb-2 rounded bg-light border">
                                <h6 class="fw-bold border-bottom pb-1 small mb-2 text-primary"><i
                                        class="fas fa-paint-brush"></i> Appearance</h6>
                                <div class="row g-1">
                                    <div class="col-4">
                                        <label class="form-label small fw-bold mb-0">Angle(°)</label>
                                        <input type="number" class="form-control form-control-sm px-1" id="v_text_angle"
                                            name="boundaries[text_angle]" placeholder="0" value="0">
                                    </div>
                                    <div class="col-4">
                                        <label class="form-label small fw-bold mb-0">Font Sz</label>
                                        <input type="number" class="form-control form-control-sm px-1" id="v_text_size"
                                            name="boundaries[text_size]" placeholder="16" value="50">
                                    </div>
                                    <div class="col-4 text-center">
                                        <label class="form-label small fw-bold mb-0">Bg Col</label>
                                        <input type="color"
                                            class="form-control form-control-sm form-control-color w-100 p-0 m-0"
                                            id="v_custom_color" name="boundaries[color]" value="#ffffff"
                                            style="height: 28px;">
                                    </div>
                                    <div class="col-12 mt-2">
                                        <label class="form-label small fw-bold mb-0">Text Color</label>
                                        <input type="color"
                                            class="form-control form-control-sm form-control-color w-100 p-0 m-0"
                                            id="v_text_color" name="boundaries[text_color]" value="#000000"
                                            style="height: 28px;">
                                    </div>
                                </div>
                                <button type="button" class="btn btn-sm btn-outline-secondary mt-2 w-100 fw-bold"
                                    onclick="applyColorToAllUnsaved()">
                                    <i class="fas fa-fill-drip"></i> Apply Color to All Unsaved Shapes
                                </button>
                            </div>

                            <div id="plotOnlyFields">
                                <div class="mb-2 p-2 bg-light border rounded">
                                    <label class="form-label small fw-bold mb-0">Select Existing Area</label>
                                    <select class="form-select form-select-sm" id="v_property_area_id"
                                        name="property_area_id"></select>

                                    <div class="form-check mt-2 border-top pt-1">
                                        <input class="form-check-input" type="checkbox" id="v_create_new_area"
                                            name="create_new_area" value="1">
                                        <label class="form-check-label small fw-bold text-primary"
                                            for="v_create_new_area">Create Custom Area</label>
                                    </div>

                                    <div id="v_new_area_fields" style="display: none;" class="mt-2">
                                        <label class="small text-muted mb-0">Select Category <span
                                                class="text-danger">*</span></label>
                                        <select class="form-select form-select-sm mb-1" id="v_new_category_id"
                                            name="new_category_id"></select>

                                        <div class="row g-1">
                                            <div class="col-4">
                                                <label class="small text-muted mb-0">Front</label>
                                                <input type="number" step="0.01"
                                                    class="form-control form-control-sm v-calc-area" id="v_new_front"
                                                    name="new_front">
                                            </div>
                                            <div class="col-4">
                                                <label class="small text-muted mb-0">Length</label>
                                                <input type="number" step="0.01"
                                                    class="form-control form-control-sm v-calc-area" id="v_new_length"
                                                    name="new_length">
                                            </div>
                                            <div class="col-4">
                                                <label class="small text-muted mb-0">Total (SqFt)</label>
                                                <input type="text" class="form-control form-control-sm bg-white"
                                                    id="v_new_total" readonly tabindex="-1">
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="mb-2">
                                    <label class="form-label small fw-bold mb-0">Additional Charges</label>
                                    <select class="form-select form-select-sm select2-builder" id="v_charge_ids"
                                        name="charge_ids[]" multiple="multiple" style="width:100%;"></select>
                                </div>

                                <h6 class="mt-3 fw-bold border-bottom pb-1 small">Boundaries</h6>
                                <div class="row g-1">
                                    <div class="col-6 mb-1"><input type="text" class="form-control form-control-sm"
                                            id="v_bound_east" name="boundaries[east]" placeholder="East"></div>
                                    <div class="col-6 mb-1"><input type="text" class="form-control form-control-sm"
                                            id="v_bound_west" name="boundaries[west]" placeholder="West"></div>
                                    <div class="col-6 mb-1"><input type="text" class="form-control form-control-sm"
                                            id="v_bound_north" name="boundaries[north]" placeholder="North"></div>
                                    <div class="col-6 mb-1"><input type="text" class="form-control form-control-sm"
                                            id="v_bound_south" name="boundaries[south]" placeholder="South"></div>
                                </div>
                            </div>

                            <div class="mt-3 d-grid gap-2">
                                <button type="submit" class="btn btn-primary btn-sm"><i class="fas fa-save"></i> Save to
                                    Map</button>
                                <button type="button" class="btn btn-outline-danger btn-sm"
                                    onclick="deleteSelectedShape()"><i class="fas fa-trash"></i> Delete Shape</button>
                            </div>
                        </form>

                        <div id="instructionPanel" class="text-center mt-5 text-muted">
                            <i class="fas fa-mouse-pointer fs-1 mb-3"></i>
                            <p class="small">Use Auto-Shape or "Draw Custom Shape" to create boundaries.</p>
                            <p class="small text-danger fw-bold mt-3 border-top pt-2">
                                <i class="fas fa-search-plus"></i> Mouse Wheel to Zoom <br>
                                <i class="fas fa-arrows-alt"></i> 'ALT' Key + Drag to Move Map
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- ============================================================== -->
    <!-- 🟢 MASTER LAYOUT VIEWER MODAL (Read-Only) 🟢 -->
    <!-- ============================================================== -->
    <div class="modal fade" id="masterMapModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-fullscreen">
            <div class="modal-content bg-light">
                <div class="modal-header bg-primary text-white py-2">
                    <h5 class="modal-title"><i class="fas fa-map"></i> Master Layout Plan <span id="viewerPhaseName"
                            class="fs-6 ms-2 text-warning"></span></h5>
                    <div>
                        <span class="badge bg-success me-1">Available</span>
                        <span class="badge bg-danger me-1">Booked</span>
                        <span class="badge bg-warning text-dark me-3">Hold</span>

                        <!-- 🔥 NAYA: Print Map Button 🔥 -->
                        <button class="btn btn-sm btn-outline-light me-3" onclick="printViewerMap()"><i
                                class="fas fa-print"></i> Print Map</button>

                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"
                            aria-label="Close"></button>
                    </div>
                </div>
                <div class="modal-body p-0 d-flex overflow-hidden">
                    <div class="flex-grow-1 position-relative" id="viewerCanvasContainer"
                        style="overflow: auto; background: #e9ecef;">
                        <canvas id="viewerCanvas"></canvas>

                        <div class="position-absolute bottom-0 start-0 m-3 bg-white p-2 rounded shadow border"
                            style="z-index: 10; opacity: 0.95; font-size: 11px;">
                            <h6 class="fw-bold mb-2 border-bottom pb-1" style="font-size: 12px;">Map Legend</h6>
                            <div class="d-flex align-items-center mb-1"><span class="border me-2"
                                    style="width:15px; height:15px; background:rgba(255, 255, 255, 1); border-color:#28a745 !important;"></span>
                                Residential Plot</div>
                            <div class="d-flex align-items-center mb-1"><span class="border me-2"
                                    style="width:15px; height:15px; background:rgba(255, 193, 7, 1); border-color:#e0a800 !important;"></span>
                                Commercial</div>
                            <div class="d-flex align-items-center mb-1"><span class="border me-2"
                                    style="width:15px; height:15px; background:rgba(100, 100, 100, 1); border-color:#000000 !important;"></span>
                                Road</div>
                            <div class="d-flex align-items-center mb-1"><span class="border me-2"
                                    style="width:15px; height:15px; background:rgba(40, 167, 69, 1); border-color:#1e7e34 !important;"></span>
                                Park / Garden</div>
                            <div class="d-flex align-items-center mb-1"><span class="border me-2"
                                    style="width:15px; height:15px; background:rgba(253, 126, 20, 1); border-color:#d39e00 !important;"></span>
                                Temple</div>
                            <div class="d-flex align-items-center mb-1"><span class="border me-2"
                                    style="width:15px; height:15px; background:rgba(32, 201, 151, 1); border-color:#17a2b8 !important;"></span>
                                Mosque</div>
                            <div class="d-flex align-items-center"><span class="border me-2"
                                    style="width:15px; height:15px; background:rgba(220, 220, 220, 1); border-style:dashed !important;"></span>
                                Future Extension</div>
                        </div>
                    </div>

                    <div class="bg-white border-start shadow-sm p-3" style="width: 320px; display: none;"
                        id="viewerRightPanel">
                        <div class="text-center mb-3 pb-2 border-bottom">
                            <h4 id="vu_name" class="fw-bold text-primary mb-0"></h4>
                            <span id="vu_type" class="badge bg-secondary text-uppercase mt-1"></span>
                        </div>

                        <div id="vu_plot_details">
                            <p class="mb-2"><i class="fas fa-vector-square text-muted me-2"></i> <strong>Area:</strong>
                                <span id="vu_area"></span>
                            </p>
                            <p class="mb-2"><i class="fas fa-tags text-muted me-2"></i> <strong>Category:</strong> <span
                                    id="vu_category"></span></p>
                            <p class="mb-2"><i class="fas fa-rupee-sign text-muted me-2"></i> <strong>Charges:</strong>
                                <span id="vu_charges"></span>
                            </p>

                            <h6 class="mt-3 fw-bold border-bottom pb-1 small text-muted">Boundaries</h6>
                            <p class="mb-1 small"><strong>East:</strong> <span id="vu_east"></span></p>
                            <p class="mb-1 small"><strong>West:</strong> <span id="vu_west"></span></p>
                            <p class="mb-1 small"><strong>North:</strong> <span id="vu_north"></span></p>
                            <p class="mb-1 small"><strong>South:</strong> <span id="vu_south"></span></p>
                        </div>

                        <div class="mt-4 p-3 bg-light rounded text-center">
                            <h6 class="fw-bold mb-1">Availability</h6>
                            <h5 id="vu_status" class="mb-0 text-uppercase"></h5>
                        </div>
                    </div>

                    <div class="bg-white border-start shadow-sm p-3 d-flex align-items-center justify-content-center text-center"
                        style="width: 320px;" id="viewerPlaceholder">
                        <div class="text-muted">
                            <i class="fas fa-hand-pointer fs-1 mb-3"></i>
                            <p>Click on any plot, road, or park on the map to view its details here.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/fabric.js/5.3.1/fabric.min.js"></script>

    <script>
        // 🟢 1. GLOBAL VARIABLES & UTILITIES 🟢
        let table, globalContext = {},
            allPhasesData = [];
        let phaseEntitiesData = {};
        let phaseAreasData = [];
        let phaseCategoriesData = [];
        let canvas, isDrawing = false,
            currentPoints = [],
            activeLine, activeShape;
        let linesArray = [];
        let currentPhaseId = null;
        let viewerCanvas;

        // 🔥 NAYA: UNDO / REDO ENGINE VARIABLES 🔥
        let canvasHistoryState = [];
        let historyCurrent = -1;
        let isHistoryActing = false;

        const ENTITY_HEX_COLORS = {
            'plot': '#ffffff',
            'road': '#646464',
            'park': '#28a745',
            'temple': '#fd7e14',
            'mosque': '#20c997',
            'commercial': '#ffc107',
            'future_extension': '#dcdcdc'
        };

        function hexToRgba(hex, alpha) {
            if (!/^#[0-9A-F]{6}$/i.test(hex)) return hex;
            let r = parseInt(hex.slice(1, 3), 16),
                g = parseInt(hex.slice(3, 5), 16),
                b = parseInt(hex.slice(5, 7), 16);
            return `rgba(${r},${g},${b},${alpha})`;
        }

        // 🔥 NAYA: PUSH HISTORY FUNCTION 🔥
        window.pushHistory = function() {
            if (isHistoryActing || !canvas) return;
            let json = JSON.stringify(canvas.toJSON(['id', 'db_id', 'db_data', 'isNewGenerated', 'temp_custom_color',
                'temp_text_color', 'original_cx', 'original_cy', 'original_points', 'hasControls',
                'hasBorders', 'selectable', 'evented', 'lockUniScaling'
            ]));
            if (historyCurrent < canvasHistoryState.length - 1) {
                canvasHistoryState = canvasHistoryState.slice(0, historyCurrent + 1);
            }
            canvasHistoryState.push(json);
            historyCurrent++;
        }

        window.performUndo = function() {
            if (historyCurrent > 0) {
                isHistoryActing = true;
                historyCurrent--;
                canvas.loadFromJSON(canvasHistoryState[historyCurrent], function() {
                    canvas.renderAll();
                    isHistoryActing = false;
                    saveUnsavedProgress();
                });
            } else {
                Swal.fire({
                    toast: true,
                    position: 'top-end',
                    icon: 'info',
                    title: 'Nothing to undo',
                    showConfirmButton: false,
                    timer: 1000
                });
            }
        }

        window.performRedo = function() {
            if (historyCurrent < canvasHistoryState.length - 1) {
                isHistoryActing = true;
                historyCurrent++;
                canvas.loadFromJSON(canvasHistoryState[historyCurrent], function() {
                    canvas.renderAll();
                    isHistoryActing = false;
                    saveUnsavedProgress();
                });
            } else {
                Swal.fire({
                    toast: true,
                    position: 'top-end',
                    icon: 'info',
                    title: 'Nothing to redo',
                    showConfirmButton: false,
                    timer: 1000
                });
            }
        }

        // 🟢 AUTO-SAVE ENGINE FOR DRAFTS 🟢
        window.saveUnsavedProgress = function() {
            if (!canvas || !currentPhaseId) return;
            let unsaved = [];
            canvas.getObjects().forEach(o => {
                if (o.isNewGenerated || o.id === 'temp_new') {
                    unsaved.push({
                        type: o.type,
                        left: o.left,
                        top: o.top,
                        width: o.width,
                        height: o.height,
                        points: o.points,
                        fill: o.fill,
                        stroke: o.stroke,
                        strokeWidth: o.strokeWidth,
                        temp_custom_color: o.temp_custom_color,
                        temp_text_color: o.temp_text_color
                    });
                }
            });
            localStorage.setItem('map_draft_' + currentPhaseId, JSON.stringify(unsaved));
        }

        window.restoreUnsavedProgress = function() {
            let draft = localStorage.getItem('map_draft_' + currentPhaseId);
            if (draft) {
                let shapes = JSON.parse(draft);
                if (shapes.length > 0) {
                    shapes.forEach(s => {
                        if (s.type === 'rect') {
                            let rect = new fabric.Rect({
                                left: s.left,
                                top: s.top,
                                width: s.width,
                                height: s.height,
                                fill: s.fill,
                                stroke: s.stroke,
                                strokeWidth: s.strokeWidth,
                                hasBorders: true,
                                hasControls: true,
                                isNewGenerated: true,
                                objectCaching: false
                            });
                            rect.temp_custom_color = s.temp_custom_color;
                            rect.temp_text_color = s.temp_text_color;
                            canvas.add(rect);
                        } else if (s.type === 'polygon') {
                            let poly = new fabric.Polygon(s.points, {
                                left: s.left,
                                top: s.top,
                                fill: s.fill,
                                stroke: s.stroke,
                                strokeWidth: s.strokeWidth,
                                selectable: true,
                                hasControls: false,
                                hasBorders: true,
                                id: 'temp_new',
                                objectCaching: false
                            });
                            poly.temp_custom_color = s.temp_custom_color;
                            poly.temp_text_color = s.temp_text_color;
                            canvas.add(poly);
                        }
                    });
                    canvas.renderAll();
                    Swal.fire({
                        toast: true,
                        position: 'top-end',
                        icon: 'info',
                        title: 'Unsaved Draft Restored!',
                        showConfirmButton: false,
                        timer: 3500
                    });
                }
            }
        }

        // 🔥 MATHEMATICALLY PERFECT ZOOM CALCULATOR 🔥
        window.getMapFocusZoom = function(containerW, containerH, w, h, units) {
            let minX = w,
                minY = h,
                maxX = 0,
                maxY = 0;
            let hasShapes = false;

            let checkPoints = (points) => {
                if (Array.isArray(points)) {
                    points.forEach(p => {
                        if (p.x < minX) minX = p.x;
                        if (p.y < minY) minY = p.y;
                        if (p.x > maxX) maxX = p.x;
                        if (p.y > maxY) maxY = p.y;
                        hasShapes = true;
                    });
                }
            };

            if (units && units.length > 0) {
                units.forEach(u => {
                    let rawCoords = (u.is_sliced && u.virtual_map_coordinates) ? u.virtual_map_coordinates : u.map_coordinates;
                    let coords = typeof rawCoords === 'string' ? JSON.parse(rawCoords) : rawCoords;
                    checkPoints(coords);
                });
            }

            let draft = localStorage.getItem('map_draft_' + currentPhaseId);
            if (draft) {
                let shapes = JSON.parse(draft);
                shapes.forEach(s => {
                    if (s.type === 'rect') {
                        checkPoints([{
                            x: s.left,
                            y: s.top
                        }, {
                            x: s.left + s.width,
                            y: s.top + s.height
                        }]);
                    } else if (s.points) {
                        checkPoints(s.points);
                    }
                });
            }

            if (!hasShapes) return {
                zoom: Math.min(containerW / (w + 100), containerH / (h + 100)),
                cx: w / 2,
                cy: h / 2
            };

            let padding = 150;
            let focusW = (maxX - minX) + (padding * 2);
            let focusH = (maxY - minY) + (padding * 2);
            let cx = minX + (focusW - padding * 2) / 2;
            let cy = minY + (focusH - padding * 2) / 2;

            let zoom = Math.min(containerW / focusW, containerH / focusH);
            if (zoom > 2) zoom = 2;

            return {
                zoom: zoom,
                cx: cx,
                cy: cy
            };
        };

      window.createEntityGroup = function(unitData, targetCanvas, isViewer, hideText = false) {
            // 🔥 THE VIRTUAL ENGINE: Sliced plot ka virtual map aur boundaries padho 🔥
            let rawCoords = (unitData.is_sliced && unitData.virtual_map_coordinates) ? unitData.virtual_map_coordinates : unitData.map_coordinates;
            if (!rawCoords || rawCoords.length === 0) return null;
            
            let points = typeof rawCoords === 'string' ? JSON.parse(rawCoords) : rawCoords;
            
            let rawBounds = (unitData.is_sliced && unitData.virtual_boundaries) ? unitData.virtual_boundaries : unitData.boundaries;
            let bData = typeof rawBounds === 'string' ? JSON.parse(rawBounds) : (rawBounds || {});

            if (unitData.entity_type === 'compass') {
                let svgString = `<svg xmlns="http://www.w3.org/2000/svg" width="100" height="100" viewBox="0 0 100 100"><circle cx="50" cy="50" r="45" fill="#ffffff" stroke="#333333" stroke-width="3"/><polygon points="50,10 60,50 50,45 40,50" fill="#e74c3c"/><polygon points="50,90 60,50 50,55 40,50" fill="#95a5a6"/><text x="50" y="28" font-family="Arial" font-size="16" font-weight="bold" fill="#000000" text-anchor="middle">N</text></svg>`;
                fabric.loadSVGFromString(svgString, function(objects, options) {
                    let compass = fabric.util.groupSVGElements(objects, options);
                    let minX = Math.min(...points.map(p => p.x)), minY = Math.min(...points.map(p => p.y));
                    let maxX = Math.max(...points.map(p => p.x)), maxY = Math.max(...points.map(p => p.y));
                    let cx = minX + (maxX - minX) / 2, cy = minY + (maxY - minY) / 2;
                    let w = maxX - minX, h = maxY - minY;

                    compass.set({
                        left: cx, top: cy, originX: 'center', originY: 'center', scaleX: w / 100, scaleY: h / 100, lockUniScaling: true,
                        selectable: !isViewer, evented: true, hasControls: true, hasBorders: true, db_id: unitData.id, db_data: unitData, id: 'compass_icon', original_cx: cx, original_cy: cy, original_points: points
                    });
                    if (isViewer) compass.on('mousedown', function() { showViewerDetails(this.db_data); });
                    targetCanvas.add(compass);
                    targetCanvas.renderAll();
                });
                return null;
            }

            let isBookableEntity = (unitData.property_area_id != null);
            let eTypeLower = (unitData.entity_type || '').toLowerCase();
            
            // Ab bData se color padhega (Jo virtual or original kuch bhi ho sakta hai)
            let bgColor = bData.color || ENTITY_HEX_COLORS[eTypeLower] || '#ffffff';
            let txtColor = bData.text_color || '#000000';
            let fillCol = hexToRgba(bgColor, 1);
            let strokeCol = bgColor;

            if (isBookableEntity) {
                if (unitData.availability_status === 'booked') {
                    fillCol = 'rgba(220,53,69,1)'; strokeCol = '#bd2130';
                } else if (unitData.availability_status === 'hold') {
                    fillCol = 'rgba(255,193,7,1)'; strokeCol = '#d39e00';
                }
            }

            let minX = Math.min(...points.map(p => p.x)), minY = Math.min(...points.map(p => p.y));
            let maxX = Math.max(...points.map(p => p.x)), maxY = Math.max(...points.map(p => p.y));
            let cx = minX + (maxX - minX) / 2, cy = minY + (maxY - minY) / 2;
            let polyW = maxX - minX, polyH = maxY - minY;

          let dispName = unitData.display_unit_number || unitData.unit_number;
            let dispNameStr = dispName.toString(); // 🔥 THE FIX: Ye line miss ho gayi thi 🔥
            let textToDraw = (unitData.unit_number === dispName) ? dispNameStr : "";

            if (unitData.unit_number !== dispName) strokeCol = fillCol;

            let relativePoints = points.map(p => ({ x: p.x - cx, y: p.y - cy }));
            let poly = new fabric.Polygon(relativePoints, {
                fill: fillCol, stroke: strokeCol, strokeWidth: 1, originX: 'center', originY: 'center', left: 0, top: 0, objectCaching: false
            });

            let textAngle = bData.text_angle ? parseFloat(bData.text_angle) : 0;
            let dbTextSize = bData.text_size ? parseFloat(bData.text_size) : 50;

            // 🔥 THE 90-DEGREE MATH FIX 🔥
            let isRotated = (Math.abs(textAngle) === 90 || Math.abs(textAngle) === 270);
            let textLenLimit = Math.max(1, dispNameStr.length * 0.55);

            // Agar text 90 ghuma hai, toh uski physical space badal jati hai
            let maxAllowedWidth = (isRotated ? polyH : polyW) * 0.8 / textLenLimit;
            let maxAllowedHeight = (isRotated ? polyW : polyH) * 0.7;

            let textSize = Math.min(dbTextSize, maxAllowedHeight, maxAllowedWidth);
            if(textSize < 8) textSize = 8;

            let text = new fabric.Text(textToDraw, {
                left: 0, top: 0, fontSize: textSize, fill: txtColor, originX: 'center', originY: 'center', fontWeight: 'bold', angle: textAngle, objectCaching: false
            });

            let group = new fabric.Group([poly, text], {
                left: cx, top: cy, originX: 'center', originY: 'center', selectable: !isViewer, evented: true, hasControls: false, db_id: unitData.id, db_data: unitData, original_cx: cx, original_cy: cy, original_points: points
            });
            
            if (isViewer) group.on('mousedown', function() { showViewerDetails(this.db_data); });
            targetCanvas.add(group);
            return group;
        }

        // 🟢 3. DOCUMENT READY BLOCK 🟢
        $(document).ready(function() {
            fetchContextAndSetup();
            $('.select2-modal').select2({
                dropdownParent: $('#propertyUnitModal'),
                placeholder: "Search and Select...",
                allowClear: true,
                width: '100%'
            });

            table = $('#propertyUnitsTable').DataTable({
                language: {
                    infoFiltered: ""
                },
                processing: true,
                serverSide: true,
                ajax: {
                    url: '/api/v1/property-units',
                    type: 'GET'
                },
                columns: [{
                        data: 'id',
                        orderable: false,
                        searchable: false,
                        render: data => `<input type="checkbox" class="row-checkbox" value="${data}">`
                    },
                    {
                        data: 'unit_number',
                        render: data => `<span class="fw-bold text-primary">${data}</span>`
                    },
                    {
                        data: 'company',
                        render: function(data) {
                            return data ? `<span class="fw-bold"><i class="fas fa-building me-1 text-muted"></i> ${data.company_name}</span>` : 'N/A';
                        }
                    },
                    {
                        data: 'project',
                        render: function(data, type, row) {
                            let p = data ? data.project_name : 'N/A';
                            let ph = row.phase ? row.phase.phase_name : 'N/A';
                            return `<span class="fw-bold text-info">${p}</span><br><small class="text-muted">${ph}</small>`;
                        }
                    },
                    {
                        data: 'area',
                        render: function(data, type, row) {
                            if (!data) return 'N/A';
                            let catName = 'N/A';
                            if (row.category && row.category.category_name) {
                                catName = row.category.category_name;
                            } else if (row.area && row.area.category && row.area.category
                                .category_name) {
                                catName = row.area.category.category_name;
                            }
                            return `<span class="fw-bold">${data.area_name} ${data.measurement_unit}</span> <br><small class="text-muted">${catName}</small>`;
                        }
                    },
                    {
                        data: 'charge_names',
                        render: function(data) {
                            if (!data || data.length === 0)
                                return '<span class="text-muted">None</span>';
                            return data.map(c =>
                                `<span class="badge bg-info text-white me-1">${c}</span>`).join(
                                '');
                        }
                    },
                    {
                        data: 'availability_status',
                        render: data => `<span class="badge bg-dark">${data.toUpperCase()}</span>`
                    },
                    {
                        data: 'status',
                        render: data =>
                            `<span class="badge ${data === 'active' ? 'bg-success' : (data === 'pending' ? 'bg-warning' : 'bg-danger')}">${data.toUpperCase()}</span>`
                    },
                    {
                        data: null,
                        orderable: false,
                        render: function(data, type, row) {
                            let buttons = '',
                                isGod = window.userGodMode || false,
                                perms = window.userPerms || [];
                            let rowDataStr = encodeURIComponent(JSON.stringify(row));
                            if (row.status === 'pending') {
                                if (isGod || perms.includes('p_unit_approve')) buttons +=
                                    `<button type="button" class="btn btn-sm btn-success me-1" onclick="actionApprove(${row.id})"><i class="fas fa-check"></i></button>`;
                                if (isGod || perms.includes('p_unit_reject')) buttons +=
                                    `<button type="button" class="btn btn-sm btn-danger me-1" onclick="actionReject(${row.id})"><i class="fas fa-times"></i></button>`;
                            }
                            if (isGod || perms.includes('p_unit_edit')) buttons +=
                                `<button type="button" class="btn btn-sm btn-info me-1 text-white" onclick="editRow(this)" data-row="${rowDataStr}"><i class="fas fa-edit"></i></button>`;
                            return buttons;
                        }
                    }
                ],
                drawCallback: function(settings) {
                    if (typeof window.applyPermissions === 'function') window.applyPermissions();
                    let records = this.api().rows({
                        page: 'current'
                    }).data();
                    let mobileHtml = records.length === 0 ?
                        `<div class="alert alert-secondary text-center">No Records found.</div>` : '';
                    records.each(function(row) {

                        // 🔥 4B. MOBILE VIEW N/A FIX 🔥
                        let catName = 'N/A';
                        if (row.category && row.category.category_name) {
                            catName = row.category.category_name;
                        } else if (row.area && row.area.category && row.area.category
                            .category_name) {
                            catName = row.area.category.category_name;
                        }
                        let areaStr = row.area ?
                            `${row.area.area_name} ${row.area.measurement_unit}` : 'N/A';
                        let projStr = row.project ? row.project.project_name : 'N/A';
                        let phaseStr = row.phase ? row.phase.phase_name : 'N/A';
                        let chargeTags = (row.charge_names && row.charge_names.length) ? row
                            .charge_names.map(c =>
                                `<span class="badge bg-info text-white me-1">${c}</span>`).join(
                                '') : '<span class="text-muted">None</span>';

                        let rowDataStr = encodeURIComponent(JSON.stringify(row));
                        let isGod = window.userGodMode || false,
                            perms = window.userPerms || [];
                        let buttons = '';
                        if (row.status === 'pending') {
                            if (isGod || perms.includes('p_unit_approve')) buttons +=
                                `<button type="button" class="btn btn-sm btn-success me-1" onclick="actionApprove(${row.id})"><i class="fas fa-check"></i></button>`;
                            if (isGod || perms.includes('p_unit_reject')) buttons +=
                                `<button type="button" class="btn btn-sm btn-danger me-1" onclick="actionReject(${row.id})"><i class="fas fa-times"></i></button>`;
                        }
                        if (isGod || perms.includes('p_unit_edit')) buttons +=
                            `<button type="button" class="btn btn-sm btn-info me-1 text-white" onclick="editRow(this)" data-row="${rowDataStr}"><i class="fas fa-edit"></i></button>`;

                        mobileHtml +=
                            `<div class="card shadow-sm border-0 mb-3"><div class="card-body"><div class="d-flex justify-content-between align-items-start mb-2"><div class="d-flex align-items-center gap-2"><input type="checkbox" class="mobile-row-checkbox form-check-input mt-0" value="${row.id}" style="width: 1.2rem; height: 1.2rem;"><h6 class="mb-0 fw-bold text-primary">${row.unit_number}</h6></div><span class="badge ${row.status === 'active' ? 'bg-success' : 'bg-warning'}">${row.status.toUpperCase()}</span></div><div class="text-muted small mb-3">
    <i class="fas fa-building me-1 text-secondary"></i> ${row.company ? row.company.company_name : 'N/A'}<br>
    <i class="fas fa-building me-1 text-info"></i> Project: ${projStr} (${phaseStr})<br><i class="fas fa-list me-1"></i> ${catName} | Area: ${areaStr}<br><i class="fas fa-layer-group me-1"></i> ${chargeTags}<br><i class="fas fa-map me-1"></i> E:${row.boundaries?.east||'-'} W:${row.boundaries?.west||'-'} N:${row.boundaries?.north||'-'} S:${row.boundaries?.south||'-'}</div><div class="d-flex justify-content-end border-top pt-2">${buttons}</div></div></div>`;
                    });
                    $('#mobileCardsContainer').html(mobileHtml);
                    if (typeof window.applyPermissions === 'function') window.applyPermissions();
                }
            });

            $('#company_id').on('change', function() {
                let id = $(this).val();
                $('#branch_id, #project_id, #phase_id, #property_type_id, #property_category_id, #property_area_id, #charge_ids, #entity_type')
                    .empty().trigger('change');
                if (id) loadBranches([id]);
            });

           $('#branch_id').on('change', function() {
                let bId = $(this).val() || '';$('#project_id, #phase_id, #property_type_id, #property_category_id, #property_area_id, #charge_ids, #entity_type')
                    .empty().trigger('change');
                
                if (bId !== '') {
                    let apiParam = '';
                    let compId = '';
                    
                    if (bId.startsWith('HO_')) {
                        apiParam = 'null';
                        compId = bId.split('_')[1];
                    } else {
                        apiParam = bId;
                        compId = $('#company_id').val();
                    }

                    $.ajax({
                        url: `/api/v1/projects/get-by-branch/${apiParam}`,
                        type: 'GET',
                        // 👇 Ab company_id specifically bhej rahe hain
                        data: compId ? { company_id: compId } : {},
                        success: function(res) {
                            let o = '<option value="">Select Project</option>';
                            res.data.forEach(p => o += `<option value="${p.id}">${p.project_name}</option>`);
                            $('#project_id').html(o);
                        }
                    });
                }
            });

            $('#project_id').on('change', function() {
                let pId = $(this).val();
                $('#phase_id, #property_type_id, #property_category_id, #property_area_id, #charge_ids, #entity_type')
                    .empty().trigger('change');
                if (pId) {
                    $.get(`/api/v1/phases/get-by-project/${pId}`, function(res) {
                        let o = '<option value="">Select Phase</option>';
                        res.data.forEach(p => o +=
                            `<option value="${p.id}">${p.phase_name}</option>`);
                        $('#phase_id').html(o);
                    });
                }
            });

            $('#phase_id').on('change', function() {
                let pId = $(this).val();
                $('#property_type_id, #property_category_id, #property_area_id, #charge_ids, #entity_type')
                    .empty().trigger('change');
                if (pId) {
                    // Load Types
                    $.get(`/api/v1/property-dependencies/types/${pId}`, function(res) {
                        let o = '<option value="">Select Type</option>';
                        if (res.success && res.data) res.data.forEach(t => o +=
                            `<option value="${t.id}">${t.type_name}</option>`);
                        $('#property_type_id').html(o);
                    });

                    // Load Charges
                    $.get(`/api/v1/property-dependencies/charges/${pId}`, function(res) {
                        let o = '';
                        if (res.success && res.data) res.data.forEach(c => o +=
                            `<option value="${c.id}">${c.charge_name} (+${c.charge_percentage}%)</option>`
                            );
                        $('#charge_ids').html(o);
                    });

                    // 👈 FIX: Load Entity Types
                    $.get(`/api/v1/map-entities/phase-data/${pId}`, function(res) {
                        let o = '<option value="">Select Entity Type</option>';
                        if (res.success && res.data) {
                            res.data.forEach(e => {
                                o +=
                                `<option value="${e.entity_name}">${e.entity_name}</option>`;
                            });
                        }
                        $('#entity_type').html(o);
                    });
                }
            });


            $('#property_type_id').on('change', function() {
                let tId = $(this).val();
                $('#property_category_id, #property_area_id').empty().trigger('change');
                if (tId) loadCategories([tId]);
            });
            $('#property_category_id').on('change', function() {
                let catId = $(this).val();
                $('#property_area_id').empty().trigger('change');
                if (catId) loadAreas([catId]);
            });

            $('#selectAll').on('change', function() {
                $('.row-checkbox').prop('checked', $(this).prop('checked'));
                toggleBulkDeleteBtn();
            });
            $('#propertyUnitsTable').on('change', '.row-checkbox', toggleBulkDeleteBtn);
            $(document).on('change', '.mobile-row-checkbox', function() {
                let c = $('.mobile-row-checkbox:checked').length;
                if (c > 0) {
                    $('#mobileSelectedCount').text(c);
                    $('#mobileFloatingAction').fadeIn();
                } else $('#mobileFloatingAction').fadeOut();
            });

            $('#bulkDeleteBtn, #mobileBulkDeleteBtn').on('click', function() {
                let ids = [];
                if ($(window).width() >= 768) $('.row-checkbox:checked').each(function() {
                    ids.push($(this).val());
                });
                else $('.mobile-row-checkbox:checked').each(function() {
                    ids.push($(this).val());
                });
                if (ids.length === 0) return;
                Swal.fire({
                    title: 'Are you sure?',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#E53E3E',
                    confirmButtonText: 'Yes, delete!'
                }).then((result) => {
                    if (result.isConfirmed) $.post('/api/v1/property-units/bulk-delete', {
                        ids: ids
                    }, function(res) {
                        Swal.fire('Deleted!', res.message, 'success');
                        table.ajax.reload(null, false);
                        toggleBulkDeleteBtn();
                        $('#mobileFloatingAction').fadeOut();
                    });
                });
            });

            $('#propertyUnitForm').on('submit', function(e) {
                e.preventDefault();
                let id = $('#edit_id').val(),
                    url = id ? `/api/v1/property-units/${id}` : '/api/v1/property-units',
                    method = id ? 'PUT' : 'POST';
                $.ajax({
                    url: url,
                    type: method,
                    data: $(this).serialize(),
                    success: function(res) {
                        $('#propertyUnitModal').modal('hide');
                        Swal.fire('Success', res.message, 'success');
                        table.ajax.reload(null, false);
                    },
                    error: function(err) {
                        Swal.fire('Error', err.responseJSON.message || 'Error occurred',
                            'error');
                    }
                });
            });

            $('#exportBtn').on('click', function() {
                let p = window.location.pathname.split('/')[1];
                let t = localStorage.getItem('token') || localStorage.getItem('admin_token') || localStorage
                    .getItem('emp_token') || '';
                window.location.href = `/${p}/property-units/export?token=${t}`;
            });
            $('#printBtn').on('click', function() {
                let p = window.location.pathname.split('/')[1];
                let t = localStorage.getItem('token') || localStorage.getItem('admin_token') || localStorage
                    .getItem('emp_token') || '';
                window.open(`/${p}/property-units/print?token=${t}`, '_blank');
            });

            $(document).on('keyup', function(e) {
                if (e.key === 'Enter' && isDrawing) finishDrawing();
            });

            $('#gen_shape').on('change', function() {
                if ($(this).val() === 'polygon') {
                    $('.gen-rect-inputs').hide();
                    activateDrawMode();
                } else {
                    $('.gen-rect-inputs').show();
                    activateSelectMode();
                }
            });

            $('#visualUnitForm').on('submit', function(e) {
                e.preventDefault();

                let absPoints = [];
                if (activeShape) {
                    if (activeShape.type === 'rect') {
                        let tLeft = activeShape.left;
                        let tTop = activeShape.top;
                        absPoints = [{
                                x: tLeft,
                                y: tTop
                            },
                            {
                                x: tLeft + activeShape.width * activeShape.scaleX,
                                y: tTop
                            },
                            {
                                x: tLeft + activeShape.width * activeShape.scaleX,
                                y: tTop + activeShape.height * activeShape.scaleY
                            },
                            {
                                x: tLeft,
                                y: tTop + activeShape.height * activeShape.scaleY
                            }
                        ];
                    } else if (activeShape.type === 'polygon') {
                        let matrix = activeShape.calcTransformMatrix();
                        absPoints = activeShape.points.map(p => fabric.util.transformPoint({
                            x: p.x - activeShape.pathOffset.x,
                            y: p.y - activeShape.pathOffset.y
                        }, matrix));
                    } else if (activeShape.type === 'group') {
                        if (activeShape.original_points && activeShape.original_cx !== undefined) {
                            let dx = activeShape.left - activeShape.original_cx;
                            let dy = activeShape.top - activeShape.original_cy;
                            absPoints = activeShape.original_points.map(p => ({
                                x: p.x + dx,
                                y: p.y + dy
                            }));
                        } else if (activeShape.db_data && activeShape.db_data.map_coordinates) {
                            absPoints = typeof activeShape.db_data.map_coordinates === 'string' ? JSON
                                .parse(activeShape.db_data.map_coordinates) : activeShape.db_data
                                .map_coordinates;
                        }
                    }

                    if (absPoints.length > 0) {
                        absPoints = absPoints.map(p => ({
                            x: Math.round(p.x),
                            y: Math.round(p.y)
                        }));
                        $('#v_map_coordinates').val(JSON.stringify(absPoints));
                    }
                }

                let data = $(this).serialize() + `&phase_id=${currentPhaseId}`;
                let submitBtn = $(this).find('button[type="submit"]');

                let editId = $('#v_edit_id').val();
                if (!editId && activeShape && activeShape.db_id) {
                    editId = activeShape.db_id;
                }

                let method = editId ? 'PUT' : 'POST';
                let url = editId ? `/api/v1/property-units/${editId}` : '/api/v1/property-units';

                submitBtn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Saving...');

                $.ajax({
                    url: url,
                    type: method,
                    data: data,
                    success: function(res) {
                        Swal.fire({
                            toast: true,
                            position: 'top-end',
                            icon: 'success',
                            title: editId ? 'Updated Successfully!' :
                                'Saved! Setup next plot.',
                            showConfirmButton: false,
                            timer: 2000
                        });

                        if (activeShape) {
                            let type = $('#v_entity_type').val();
                            let unitName = $('#v_unit_number').val();
                            let textAngle = parseFloat($('#v_text_angle').val()) || 0;
                            let textSize = parseFloat($('#v_text_size').val()) || 16;
                            let customColor = $('#v_custom_color').val() || '#ffffff';
                            let customTextColor = $('#v_text_color').val() || '#000000';
                            let finalId = editId ? editId : res.unit_id;

                            let newData = {
                                id: finalId,
                                entity_type: type,
                                unit_number: unitName,
                                map_coordinates: $('#v_map_coordinates').val(),
                                availability_status: activeShape.db_data ? activeShape
                                    .db_data.availability_status : 'available',
                                boundaries: {
                                    text_angle: textAngle,
                                    text_size: textSize,
                                    color: customColor,
                                    text_color: customTextColor,
                                    east: $('#v_bound_east').val(),
                                    west: $('#v_bound_west').val(),
                                    north: $('#v_bound_north').val(),
                                    south: $('#v_bound_south').val()
                                }
                            };

                            let newGroup = createEntityGroup(newData, canvas, false);
                            if (newGroup) {
                                canvas.remove(activeShape);
                                activeShape = null;
                            }
                            canvas.renderAll();
                            saveUnsavedProgress();
                        }

                        // 🔥 FIX: Data save hone ke baad zaroori cheezein Retain karna 🔥
                        let keptType = $('#v_entity_type').val();
                        let keptArea = $('#v_property_area_id').val();
                        let keptCharges = $('#v_charge_ids').val();

                        $('#visualUnitForm')[0].reset();
                        $('#v_edit_id').val('');

                        // Zaroori fields ko wapas set kar do taaki aagle plot me mehnat na ho
                        $('#v_entity_type').val(keptType).trigger('change');
                        setTimeout(() => {
                            $('#v_property_area_id').val(keptArea);
                        }, 100);
                        $('#v_charge_ids').val(keptCharges).trigger('change.select2');
                        $('#v_text_size').val(50); // Font size wapas 50 kar diya

                        $('#v_create_new_area').prop('checked', false).trigger('change');

                        // Form ko hide mat karo taaki aagla plot turant ban sake
                        submitBtn.prop('disabled', false).html(
                            '<i class="fas fa-save"></i> Save to Map');

                        if (typeof table !== 'undefined') table.ajax.reload(null, false);
                    },
                    error: function(err) {
                        submitBtn.prop('disabled', false).html(
                            '<i class="fas fa-save"></i> Save to Map');
                        Swal.fire('Error', 'Missing required fields or Server Error', 'error');
                    }
                });
            });
        });

        // 🟢 4. GLOBAL FUNCTIONS 🟢
        window.toggleBulkDeleteBtn = function() {
            $('#bulkDeleteBtn').toggle($('.row-checkbox:checked').length > 0);
        }

        window.fetchContextAndSetup = function() {
            $.get('/api/v1/context', function(res) {
                globalContext = res;
                if (res.is_god) {
                    $('#companyWrapper, #branchWrapper, #projectWrapper')
                .show(); // 👈 Project wrapper unhide kiya
                    loadCompanies();
                } else if (res.is_director) {
                    $('#branchWrapper, #projectWrapper').show(); // 👈 Project wrapper unhide kiya
                    loadBranches([res.company_id]);
                } else {
                    $('#projectWrapper').show(); // 👈 Project wrapper unhide kiya
                    cacheAllPhases(res.company_id, res.branch_id);
                }
            });
        }

        window.loadCompanies = function() {
            $.get('/api/v1/get-active-companies', function(res) {
                let o = '<option value="">Select Company</option>';
                if (res.data) res.data.forEach(c => {
                    o += `<option value="${c.id}">${c.company_name}</option>`;
                });
                $('#company_id').html(o).trigger('change');
            });
        }

        window.loadBranches = function(cIds) {
            let o = '<option value="">Select Branch</option>';
            $('#company_id option:selected').each(function() {
                let v = $(this).val();
                if (v) o += `<option value="HO_${v}">Head Office (${$(this).text()})</option>`;
            });
            if (!cIds || !cIds.length) {
                $('#branch_id').html(o).trigger('change');
                cacheAllPhases([]);
                return;
            }
            Promise.all(cIds.map(id => new Promise(res => $.get(`/api/v1/phases/get-branches/${id}`, r => res(r.data ||
                [])).fail(() => res([]))))).then(results => {
                results.forEach(arr => arr.forEach(b => o +=
                    `<option value="${b.id}">${b.branch_name}</option>`));
                $('#branch_id').html(o).trigger('change');
                cacheAllPhases(cIds);
            });
        }

        window.cacheAllPhases = function(cIds) {
            $.get('/api/v1/phases', function(res) {
                if (res.success && res.data) {
                    allPhasesData = res.data;
                    let bIds = $('#branch_id').val() ? [$('#branch_id').val()] : [];
                    let pIds = $('#project_id').val() ? [$('#project_id').val()] : [];
                    filterAndLoadPhases(cIds, bIds, pIds); // 👈 3 parameters pass kiye
                }
            });
        }

        window.filterAndLoadPhases = function(cIds, bIds) {
            let o = '<option value="">Select Phase</option>';
            allPhasesData.forEach(p => {
                let c = p.company_id ? p.company_id.toString() : '',
                    b = p.branch_id ? p.branch_id.toString() : '';
                if ((!cIds.length || cIds.includes(c)) && (!bIds.length || (b === "" && bIds.includes("HO_" +
                        c)) || bIds.includes(b))) {
                    o +=
                        `<option value="${p.id}">${p.phase_name} (${p.branch ? p.branch.branch_name : 'HO'})</option>`;
                }
            });
            $('#phase_id').html(o).trigger('change');
        }

        window.loadTypes = function(pIds) {
            let o = '<option value="">Select Type</option>';
            Promise.all(pIds.map(id => new Promise(res => $.get(`/api/v1/property-dependencies/types/${id}`, r => res(r
                .data || [])).fail(() => res([]))))).then(results => {
                results.forEach(arr => arr.forEach(t => o +=
                    `<option value="${t.id}">${t.type_name}</option>`));
                $('#property_type_id').html(o).trigger('change');
            });
        }

        window.loadCategories = function(tIds) {
            let o = '<option value="">Select Category</option>';
            Promise.all(tIds.map(id => new Promise(res => $.get(`/api/v1/property-dependencies/categories/${id}`, r =>
                res(r.data || [])).fail(() => res([]))))).then(results => {
                results.forEach(arr => arr.forEach(c => o +=
                    `<option value="${c.id}">${c.category_name}</option>`));
                $('#property_category_id').html(o).trigger('change');
            });
        }

        window.loadAreas = function(catIds) {
            let o = '<option value="">Select Area</option>';
            Promise.all(catIds.map(id => new Promise(res => $.get(`/api/v1/property-dependencies/areas/${id}`, r => res(
                r.data || [])).fail(() => res([]))))).then(results => {
                results.forEach(arr => arr.forEach(a => o +=
                    `<option value="${a.id}">${a.area_name} ${a.measurement_unit}</option>`));
                $('#property_area_id').html(o).trigger('change');
            });
        }

        window.loadCharges = function(phaseId) {
            let o = '';
            $.get(`/api/v1/property-dependencies/charges/${phaseId}`, function(res) {
                if (res.success && res.data) {
                    res.data.forEach(c => {
                        o +=
                            `<option value="${c.id}">${c.charge_name} (+${c.charge_percentage}%)</option>`;
                    });
                }
                $('#charge_ids').html(o).trigger('change');
            });
        }

        window.openModal = function(type) {
            $('#propertyUnitForm')[0].reset();
            $('#edit_id').val('');
            $('#company_id, #branch_id, #project_id, #phase_id, #property_type_id, #property_category_id, #property_area_id, #charge_ids')
                .val(null).trigger('change');

            $('#statusWrapper').hide();
            $('#status').removeAttr('required');

            $('#modalTitle').text(type === 'direct' ? 'Add Unit' : 'Request Unit');
            $('#saveBtn').text(type === 'direct' ? 'Save' : 'Submit Request');
            $('#propertyUnitModal').modal('show');
        };

     window.editRow = function(btn) {
        let row = JSON.parse(decodeURIComponent($(btn).data('row')));$('#propertyUnitForm')[0].reset();
        $('#edit_id').val(row.id);
        $('#unit_number').val(row.unit_number);

        if (row.entity_type) {
            if (!$('#entity_type').find(`option[value="${row.entity_type}"]`).length) {
                $('#entity_type').append(new Option(row.entity_type, row.entity_type, true, true));
            }
            $('#entity_type').val(row.entity_type).trigger('change.select2');
        }

        $('#bound_east').val(row.boundaries?.east || '');
        $('#bound_west').val(row.boundaries?.west || '');
        $('#bound_north').val(row.boundaries?.north || '');
        $('#bound_south').val(row.boundaries?.south || '');

        $('#status').val(row.status);
        $('#statusWrapper').show();

        let cId = row.company_id, cName = row.company ? row.company.company_name : 'Selected Company';
        let bVal = row.branch_id ? row.branch_id : `HO_${cId}`;
        let bName = row.branch ? row.branch.branch_name : `Head Office (${cName})`;
        let projId = row.project_id || (row.phase ? row.phase.project_id : null);
        let projName = row.project ? row.project.project_name : 'Selected Project';
        let pId = row.phase_id, pName = row.phase ? row.phase.phase_name : 'Selected Phase';

        let catId = row.property_category_id;
        if (!catId && row.area && row.area.property_category_id) catId = row.area.property_category_id;
        let catName = row.category ? row.category.category_name : (row.area && row.area.category ? row.area.category.category_name : 'Selected Category');

        let areaId = row.property_area_id, areaName = row.area ? `${row.area.area_name} ${row.area.measurement_unit}` : 'Selected Area';

        // Set Company
        if (cId) {
            if (!$('#company_id').find(`option[value="${cId}"]`).length) $('#company_id').append(new Option(cName, cId, true, true));
            $('#company_id').val(cId).trigger('change.select2');
        }

        // Set Branch
        if (bVal) {
            if (!$('#branch_id').find(`option[value="${bVal}"]`).length) $('#branch_id').append(new Option(bName, bVal, true, true));
            $('#branch_id').val(bVal).trigger('change.select2');
        }

        // Set Project
        if (projId) {
            if (!$('#project_id').find(`option[value="${projId}"]`).length) $('#project_id').append(new Option(projName, projId, true, true));
            $('#project_id').val(projId).trigger('change.select2');
        }

        // Set Phase
        if (pId) {
            if (!$('#phase_id').find(`option[value="${pId}"]`).length) $('#phase_id').append(new Option(pName, pId, true, true));
            $('#phase_id').val(pId).trigger('change.select2');
        }

        // Fetch dependent data for the Phase
        let tId = row.property_type_id;
        if (!tId && row.category && row.category.property_type_id) tId = row.category.property_type_id;
        else if (!tId && row.area && row.area.category && row.area.category.property_type_id) tId = row.area.category.property_type_id;

        if (pId) {
            $.get(`/api/v1/property-dependencies/types/${pId}`, function(res) {
                let o = '<option value="">Select Type</option>';
                if (res.success && res.data) { res.data.forEach(t => { o += `<option value="${t.id}">${t.type_name}</option>`; }); }
                $('#property_type_id').html(o);
                if (tId) $('#property_type_id').val(tId).trigger('change.select2');
            });
            $.get(`/api/v1/property-dependencies/charges/${pId}`, function(res) {
                let o = '';
                if (res.success && res.data) { res.data.forEach(c => { o += `<option value="${c.id}">${c.charge_name} (+${c.charge_percentage}%)</option>`; }); }
                $('#charge_ids').html(o);
                if (row.charge_ids) { $('#charge_ids').val(row.charge_ids).trigger('change.select2'); }
            });
            $.get(`/api/v1/map-entities/phase-data/${pId}`, function(res) {
                let o = '<option value="">Select Entity Type</option>';
                if (res.success && res.data) { res.data.forEach(e => { o += `<option value="${e.entity_name}">${e.entity_name}</option>`; }); }
                $('#entity_type').html(o);
                if (row.entity_type) {
                    if (!$('#entity_type').find(`option[value="${row.entity_type}"]`).length) {
                        $('#entity_type').append(new Option(row.entity_type, row.entity_type, true, true));
                    }
                    $('#entity_type').val(row.entity_type).trigger('change.select2');
                }
            });
        }

        // Set Category
        if (catId) {
            if (!$('#property_category_id').find(`option[value="${catId}"]`).length) $('#property_category_id').append(new Option(catName, catId, true, true));
            $('#property_category_id').val(catId).trigger('change.select2');
        }

        // Set Area
        if (areaId) {
            if (!$('#property_area_id').find(`option[value="${areaId}"]`).length) $('#property_area_id').append(new Option(areaName, areaId, true, true));
            $('#property_area_id').val(areaId).trigger('change.select2');
        }

        $('#modalTitle').text('Edit Unit');
        $('#saveBtn').text('Update');
        $('#propertyUnitModal').modal('show');
    };

        window.actionApprove = function(id) {
            $.post(`/api/v1/property-units/${id}/approve`, res => {
                table.ajax.reload(null, false);
                Swal.fire('Approved!', res.message, 'success');
            });
        };
        window.actionReject = function(id) {
            $.post(`/api/v1/property-units/${id}/reject`, res => {
                table.ajax.reload(null, false);
                Swal.fire('Rejected!', res.message, 'success');
            });
        };

        window.openVisualBuilder = function() {
            showMapSelectorSwal('Open Map Builder', '<i class="fas fa-map-marked-alt"></i> Load Map', function(
            phaseId) {
                loadMapBuilderData(phaseId);
            });
        };
        window.loadMapBuilderData = function(phaseId) {
            currentPhaseId = phaseId;
            $('#builderPhaseName').text(' - Loading...');
            $('.select2-builder').select2({
                dropdownParent: $('#mapBuilderModal')
            });

            let oArea = '<option value="">Select Area...</option>';
            // 🔥 FIX: Area Data ko save karke filter call karna 🔥
            $.get(`/api/v1/property-dependencies/phase-areas/${phaseId}`, function(res) {
                phaseAreasData = (res.success && res.data) ? res.data : [];
                filterAreasByEntity(); // Data aate hi filter karo
            });

            // 🔥 FIX: Categories ko cache karke Area filter chalana 🔥
            $.get(`/api/v1/property-dependencies/phase-categories/${phaseId}`, function(res) {
                let oCat = '<option value="">Select Category...</option>';
                phaseCategoriesData = (res.success && res.data) ? res.data : []; // Save to Cache
                phaseCategoriesData.forEach(c => {
                    oCat += `<option value="${c.id}">${c.category_name}</option>`;
                });
                $('#v_new_category_id').html(oCat);
                filterAreasByEntity(); // Categories aate hi areas ko filter karo
            });

            // 🔥 NAYA: Map Entities (Names & Colors) Load Karega 🔥
            $.get(`/api/v1/map-entities/phase-data/${phaseId}`, function(res) {
                let oEntity = '<option value="">Select Entity...</option>';
                phaseEntitiesData = {}; // Clear old data
                if (res.success && res.data) {
                    res.data.forEach(e => {
                        phaseEntitiesData[e.entity_name] = e; // Pura data save kar liya
                        oEntity += `<option value="${e.entity_name}">${e.entity_name}</option>`;
                    });
                }
                $('#v_entity_type').html(oEntity);
            });

            let oCharge = '';
            $.get(`/api/v1/property-dependencies/charges/${phaseId}`, function(res) {
                if (res.success && res.data) {
                    res.data.forEach(c => {
                        oCharge +=
                            `<option value="${c.id}">${c.charge_name} (+${c.charge_percentage}%)</option>`;
                    });
                }
                $('#v_charge_ids').html(oCharge).trigger('change');
            });

            $.get(`/api/v1/property-units/phase-map/${phaseId}`, function(res) {
                $('#builderPhaseName').text(` (Phase ID: ${phaseId})`);
                $('#mapBuilderModal').modal('show');

                let bestSize = calculateDynamicMapSize(2500, 2500, res.units);

                // 🔥 FIX: 100% Vector Engine! No Background checks 🔥
                if (!res.units || res.units.length === 0) {
                    Swal.fire({
                        title: 'No Map Found',
                        text: 'Create a blank layout from scratch?',
                        showCancelButton: true,
                        confirmButtonText: 'Yes, Create Blank Layout',
                        html: `<p class="text-muted small">Enter dimensions for your new layout (Pixels)</p><input id="swal-w" class="swal2-input" placeholder="Width" value="${bestSize.w}"><input id="swal-h" class="swal2-input" placeholder="Height" value="${bestSize.h}">`,
                        preConfirm: () => {
                            return {
                                w: parseFloat($('#swal-w').val()) || bestSize.w,
                                h: parseFloat($('#swal-h').val()) || bestSize.h
                            }
                        }
                    }).then((result) => {
                        if (result.isConfirmed) setTimeout(() => {
                            initBlankCanvas(result.value.w, result.value.h, res.units);
                        }, 500);
                        else $('#mapBuilderModal').modal('hide');
                    });
                } else {
                    setTimeout(() => {
                        initBlankCanvas(bestSize.w, bestSize.h, res.units);
                    }, 500);
                }
            });
        }

        window.calculateDynamicMapSize = function(baseW, baseH, existingUnits) {
            let maxW = baseW;
            let maxH = baseH;
            let draft = localStorage.getItem('map_draft_' + currentPhaseId);
            let draftShapes = draft ? JSON.parse(draft) : [];

            let checkPoints = (points) => {
                if (Array.isArray(points)) {
                    points.forEach(p => {
                        if (p.x > maxW) maxW = p.x;
                        if (p.y > maxH) maxH = p.y;
                    });
                }
            };

            if (existingUnits) {
                existingUnits.forEach(u => {
                    let coords = typeof u.map_coordinates === 'string' ? JSON.parse(u.map_coordinates) : u
                        .map_coordinates;
                    checkPoints(coords);
                });
            }
            if (draftShapes) {
                draftShapes.forEach(s => {
                    if (s.type === 'rect') {
                        if (s.left + s.width > maxW) maxW = s.left + s.width;
                        if (s.top + s.height > maxH) maxH = s.top + s.height;
                    } else {
                        checkPoints(s.points || []);
                    }
                });
            }

            maxW = Math.ceil((maxW + 200) / 50) * 50;
            maxH = Math.ceil((maxH + 200) / 50) * 50;
            return {
                w: Math.max(baseW, maxW),
                h: Math.max(baseH, maxH)
            };
        }

        window.resizeArtboard = function() {
            if (!canvas) return;
            let container = document.getElementById('canvasContainer');
            let newW = parseFloat($('#map_w').val());
            let newH = parseFloat($('#map_h').val());

            if (!newW || !newH || newW <= 0 || newH <= 0) {
                return Swal.fire('Error', 'Please enter valid width and height.', 'error');
            }

            let artboard = canvas.getObjects().find(o => o.id === 'artboard_bg');
            let oldGrid = canvas.getObjects().find(o => o.id === 'grid_bg');

            let focus = getMapFocusZoom(container.clientWidth, container.clientHeight, newW, newH, null);

            if (artboard) {
                artboard.set({
                    width: newW,
                    height: newH,
                    strokeWidth: 4 / focus.zoom
                });
            }
            if (oldGrid) canvas.remove(oldGrid);

            let gridSize = 50;
            let pathData = [];
            for (let i = 0; i <= newW; i += gridSize) {
                pathData.push(`M ${i} 0 L ${i} ${newH}`);
            }
            for (let i = 0; i <= newH; i += gridSize) {
                pathData.push(`M 0 ${i} L ${newW} ${i}`);
            }

            let gridPath = new fabric.Path(pathData.join(' '), {
                fill: '',
                stroke: '#cccccc',
                strokeWidth: 1.5 / focus.zoom,
                selectable: false,
                evented: false,
                id: 'grid_bg',
                objectCaching: false
            });

            canvas.add(gridPath);
            gridPath.sendToBack();
            if (artboard) artboard.sendToBack();

            canvas.setZoom(focus.zoom);
            let vpt = canvas.viewportTransform;
            vpt[4] = (container.clientWidth / 2) - (focus.cx * focus.zoom);
            vpt[5] = (container.clientHeight / 2) - (focus.cy * focus.zoom);

            canvas.renderAll();
            // Silent save so the new size is locked in database
            saveLayoutAsImage(true);
            Swal.fire({
                toast: true,
                position: 'top-end',
                icon: 'success',
                title: `Map resized to ${newW}x${newH} and Synced!`,
                showConfirmButton: false,
                timer: 3000
            });
        };

        window.attachCanvasEvents = function(targetCanvas) {
            targetCanvas.on('mouse:wheel', function(opt) {
                let delta = opt.e.deltaY;
                let zoom = targetCanvas.getZoom() * (0.999 ** delta);
                if (zoom > 20) zoom = 20;
                if (zoom < 0.1) zoom = 0.1;
                targetCanvas.zoomToPoint({
                    x: opt.e.offsetX,
                    y: opt.e.offsetY
                }, zoom);
                opt.e.preventDefault();
                opt.e.stopPropagation();
            });

            // 🔥 THE SMART "AUTO-CAD" MAGNETIC SNAP ENGINE 🔥
            // 🔥 THE SMART "AUTO-CAD" MAGNETIC SNAP ENGINE 🔥
            targetCanvas.on('object:moving', function(options) {
                let obj = options.target;
                if (!obj || obj.id === 'artboard_bg' || obj.id === 'grid_bg' || obj.id === 'compass_icon')
                    return;

                let snapZone = 15; // Magnetic Pull limit
                let grid = 50; // Fallback grid

                let objW = obj.width * obj.scaleX;
                let objH = obj.height * obj.scaleY;

                let objLeft = obj.originX === 'center' ? obj.left - objW / 2 : obj.left;
                let objTop = obj.originY === 'center' ? obj.top - objH / 2 : obj.top;

                let newLeft = objLeft;
                let newTop = objTop;

                let snappedX = false;
                let snappedY = false;

                let objects = targetCanvas.getObjects();
                for (let i = 0; i < objects.length; i++) {
                    let target = objects[i];
                    if (target === obj || target.id === 'artboard_bg' || target.id === 'grid_bg' || target
                        .id === 'compass_icon') continue;

                    // 🔥 FIX: Strict Mathematical Boundaries (1px border stroke ko bypass kar dega) 🔥
                    let tW = target.width * target.scaleX;
                    let tH = target.height * target.scaleY;
                    let tLeft = target.originX === 'center' ? target.left - tW / 2 : target.left;
                    let tTop = target.originY === 'center' ? target.top - tH / 2 : target.top;

                    let tRect = {
                        left: tLeft,
                        top: tTop,
                        width: tW,
                        height: tH
                    };

                    // X-Axis Snapping
                    if (!snappedX) {
                        if (Math.abs(objLeft - tRect.left) < snapZone) {
                            newLeft = tRect.left;
                            snappedX = true;
                        } else if (Math.abs(objLeft - (tRect.left + tRect.width)) < snapZone) {
                            newLeft = tRect.left + tRect.width;
                            snappedX = true;
                        } else if (Math.abs((objLeft + objW) - tRect.left) < snapZone) {
                            newLeft = tRect.left - objW;
                            snappedX = true;
                        } else if (Math.abs((objLeft + objW) - (tRect.left + tRect.width)) < snapZone) {
                            newLeft = tRect.left + tRect.width - objW;
                            snappedX = true;
                        }
                    }

                    // Y-Axis Snapping
                    if (!snappedY) {
                        if (Math.abs(objTop - tRect.top) < snapZone) {
                            newTop = tRect.top;
                            snappedY = true;
                        } else if (Math.abs(objTop - (tRect.top + tRect.height)) < snapZone) {
                            newTop = tRect.top + tRect.height;
                            snappedY = true;
                        } else if (Math.abs((objTop + objH) - tRect.top) < snapZone) {
                            newTop = tRect.top - objH;
                            snappedY = true;
                        } else if (Math.abs((objTop + objH) - (tRect.top + tRect.height)) < snapZone) {
                            newTop = tRect.top + tRect.height - objH;
                            snappedY = true;
                        }
                    }
                }

                if (!snappedX) newLeft = Math.round(newLeft / grid) * grid;
                if (!snappedY) newTop = Math.round(newTop / grid) * grid;

                obj.set({
                    left: obj.originX === 'center' ? newLeft + objW / 2 : newLeft,
                    top: obj.originY === 'center' ? newTop + objH / 2 : newTop
                });
            });

            targetCanvas.on('mouse:down', function(opt) {
                let evt = opt.e;
                if (!isDrawing && evt.altKey === true) {
                    this.isDragging = true;
                    this.selection = false;
                    this.lastPosX = evt.clientX;
                    this.lastPosY = evt.clientY;
                }
            });
            targetCanvas.on('mouse:move', function(opt) {
                if (this.isDragging) {
                    let e = opt.e;
                    let vpt = this.viewportTransform;
                    vpt[4] += e.clientX - this.lastPosX;
                    vpt[5] += e.clientY - this.lastPosY;
                    this.requestRenderAll();
                    this.lastPosX = e.clientX;
                    this.lastPosY = e.clientY;
                }
            });
            targetCanvas.on('mouse:up', function(opt) {
                this.setViewportTransform(this.viewportTransform);
                this.isDragging = false;
                this.selection = true;
            });

            targetCanvas.on('object:modified', saveUnsavedProgress);
            targetCanvas.on('object:added', saveUnsavedProgress);
            targetCanvas.on('object:removed', saveUnsavedProgress);

            // Yahan se existing code ke aakhir me jodein:
            targetCanvas.on('object:modified', function(options) {
                let obj = options.target;

                // 🔥 NAYA: Compass Resize Auto-Save Engine 🔥
                if (obj && obj.id === 'compass_icon' && obj.db_id) {
                    let matrix = obj.calcTransformMatrix();
                    let pts = [{
                        x: -50,
                        y: -50
                    }, {
                        x: 50,
                        y: -50
                    }, {
                        x: 50,
                        y: 50
                    }, {
                        x: -50,
                        y: 50
                    }];
                    let absPoints = pts.map(p => fabric.util.transformPoint(p, matrix));
                    let coordsJSON = JSON.stringify(absPoints.map(p => ({
                        x: Math.round(p.x),
                        y: Math.round(p.y)
                    })));

                    $.ajax({
                        url: `/api/v1/property-units/${obj.db_id}`,
                        type: 'PUT',
                        data: {
                            entity_type: 'compass',
                            unit_number: 'Compass',
                            map_coordinates: coordsJSON,
                            phase_id: currentPhaseId,
                            _token: $('meta[name="csrf-token"]').attr('content')
                        }
                    });
                }
                if (!isHistoryActing) {
                    saveUnsavedProgress();
                    pushHistory();
                }
            });

            targetCanvas.on('object:added', function(options) {
                if (!isHistoryActing) {
                    saveUnsavedProgress();
                    pushHistory();
                }
            });

            targetCanvas.on('object:removed', function(options) {
                if (!isHistoryActing) {
                    saveUnsavedProgress();
                    pushHistory();
                }
            });
        }

        window.initBlankCanvas = function(width, height, existingUnits) {
            let container = document.getElementById('canvasContainer');
            $(container).empty().append('<canvas id="mapCanvas"></canvas>');
            canvas = new fabric.Canvas('mapCanvas', {
                width: container.clientWidth,
                height: container.clientHeight,
                backgroundColor: '#d6d8db',
                selection: false
            });

            $('#map_w').val(width);
            $('#map_h').val(height);

            let focus = getMapFocusZoom(container.clientWidth, container.clientHeight, width, height, existingUnits);

            let artboard = new fabric.Rect({
                left: 0,
                top: 0,
                width: width,
                height: height,
                fill: '#ffffff',
                stroke: '#000000',
                strokeWidth: 4 / focus.zoom,
                selectable: false,
                evented: false,
                id: 'artboard_bg',
                objectCaching: false
            });
            canvas.add(artboard);

            let gridSize = 50;
            let pathData = [];
            for (let i = 0; i <= width; i += gridSize) {
                pathData.push(`M ${i} 0 L ${i} ${height}`);
            }
            for (let i = 0; i <= height; i += gridSize) {
                pathData.push(`M 0 ${i} L ${width} ${i}`);
            }

            let gridPath = new fabric.Path(pathData.join(' '), {
                fill: '',
                stroke: '#cccccc',
                strokeWidth: 1.5 / focus.zoom,
                selectable: false,
                evented: false,
                id: 'grid_bg',
                objectCaching: false
            });
            canvas.add(gridPath);

            canvas.setZoom(focus.zoom);
            let vpt = canvas.viewportTransform;
            vpt[4] = (container.clientWidth / 2) - (focus.cx * focus.zoom);
            vpt[5] = (container.clientHeight / 2) - (focus.cy * focus.zoom);

            renderExistingUnits(existingUnits, canvas);
            attachCanvasEvents(canvas);
            attachDrawingEvents(canvas);
            restoreUnsavedProgress();
            pushHistory();
        }

        window.initCanvas = function(imageUrl, existingUnits, fallbackW, fallbackH) {
            let container = document.getElementById('canvasContainer');

            fabric.Image.fromURL(imageUrl, function(img) {
                // 🔥 STRICT MATH FIX: Taki Canvas aur Compass kabhi cut na ho 🔥
                let w = fallbackW || 2000;
                let h = fallbackH || 1500;
                if (img && img.width) {
                    w = Math.max(img.width, w);
                }
                if (img && img.height) {
                    h = Math.max(img.height, h);
                }

                if (imageUrl.includes('generated_layout_phase_')) {
                    initBlankCanvas(w, h, existingUnits);
                    return;
                }

                $(container).empty().append('<canvas id="mapCanvas"></canvas>');
                canvas = new fabric.Canvas('mapCanvas', {
                    width: container.clientWidth,
                    height: container.clientHeight,
                    backgroundColor: '#d6d8db',
                    selection: false
                });

                $('#map_w').val(w);
                $('#map_h').val(h);

                let focus = getMapFocusZoom(container.clientWidth, container.clientHeight, w, h, existingUnits);

                img.set({
                    left: 0,
                    top: 0,
                    originX: 'left',
                    originY: 'top',
                    selectable: false,
                    evented: false,
                    id: 'artboard_bg',
                    objectCaching: false
                });
                canvas.add(img);
                img.sendToBack();

                let gridSize = 50;
                let pathData = [];
                for (let i = 0; i <= w; i += gridSize) {
                    pathData.push(`M ${i} 0 L ${i} ${h}`);
                }
                for (let i = 0; i <= h; i += gridSize) {
                    pathData.push(`M 0 ${i} L ${w} ${i}`);
                }
                let gridPath = new fabric.Path(pathData.join(' '), {
                    fill: '',
                    stroke: '#cccccc',
                    strokeWidth: 1.5 / focus.zoom,
                    selectable: false,
                    evented: false,
                    id: 'grid_bg',
                    objectCaching: false
                });
                canvas.add(gridPath);

                canvas.setZoom(focus.zoom);
                let vpt = canvas.viewportTransform;
                vpt[4] = (container.clientWidth / 2) - (focus.cx * focus.zoom);
                vpt[5] = (container.clientHeight / 2) - (focus.cy * focus.zoom);

                renderExistingUnits(existingUnits, canvas);
                attachCanvasEvents(canvas);
                attachDrawingEvents(canvas);
                canvas.renderAll();
                restoreUnsavedProgress();
            });
        }

        window.renderExistingUnits = function(existingUnits, targetCanvas) {
            window.currentMapUnits = existingUnits;
            if (existingUnits && existingUnits.length > 0) {
                existingUnits.forEach(unit => {
                    let coords = unit.map_coordinates;
                    if (typeof coords === 'string') {
                        try {
                            coords = JSON.parse(coords);
                        } catch (e) {}
                    }
                    if (coords && Array.isArray(coords) && coords.length > 0) {
                        unit.map_coordinates = coords;
                        createEntityGroup(unit, targetCanvas, targetCanvas === viewerCanvas);
                    }
                });
            }
        }
        window.attachDrawingEvents = function(targetCanvas) {
            targetCanvas.on('mouse:down', function(options) {
                if (!isDrawing) return;
                let pointer = targetCanvas.getPointer(options.e);
                let x = Math.round(pointer.x / 50) * 50;
                let y = Math.round(pointer.y / 50) * 50;

                currentPoints.push({
                    x: x,
                    y: y
                });
                let circle = new fabric.Circle({
                    radius: 3,
                    fill: 'red',
                    left: x,
                    top: y,
                    originX: 'center',
                    originY: 'center',
                    selectable: false
                });
                targetCanvas.add(circle);

                if (currentPoints.length > 1) {
                    let prev = currentPoints[currentPoints.length - 2];
                    let line = new fabric.Line([prev.x, prev.y, x, y], {
                        strokeWidth: 2,
                        fill: 'red',
                        stroke: 'red',
                        selectable: false
                    });
                    linesArray.push(line);
                    targetCanvas.add(line);
                }
                activeLine = new fabric.Line([x, y, x, y], {
                    strokeWidth: 2,
                    fill: 'red',
                    stroke: 'red',
                    strokeDashArray: [5, 5],
                    selectable: false
                });
                targetCanvas.add(activeLine);
            });

            targetCanvas.on('mouse:move', function(options) {
                if (!isDrawing || !activeLine) return;
                let pointer = targetCanvas.getPointer(options.e);
                let snapX = Math.round(pointer.x / 50) * 50;
                let snapY = Math.round(pointer.y / 50) * 50;
                activeLine.set({
                    x2: snapX,
                    y2: snapY
                });
                targetCanvas.renderAll();
            });

            targetCanvas.on('mouse:dblclick', finishDrawing);
            targetCanvas.on('selection:created', handleSelection);
            targetCanvas.on('selection:updated', handleSelection);
            targetCanvas.on('selection:cleared', function() {
                $('#v_edit_id').val('');
                $('#visualUnitForm').hide();
                $('#instructionPanel').show();
                activeShape = null;
            });
        }

        window.activateDrawMode = function() {
            isDrawing = true;
            canvas.defaultCursor = 'crosshair';
            canvas.selection = false;
            canvas.discardActiveObject();
            canvas.renderAll();
            $('#visualUnitForm').hide();
            $('#instructionPanel').show();
            Swal.fire({
                toast: true,
                position: 'top-end',
                icon: 'info',
                title: 'Draw Mode! Click to add points.',
                showConfirmButton: false,
                timer: 3000
            });
        };

        window.activateSelectMode = function() {
            isDrawing = false;
            canvas.defaultCursor = 'default';
            canvas.selection = true;
        };

        window.finishDrawing = function() {
            if (currentPoints.length < 3) return;
            isDrawing = false;
            canvas.remove(activeLine);
            linesArray.forEach(l => canvas.remove(l));
            canvas.getObjects('circle').forEach(c => canvas.remove(c));

            let polygon = new fabric.Polygon(currentPoints, {
                fill: 'rgba(0,0,0,0)',
                stroke: 'blue',
                strokeWidth: 2,
                selectable: true,
                hasControls: false,
                hasBorders: true,
                id: 'temp_new',
                objectCaching: false
            });

            canvas.add(polygon);
            canvas.setActiveObject(polygon);
            activeShape = polygon;
            $('#v_map_coordinates').val(JSON.stringify(currentPoints));
            $('#v_edit_id').val('');
            $('#v_create_new_area').prop('checked', false).trigger('change'); // 🔥 FIX 🔥
            $('#visualUnitForm')[0].reset();
            $('#instructionPanel').hide();
            $('#visualUnitForm').show();
            toggleEntityFields();

            currentPoints = [];
            linesArray = [];
            activeLine = null;
            activateSelectMode();
            saveUnsavedProgress();
        }

        window.handleSelection = function(e) {
            let obj = e.selected[0];
            if (!obj) return;
            if (obj.id === 'compass_icon' || obj.id === 'artboard_bg' || obj.id === 'grid_bg') return;

            $('#instructionPanel').hide();
            $('#visualUnitForm').show();

            // 🔥 FIX: Purane errors hatane ke liye naya trigger 🔥
            $('#visualUnitForm')[0].reset();
            $('#v_create_new_area').prop('checked', false).trigger('change');

            activeShape = obj;

            if (obj.type === 'group' && obj.db_data) {
                let data = obj.db_data;
                $('#v_edit_id').val(data.id || obj.db_id);

                $('#v_unit_number').val(data.unit_number);
                $('#v_entity_type').val(data.entity_type).trigger('change');
                $('#v_map_coordinates').val(JSON.stringify(data.map_coordinates));

                $('#v_text_angle').val(data.boundaries?.text_angle || 0);
                $('#v_text_size').val(data.boundaries?.text_size || 16);

                $('#v_custom_color').val(data.boundaries?.color || ENTITY_HEX_COLORS[data.entity_type] || '#ffffff');
                $('#v_text_color').val(data.boundaries?.text_color || '#000000');

                $('#v_bound_east').val(data.boundaries?.east || '');
                $('#v_bound_west').val(data.boundaries?.west || '');
                $('#v_bound_north').val(data.boundaries?.north || '');
                $('#v_bound_south').val(data.boundaries?.south || '');
            } else {
                $('#v_edit_id').val('');
                if (obj.temp_custom_color) $('#v_custom_color').val(obj.temp_custom_color);
                if (obj.temp_text_color) $('#v_text_color').val(obj.temp_text_color);
            }
        }

        // 🔥 SUPER SMART FILTER: Plot me Simplex/Duplex nahi aayega, aur Villa me areas dikhenge 🔥
        window.filterAreasByEntity = function(selectedType) {
            let typeLower = (selectedType || $('#v_entity_type').val() || '').toLowerCase();
            let isVillaEntity = typeLower.includes('villa') || typeLower.includes('simplex') || typeLower.includes(
                'duplex');
            let isPlotEntity = typeLower.includes('plot') || typeLower.includes('commercial') || typeLower.includes(
                'shop');

            let oArea = '<option value="">Select Area...</option>';

            phaseAreasData.forEach(a => {
                // Category ko Cached Data se match karna
                let categoryObj = phaseCategoriesData.find(c => c.id == a.property_category_id);
                let catName = categoryObj ? categoryObj.category_name.toLowerCase() : '';

                // Fallback checking (agar naam me simplex/duplex likha ho)
                let areaName = a.name || a.area_name || '';
                let areaNameLower = areaName.toLowerCase();

                let isVillaArea = catName.includes('villa') || catName.includes('simplex') || catName.includes(
                    'duplex') || areaNameLower.includes('simplex') || areaNameLower.includes('duplex');

                let optionHtml =
                    `<option value="${a.id}">${areaName} ${categoryObj ? '['+categoryObj.category_name+']' : ''}</option>`;

                if (isVillaEntity && isVillaArea) {
                    // Agar VILLA select kiya hai toh SIRF VILLA WALE (Simplex/Duplex) areas dikhao
                    oArea += optionHtml;
                } else if (isPlotEntity && !isVillaArea) {
                    // Agar PLOT select kiya hai toh SIMPLEX/DUPLEX ko block kardo
                    oArea += optionHtml;
                } else if (!isVillaEntity && !isPlotEntity) {
                    // Agar kuch select nahi kiya toh sab dikhao
                    oArea += optionHtml;
                }
            });

            let currentVal = $('#v_property_area_id').val();
            $('#v_property_area_id').html(oArea);

            // Purana selected area retain karna agar wo filter ke baad bhi exist karta hai
            if (currentVal && $(`#v_property_area_id option[value="${currentVal}"]`).length > 0) {
                $('#v_property_area_id').val(currentVal);
            }
        };

        // 🔥 UPDATED: Toggle Entity Fields (Plot aur Villa dono ke liye dabbe khulenge) 🔥
        window.toggleEntityFields = function() {
            let type = $('#v_entity_type').val();

            if (type && phaseEntitiesData[type]) {
                $('#v_custom_color').val(phaseEntitiesData[type].bg_color);
                $('#v_text_color').val(phaseEntitiesData[type].text_color);
                $('#previewBox').css({
                    'background-color': phaseEntitiesData[type].bg_color,
                    'color': phaseEntitiesData[type].text_color
                });
            }

            let typeLower = type ? type.toLowerCase() : '';

            // Check if entity is bookable (Plot OR Villa)
            let isBookable = typeLower.includes('plot') || typeLower.includes('commercial') || typeLower.includes(
                'shop') || typeLower.includes('villa') || typeLower.includes('simplex') || typeLower.includes(
                'duplex');

            if (isBookable) {
                $('#plotOnlyFields').slideDown(); // Bounds, Charges, Area box open

                if (typeLower.includes('villa') || typeLower.includes('simplex') || typeLower.includes('duplex')) {
                    $('#lbl_unit_number').html('Villa Name / No. <span class="text-danger">*</span>');
                    $('#v_unit_number').attr('placeholder', 'e.g., Villa-101');
                } else {
                    $('#lbl_unit_number').html('Plot / Shop Number <span class="text-danger">*</span>');
                    $('#v_unit_number').attr('placeholder', 'e.g., Plot-156');
                }
            } else {
                $('#plotOnlyFields').slideUp();
                $('#lbl_unit_number').html('Entity Name <span class="text-danger">*</span>');
                $('#v_unit_number').attr('placeholder', 'e.g., Central Park / 30ft Road');
            }

            // Call Area filter
            filterAreasByEntity(typeLower);
        };

        window.generateShapes = function() {
            let type = $('#gen_shape').val();
            if (type === 'polygon') return activateDrawMode();

            let w = parseFloat($('#gen_w').val()) || 50,
                h = parseFloat($('#gen_h').val()) || 80;
            let qty = parseInt($('#gen_qty').val()) || 1;
            let center = canvas.getVpCenter();

            for (let i = 0; i < qty; i++) {
                let snapLeft = Math.round((center.x + (i * 50)) / 50) * 50;
                let snapTop = Math.round((center.y + (i * 50)) / 50) * 50;

                let rect = new fabric.Rect({
                    left: snapLeft,
                    top: snapTop,
                    width: w,
                    height: h,
                    fill: 'rgba(0, 123, 255, 0.3)',
                    stroke: '#007bff',
                    strokeWidth: 2,
                    hasBorders: true,
                    hasControls: true,
                    isNewGenerated: true,
                    objectCaching: false
                });
                canvas.add(rect);
            }
            canvas.renderAll();
            saveUnsavedProgress();
            Swal.fire({
                toast: true,
                position: 'top-end',
                icon: 'success',
                title: `${qty} shapes generated! Drag to position.`,
                showConfirmButton: false,
                timer: 3000
            });
            activateSelectMode();
        };

        window.applyColorToAllUnsaved = function() {
            let customColor = $('#v_custom_color').val();
            let txtColor = $('#v_text_color').val();
            let fillCol = hexToRgba(customColor, 1);
            let strokeCol = customColor;

            let count = 0;
            canvas.getObjects().forEach(function(obj) {
                if (obj.isNewGenerated || obj.id === 'temp_new') {
                    if (obj.type === 'group') {
                        obj._objects[0].set({
                            fill: fillCol,
                            stroke: strokeCol
                        });
                        obj._objects[1].set({
                            fill: txtColor
                        });
                    } else {
                        obj.set({
                            fill: fillCol,
                            stroke: strokeCol
                        });
                    }
                    obj.temp_custom_color = customColor;
                    obj.temp_text_color = txtColor;
                    count++;
                }
            });
            canvas.renderAll();
            saveUnsavedProgress();
            if (count > 0) {
                Swal.fire({
                    toast: true,
                    position: 'top-end',
                    icon: 'success',
                    title: `Color applied to ${count} unsaved shapes!`,
                    showConfirmButton: false,
                    timer: 2000
                });
            } else {
                Swal.fire({
                    toast: true,
                    position: 'top-end',
                    icon: 'info',
                    title: 'No unsaved shapes found.',
                    showConfirmButton: false,
                    timer: 2000
                });
            }
        };

        window.addCompass = function() {
            if (!currentPhaseId) return Swal.fire('Error', 'No phase selected.', 'error');
            Swal.fire({
                title: 'Adding Compass...',
                allowOutsideClick: false,
                didOpen: () => Swal.showLoading()
            });

            let center = canvas.getVpCenter();
            let points = [{
                    x: center.x - 50,
                    y: center.y - 50
                }, {
                    x: center.x + 50,
                    y: center.y - 50
                },
                {
                    x: center.x + 50,
                    y: center.y + 50
                }, {
                    x: center.x - 50,
                    y: center.y + 50
                }
            ];

            // 🔥 NAYA: Compass ko seedha Database me save kar diya! 🔥
            $.post('/api/v1/property-units', {
                phase_id: currentPhaseId,
                entity_type: 'compass',
                unit_number: 'Compass',
                map_coordinates: JSON.stringify(points),
                _token: $('meta[name="csrf-token"]').attr('content')
            }, function(res) {
                Swal.close();
                if (res.success) {
                    Swal.fire({
                        toast: true,
                        position: 'top-end',
                        icon: 'success',
                        title: 'Compass permanently added!',
                        showConfirmButton: false,
                        timer: 2000
                    });
                    if (typeof table !== 'undefined') table.ajax.reload(null, false);
                    let newUnit = {
                        id: res.unit_id,
                        entity_type: 'compass',
                        unit_number: 'Compass',
                        map_coordinates: points,
                        boundaries: {}
                    };
                    createEntityGroup(newUnit, canvas, false);
                }
            });
        };

       
        // 🔥 NAYA FIX: Save Layout As Image (Auto Crop & White-Wash Engine) 🔥
        window.saveLayoutAsImage = function(isSilent = false) {
            if (!canvas) return;
            if (!isSilent) Swal.fire({
                title: 'Generating Map...',
                html: 'Cropping and purifying background...',
                allowOutsideClick: false,
                didOpen: () => {
                    Swal.showLoading();
                }
            });

            let grid = canvas.getObjects().find(o => o.id === 'grid_bg');
            if (grid) canvas.remove(grid);

            let artboard = canvas.getObjects().find(o => o.id === 'artboard_bg');

            // Sabse pehle interactive plots ko hide karenge
            let dbShapes = canvas.getObjects().filter(o => o.db_data || o.db_id || o.isNewGenerated || o.id === 'temp_new');
            dbShapes.forEach(o => o.set({ visible: false }));

            canvas.discardActiveObject();

            // 🔥 GHOSTING FIX: Purane gande background ko hide karo 🔥
            if (artboard) artboard.set({ visible: false });

            // 🔥 AUTO-CROP ENGINE: Exact Area Calculate Karo 🔥
            let minX = Infinity, minY = Infinity, maxX = -Infinity, maxY = -Infinity;
            let hasShapes = false;
            
            canvas.getObjects().forEach(o => {
                if (o.id !== 'artboard_bg' && o.id !== 'grid_bg') {
                    let br = o.getBoundingRect(true, true);
                    if (br.left < minX) minX = br.left;
                    if (br.top < minY) minY = br.top;
                    if (br.left + br.width > maxX) maxX = br.left + br.width;
                    if (br.top + br.height > maxY) maxY = br.top + br.height;
                    hasShapes = true;
                }
            });

            if (!hasShapes || minX === Infinity) {
                minX = 0; minY = 0; 
                maxX = parseFloat($('#map_w').val()) || 2000; 
                maxY = parseFloat($('#map_h').val()) || 1500;
            }

            let padding = 50; // Thoda sa border margin
            let finalLeft = Math.max(0, minX - padding);
            let finalTop = Math.max(0, minY - padding);
            let finalWidth = (maxX - minX) + (padding * 2);
            let finalHeight = (maxY - minY) + (padding * 2);

            // Ek chamakta hua naya safed background lagao sirf crop area me
            let tempBg = new fabric.Rect({
                left: finalLeft, top: finalTop,
                width: finalWidth, height: finalHeight,
                fill: '#ffffff', selectable: false, evented: false
            });
            canvas.add(tempBg);
            tempBg.sendToBack();

            let originalVpt = canvas.viewportTransform.slice();
            canvas.setViewportTransform([1, 0, 0, 1, 0, 0]);
            canvas.renderAll();

            // Ab Export hoga (Cropped Area)
            let exportOptions = {
                format: 'jpeg', quality: 1, multiplier: 2,
                left: finalLeft, top: finalTop,
                width: finalWidth, height: finalHeight
            };
            let dataURL = canvas.toDataURL(exportOptions);

            canvas.setViewportTransform(originalVpt);

            // Everything Restore
            canvas.remove(tempBg);
            if (artboard) { artboard.set({ visible: true }); artboard.sendToBack(); }
            if (grid) { canvas.add(grid); grid.sendToBack(); }
            dbShapes.forEach(o => o.set({ visible: true }));
            canvas.renderAll();

            $.ajax({
                url: '/api/v1/property-units/save-layout-map',
                type: 'POST',
                data: {
                    phase_id: currentPhaseId,
                    image_base64: dataURL,
                    _token: $('meta[name="csrf-token"]').attr('content')
                },
                success: function(res) {
                    if (!isSilent) Swal.fire('Success!', 'Map cropped and saved perfectly!', 'success');
                },
                error: function() {
                    if (!isSilent) Swal.fire('Error', 'Failed to save base map.', 'error');
                }
            });
        }

        window.deleteSelectedShape = function() {
            if (!activeShape) return;
            Swal.fire({
                title: 'Are you sure?',
                icon: 'warning',
                showCancelButton: true
            }).then((result) => {
                if (result.isConfirmed) {
                    let editId = $('#v_edit_id').val();
                    if (editId) {
                        $.ajax({
                            url: `/api/v1/property-units/${editId}`,
                            type: 'DELETE',
                            data: {
                                _token: $('meta[name="csrf-token"]').attr('content')
                            },
                            success: function() {
                                canvas.remove(activeShape);
                                $('#visualUnitForm').hide();
                                $('#instructionPanel').show();
                                if (typeof table !== 'undefined') table.ajax.reload(null, false);
                                Swal.fire('Deleted!', 'Permanently removed from database.',
                                    'success');
                            }
                        });
                    } else {
                        canvas.remove(activeShape);
                        $('#visualUnitForm').hide();
                        $('#instructionPanel').show();
                        saveUnsavedProgress();
                    }
                }
            });
        };

        window.openMasterMap = function() {
            showMapSelectorSwal('View Master Map', '<i class="fas fa-eye"></i> View Map', function(phaseId) {
                $('#viewerPhaseName').text(' - Loading...');
                $.get(`/api/v1/property-units/phase-map/${phaseId}`, function(mapRes) {
                    if (!mapRes.success) return Swal.fire('Error', mapRes.message, 'error');
                    $('#viewerPhaseName').text(` (Phase ID: ${phaseId})`);
                    $('#viewerRightPanel').hide();
                    $('#viewerPlaceholder').show();
                    $('#masterMapModal').modal('show');
                    setTimeout(() => {
                        initViewerCanvas(mapRes.map_url, mapRes.units);
                    }, 500);
                });
            });
        };

        window.showMapSelectorSwal = function(title, btnText, callback) {
            Swal.fire({
                title: title,
                html: `
                    <div class="text-start px-2">
                        <label class="small fw-bold">Company</label>
                        <select id="swal_company_id" class="form-select mb-2"><option value="">Select Company</option></select>
                        <label class="small fw-bold">Branch</label>
                        <select id="swal_branch_id" class="form-select mb-2"><option value="">Select Branch</option></select>
                        <label class="small fw-bold">Project</label>
                        <select id="swal_project_id" class="form-select mb-2"><option value="">Select Project</option></select>
                        <label class="small fw-bold text-primary">Phase <span class="text-danger">*</span></label>
                        <select id="swal_phase_id" class="form-select mb-2 border-primary"><option value="">Select Phase</option></select>
                    </div>
                `,
                showCancelButton: true,
                confirmButtonText: btnText,
                didOpen: () => {
                    let oC = '<option value="">Select Company</option>';
                    if (globalContext.is_god) {
                        $.get('/api/v1/get-active-companies', function(res) {
                            res.data.forEach(c => oC +=
                                `<option value="${c.id}">${c.company_name}</option>`);
                            $('#swal_company_id').html(oC).trigger('change');
                        });
                    } else {
                        $('#swal_company_id').html(
                                `<option value="${globalContext.company_id}" selected>My Company</option>`)
                            .trigger('change');
                    }

                    $('#swal_company_id').on('change', function() {
                        let cId = $(this).val();
                        $('#swal_branch_id, #swal_project_id, #swal_phase_id').html(
                            '<option value="">Select</option>');
                        if (cId) {
                            $.get(`/api/v1/phases/get-branches/${cId}`, function(res) {
                                let oB =
                                    '<option value="">Select Branch</option><option value="null">Head Office</option>';
                                res.data.forEach(b => oB +=
                                    `<option value="${b.id}">${b.branch_name}</option>`);
                                $('#swal_branch_id').html(oB);
                                if (!globalContext.is_god && !globalContext.is_director) {
                                    $('#swal_branch_id').val(globalContext.branch_id ||
                                        'null').trigger('change').prop('disabled', true);
                                }
                            });
                        }
                    });

                   $('#swal_branch_id').on('change', function() {
                        let bId = $(this).val();
                        let cId = $('#swal_company_id').val(); // 👈 Company ID nikal rahe hain
                        $('#swal_project_id, #swal_phase_id').html('<option value="">Select</option>');
                        if (bId !== '') {
                            $.ajax({
                                url: `/api/v1/projects/get-by-branch/${bId}`,
                                type: 'GET',
                                data: cId ? { company_id: cId } : {}, // 👇 Company filter pass kiya
                                success: function(res) {
                                    let oP = '<option value="">Select Project</option>';
                                    res.data.forEach(p => oP += `<option value="${p.id}">${p.project_name}</option>`);
                                    $('#swal_project_id').html(oP);
                                }
                            });
                        }
                    });

                    $('#swal_project_id').on('change', function() {
                        let pId = $(this).val();
                        let cId = $('#swal_company_id').val(); // 👈 Company ID nikal rahe hain
                        $('#swal_phase_id').html('<option value="">Select Phase</option>');
                        if (pId) {
                            $.get(`/api/v1/phases/get-by-project/${pId}`, function(res) {
                                let oPh = '<option value="">Select Phase</option>';
                                res.data.forEach(p => oPh +=
                                    `<option value="${p.id}">${p.phase_name}</option>`);
                                $('#swal_phase_id').html(oPh);
                            });
                        }
                    });
                },
                preConfirm: () => {
                    let phaseId = $('#swal_phase_id').val();
                    if (!phaseId) {
                        Swal.showValidationMessage('Please select a phase!');
                        return false;
                    }
                    return phaseId;
                }
            }).then((result) => {
                if (result.isConfirmed && result.value) callback(result.value);
            });
        };



        window.initViewerCanvas = function(imageUrl, existingUnits) {
            let container = document.getElementById('viewerCanvasContainer');
            $(container).empty().append('<canvas id="viewerCanvas"></canvas>');

            viewerCanvas = new fabric.Canvas('viewerCanvas', {
                width: container.clientWidth,
                height: container.clientHeight,
                backgroundColor: '#ffffff', // 🔥 Pure white vector background 🔥
                selection: false,
                hoverCursor: 'pointer'
            });

            // Use dynamic size to zoom perfectly
            let bestSize = calculateDynamicMapSize(2500, 2500, existingUnits);
            let focus = window.getMapFocusZoom(container.clientWidth, container.clientHeight, bestSize.w, bestSize.h,
                existingUnits);

            viewerCanvas.setZoom(focus.zoom);
            let vpt = viewerCanvas.viewportTransform;
            vpt[4] = (container.clientWidth / 2) - (focus.cx * focus.zoom);
            vpt[5] = (container.clientHeight / 2) - (focus.cy * focus.zoom);

            renderExistingUnits(existingUnits, viewerCanvas);
            attachCanvasEvents(viewerCanvas);
            viewerCanvas.renderAll();
        }


        window.showViewerDetails = function(data) {
            $('#viewerPlaceholder').hide();
            $('#viewerRightPanel').show();

            // 🔥 MERGED GROUP LOGIC: Check karega ki kya ye plot kisi ke sath juda hua hai 🔥
            let dispName = data.display_unit_number || data.unit_number;
            let groupUnits = window.currentMapUnits.filter(u => 
                (u.display_unit_number === dispName || u.unit_number === dispName) && 
                u.availability_status === data.availability_status
            );

            // Anchor plot (Main plot)
            let anchorUnit = groupUnits.find(u => u.unit_number === dispName) || data;

            $('#vu_name').text(dispName);

            let displayType = anchorUnit.entity_type.replace('_temp', '');
            $('#vu_type').text(displayType);

            let statusObj = $('#vu_status');
            statusObj.text(anchorUnit.availability_status);
            if (anchorUnit.availability_status === 'available') statusObj.removeClass().addClass('mb-0 text-success fw-bold text-uppercase');
            else if (anchorUnit.availability_status === 'booked') statusObj.removeClass().addClass('mb-0 text-danger fw-bold text-uppercase');
            else statusObj.removeClass().addClass('mb-0 text-warning fw-bold text-uppercase');

            let typeLower = displayType.toLowerCase();
            let isBookable = typeLower.includes('plot') || typeLower.includes('commercial') || typeLower.includes('shop') || typeLower.includes('villa') || typeLower.includes('simplex') || typeLower.includes('duplex');

            if (isBookable) {
                $('#vu_plot_details').show();
                let catStr = (anchorUnit.area && anchorUnit.area.category) ? anchorUnit.area.category.category_name : 'N/A';

                // 🔥 TOTAL AREA CALCULATOR 🔥
                let totalArea = 0;
                let isMerged = groupUnits.length > 1;

                groupUnits.forEach(u => {
                    if (u.virtual_area) totalArea += parseFloat(u.virtual_area);
                    else if (u.area && u.area.area_name) totalArea += parseFloat(u.area.area_name);
                });

                let displayArea = `${totalArea} Sq Ft`;
                if (isMerged) displayArea += ' (Combined)';
                else if (anchorUnit.is_sliced || data.virtual_area) displayArea += ' (Sliced)';

                $('#vu_area').text(displayArea);
                $('#vu_category').text(catStr);

                let chargesText = (anchorUnit.charge_names && anchorUnit.charge_names.length > 0) ? anchorUnit.charge_names.join(', ') : 'None';
                $('#vu_charges').html(`<span class="text-info fw-bold">${chargesText}</span>`);

                // 🔥 ULTIMATE MERGED BOUNDARY ENGINE 🔥
                function getExternalBoundary(direction) {
                    let myGroupNames = groupUnits.map(g => g.unit_number.toString());
                    let externalName = 'N/A';

                    // 1. Apne group ki sabse bahari boundary nikalo (Internal blocks ko ignore karega)
                    for (let u of groupUnits) {
                        let uBounds = (u.is_sliced && u.virtual_boundaries) ? u.virtual_boundaries : u.boundaries;
                        let uBData = typeof uBounds === 'string' ? JSON.parse(uBounds) : (uBounds || {});
                        let neighborName = uBData[direction]?.toString();

                        if (neighborName && !myGroupNames.includes(neighborName)) {
                            externalName = neighborName;
                            break;
                        }
                    }

                    // 2. Agar bahari plot cut chuka hai, toh exact wahi tukda (e.g. 180A) lao jo group se touch ho raha hai
                    if (externalName !== 'N/A' && !externalName.toLowerCase().includes('road') && !externalName.toLowerCase().includes('park') && !externalName.toLowerCase().includes('future')) {
                        let nNameStr = externalName;
                        let oppositeDir = {'east':'west', 'west':'east', 'north':'south', 'south':'north'}[direction];

                        let exactMatch = window.currentMapUnits.find(u => u.unit_number.toString() === nNameStr && !u.is_sliced);
                        if (exactMatch) return nNameStr;

                        let touchingPiece = window.currentMapUnits.find(u => {
                            if(groupUnits.some(gu => gu.id === u.id)) return false;

                            if(u.unit_number.toString().includes(nNameStr) || nNameStr.includes(u.unit_number.toString().replace(/[A-Za-z]/g, ''))) {
                                let nBounds = (u.is_sliced && u.virtual_boundaries) ? u.virtual_boundaries : u.boundaries;
                                let nBData = typeof nBounds === 'string' ? JSON.parse(nBounds) : (nBounds || {});
                                return myGroupNames.includes(nBData[oppositeDir]?.toString());
                            }
                            return false;
                        });

                        if (touchingPiece) return touchingPiece.unit_number;
                    }

                    return externalName;
                }

                $('#vu_east').text(getExternalBoundary('east'));
                $('#vu_west').text(getExternalBoundary('west'));
                $('#vu_north').text(getExternalBoundary('north'));
                $('#vu_south').text(getExternalBoundary('south'));
            } else {
                $('#vu_plot_details').hide();
            }
        }
        window.printViewerMap = function() {
            if (!viewerCanvas) return;
            Swal.fire({
                title: 'Preparing Print...',
                allowOutsideClick: false,
                didOpen: () => {
                    Swal.showLoading();
                }
            });

            let originalVpt = viewerCanvas.viewportTransform.slice();
            viewerCanvas.setViewportTransform([1, 0, 0, 1, 0, 0]);
            viewerCanvas.renderAll();

            let minX = Infinity,
                minY = Infinity,
                maxX = -Infinity,
                maxY = -Infinity;
            let hasShapes = false;
            viewerCanvas.getObjects().forEach(o => {
                if (o.visible && o.id !== 'artboard_bg' && o.id !== 'grid_bg') {
                    let br = o.getBoundingRect(true, true);
                    if (br.left < minX) minX = br.left;
                    if (br.top < minY) minY = br.top;
                    if (br.left + br.width > maxX) maxX = br.left + br.width;
                    if (br.top + br.height > maxY) maxY = br.top + br.height;
                    hasShapes = true;
                }
            });

            let exportOptions = {
                format: 'png',
                quality: 1,
                multiplier: 3
            };
            if (hasShapes && minX !== Infinity) {
                let padding = 60; // Extra padding taaki borders na katen
                exportOptions.left = Math.max(0, minX - padding);
                exportOptions.top = Math.max(0, minY - padding);
                exportOptions.width = (maxX - minX) + (padding * 2);
                exportOptions.height = (maxY - minY) + (padding * 2);
            }

            let dataUrl = viewerCanvas.toDataURL(exportOptions);

            viewerCanvas.setViewportTransform(originalVpt);
            viewerCanvas.renderAll();
            Swal.close();

            let iframe = document.createElement('iframe');
            iframe.style.position = 'absolute';
            iframe.style.width = '0px';
            iframe.style.height = '0px';
            iframe.style.border = 'none';
            iframe.style.visibility = 'hidden';
            document.body.appendChild(iframe);

            let idoc = iframe.contentWindow || iframe.contentDocument;
            if (idoc.document) idoc = idoc.document;

            idoc.open();
            idoc.write(`
            <html><head><title>Print Master Map</title>
            <style>
                /* 🔥 FIX: Landscape ki jagah Portrait kar diya 🔥 */
                @page { size: portrait; margin: 10mm; }
                body { margin: 0; display: flex; justify-content: center; align-items: center; min-height: 90vh; background: #fff; }
                img { max-width: 100%; max-height: 100%; object-fit: contain; }
            </style>
            </head><body>
            <img src="${dataUrl}" onload="window.print(); setTimeout(function(){ window.parent.document.body.removeChild(window.frameElement); }, 1000);">
            </body></html>
        `);
            idoc.close();
        };

        // 🔥 NAYA: Map Builder Auto Area Calculator & Toggler 🔥
        $('#v_create_new_area').on('change', function() {
            if ($(this).is(':checked')) {
                $('#v_property_area_id').prop('disabled', true);
                $('#v_new_area_fields').slideDown();
                $('#v_new_category_id, #v_new_front, #v_new_length').attr('required', true);
            } else {
                $('#v_property_area_id').prop('disabled', false);
                $('#v_new_area_fields').slideUp();
                $('#v_new_category_id, #v_new_front, #v_new_length').removeAttr('required').val('');
                $('#v_new_total').val('');
            }
        });

        // 🔥 NAYA FIX: Pure Mathematical Round Off 🔥
        $('.v-calc-area').on('input', function() {
            let f = parseFloat($('#v_new_front').val()) || 0;
            let l = parseFloat($('#v_new_length').val()) || 0;
            let t = Math.round(f * l); // Ye 950.25 ko 950 kar dega
            $('#v_new_total').val(t > 0 ? t : '');
        });

        // ============================================================== 
        // 🔥 THE COPY-PASTE ENGINE (MAGNETIC CLONING) 🔥
        // ==============================================================
        let _clipboard = null;
        let pasteOffset = 20; // Har baar paste karne par thoda niche shift hoga

        window.copyEntity = function() {
            if (!canvas) return;
            let activeObj = canvas.getActiveObject();

            if (!activeObj) {
                return Swal.fire({
                    toast: true,
                    position: 'top-end',
                    icon: 'warning',
                    title: 'Select an entity to copy first!',
                    showConfirmButton: false,
                    timer: 2000
                });
            }

            if (activeObj.type === 'group') {
                // Agar saved entity (Group) ko copy kiya hai, toh sirf uski boundary copy karenge
                let points = [];
                if (activeObj.original_points) {
                    let dx = activeObj.left - activeObj.original_cx;
                    let dy = activeObj.top - activeObj.original_cy;
                    points = activeObj.original_points.map(p => ({
                        x: p.x + dx,
                        y: p.y + dy
                    }));
                } else if (activeObj.db_data && activeObj.db_data.map_coordinates) {
                    points = typeof activeObj.db_data.map_coordinates === 'string' ? JSON.parse(activeObj.db_data
                        .map_coordinates) : activeObj.db_data.map_coordinates;
                }

                if (points.length > 0) {
                    _clipboard = {
                        isCustomPoly: true,
                        points: points,
                        fill: activeObj.item(0).fill,
                        stroke: activeObj.item(0).stroke
                    };
                    pasteOffset = 20; // Offset reset
                    Swal.fire({
                        toast: true,
                        position: 'top-end',
                        icon: 'info',
                        title: 'Copied! Press Ctrl+V to Paste',
                        showConfirmButton: false,
                        timer: 1500
                    });
                }
            } else {
                // Agar unsaved (Rect/Polygon) ko copy kiya hai
                activeObj.clone(function(cloned) {
                    _clipboard = cloned;
                    pasteOffset = 20;
                    Swal.fire({
                        toast: true,
                        position: 'top-end',
                        icon: 'info',
                        title: 'Copied! Press Ctrl+V to Paste',
                        showConfirmButton: false,
                        timer: 1500
                    });
                }, ['isNewGenerated', 'temp_custom_color', 'temp_text_color']); // Custom properties backup
            }
        };

        window.pasteEntity = function() {
            if (!canvas || !_clipboard) return;

            if (_clipboard.isCustomPoly) {
                // Rebuilding custom polygon
                let shiftedPoints = _clipboard.points.map(p => ({
                    x: p.x + pasteOffset,
                    y: p.y + pasteOffset
                }));
                let poly = new fabric.Polygon(shiftedPoints, {
                    fill: _clipboard.fill,
                    stroke: _clipboard.stroke,
                    strokeWidth: 2,
                    hasBorders: true,
                    hasControls: false,
                    selectable: true,
                    isNewGenerated: true,
                    id: 'temp_new',
                    objectCaching: false
                });
                poly.temp_custom_color = _clipboard.fill; // Preserve color

                canvas.add(poly);
                canvas.setActiveObject(poly);
                canvas.renderAll();
                saveUnsavedProgress();
                pasteOffset += 20; // Next paste thoda aur niche jayega
            } else {
                // Normal Clone Paste
                _clipboard.clone(function(clonedObj) {
                    canvas.discardActiveObject();

                    clonedObj.set({
                        left: clonedObj.left + pasteOffset,
                        top: clonedObj.top + pasteOffset,
                        evented: true,
                        isNewGenerated: true,
                        id: 'temp_new'
                    });

                    // Remove DB logic from cloned unsaved items
                    delete clonedObj.db_id;
                    delete clonedObj.db_data;

                    canvas.add(clonedObj);
                    canvas.setActiveObject(clonedObj);
                    canvas.requestRenderAll();
                    saveUnsavedProgress();
                    pasteOffset += 20;
                }, ['isNewGenerated', 'temp_custom_color', 'temp_text_color']);
            }
        };

        // 🔥 KEYBOARD SHORTCUTS (CTRL+C & CTRL+V) 🔥
        // 🔥 THE ULTIMATE KEYBOARD SHORTCUTS 🔥
        document.addEventListener('keydown', function(e) {
            // Sirf tab kaam karega jab Map Builder Modal open ho
            if (!$('#mapBuilderModal').hasClass('show')) return;

            let activeTag = document.activeElement ? document.activeElement.tagName.toLowerCase() : '';
            if (activeTag === 'input' || activeTag === 'textarea') return;

            // COPY (Ctrl + C)
            if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'c') {
                copyEntity();
                e.preventDefault();
            }

            // PASTE (Ctrl + V)
            if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'v') {
                pasteEntity();
                e.preventDefault();
            }

            // 🔥 NAYA: UNDO (Ctrl + Z) 🔥
            if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'z') {
                performUndo();
                e.preventDefault();
            }

            // 🔥 NAYA: REDO (Ctrl + Y) 🔥
            if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'y') {
                performRedo();
                e.preventDefault();
            }

            // 🔥 NAYA: DIRECT DELETE FROM KEYBOARD (Delete / Backspace) 🔥
            if (e.key === 'Delete' || e.key === 'Backspace') {
                if (canvas && canvas.getActiveObject() && !isDrawing) {
                    deleteSelectedShape();
                    e.preventDefault();
                }
            }
        });
    </script>
@endpush
