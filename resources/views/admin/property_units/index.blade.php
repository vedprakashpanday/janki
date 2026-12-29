@extends('layout.app')

@section('content')
    <style>
        .my-swal-zindex {
            z-index: 99999 !important;
        }
    </style>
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
                            <th>Area (SqFt)</th>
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
                                <select class="form-control select2-modal" id="project_id" name="project_id"
                                    style="width:100%;"></select>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label mb-0">Phase</label>
                                <select class="form-control select2-modal" id="phase_id" name="phase_id"
                                    style="width:100%;"></select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label mb-0">Dimensions (Sq.Ft.) <span
                                        class="text-danger">*</span></label>
                                <input type="number" step="0.01" class="form-control" id="manual_area"
                                    name="manual_area" placeholder="Enter Area in SqFt" required>
                            </div>
                        </div>

                        <hr>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Entity Type <span class="text-danger">*</span></label>
                                <select class="form-control select2-modal" id="entity_type" name="entity_type" required
                                    style="width:100%;">
                                    <option value="">Select Type</option>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Unit / Plot Number <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="unit_number" name="unit_number"
                                    placeholder="e.g., Plot-101" required>
                            </div>
                            <div class="col-md-12 mb-3">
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
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary" id="saveBtn">Save</button>
                    </div>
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
                <div
                    class="modal-header bg-dark text-white py-2 px-3 d-flex flex-wrap align-items-center justify-content-between">
                    <h5 class="modal-title fs-5 mb-2 mb-md-0 d-flex align-items-center">
                        <i class="fas fa-map-marked-alt text-warning me-2"></i> Visual Layout Builder
                        <small id="builderPhaseName" class="text-info fw-normal ms-2"
                            style="font-size: 0.85rem;"></small>
                    </h5>
                    <div class="d-flex align-items-center gap-2 flex-wrap">
                        <button class="btn btn-sm btn-success" onclick="syncMapFromServer()"
                            title="Fetch latest saved units from server">
                            <i class="fas fa-sync-alt"></i> Sync / Update Map
                        </button>
                        <button class="btn btn-sm btn-outline-info" onclick="addCompass()"><i
                                class="fas fa-compass"></i></button>
                        <button class="btn btn-sm btn-outline-light" onclick="activateDrawMode()"><i
                                class="fas fa-draw-polygon"></i> Draw</button>
                        <button class="btn btn-sm btn-outline-light" onclick="activateSelectMode()"><i
                                class="fas fa-hand-pointer"></i> Select</button>
                        <button type="button" class="btn-close btn-close-white ms-2" data-bs-dismiss="modal"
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
                        <input type="number" id="gen_w" class="form-control form-control-sm" value="50"
                            style="width: 70px;">
                    </div>
                    <div class="gen-rect-inputs">
                        <label class="small text-muted mb-0">Height (B)</label>
                        <input type="number" id="gen_h" class="form-control form-control-sm" value="100"
                            style="width: 70px;">
                    </div>
                    <div class="gen-rect-inputs">
                        <label class="small text-muted mb-0">Qty</label>
                        <input type="number" id="gen_qty" class="form-control form-control-sm" value="1"
                            style="width: 60px;">
                    </div>
                    <div>
                        <button class="btn btn-sm btn-primary" onclick="generateShapes()">
                            <i class="fas fa-magic"></i> Generate
                        </button>
                    </div>

                    <div class="border-start ps-2 ms-1 d-flex gap-1">
                        <button class="btn btn-sm btn-outline-secondary fw-bold" onclick="copyEntity()"
                            title="Copy (Ctrl+C)">
                            <i class="fas fa-copy"></i> Copy
                        </button>
                        <button class="btn btn-sm btn-outline-secondary fw-bold" onclick="pasteEntity()"
                            title="Paste (Ctrl+V)">
                            <i class="fas fa-paste"></i> Paste
                        </button>
                    </div>

                    <div class="ms-auto d-flex gap-2 align-items-end border-start ps-3">
                        <div>
                            <label class="small text-muted mb-0">Canvas W</label>
                            <input type="number" id="map_w" class="form-control form-control-sm border-info"
                                value="2000" style="width: 80px;">
                        </div>
                        <div>
                            <label class="small text-muted mb-0">Canvas H</label>
                            <input type="number" id="map_h" class="form-control form-control-sm border-info"
                                value="1500" style="width: 80px;">
                        </div>
                        <div>
                            <button class="btn btn-sm btn-outline-info" onclick="resizeArtboard()">
                                <i class="fas fa-expand-arrows-alt"></i> Update
                            </button>
                        </div>
                    </div>
                </div>

                <div class="modal-body p-0 d-flex overflow-hidden">
                    <div class="flex-grow-1 position-relative" id="canvasContainer"
                        style="overflow: auto; background: #d6d8db; cursor: crosshair;">
                        <canvas id="mapCanvas"></canvas>
                    </div>

                    <!-- Builder Right Panel (Responsive) -->
                    <div class="bg-white border-start shadow-sm p-3 builder-panel-responsive"
                        style="width: 350px; overflow-y: auto;" id="builderRightPanel">
                        <!-- Mobile Close Button -->
                        <button type="button" class="btn-close float-end d-lg-none"
                            onclick="closeMobileBuilderPanel()"></button>
                        <h6 class="fw-bold border-bottom pb-2 mb-3">Entity Properties</h6>

                        <form id="visualUnitForm" style="display:none;">
                            <input type="hidden" id="v_edit_id" name="v_edit_id">
                            <input type="hidden" id="v_map_coordinates" name="map_coordinates">

                            <div class="mb-2">
                                <label class="form-label small fw-bold mb-1">Entity Type (Zameen) <span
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

                            <div id="plotOnlyFields">
                                <div class="mb-2 p-2 bg-light border rounded border-primary">
                                    <h6 class="fw-bold border-bottom pb-1 small mb-2 text-primary"><i
                                            class="fas fa-ruler-combined"></i> Plot Dimensions</h6>
                                    <div class="mb-2">
                                        <!-- Yahan name="boundaries[master_area]" add kiya hai -->
                                        <select class="form-select form-select-sm border-success" id="v_master_area"
                                            name="boundaries[master_area]" onchange="applyMasterArea()">
                                            <option value="">-- Custom Manual Entry --</option>
                                        </select>
                                    </div>

                                    <div class="row g-1">
                                        <div class="col-4">
                                            <label class="small text-muted mb-0">Front</label>
                                            <!-- Yahan name="boundaries[front]" add kiya hai -->
                                            <input type="number" step="0.01"
                                                class="form-control form-control-sm v-calc-area" id="v_new_front"
                                                name="boundaries[front]">
                                        </div>
                                        <div class="col-4">
                                            <label class="small text-muted mb-0">Length</label>
                                            <!-- Yahan name="boundaries[length]" add kiya hai -->
                                            <input type="number" step="0.01"
                                                class="form-control form-control-sm v-calc-area" id="v_new_length"
                                                name="boundaries[length]">
                                        </div>
                                        <div class="col-4">
                                            <label class="small text-muted mb-0">SqFt</label>
                                            <input type="number" step="0.01"
                                                class="form-control form-control-sm bg-white fw-bold text-success"
                                                id="v_new_total" name="manual_area" readonly tabindex="-1">
                                        </div>
                                    </div>
                                    <small class="text-muted" style="font-size:10px;">For accurate map
                                        calculations</small>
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

                            <div class="p-2 mb-2 mt-2 rounded bg-light border">
                                <h6 class="fw-bold border-bottom pb-1 small mb-2 text-primary"><i
                                        class="fas fa-paint-brush"></i> Appearance</h6>
                                <div class="row g-1">
                                    <div class="col-4">
                                        <label class="form-label small fw-bold mb-0">Angle</label>
                                        <input type="number" class="form-control form-control-sm px-1" id="v_text_angle"
                                            name="boundaries[text_angle]" value="0">
                                    </div>
                                    <div class="col-4">
                                        <label class="form-label small fw-bold mb-0">Font Sz</label>
                                        <input type="number" class="form-control form-control-sm px-1" id="v_text_size"
                                            name="boundaries[text_size]" value="70">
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

    <!-- 🟢 MASTER LAYOUT VIEWER MODAL 🟢 -->
    <div class="modal fade" id="masterMapModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-fullscreen">
            <div class="modal-content bg-light">
                <div class="modal-header bg-primary text-white py-2 px-3 d-flex flex-wrap align-items-center justify-content-between"
                    style="border-bottom: 2px solid #0d6efd;">
                    <div class="d-flex flex-column mb-2 mb-md-0" style="max-width: 70%;">
                        <h5 class="modal-title fs-5 mb-1 d-flex align-items-center flex-wrap">
                            <i class="fas fa-map me-2"></i> <span class="me-2">Master Layout Plan</span>
                            <small id="viewerPhaseName" class="text-warning fw-normal"
                                style="font-size: 0.85rem;"></small>
                        </h5>
                        <div class="d-flex gap-2 flex-wrap">
                            <span class="badge bg-success rounded-pill px-2 py-1"><i
                                    class="fas fa-check-circle me-1"></i>Available</span>
                            <span class="badge bg-danger rounded-pill px-2 py-1"><i
                                    class="fas fa-times-circle me-1"></i>Booked</span>
                            <span class="badge bg-warning text-dark rounded-pill px-2 py-1"><i
                                    class="fas fa-pause-circle me-1"></i>Hold</span>
                        </div>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <button class="btn btn-sm btn-outline-light d-flex align-items-center" onclick="printViewerMap()"
                            title="Print Map">
                            <i class="fas fa-print me-1"></i> <span class="d-none d-sm-inline">Print</span>
                        </button>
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
                            <div class="d-flex align-items-center mb-1">
                                <span class="border me-2"
                                    style="width:15px; height:15px; background:rgba(255, 255, 255, 1); border-color:#28a745 !important;"></span>
                                Residential Plot
                            </div>
                            <div class="d-flex align-items-center mb-1">
                                <span class="border me-2"
                                    style="width:15px; height:15px; background:rgba(255, 193, 7, 1); border-color:#e0a800 !important;"></span>
                                Commercial
                            </div>
                            <div class="d-flex align-items-center mb-1">
                                <span class="border me-2"
                                    style="width:15px; height:15px; background:rgba(100, 100, 100, 1); border-color:#000000 !important;"></span>
                                Road
                            </div>
                            <div class="d-flex align-items-center mb-1">
                                <span class="border me-2"
                                    style="width:15px; height:15px; background:rgba(40, 167, 69, 1); border-color:#1e7e34 !important;"></span>
                                Park / Garden
                            </div>
                            <div class="d-flex align-items-center mb-1">
                                <span class="border me-2"
                                    style="width:15px; height:15px; background:rgba(253, 126, 20, 1); border-color:#d39e00 !important;"></span>
                                Temple
                            </div>
                            <div class="d-flex align-items-center mb-1">
                                <span class="border me-2"
                                    style="width:15px; height:15px; background:rgba(32, 201, 151, 1); border-color:#17a2b8 !important;"></span>
                                Mosque
                            </div>
                            <div class="d-flex align-items-center">
                                <span class="border me-2"
                                    style="width:15px; height:15px; background:rgba(220, 220, 220, 1); border-style:dashed !important;"></span>
                                Future Extension
                            </div>
                        </div>
                    </div>

                    <!-- Viewer Right Panel (Desktop Only) -->
                    <div class="bg-white border-start shadow-sm p-3 d-none d-lg-block"
                        style="width: 320px; display: none;" id="viewerRightPanel">
                        <div class="text-center mb-3 pb-2 border-bottom">
                            <h4 id="vu_name" class="fw-bold text-primary mb-0"></h4>
                            <span id="vu_type" class="badge bg-secondary text-uppercase mt-1"></span>
                        </div>

                        <div id="vu_plot_details">
                            <p class="mb-2"><i class="fas fa-vector-square text-muted me-2"></i> <strong>Area:</strong>
                                <span id="vu_area"></span>
                            </p>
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
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <style>
        /* 🔥 MOBILE FLOATING POPUP CSS FOR MAP BUILDER 🔥 */
        @media (max-width: 991.98px) {
            .builder-panel-responsive {
                display: none !important;
            }

            .builder-panel-responsive.mobile-popup-active {
                display: block !important;
                position: fixed;
                top: 50%;
                left: 50%;
                transform: translate(-50%, -50%);
                width: 92% !important;
                max-height: 85vh;
                z-index: 1060;
                border-radius: 12px;
                box-shadow: 0px 10px 40px rgba(0, 0, 0, 0.5);
                background-color: white;
                overflow-y: auto;
            }

            #canvasContainer {
                width: 100% !important;
                flex-grow: 1;
            }
        }
    </style>
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/fabric.js/5.3.1/fabric.min.js"></script>

    <script>
        // 🟢 1. GLOBAL VARIABLES & UTILITIES 🟢
        let table, globalContext = {},
            allPhasesData = [];
        let phaseEntitiesData = {};
        let canvas, isDrawing = false,
            currentPoints = [],
            activeLine, activeShape;
        let linesArray = [];
        let currentPhaseId = null;
        let viewerCanvas;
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
            }
        }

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
                }
            }
        }

        // 🔥 FIRE-TESTED ZOOM LOGIC: Centers perfectly on all screens 🔥
        window.getMapFocusZoom = function(containerW, containerH, w, h) {
            let padding = 60; // Thodi extra padding dono sides ke liye
            let zoomX = (containerW - (padding * 2)) / w;
            let zoomY = (containerH - (padding * 2)) / h;
            let zoom = Math.min(zoomX, zoomY);

            if (zoom > 1) zoom = 1;
            if (zoom < 0.05) zoom = 0.05;

            return {
                zoom: zoom,
                cx: w / 2, // Map ka exact center point X
                cy: h / 2 // Map ka exact center point Y
            };
        };

        window.createEntityGroup = function(unitData, targetCanvas, isViewer, hideText = false) {
            let rawCoords = (unitData.is_sliced && unitData.virtual_map_coordinates) ? unitData
                .virtual_map_coordinates : unitData.map_coordinates;
            if (!rawCoords || rawCoords.length === 0) return null;

            let points = typeof rawCoords === 'string' ? JSON.parse(rawCoords) : rawCoords;
            let rawBounds = (unitData.is_sliced && unitData.virtual_boundaries) ? unitData.virtual_boundaries : unitData
                .boundaries;
            let bData = typeof rawBounds === 'string' ? JSON.parse(rawBounds) : (rawBounds || {});

            // 🔥 FIX: COMPASS RENDERING LOGIC YAHAN WAPAS AAYEGA 🔥
            if (unitData.entity_type && unitData.entity_type.toLowerCase() === 'compass') {
                let svgString =
                    `<svg xmlns="http://www.w3.org/2000/svg" width="100" height="100" viewBox="0 0 100 100"><circle cx="50" cy="50" r="45" fill="#ffffff" stroke="#333333" stroke-width="3"/><polygon points="50,10 60,50 50,45 40,50" fill="#e74c3c"/><polygon points="50,90 60,50 50,55 40,50" fill="#95a5a6"/><text x="50" y="28" font-family="Arial" font-size="16" font-weight="bold" fill="#000000" text-anchor="middle">N</text></svg>`;

                fabric.loadSVGFromString(svgString, function(objects, options) {
                    let compass = fabric.util.groupSVGElements(objects, options);
                    let minX = Math.min(...points.map(p => p.x)),
                        minY = Math.min(...points.map(p => p.y));
                    let maxX = Math.max(...points.map(p => p.x)),
                        maxY = Math.max(...points.map(p => p.y));
                    let compassAngle = bData.angle ? parseFloat(bData.angle) : 0;

                    let cx = minX + (maxX - minX) / 2;
                    let cy = minY + (maxY - minY) / 2;
                    let w = maxX - minX;
                    let h = maxY - minY;

                    compass.set({
                        left: cx,
                        top: cy,
                        originX: 'center',
                        originY: 'center',
                        angle: compassAngle,
                        scaleX: w / 100,
                        scaleY: h / 100,
                        lockUniScaling: true,
                        selectable: !isViewer, // Viewer me select nahi hoga, builder me hoga
                        evented: true,
                        hasControls: !isViewer, // Viewer me controls hide
                        hasBorders: !isViewer,
                        db_id: unitData.id,
                        db_data: unitData,
                        id: 'compass_icon',
                        original_cx: cx,
                        original_cy: cy,
                        original_points: points
                    });

                    if (isViewer) {
                        compass.on('mousedown', function() {
                            showViewerDetails(this.db_data);
                        });
                    }

                    targetCanvas.add(compass);
                    compass.bringToFront();
                    targetCanvas.renderAll();
                });
                // Return null so it doesn't create the default polygon shape for compass
                return null;
            }
            let isBookableEntity = (unitData.virtual_area != null || unitData.property_area_id != null);
            let eTypeLower = (unitData.entity_type || '').toLowerCase();
            let bgColor = bData.color || ENTITY_HEX_COLORS[eTypeLower] || '#ffffff';
            let txtColor = bData.text_color || '#000000';
            let fillCol = hexToRgba(bgColor, 1);
            let strokeCol = '#333333';
            let sWidth = 0.5;

            if (isBookableEntity) {
                if (unitData.availability_status === 'booked') {
                    fillCol = 'rgba(220,53,69,1)';
                    strokeCol = '#bd2130';
                } else if (unitData.availability_status === 'hold') {
                    fillCol = 'rgba(255,193,7,1)';
                    strokeCol = '#d39e00';
                }
            }

            let minX = Math.min(...points.map(p => p.x)),
                minY = Math.min(...points.map(p => p.y));
            let maxX = Math.max(...points.map(p => p.x)),
                maxY = Math.max(...points.map(p => p.y));
            let cx = minX + (maxX - minX) / 2,
                cy = minY + (maxY - minY) / 2;
            let polyW = maxX - minX,
                polyH = maxY - minY;

            let dispName = unitData.display_unit_number || unitData.unit_number;
            let dispNameStr = dispName.toString();
            let textToDraw = (unitData.unit_number === dispName) ? dispNameStr : "";

            if (unitData.unit_number !== dispName) {
                strokeCol = fillCol;
                sWidth = 1;
            }

            let relativePoints = points.map(p => ({
                x: p.x - cx,
                y: p.y - cy
            }));
            let poly = new fabric.Polygon(relativePoints, {
                fill: fillCol,
                stroke: strokeCol,
                strokeWidth: sWidth,
                originX: 'center',
                originY: 'center',
                left: 0,
                top: 0,
                objectCaching: false
            });

            let textAngle = bData.text_angle ? parseFloat(bData.text_angle) : 0;
            let dbTextSize = bData.text_size ? parseFloat(bData.text_size) : 50;
            let isRotated = (Math.abs(textAngle) === 90 || Math.abs(textAngle) === 270);
            let textLenLimit = Math.max(1, dispNameStr.length * 0.55);
            let maxAllowedWidth = (isRotated ? polyH : polyW) * 0.8 / textLenLimit;
            let maxAllowedHeight = (isRotated ? polyW : polyH) * 0.7;
            let textSize = Math.min(dbTextSize, maxAllowedHeight, maxAllowedWidth);
            if (textSize < 8) textSize = 8;

            // FIX: Removed hideText condition to ensure label renders
            let text = new fabric.Text(textToDraw, {
                left: 0,
                top: 0,
                fontSize: textSize,
                fill: txtColor,
                originX: 'center',
                originY: 'center',
                fontWeight: 'bold',
                angle: textAngle,
                objectCaching: false
            });

            // 🔥 NAYA FIX YAHAN HAI 🔥 (Locking movement for Viewer)
            let group = new fabric.Group([poly, text], {
                left: cx,
                top: cy,
                originX: 'center',
                originY: 'center',
                selectable: !isViewer, // Viewer me select hi nahi hoga
                evented: true,
                hasControls: false,
                lockMovementX: isViewer, // X axis me move lock
                lockMovementY: isViewer, // Y axis me move lock
                db_id: unitData.id,
                db_data: unitData,
                original_cx: cx,
                original_cy: cy,
                original_points: points
            });

            if (isViewer) group.on('mousedown', function() {
                showViewerDetails(this.db_data);
            });
            targetCanvas.add(group);
            return group;
        }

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
                            return data ?
                                `<span class="fw-bold"><i class="fas fa-building me-1 text-muted"></i> ${data.company_name}</span>` :
                                'N/A';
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
                            let areaVal = row.virtual_area ? row.virtual_area : (data ? data
                                .area_name : 'N/A');
                            return `<span class="fw-bold fs-6 text-success">${areaVal} SqFt</span> <br><small class="text-muted"><i class="fas fa-layer-group"></i> ${row.entity_type}</small>`;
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
                        let areaVal = row.virtual_area ? row.virtual_area : (row.area ? row.area
                            .area_name : 'N/A');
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
                            `
                        <div class="card shadow-sm border-0 mb-3"><div class="card-body"><div class="d-flex justify-content-between align-items-start mb-2"><div class="d-flex align-items-center gap-2"><input type="checkbox" class="mobile-row-checkbox form-check-input mt-0" value="${row.id}" style="width: 1.2rem; height: 1.2rem;"><h6 class="mb-0 fw-bold text-primary">${row.unit_number}</h6></div><span class="badge ${row.status === 'active' ? 'bg-success' : 'bg-warning'}">${row.status.toUpperCase()}</span></div><div class="text-muted small mb-3"><i class="fas fa-building me-1 text-secondary"></i> ${row.company ? row.company.company_name : 'N/A'}<br><i class="fas fa-building me-1 text-info"></i> Project: ${projStr} (${phaseStr})<br><i class="fas fa-vector-square me-1"></i> Area: <span class="fw-bold text-success">${areaVal} SqFt</span><br><i class="fas fa-layer-group me-1"></i> ${chargeTags}<br><i class="fas fa-map me-1"></i> E:${row.boundaries?.east||'-'} W:${row.boundaries?.west||'-'} N:${row.boundaries?.north||'-'} S:${row.boundaries?.south||'-'}</div><div class="d-flex justify-content-end border-top pt-2">${buttons}</div></div></div>`;
                    });
                    $('#mobileCardsContainer').html(mobileHtml);
                    if (typeof window.applyPermissions === 'function') window.applyPermissions();
                }
            });

            $('#company_id').on('change', function() {
                let id = $(this).val();
                $('#branch_id, #project_id, #phase_id, #charge_ids, #entity_type').empty().trigger(
                    'change');
                if (id) loadBranches([id]);
            });
            $('#branch_id').on('change', function() {
                let bId = $(this).val() || '';
                $('#project_id, #phase_id, #charge_ids, #entity_type').empty().trigger('change');
                if (bId !== '') {
                    let apiParam = bId.startsWith('HO_') ? 'null' : bId;
                    let compId = bId.startsWith('HO_') ? bId.split('_')[1] : $('#company_id').val();
                    $.ajax({
                        url: `/api/v1/projects/get-by-branch/${apiParam}`,
                        type: 'GET',
                        data: compId ? {
                            company_id: compId
                        } : {},
                        success: function(res) {
                            let o = '<option value="">Select Project</option>';
                            res.data.forEach(p => o +=
                                `<option value="${p.id}">${p.project_name}</option>`);
                            $('#project_id').html(o);
                        }
                    });
                }
            });

            $('#project_id').on('change', function() {
                let pId = $(this).val();
                $('#phase_id, #charge_ids, #entity_type').empty().trigger('change');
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
                $('#charge_ids, #entity_type').empty().trigger('change');
                if (pId) {
                    $.get(`/api/v1/property-dependencies/charges/${pId}`, function(res) {
                        let o = '';
                        if (res.success && res.data) {
                            res.data.forEach(c => o +=
                                `<option value="${c.id}">${c.charge_name} (+${c.charge_percentage}%)</option>`
                            );
                        }
                        $('#charge_ids').html(o);
                    });
                    $.get(`/api/v1/map-entities/phase-data/${pId}`, function(res) {
                        let o = '<option value="">Select Entity Type</option>';
                        if (res.success && res.data) {
                            res.data.forEach(e => {
                                phaseEntitiesData[e.entity_name] = e;
                                o +=
                                    `<option value="${e.entity_name}">${e.entity_name}</option>`;
                            });
                        }
                        $('#entity_type').html(o);
                    });
                }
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
                if ($(window).width() >= 768) {
                    $('.row-checkbox:checked').each(function() {
                        ids.push($(this).val());
                    });
                } else {
                    $('.mobile-row-checkbox:checked').each(function() {
                        ids.push($(this).val());
                    });
                }
                if (ids.length === 0) return;
                Swal.fire({
                    title: 'Are you sure?',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#E53E3E',
                    confirmButtonText: 'Yes, delete!'
                }).then((result) => {
                    if (result.isConfirmed) {
                        $.post('/api/v1/property-units/bulk-delete', {
                            ids: ids
                        }, function(res) {
                            Swal.fire('Deleted!', res.message, 'success');
                            table.ajax.reload(null, false);
                            toggleBulkDeleteBtn();
                            $('#mobileFloatingAction').fadeOut();
                        });
                    }
                });
            });

            $('#propertyUnitForm').on('submit', function(e) {
                e.preventDefault();
                let id = $('#edit_id').val();
                let url = id ? `/api/v1/property-units/${id}` : '/api/v1/property-units';
                let method = id ? 'PUT' : 'POST';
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

            $('.v-calc-area').on('input', function() {
                let f = parseFloat($('#v_new_front').val()) || 0;
                let l = parseFloat($('#v_new_length').val()) || 0;
                let t = Math.round(f * l);
                $('#v_new_total').val(t > 0 ? t : '');
            });

            $('#visualUnitForm').on('submit', function(e) {
                e.preventDefault();
                let absPoints = [];
                if (activeShape) {
                    if (activeShape.type === 'rect') {
                        let tLeft = activeShape.left,
                            tTop = activeShape.top;
                        absPoints = [{
                            x: tLeft,
                            y: tTop
                        }, {
                            x: tLeft + activeShape.width * activeShape.scaleX,
                            y: tTop
                        }, {
                            x: tLeft + activeShape.width * activeShape.scaleX,
                            y: tTop + activeShape.height * activeShape.scaleY
                        }, {
                            x: tLeft,
                            y: tTop + activeShape.height * activeShape.scaleY
                        }];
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
                if (!editId && activeShape && activeShape.db_id) editId = activeShape.db_id;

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
                            title: 'Saved!',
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
                                virtual_area: $('#v_new_total').val(),
                                charge_ids: $('#v_charge_ids').val() || [],
                                boundaries: {
                                    text_angle: textAngle,
                                    text_size: textSize,
                                    color: customColor,
                                    text_color: customTextColor,
                                    east: $('#v_bound_east').val(),
                                    west: $('#v_bound_west').val(),
                                    north: $('#v_bound_north').val(),
                                    south: $('#v_bound_south').val(),
                                    master_area: $('#v_master_area').val(),
                                    front: $('#v_new_front').val(),
                                    length: $('#v_new_length').val()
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
                        let keptType = $('#v_entity_type').val();
                        let keptCharges = $('#v_charge_ids').val();
                        $('#visualUnitForm')[0].reset();
                        $('#v_edit_id').val('');
                        $('#v_entity_type').val(keptType).trigger('change');
                        $('#v_charge_ids').val(keptCharges).trigger('change.select2');
                        $('#v_text_size').val(50);

                        $('#builderRightPanel').removeClass('mobile-popup-active');
                        submitBtn.prop('disabled', false).html(
                            '<i class="fas fa-save"></i> Save to Map');
                        if (typeof table !== 'undefined') table.ajax.reload(null, false);
                    },
                    error: function(err) {
                        submitBtn.prop('disabled', false).html(
                            '<i class="fas fa-save"></i> Save to Map');
                        Swal.fire('Error', 'Server Error', 'error');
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
        });

        window.toggleBulkDeleteBtn = function() {
            $('#bulkDeleteBtn').toggle($('.row-checkbox:checked').length > 0);
        }
        window.fetchContextAndSetup = function() {
            $.get('/api/v1/context', function(res) {
                globalContext = res;
                if (res.is_god) {
                    $('#companyWrapper, #branchWrapper, #projectWrapper').show();
                    $.get('/api/v1/get-active-companies', function(r) {
                        let o = '<option value="">Select Company</option>';
                        if (r.data) r.data.forEach(c => o +=
                            `<option value="${c.id}">${c.company_name}</option>`);
                        $('#company_id').html(o).trigger('change');
                    });
                } else if (res.is_director) {
                    $('#branchWrapper, #projectWrapper').show();
                    $('#company_id').html(`<option value="${res.company_id}" selected>Company</option>`)
                        .trigger('change');
                } else {
                    $('#projectWrapper').show();
                    $('#company_id').html(`<option value="${res.company_id}" selected>Company</option>`)
                        .trigger('change');
                    $('#branch_id').html(`<option value="${res.branch_id}" selected>Branch</option>`).trigger(
                        'change');
                }
            });
        }

        window.openModal = function(type) {
            $('#propertyUnitForm')[0].reset();
            $('#edit_id').val('');
            $('#company_id, #branch_id, #project_id, #phase_id, #charge_ids, #entity_type').val(null).trigger('change');
            $('#statusWrapper').hide();
            $('#status').removeAttr('required');
            $('#modalTitle').text(type === 'direct' ? 'Add Unit' : 'Request Unit');
            $('#saveBtn').text(type === 'direct' ? 'Save' : 'Submit Request');
            $('#propertyUnitModal').modal('show');
        };

        window.editRow = function(btn) {
            let row = JSON.parse(decodeURIComponent($(btn).data('row')));
            $('#propertyUnitForm')[0].reset();
            $('#edit_id').val(row.id);
            $('#unit_number').val(row.unit_number);
            let areaVal = row.virtual_area ? row.virtual_area : (row.area ? row.area.area_name : '');
            $('#manual_area').val(areaVal);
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
            let cId = row.company_id,
                cName = row.company ? row.company.company_name : 'Selected Company';
            let bVal = row.branch_id ? row.branch_id : `HO_${cId}`,
                bName = row.branch ? row.branch.branch_name : `Head Office (${cName})`;
            let projId = row.project_id || (row.phase ? row.phase.project_id : null),
                projName = row.project ? row.project.project_name : 'Selected Project';
            let pId = row.phase_id,
                pName = row.phase ? row.phase.phase_name : 'Selected Phase';

            if (cId) {
                if (!$('#company_id').find(`option[value="${cId}"]`).length) $('#company_id').append(new Option(cName,
                    cId, true, true));
                $('#company_id').val(cId).trigger('change.select2');
            }
            if (bVal) {
                if (!$('#branch_id').find(`option[value="${bVal}"]`).length) $('#branch_id').append(new Option(bName,
                    bVal, true, true));
                $('#branch_id').val(bVal).trigger('change.select2');
            }
            if (projId) {
                if (!$('#project_id').find(`option[value="${projId}"]`).length) $('#project_id').append(new Option(
                    projName, projId, true, true));
                $('#project_id').val(projId).trigger('change.select2');
            }
            if (pId) {
                if (!$('#phase_id').find(`option[value="${pId}"]`).length) $('#phase_id').append(new Option(pName, pId,
                    true, true));
                $('#phase_id').val(pId).trigger('change.select2');
                $.get(`/api/v1/property-dependencies/charges/${pId}`, function(res) {
                    let o = '';
                    if (res.success && res.data) {
                        res.data.forEach(c => {
                            o +=
                                `<option value="${c.id}">${c.charge_name} (+${c.charge_percentage}%)</option>`;
                        });
                    }
                    $('#charge_ids').html(o);
                    if (row.charge_ids) {
                        $('#charge_ids').val(row.charge_ids).trigger('change.select2');
                    }
                });
                $.get(`/api/v1/map-entities/phase-data/${pId}`, function(res) {
                    let o = '<option value="">Select Entity Type</option>';
                    if (res.success && res.data) {
                        res.data.forEach(e => {
                            o += `<option value="${e.entity_name}">${e.entity_name}</option>`;
                        });
                    }
                    $('#entity_type').html(o);
                    if (row.entity_type) {
                        if (!$('#entity_type').find(`option[value="${row.entity_type}"]`).length) {
                            $('#entity_type').append(new Option(row.entity_type, row.entity_type, true, true));
                        }
                        $('#entity_type').val(row.entity_type).trigger('change.select2');
                    }
                });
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
            loadMasterAreas();
            $.get(`/api/v1/map-entities/phase-data/${phaseId}`, function(res) {
                let oEntity = '<option value="">Select Entity...</option>';
                phaseEntitiesData = {};
                if (res.success && res.data) {
                    res.data.forEach(e => {
                        phaseEntitiesData[e.entity_name] = e;
                        oEntity += `<option value="${e.entity_name}">${e.entity_name}</option>`;
                    });
                }
                $('#v_entity_type').html(oEntity);
            });
            $.get(`/api/v1/property-dependencies/charges/${phaseId}`, function(res) {
                let oCharge = '';
                if (res.success && res.data) {
                    res.data.forEach(c => {
                        oCharge +=
                            `<option value="${c.id}">${c.charge_name} (+${c.charge_percentage}%)</option>`;
                    });
                }
                $('#v_charge_ids').html(oCharge).trigger('change');
            });
            $.get(`/api/v1/property-units/phase-map/${phaseId}?_t=${Date.now()}`, function(res) {

                $('#builderPhaseName').text(` (Phase ID: ${phaseId})`);
                $('#mapBuilderModal').modal('show');
                let bestSize = calculateDynamicMapSize(2500, 2500, res.units);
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

        window.syncMapFromServer = function() {
            if (!currentPhaseId) return;

            Swal.fire({
                title: 'Syncing Latest Map...',
                allowOutsideClick: false,
                didOpen: () => Swal.showLoading()
            });

            $.get(`/api/v1/property-units/phase-map/${currentPhaseId}?_t=${Date.now()}`, function(res) {
                Swal.close();
                if (!res.success) {
                    return Swal.fire('Error', res.message || 'Failed to sync map.', 'error');
                }

                // Purana local canvas size cache hata kar latest units ke hisaab se calculate karein
                localStorage.removeItem('map_size_' + currentPhaseId);
                let bestSize = calculateDynamicMapSize(2500, 2500, res.units);

                // Canvas ko latest DB units ke sath re-render karein
                initBlankCanvas(bestSize.w, bestSize.h, res.units);

                Swal.fire({
                    toast: true,
                    position: 'top-end',
                    icon: 'success',
                    title: `Map Synced! (${res.units ? res.units.length : 0} units loaded)`,
                    showConfirmButton: false,
                    timer: 2500
                });
            }).fail(function() {
                Swal.close();
                Swal.fire('Error', 'Server se latest map fetch nahi ho paya.', 'error');
            });
        };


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
            let isBookable = typeLower.includes('plot') || typeLower.includes('commercial') || typeLower.includes(
                'shop') || typeLower.includes('villa') || typeLower.includes('simplex') || typeLower.includes(
                'duplex');
            if (isBookable) {
                $('#plotOnlyFields').slideDown();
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
        };

        window.calculateDynamicMapSize = function(baseW, baseH, existingUnits) {
            let savedSize = localStorage.getItem('map_size_' + currentPhaseId);
            if (savedSize) {
                let parsed = JSON.parse(savedSize);
                if (parsed.w && parsed.h) return {
                    w: parsed.w,
                    h: parsed.h
                };
            }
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
            // 🔥 NAYA FIX: Ensure existingUnits ek array hi ho 🔥
            if (existingUnits && Array.isArray(existingUnits)) {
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
            maxW = Math.ceil(maxW / 50) * 50;
            maxH = Math.ceil(maxH / 50) * 50;
            return {
                w: maxW,
                h: maxH
            };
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
                strokeWidth: 1 / focus.zoom,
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
            // Formula wapis laga diya taaki theek center me open ho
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
                // Perfect alignment ke liye isko update karein
                vpt[4] = (container.clientWidth / 2) - (focus.cx * focus.zoom);
                vpt[5] = (container.clientHeight / 2) - (focus.cy * focus.zoom);

                renderExistingUnits(existingUnits, canvas);
                attachCanvasEvents(canvas);
                attachDrawingEvents(canvas);
                canvas.renderAll();
                restoreUnsavedProgress();
            });
        }

        window.resizeArtboard = function() {
            if (!canvas) return;
            let container = document.getElementById('canvasContainer');
            let newW = parseFloat($('#map_w').val());
            let newH = parseFloat($('#map_h').val());
            if (!newW || !newH || newW <= 0 || newH <= 0) {
                return Swal.fire('Error', 'Please enter valid width and height.', 'error');
            }

            localStorage.setItem('map_size_' + currentPhaseId, JSON.stringify({
                w: newW,
                h: newH
            }));
            let artboard = canvas.getObjects().find(o => o.id === 'artboard_bg');
            let oldGrid = canvas.getObjects().find(o => o.id === 'grid_bg');
            let focus = getMapFocusZoom(container.clientWidth, container.clientHeight, newW, newH, window
                .currentMapUnits);

            if (artboard) {
                artboard.set({
                    width: newW,
                    height: newH,
                    strokeWidth: 1 / focus.zoom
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
            vpt[5] = 20; // 🔥 FIX FOR WHITE SPACE

            canvas.renderAll();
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
            let dbShapes = canvas.getObjects().filter(o => o.db_data || o.db_id || o.isNewGenerated || o.id ===
                'temp_new');

            dbShapes.forEach(o => o.set({
                visible: false
            }));
            canvas.discardActiveObject();
            if (artboard) artboard.set({
                visible: false
            });

            let minX = Infinity,
                minY = Infinity,
                maxX = -Infinity,
                maxY = -Infinity;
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
                minX = 0;
                minY = 0;
                maxX = parseFloat($('#map_w').val()) || 2000;
                maxY = parseFloat($('#map_h').val()) || 1500;
            }
            let padding = 50;
            let finalLeft = Math.max(0, minX - padding);
            let finalTop = Math.max(0, minY - padding);
            let finalWidth = (maxX - minX) + (padding * 2);
            let finalHeight = (maxY - minY) + (padding * 2);
            let tempBg = new fabric.Rect({
                left: finalLeft,
                top: finalTop,
                width: finalWidth,
                height: finalHeight,
                fill: '#ffffff',
                selectable: false,
                evented: false
            });
            canvas.add(tempBg);
            tempBg.sendToBack();

            let originalVpt = canvas.viewportTransform.slice();
            canvas.setViewportTransform([1, 0, 0, 1, 0, 0]);
            canvas.renderAll();
            let exportOptions = {
                format: 'jpeg',
                quality: 1,
                multiplier: 1,
                left: finalLeft,
                top: finalTop,
                width: finalWidth,
                height: finalHeight
            };
            let dataURL = canvas.toDataURL(exportOptions);

            canvas.setViewportTransform(originalVpt);
            canvas.remove(tempBg);
            if (grid) {
                canvas.add(grid);
                grid.sendToBack();
            }
            if (artboard) {
                artboard.set({
                    visible: true
                });
                artboard.sendToBack();
            }
            dbShapes.forEach(o => o.set({
                visible: true
            }));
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

        window.attachCanvasEvents = function(targetCanvas) {
            targetCanvas.on('mouse:wheel', function(opt) {
                let delta = opt.e.deltaY;
                let zoom = targetCanvas.getZoom() * (0.999 ** delta);
                if (zoom > 20) zoom = 20;
                if (zoom < 0.05) zoom = 0.05;
                targetCanvas.zoomToPoint({
                    x: opt.e.offsetX,
                    y: opt.e.offsetY
                }, zoom);
                opt.e.preventDefault();
                opt.e.stopPropagation();
            });

            targetCanvas.on('object:moving', function(options) {
                let obj = options.target;
                if (!obj || obj.id === 'artboard_bg' || obj.id === 'grid_bg' || obj.id === 'compass_icon')
                    return;
                let snapZone = 15;
                let grid = 50;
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

            targetCanvas.on('object:modified', function(options) {
                let obj = options.target;
                if (!obj) return;

                if (obj.id === 'compass_icon' && obj.db_id) {
                    let halfW = (100 * obj.scaleX) / 2;
                    let halfH = (100 * obj.scaleY) / 2;
                    let absPoints = [{
                            x: Math.round(obj.left - halfW),
                            y: Math.round(obj.top - halfH)
                        },
                        {
                            x: Math.round(obj.left + halfW),
                            y: Math.round(obj.top - halfH)
                        },
                        {
                            x: Math.round(obj.left + halfW),
                            y: Math.round(obj.top + halfH)
                        },
                        {
                            x: Math.round(obj.left - halfW),
                            y: Math.round(obj.top + halfH)
                        }
                    ];
                    let angleVal = Math.round(obj.angle || 0);

                    // Local db_data bhi sync karein
                    if (obj.db_data) {
                        obj.db_data.boundaries = {
                            angle: angleVal
                        };
                        obj.db_data.map_coordinates = absPoints;
                    }

                    $.ajax({
                        url: `/api/v1/property-units/${obj.db_id}`,
                        type: 'POST',
                        data: {
                            _method: 'PUT',
                            entity_type: 'compass',
                            unit_number: 'Compass',
                            map_coordinates: JSON.stringify(absPoints),
                            'boundaries[angle]': angleVal,
                            phase_id: currentPhaseId,
                            _token: $('meta[name="csrf-token"]').attr('content')
                        },
                        success: function() {
                            console.log('Compass angle saved:', angleVal);
                        },
                        error: function(err) {
                            console.error('Compass save failed:', err.responseText);
                        }
                    });
                }

                // 2. Koi bhi saved Plot/Entity move hone par uski nayi position auto-save karein
                else if (obj.type === 'group' && obj.db_id && obj.db_data) {
                    let dx = obj.left - obj.original_cx;
                    let dy = obj.top - obj.original_cy;

                    if (Math.abs(dx) > 0.5 || Math.abs(dy) > 0.5) {
                        let newPoints = obj.original_points.map(p => ({
                            x: Math.round(p.x + dx),
                            y: Math.round(p.y + dy)
                        }));

                        // Local reference update karein taaki agli baar move karne par galat offset na aaye
                        obj.original_points = newPoints;
                        obj.original_cx = obj.left;
                        obj.original_cy = obj.top;
                        obj.db_data.map_coordinates = newPoints;

                        let d = obj.db_data;
                        let rawBounds = typeof d.boundaries === 'string' ? JSON.parse(d.boundaries) : (d
                            .boundaries || {});
                        let areaVal = d.virtual_area ? d.virtual_area : (d.area ? d.area.area_name : '');

                        $.ajax({
                            url: `/api/v1/property-units/${obj.db_id}`,
                            type: 'PUT',
                            data: {
                                entity_type: d.entity_type,
                                unit_number: d.unit_number,
                                phase_id: currentPhaseId,
                                map_coordinates: JSON.stringify(newPoints),
                                boundaries: rawBounds,
                                manual_area: areaVal,
                                charge_ids: d.charge_ids || [],
                                _token: $('meta[name="csrf-token"]').attr('content')
                            }
                        });
                    }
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

            // 🔥 MOBILE TOUCH EVENTS (Pinch Zoom & Two-Finger Pan) 🔥
            let lastTouchDist = 0;
            let lastTouchX = 0;
            let lastTouchY = 0;

            targetCanvas.on('touch:gesture', function(opt) {
                // Pinch to Zoom
                if (opt.e.touches && opt.e.touches.length === 2) {
                    let zoom = targetCanvas.getZoom() * opt.self.scale;
                    if (zoom > 20) zoom = 20;
                    if (zoom < 0.05) zoom = 0.05;
                    targetCanvas.zoomToPoint({
                        x: opt.self.x,
                        y: opt.self.y
                    }, zoom);
                    opt.e.preventDefault();
                    opt.e.stopPropagation();
                }
            });

            targetCanvas.on('touch:drag', function(opt) {
                // Two finger pan on mobile
                if (opt.e.touches && opt.e.touches.length === 2) {
                    let vpt = targetCanvas.viewportTransform;
                    vpt[4] += opt.self.x - lastTouchX;
                    vpt[5] += opt.self.y - lastTouchY;
                    targetCanvas.requestRenderAll();
                }
                lastTouchX = opt.self.x;
                lastTouchY = opt.self.y;
            });


        }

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
            }, {
                x: center.x + 50,
                y: center.y + 50
            }, {
                x: center.x - 50,
                y: center.y + 50
            }];

            $.post('/api/v1/property-units', {
                phase_id: currentPhaseId,
                entity_type: 'compass',
                unit_number: 'Compass',
                map_coordinates: JSON.stringify(points),
                _token: $('meta[name="csrf-token"]').attr('content')
            }).done(function(res) {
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
                } else {
                    Swal.fire('Error', res.message || 'Failed to add compass', 'error');
                }
            }).fail(function(err) {
                Swal.close();
                Swal.fire('Error', err.responseJSON?.message || 'Server Error. Could not add compass.',
                    'error');
            });
        };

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
                $('#builderRightPanel').removeClass('mobile-popup-active');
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
            $('#visualUnitForm')[0].reset();
            $('#instructionPanel').hide();
            $('#visualUnitForm').show();
            toggleEntityFields();
            currentPoints = [];
            linesArray = [];
            activeLine = null;
            activateSelectMode();
            if ($(window).width() < 992) {
                $('#builderRightPanel').addClass('mobile-popup-active');
            }
            saveUnsavedProgress();
        }

        window.closeMobileBuilderPanel = function() {
            $('#builderRightPanel').removeClass('mobile-popup-active');
            if (canvas) canvas.discardActiveObject().requestRenderAll();
        };

        window.handleSelection = function(e) {
            let obj = e.selected[0];
            if (!obj) return;
            if (obj.id === 'compass_icon' || obj.id === 'artboard_bg' || obj.id === 'grid_bg') return;

            $('#instructionPanel').hide();
            $('#visualUnitForm').show();
            $('#visualUnitForm')[0].reset();
            activeShape = obj;

            if (obj.type === 'group' && obj.db_data) {
                let data = obj.db_data;
                $('#v_edit_id').val(data.id || obj.db_id);
                $('#v_unit_number').val(data.unit_number);
                $('#v_entity_type').val(data.entity_type).trigger('change');
                $('#v_map_coordinates').val(JSON.stringify(data.map_coordinates));
                $('#v_master_area').val(data.boundaries?.master_area || '').trigger('change');
                $('#v_new_front').val(data.boundaries?.front || '');
                $('#v_new_length').val(data.boundaries?.length || '');
                if (data.charge_ids) {
                    let cIds = (typeof data.charge_ids === 'string') ? JSON.parse(data.charge_ids) : data.charge_ids;
                    $('#v_charge_ids').val(cIds).trigger('change.select2');
                } else {
                    $('#v_charge_ids').val(null).trigger('change.select2');
                }
                $('#v_text_angle').val(data.boundaries?.text_angle || 0);
                $('#v_text_size').val(data.boundaries?.text_size || 16);
                $('#v_custom_color').val(data.boundaries?.color || ENTITY_HEX_COLORS[data.entity_type] || '#ffffff');
                $('#v_text_color').val(data.boundaries?.text_color || '#000000');
                $('#v_bound_east').val(data.boundaries?.east || '');
                $('#v_bound_west').val(data.boundaries?.west || '');
                $('#v_bound_north').val(data.boundaries?.north || '');
                $('#v_bound_south').val(data.boundaries?.south || '');
                let areaVal = data.virtual_area ? data.virtual_area : (data.area ? data.area.area_name : '');
                $('#v_new_total').val(areaVal);
            } else {
                $('#v_edit_id').val('');
                if (obj.temp_custom_color) $('#v_custom_color').val(obj.temp_custom_color);
                if (obj.temp_text_color) $('#v_text_color').val(obj.temp_text_color);
            }
            if ($(window).width() < 992) {
                $('#builderRightPanel').addClass('mobile-popup-active');
            }
        }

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
            if (count > 0) Swal.fire({
                toast: true,
                position: 'top-end',
                icon: 'success',
                title: `Color applied to ${count} unsaved shapes!`,
                showConfirmButton: false,
                timer: 2000
            });
            else Swal.fire({
                toast: true,
                position: 'top-end',
                icon: 'info',
                title: 'No unsaved shapes found.',
                showConfirmButton: false,
                timer: 2000
            });
        };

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
                                $('#builderRightPanel').removeClass('mobile-popup-active');
                                if (typeof table !== 'undefined') table.ajax.reload(null, false);
                                Swal.fire('Deleted!', 'Permanently removed from database.',
                                    'success');
                            }
                        });
                    } else {
                        canvas.remove(activeShape);
                        $('#visualUnitForm').hide();
                        $('#instructionPanel').show();
                        $('#builderRightPanel').removeClass('mobile-popup-active');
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
                    $('#masterMapModal').modal('show');

                    setTimeout(() => {
                        // 🔥 FIX YAHAN HAI: Sirf mapRes.units bhejna hai, URL nahi 🔥
                        initViewerCanvas(mapRes.units);
                    }, 500);
                });
            });
        };

        window.showMapSelectorSwal = function(title, btnText, callback) {
            Swal.fire({
                title: title,
                html: ` <div class="text-start px-2"> 
                            <label class="small fw-bold">Company</label> <select id="swal_company_id" class="form-select mb-2"><option value="">Select Company</option></select> 
                            <label class="small fw-bold">Branch</label> <select id="swal_branch_id" class="form-select mb-2"><option value="">Select Branch</option></select> 
                            <label class="small fw-bold">Project</label> <select id="swal_project_id" class="form-select mb-2"><option value="">Select Project</option></select> 
                            <label class="small fw-bold text-primary">Phase <span class="text-danger">*</span></label> <select id="swal_phase_id" class="form-select mb-2 border-primary"><option value="">Select Phase</option></select> 
                        </div> `,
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
                        let cId = $('#swal_company_id').val();
                        $('#swal_project_id, #swal_phase_id').html(
                            '<option value="">Select</option>');
                        if (bId !== '') {
                            $.ajax({
                                url: `/api/v1/projects/get-by-branch/${bId}`,
                                type: 'GET',
                                data: cId ? {
                                    company_id: cId
                                } : {},
                                success: function(res) {
                                    let oP = '<option value="">Select Project</option>';
                                    res.data.forEach(p => oP +=
                                        `<option value="${p.id}">${p.project_name}</option>`
                                    );
                                    $('#swal_project_id').html(oP);
                                }
                            });
                        }
                    });
                    $('#swal_project_id').on('change', function() {
                        let pId = $(this).val();
                        let cId = $('#swal_company_id').val();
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
                    let projName = $('#swal_project_id option:selected').text().trim();
                    let phName = $('#swal_phase_id option:selected').text().trim();
                    window.currentMapPrintTitle = `${projName} - ${phName}`;
                    return phaseId;
                }
            }).then((result) => {
                if (result.isConfirmed && result.value) callback(result.value);
            });
        };

        window.initViewerCanvas = function(existingUnits) {
            let container = document.getElementById('viewerCanvasContainer');
            $(container).empty().append('<canvas id="viewerCanvas"></canvas>');

            viewerCanvas = new fabric.Canvas('viewerCanvas', {
                width: container.clientWidth,
                height: container.clientHeight,
                backgroundColor: '#ffffff',
                selection: false,
                hoverCursor: 'pointer',
                allowTouchScrolling: false // Canvas par touch fabric hamesha khud handle karega
            });

            // Map ka area properly calculate karein 
            let bestSize = calculateDynamicMapSize ? calculateDynamicMapSize(2500, 2500, existingUnits) : {
                w: 2500,
                h: 2500
            };
            // fallback for viewer.blade.php where calculateDynamicMapSize might not be fully functional.

            let maxW = bestSize.w;
            let maxH = bestSize.h;

            // Recompute max dimensions from existing units explicitly for viewer
            if (existingUnits && existingUnits.length > 0) {
                existingUnits.forEach(u => {
                    let coords = typeof u.map_coordinates === 'string' ? JSON.parse(u.map_coordinates) : u
                        .map_coordinates;
                    if (Array.isArray(coords)) {
                        coords.forEach(p => {
                            if (p.x > maxW) maxW = p.x;
                            if (p.y > maxH) maxH = p.y;
                        });
                    }
                });
                maxW = Math.ceil(maxW / 50) * 50;
                maxH = Math.ceil(maxH / 50) * 50;
            }

            let focus = window.getMapFocusZoom(container.clientWidth, container.clientHeight, maxW, maxH);
            viewerCanvas.setZoom(focus.zoom);

            let vpt = viewerCanvas.viewportTransform;
            // Center the entire map
            vpt[4] = (container.clientWidth / 2) - (focus.cx * focus.zoom);
            vpt[5] = (container.clientHeight / 2) - (focus.cy * focus.zoom);

            renderExistingUnits(existingUnits, viewerCanvas);
            attachCanvasEvents(viewerCanvas);
            viewerCanvas.renderAll();
        }

        window.showViewerDetails = function(data) {
            let dispName = data.display_unit_number || data.unit_number;
            let groupUnits = currentMapUnits.filter(u => (u.display_unit_number === dispName || u.unit_number ===
                dispName) && u.availability_status === data.availability_status);
            let anchorUnit = groupUnits.find(u => u.unit_number === dispName) || data;
            let displayType = anchorUnit.entity_type.replace('_temp', '');
            let typeLower = displayType.toLowerCase();
            let isBookable = typeLower.includes('plot') || typeLower.includes('commercial') || typeLower.includes(
                'shop') || typeLower.includes('villa') || typeLower.includes('simplex') || typeLower.includes(
                'duplex');

            let statusBadge = '';
            if (anchorUnit.availability_status === 'available') statusBadge =
                '<span class="badge bg-success fs-6">AVAILABLE</span>';
            else if (anchorUnit.availability_status === 'booked') statusBadge =
                '<span class="badge bg-danger fs-6">BOOKED</span>';
            else statusBadge = '<span class="badge bg-warning text-dark fs-6">HOLD</span>';

            let totalArea = 0,
                isMerged = groupUnits.length > 1;
            let displayArea = 'N/A',
                catStr = 'N/A',
                chargesText = 'None';
            let boundEast = 'N/A',
                boundWest = 'N/A',
                boundNorth = 'N/A',
                boundSouth = 'N/A';

            if (isBookable) {
                catStr = (anchorUnit.area && anchorUnit.area.category) ? anchorUnit.area.category.category_name : 'N/A';
                groupUnits.forEach(u => {
                    if (u.virtual_area) totalArea += parseFloat(u.virtual_area);
                    else if (u.area && u.area.area_name) totalArea += parseFloat(u.area.area_name);
                });
                displayArea = `${totalArea} Sq Ft`;
                if (isMerged) displayArea += ' (Combined)';
                else if (anchorUnit.is_sliced || data.virtual_area) displayArea += ' (Sliced)';
                chargesText = (anchorUnit.charge_names && anchorUnit.charge_names.length > 0) ? anchorUnit.charge_names
                    .join(', ') : 'None';

                function getExternalBoundary(direction) {
                    let myGroupNames = groupUnits.map(g => g.unit_number.toString());
                    let externalName = 'N/A';
                    for (let u of groupUnits) {
                        let uBounds = (u.is_sliced && u.virtual_boundaries) ? u.virtual_boundaries : u.boundaries;
                        let uBData = typeof uBounds === 'string' ? JSON.parse(uBounds) : (uBounds || {});
                        let neighborName = uBData[direction]?.toString();
                        if (neighborName && !myGroupNames.includes(neighborName)) {
                            externalName = neighborName;
                            break;
                        }
                    }
                    if (externalName !== 'N/A' && !externalName.toLowerCase().includes('road') && !externalName
                        .toLowerCase().includes('park') && !externalName.toLowerCase().includes('future')) {
                        let oppositeDir = {
                            'east': 'west',
                            'west': 'east',
                            'north': 'south',
                            'south': 'north'
                        } [direction];
                        let exactMatch = currentMapUnits.find(u => u.unit_number.toString() === externalName && !u
                            .is_sliced);
                        if (exactMatch) return externalName;
                        let touchingPiece = currentMapUnits.find(u => {
                            if (groupUnits.some(gu => gu.id === u.id)) return false;
                            if (u.unit_number.toString().includes(externalName) || externalName.includes(u
                                    .unit_number.toString().replace(/[A-Za-z]/g, ''))) {
                                let nBData = typeof((u.is_sliced && u.virtual_boundaries) ? u
                                    .virtual_boundaries : u.boundaries) === 'string' ? JSON.parse((u
                                        .is_sliced && u.virtual_boundaries) ? u.virtual_boundaries : u
                                    .boundaries) : ((u.is_sliced && u.virtual_boundaries) ? u
                                    .virtual_boundaries : u.boundaries) || {};
                                return myGroupNames.includes(nBData[oppositeDir]?.toString());
                            }
                            return false;
                        });
                        if (touchingPiece) return touchingPiece.unit_number;
                    }
                    return externalName;
                }
                boundEast = getExternalBoundary('east');
                boundWest = getExternalBoundary('west');
                boundNorth = getExternalBoundary('north');
                boundSouth = getExternalBoundary('south');
            }

            if ($(window).width() < 992) {
                let mobileHtml = `
                <div class="text-center mb-3">
                    <h3 class="fw-bold text-primary mb-0">${dispName}</h3>
                    <span class="badge bg-secondary text-uppercase">${displayType}</span>
                </div>`;

                if (isBookable) {
                    mobileHtml += `
                    <div class="text-start p-3 bg-light rounded border mb-3" style="font-size:14px;">
                        <p class="mb-2"><i class="fas fa-vector-square text-muted me-2"></i> <strong>Area:</strong> ${displayArea}</p>
                        <p class="mb-0"><i class="fas fa-rupee-sign text-muted me-2"></i> <strong>Charges:</strong> <span class="text-info fw-bold">${chargesText}</span></p>
                    </div>
                    <div class="text-start" style="font-size:13px;">
                        <h6 class="fw-bold border-bottom pb-1 text-muted">Boundaries</h6>
                        <div class="row text-muted small">
                            <div class="col-6 mb-1"><strong>East:</strong> ${boundEast}</div>
                            <div class="col-6 mb-1"><strong>West:</strong> ${boundWest}</div>
                            <div class="col-6 mb-1"><strong>North:</strong> ${boundNorth}</div>
                            <div class="col-6 mb-1"><strong>South:</strong> ${boundSouth}</div>
                        </div>
                    </div>`;
                }
                mobileHtml += `<div class="mt-4 pt-3 border-top text-center">${statusBadge}</div>`;

                // 🔥 MOBILE POPUP Z-INDEX FIX 🔥
                Swal.fire({
                    html: mobileHtml,
                    showConfirmButton: true,
                    confirmButtonText: '<i class="fas fa-times me-1"></i> Close',
                    confirmButtonColor: '#6c757d',
                    width: '95%',
                    padding: '1em',
                    customClass: {
                        container: 'my-swal-zindex' // Ye z-index assure karega
                    }
                });
            } else {
                $('#viewerRightPanel').show();
                $('#vu_name').text(dispName);
                $('#vu_type').text(displayType);
                $('#vu_status').html(statusBadge);
                if (isBookable) {
                    $('#vu_plot_details').show();
                    $('#vu_area').text(displayArea);
                    $('#vu_category').text(catStr);
                    $('#vu_charges').html(`<span class="text-info fw-bold">${chargesText}</span>`);
                    $('#vu_east').text(boundEast);
                    $('#vu_west').text(boundWest);
                    $('#vu_north').text(boundNorth);
                    $('#vu_south').text(boundSouth);
                } else {
                    $('#vu_plot_details').hide();
                }
            }
        };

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
                format: 'jpeg',
                quality: 0.95,
                multiplier: 1
            };
            if (hasShapes && minX !== Infinity) {
                let padding = 60;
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
            let oldTitle = document.title;
            let printTitle = window.currentMapPrintTitle || 'Master Map';
            document.title = printTitle;

            idoc.open();
            idoc.write(
                `<html><head><title>${printTitle}</title><style>@page { size: portrait; margin: 10mm; } body { margin: 0; display: flex; justify-content: center; align-items: center; min-height: 90vh; background: #fff; } img { max-width: 100%; max-height: 100%; object-fit: contain; }</style></head><body><img src="${dataUrl}" onload="window.print(); setTimeout(function(){ window.parent.document.title = '${oldTitle}'; window.parent.document.body.removeChild(window.frameElement); }, 1000);"></body></html>`
            );
            idoc.close();
        };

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
                    pasteOffset = 20;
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
                }, ['isNewGenerated', 'temp_custom_color', 'temp_text_color']);
            }
        };

        window.pasteEntity = function() {
            if (!canvas || !_clipboard) return;
            if (_clipboard.isCustomPoly) {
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
                poly.temp_custom_color = _clipboard.fill;
                canvas.add(poly);
                canvas.setActiveObject(poly);
                canvas.renderAll();
                saveUnsavedProgress();
                pasteOffset += 20;
            } else {
                _clipboard.clone(function(clonedObj) {
                    canvas.discardActiveObject();
                    clonedObj.set({
                        left: clonedObj.left + pasteOffset,
                        top: clonedObj.top + pasteOffset,
                        evented: true,
                        isNewGenerated: true,
                        id: 'temp_new'
                    });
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

        document.addEventListener('keydown', function(e) {
            if (!$('#mapBuilderModal').hasClass('show')) return;
            let activeTag = document.activeElement ? document.activeElement.tagName.toLowerCase() : '';
            if (activeTag === 'input' || activeTag === 'textarea') return;
            if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'c') {
                copyEntity();
                e.preventDefault();
            }
            if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'v') {
                pasteEntity();
                e.preventDefault();
            }
            if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'z') {
                performUndo();
                e.preventDefault();
            }
            if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'y') {
                performRedo();
                e.preventDefault();
            }
            if (e.key === 'Delete' || e.key === 'Backspace') {
                if (canvas && canvas.getActiveObject() && !isDrawing) {
                    deleteSelectedShape();
                    e.preventDefault();
                }
            }
        });

        window.loadMasterAreas = function() {
            $.get('/api/v1/property-areas', function(res) {
                let options = '<option value="">-- Custom Manual Entry --</option>';
                if (res.data) {
                    res.data.forEach(area => {
                        options +=
                            `<option value="${area.id}" data-front="${area.front}" data-length="${area.length}" data-total="${area.area_name}">${area.front} x ${area.length} (${area.area_name} SqFt)</option>`;
                    });
                }
                $('#v_master_area').html(options);
            });
        };

        window.applyMasterArea = function() {
            let selected = $('#v_master_area').find(':selected');
            if (selected.val()) {
                $('#v_new_front').val(selected.data('front')).prop('readonly', true);
                $('#v_new_length').val(selected.data('length')).prop('readonly', true);
                $('#v_new_total').val(selected.data('total'));
            } else {
                $('#v_new_front').val('').prop('readonly', false);
                $('#v_new_length').val('').prop('readonly', false);
                $('#v_new_total').val('');
            }
        };
    </script>
@endpush
