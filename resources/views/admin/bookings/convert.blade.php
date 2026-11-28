@extends('layout.app')

@section('content')
    <div class="container-fluid">
        <div class="row mb-3 align-items-center">
            <div class="col-md-8">
                <h4 class="mb-0"><i class="fas fa-exchange-alt text-brand-primary"></i> Token Allotment Engine</h4>
                <p class="text-muted small mb-0">Select new location and assign plots for the pending advance token.</p>
            </div>
            <div class="col-md-4 text-md-end mt-2 mt-md-0">
                <a href="/admin/bookings" class="btn btn-secondary shadow-sm"><i class="fas fa-arrow-left"></i> Back to
                    Ledger</a>
            </div>
        </div>

        <form id="tokenConversionForm">
            <input type="hidden" id="booking_id" name="booking_id">
            <input type="hidden" id="customer_id" name="customer_id">

            <!-- STEP 1: Core Selection (Just like fresh booking) -->
            <div class="card shadow-sm border-0 mb-4 border-top border-primary border-3">
                <div class="card-header bg-white pb-0 d-flex justify-content-between align-items-center">
                    <h6 class="fw-bold text-primary"><i class="fas fa-building me-2"></i> Step 1: Core Details & Relocation
                    </h6>
                    <span class="badge bg-warning text-dark fs-6" id="booking_number_display">Loading...</span>
                </div>
                <div class="card-body row g-3">
                    <!-- Locked Customer Info -->
                    <div class="col-md-3">
                        <label class="form-label small fw-bold text-danger">Token Customer (Locked)</label>
                        <input type="text" class="form-control bg-light border-danger fw-bold" id="customer_name_display"
                            readonly>
                    </div>

                    <div class="col-md-3 secured-item" data-permission="public" id="companyWrapper">
                        <label class="form-label small fw-bold">Company <span class="text-danger">*</span></label>
                        <select class="form-select select2-init" id="company_id" name="company_id" required></select>
                    </div>
                    <div class="col-md-3 secured-item" data-permission="public" id="branchWrapper">
                        <label class="form-label small fw-bold">Branch <span class="text-danger">*</span></label>
                        <select class="form-select select2-init" id="branch_id" name="branch_id"></select>
                    </div>
                    <div class="col-md-3 secured-item" data-permission="public" id="projectWrapper">
                        <label class="form-label small fw-bold">Project <span class="text-danger">*</span></label>
                        <select class="form-select select2-init" id="project_id" name="project_id"></select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-bold">Phase <span class="text-danger">*</span></label>
                        <select class="form-select select2-init border-primary" id="phase_id" name="phase_id"
                            required></select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-bold">Property Type <span class="text-danger">*</span></label>
                        <select class="form-select select2-init" id="property_type_id" name="property_type_id"
                            required></select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-bold">Category <span class="text-danger">*</span></label>
                        <select class="form-select select2-init" id="property_category_id" name="property_category_id"
                            required></select>
                    </div>
                    <div class="col-md-3" id="subTypeWrapper" style="display:none;">
                        <label class="form-label small fw-bold text-success">Villa Subtype <span
                                class="text-danger">*</span></label>
                        <select class="form-select select2-init" id="property_sub_type_id"
                            name="property_sub_type_id"></select>
                    </div>
                </div>
            </div>

            <!-- STEP 2: Area & Map Selection -->
            <div class="card shadow-sm border-0 mb-4 border-top border-success border-3">
                <div class="card-header bg-white pb-0">
                    <h6 class="fw-bold text-success"><i class="fas fa-map-marked-alt me-2"></i> Step 2: Map Selection</h6>
                </div>
                <div class="card-body row g-3 align-items-end">
                    <div class="col-md-3">
                        <label class="form-label small fw-bold">Req. Area (SqFt) <span class="text-danger">*</span></label>
                        <input type="number" step="0.01" class="form-control" id="total_area" name="total_area"
                            required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-bold">Selected Entities</label>
                        <input type="text" class="form-control bg-light" id="selected_plots_text" readonly
                            placeholder="No entities selected">
                        <input type="hidden" id="booking_plot_data" name="booking_plot_data">
                    </div>
                    <div class="col-md-3">
                        <button type="button" class="btn btn-success w-100 fw-bold shadow-sm" id="btnOpenMap" disabled>
                            <i class="fas fa-map"></i> Open Map
                        </button>
                    </div>
                </div>
            </div>

            <!-- STEP 3: Finance Math -->
            <div class="card shadow-sm border-0 mb-4 border-top border-warning border-3">
                <div class="card-header bg-white pb-0">
                    <h6 class="fw-bold text-warning mb-0"><i class="fas fa-rupee-sign me-2"></i> Step 3: Finance & Balance
                        Calculation</h6>
                </div>
                <div class="card-body">
                    <div id="priceBreakdownBox" class="alert alert-secondary p-2 mb-3 border-info shadow-sm"
                        style="display:none;">
                        <h6 class="fw-bold mb-1 text-info"><i class="fas fa-info-circle"></i> Map Calculation</h6>
                        <div id="priceBreakdownContent" class="small text-dark"></div>
                    </div>

                    <div class="row g-3">
                        <div class="col-md-3">
                            <label class="form-label small fw-bold">EMI Plan (Required) <span
                                    class="text-danger">*</span></label>
                            <select class="form-select select2-init" id="emi_plan_id" name="emi_plan_id"
                                required></select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-bold">New Base Amount (₹)</label>
                            <input type="number" step="0.01" class="form-control bg-light fw-bold" id="base_amount"
                                name="base_amount" readonly value="0.00">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-bold text-primary">Standard Discount (₹)</label>
                            <input type="number" step="0.01" class="form-control" id="discount_amount"
                                name="discount_amount" value="0.00">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-bold text-success">Net Payable (₹)</label>
                            <input type="text" class="form-control bg-light text-success fw-bold fs-5"
                                id="net_payable" name="net_payable" readonly value="0.00">
                        </div>

                        <!-- TOKEN DEDUCTION ENGINE -->
                        <div class="col-md-6 mt-4">
                            <div class="p-3 bg-info bg-opacity-10 border border-info rounded">
                                <label class="form-label small fw-bold text-info"><i class="fas fa-wallet"></i> Advance
                                    Token Paid (From Receipts)</label>
                                <input type="number" step="0.01" class="form-control bg-white text-info fw-bold fs-5"
                                    id="advance_token_amount" readonly value="0.00">
                                <small class="text-muted">This amount is automatically fetched from active ledger
                                    receipts.</small>
                            </div>
                        </div>
                        <div class="col-md-6 mt-4">
                            <div class="p-3 bg-danger bg-opacity-10 border border-danger rounded">
                                <label class="form-label small fw-bold text-danger"><i class="fas fa-calculator"></i>
                                    Final Balance to Pay</label>
                                <input type="text" class="form-control bg-white text-danger fw-bold fs-4"
                                    id="balance_amount" readonly value="0.00">
                                <small class="text-muted">Net Payable - Advance Token = Final Balance</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="text-end mb-5">
                <button type="submit" class="btn btn-primary px-5 fw-bold fs-5 shadow"><i
                        class="fas fa-check-circle me-2"></i> Confirm Allotment</button>
            </div>
        </form>
    </div>

    <!-- 🟢 DYNAMIC BOOKING MAP & SLICING MODAL 🟢 -->
    <div class="modal fade" id="bookingMapModal" tabindex="-1" aria-hidden="true" data-bs-backdrop="static">
        <div class="modal-dialog modal-fullscreen">
            <div class="modal-content bg-light">
                <div class="modal-header bg-dark text-white py-2">
                    <h5 class="modal-title"><i class="fas fa-crosshairs text-success"></i> Select & Slice <span
                            id="mapPhaseName" class="fs-6 ms-2 text-warning"></span></h5>
                    <div class="d-flex align-items-center">
                        <div class="bg-white text-dark px-3 py-1 rounded me-3 fw-bold border border-success shadow-sm">
                            Target: <span id="ui_target_area" class="text-danger">0</span> SqFt |
                            Selected: <span id="ui_selected_area" class="text-success">0</span> SqFt
                        </div>
                        <button class="btn btn-sm btn-success px-4 fw-bold shadow-sm" onclick="confirmMapSelection()"><i
                                class="fas fa-check-circle"></i> Confirm Selection</button>
                        <button type="button" class="btn-close btn-close-white ms-3" data-bs-dismiss="modal"></button>
                    </div>
                </div>
                <div class="modal-body p-0 position-relative" id="bookingCanvasContainer"
                    style="overflow: auto; background: #e9ecef;">
                    <canvas id="bookingMapCanvas"></canvas>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/fabric.js/5.3.1/fabric.min.js"></script>
    <script>
        let globalContext = {};
        let allPhasesData = [];
        let bookingCanvas;
        let targetArea = 0;
        let currentSelectedArea = 0;
        let finalSelectedPlots = [];
        window.currentEmiDiscount = 0;

        $(document).ready(function() {
            $('.select2-init').select2({
                width: '100%',
                placeholder: 'Select Option'
            });

            // 1. Fetch Context & Load Initial Dropdowns
            $.get('/api/v1/context', function(res) {
                globalContext = res;
                loadCompanies();
                $.get('/api/v1/phases', function(phaseRes) {
                    if (phaseRes.success && phaseRes.data) allPhasesData = phaseRes.data;
                });
            });

            // 2. Fetch Token Details based on URL ID
            let urlParams = new URLSearchParams(window.location.search);
            let bId = urlParams.get('id');
            if (bId) {
                fetchTokenData(bId);
            } else {
                Swal.fire('Error', 'No Booking ID found!', 'error').then(() => window.location.href =
                    '/admin/bookings');
            }

            window.clearSelectedMapPlots = function() {
                if (finalSelectedPlots.length > 0) {
                    finalSelectedPlots = [];
                    currentSelectedArea = 0;
                    $('#selected_plots_text').val('');
                    $('#booking_plot_data').val('');
                    $('#base_amount').val('0.00');
                    window.currentEmiDiscount = 0;
                    $('#priceBreakdownBox').slideUp();
                    updateMapUI();
                    calculateFinalMath();
                }
            };

            // 3. Cascading Dropdowns (Same as create.blade.php)
            $('#company_id').on('change', function() {
                clearSelectedMapPlots();
                let id = $(this).val();
                $('#branch_id, #project_id, #phase_id, #property_type_id, #property_category_id').html(
                    '<option value="">Select Option</option>').trigger('change');
                if (id) loadBranches(id);
            });

            $('#branch_id').on('change', function() {
                clearSelectedMapPlots();
                let bId = $(this).val();
                let apiBranchId = (bId === 'HO') ? '' : (bId || '');
                $('#project_id, #phase_id, #property_type_id, #property_category_id').html(
                    '<option value="">Select Option</option>').trigger('change');
                if (bId) {
                    let apiParam = (bId === 'HO') ? 'null' : bId;
                    $.get(`/api/v1/projects/get-by-branch/${apiParam}`, function(res) {
                        let o = '<option value="">Select Project</option>';
                        if (res.data) res.data.forEach(p => o +=
                            `<option value="${p.id}">${p.project_name}</option>`);
                        $('#project_id').html(o);
                    });
                }
            });

            $('#project_id').on('change', function() {
                clearSelectedMapPlots();
                let pId = $(this).val();
                let cId = $('#company_id').val();
                let bId = $('#branch_id').val();
                $('#phase_id, #property_type_id, #property_category_id').html(
                    '<option value="">Select Option</option>').trigger('change');
                filterAndLoadPhases(cId, bId, pId);
            });

            $('#phase_id').on('change', function() {
                clearSelectedMapPlots();
                let pId = $(this).val();
                if (pId) {
                    loadEmiPlans(pId);
                    $.get(`/api/v1/property-dependencies/types/${pId}`, function(res) {
                        let o = '<option value="">Select Type</option>';
                        if (res.success && res.data) res.data.forEach(t => o +=
                            `<option value="${t.id}">${t.type_name}</option>`);
                        $('#property_type_id').html(o).trigger('change');
                    });
                }
            });

            $('#property_type_id').on('change', function() {
                clearSelectedMapPlots();
                let tId = $(this).val();
                let typeText = $(this).find('option:selected').text().toLowerCase();
                if (typeText.includes('villa') || typeText.includes('house')) {
                    $('#subTypeWrapper').slideDown();
                    $('#property_sub_type_id').attr('required', true);
                } else {
                    $('#subTypeWrapper').slideUp();
                    $('#property_sub_type_id').removeAttr('required').html(
                        '<option value="">Select Subtype</option>');
                }
                if (tId) {
                    $.get(`/api/v1/property-dependencies/categories/${tId}`, function(res) {
                        let o = '<option value="">Select Category</option>';
                        if (res.success && res.data) res.data.forEach(c => o +=
                            `<option value="${c.id}">${c.category_name}</option>`);
                        $('#property_category_id').html(o).trigger('change');
                    });
                }
            });

            $('#property_category_id').on('change', function() {
                let catId = $(this).val();
                let typeText = $('#property_type_id').find('option:selected').text().toLowerCase();
                if ((typeText.includes('villa') || typeText.includes('house')) && catId) {
                    $.get(`/api/v1/bookings/sub-types/${catId}`, function(res) {
                        let o = '<option value="">Select Villa Subtype</option>';
                        if (res.success && res.data) res.data.forEach(s => o +=
                            `<option value="${s.id}">${s.sub_type_name}</option>`);
                        $('#property_sub_type_id').html(o).trigger('change');
                    });
                }
            });

            $('#phase_id, #total_area').on('change input', function() {
                let p = $('#phase_id').val();
                let a = $('#total_area').val();
                if (p && a > 0) $('#btnOpenMap').prop('disabled', false);
                else $('#btnOpenMap').prop('disabled', true);
            });

            $('#emi_plan_id, #discount_amount').on('change input', function() {
                if (finalSelectedPlots.length > 0) fetchLivePrice();
                calculateFinalMath();
            });

            // 4. Form Submit Engine
            $('#tokenConversionForm').on('submit', function(e) {
                e.preventDefault();
                if (!$('#booking_plot_data').val()) {
                    return Swal.fire('Error', 'Please select plots from the map first!', 'error');
                }
                let submitBtn = $(this).find('button[type="submit"]');
                submitBtn.prop('disabled', true).html(
                    '<i class="fas fa-spinner fa-spin"></i> Processing...');

                $.post('/api/v1/bookings/convert-to-allotment', $(this).serialize(), function(res) {
                    if (res.success) {
                        Swal.fire('Success!', res.message, 'success').then(() => window.location
                            .href = '/admin/bookings');
                    }
                }).fail(function(err) {
                    submitBtn.prop('disabled', false).html(
                        '<i class="fas fa-check-circle me-2"></i> Confirm Allotment');
                    Swal.fire('Error', err.responseJSON?.message || 'Something went wrong!',
                        'error');
                });
            });
        });

        // ==========================================
        // HELPER FUNCTIONS
        // ==========================================
        function fetchTokenData(id) {
            Swal.fire({
                title: 'Loading Token Ledger...',
                allowOutsideClick: false,
                didOpen: () => Swal.showLoading()
            });

            $.get(`/api/v1/bookings/token-details/${id}`, function(res) {
                Swal.close();
                if (res.success && res.data) {
                    let d = res.data;
                    $('#booking_id').val(d.id);
                    $('#booking_number_display').text(d.booking_number);
                    $('#customer_id').val(d.customer_id);
                    $('#customer_name_display').val(d.customer ? d.customer.customer_name : 'N/A');

                    // Old data pre-fill
                    $('#total_area').val(d.total_area);

                    // Token Math Setup
                    let advanceToken = parseFloat(res.paid_token_amount) || 0;
                    $('#advance_token_amount').val(advanceToken.toFixed(2));
                } else {
                    Swal.fire('Error', 'Failed to load booking details.', 'error');
                }
            });
        }

        function loadCompanies() {
            $.get('/api/v1/get-active-companies', function(res) {
                let o = '<option value="">Select Company</option>';
                if (res.data) res.data.forEach(c => o += `<option value="${c.id}">${c.company_name}</option>`);
                $('#company_id').html(o).trigger('change');
            });
        }

        function loadBranches(companyId) {
            let companyName = $('#company_id option:selected').text();
            $.get(`/api/v1/phases/get-branches/${companyId}`, function(res) {
                let o = '<option value="">Select Branch...</option>';
                o += `<option value="HO" class="fw-bold text-primary">Head Office (${companyName})</option>`;
                if (res.data) res.data.forEach(b => o += `<option value="${b.id}">${b.branch_name}</option>`);
                $('#branch_id').html(o).trigger('change');
            });
        }

        function filterAndLoadPhases(cId, bId, pId) {
            let o = '<option value="">Select Phase</option>';
            allPhasesData.forEach(p => {
                let c = p.company_id ? p.company_id.toString() : '';
                let b = p.branch_id ? p.branch_id.toString() : '';
                let proj = p.project_id ? p.project_id.toString() : '';

                let isCompanyMatch = !cId || cId === c;
                let isBranchMatch = !bId || (bId === 'HO' && b === '') || bId === b;
                let isProjectMatch = !pId || pId === proj;

                if (isCompanyMatch && isBranchMatch && isProjectMatch) {
                    o += `<option value="${p.id}">${p.phase_name}</option>`;
                }
            });
            $('#phase_id').html(o).trigger('change');
        }

        function loadEmiPlans(phaseId) {
            $.get(`/api/v1/bookings/emi-plans/${phaseId}`, function(res) {
                let o = '<option value="">Select EMI Plan</option>';
                if (res.success && res.data) {
                    res.data.forEach(p => o +=
                        `<option value="${p.id}">${p.plan_name} (${p.emi_tenure} Months)</option>`);
                }
                $('#emi_plan_id').html(o);
            });
        }

        function calculateFinalMath() {
            let base = parseFloat($('#base_amount').val()) || 0;
            let stdDiscount = parseFloat($('#discount_amount').val()) || 0;
            let emiDiscount = window.currentEmiDiscount || 0;
            let net = base - emiDiscount - stdDiscount;
            if (net < 0) net = 0;

            let advance = parseFloat($('#advance_token_amount').val()) || 0;
            let balance = net - advance;
            if (balance < 0) balance = 0;

            $('#net_payable').val(net.toFixed(2));
            $('#balance_amount').val(balance.toFixed(2));
        }

        // ==========================================
        // MAP SLICING ENGINE (PURE MATH + SMART ZOOM)
        // ==========================================
        $('#btnOpenMap').on('click', function() {
            let phaseId = $('#phase_id').val();
            targetArea = parseFloat($('#total_area').val()) || 0;

            if (!targetArea || targetArea <= 0) return Swal.fire('Error', 'Please enter a valid Target Area first!',
                'error');

            Swal.fire({
                title: 'Loading Map...',
                allowOutsideClick: false,
                didOpen: () => Swal.showLoading()
            });

            $.get(`/api/v1/property-units/phase-map/${phaseId}`, function(res) {
                Swal.close();
                if (!res.success || !res.map_url) return Swal.fire('No Map',
                    'Base map not found for this phase.', 'error');

                $('#ui_target_area').text(targetArea);
                $('#ui_selected_area').text(0);
                currentSelectedArea = 0;
                finalSelectedPlots = [];

                $('#bookingMapModal').modal('show');
                setTimeout(() => {
                    initBookingCanvas(res.map_url, res.units);
                }, 500);
            });
        });

        function getMapFocusZoom(containerW, containerH, units) {
            let minX = Infinity, minY = Infinity, maxX = -Infinity, maxY = -Infinity;
            let hasShapes = false;

            if (units && units.length > 0) {
                units.forEach(u => {
                    let rawCoords = (u.is_sliced && u.virtual_map_coordinates) ? u.virtual_map_coordinates : u.map_coordinates;
                    let coords = typeof rawCoords === 'string' ? JSON.parse(rawCoords) : rawCoords;
                    if (Array.isArray(coords)) {
                        coords.forEach(p => {
                            if (p.x < minX) minX = p.x;
                            if (p.y < minY) minY = p.y;
                            if (p.x > maxX) maxX = p.x;
                            if (p.y > maxY) maxY = p.y;
                            hasShapes = true;
                        });
                    }
                });
            }
            if (!hasShapes) return { zoom: 1, cx: containerW / 2, cy: containerH / 2 };

            let padding = 30;
            let focusW = (maxX - minX) + (padding * 2);
            let focusH = (maxY - minY) + (padding * 2);
            let cx = minX + (maxX - minX) / 2;
            let cy = minY + (maxY - minY) / 2;

            let zoom = Math.min(containerW / focusW, containerH / focusH);
            if (zoom > 2) zoom = 2;
            if (zoom < 0.05) zoom = 0.05;
            return { zoom: zoom, cx: cx, cy: cy };
        }

        function initBookingCanvas(imageUrl, units) {
            let container = document.getElementById('bookingCanvasContainer');
            $(container).empty().append('<canvas id="bookingMapCanvas"></canvas>');

            bookingCanvas = new fabric.Canvas('bookingMapCanvas', {
                width: container.clientWidth,
                height: container.clientHeight,
                selection: false,
                hoverCursor: 'pointer'
            });
            let focus = getMapFocusZoom(container.clientWidth, container.clientHeight, units);

            if (imageUrl) {
                fabric.Image.fromURL(imageUrl, function(img) {
                    img.set({
                        left: 0,
                        top: 0,
                        originX: 'left',
                        originY: 'top',
                        selectable: false,
                        evented: false
                    });
                    bookingCanvas.add(img);
                    bookingCanvas.sendToBack(img);
                    bookingCanvas.requestRenderAll();
                });
            }

            bookingCanvas.setZoom(focus.zoom);
            let vpt = bookingCanvas.viewportTransform;
            vpt[4] = (container.clientWidth / 2) - (focus.cx * focus.zoom);
            vpt[5] = (container.clientHeight / 2) - (focus.cy * focus.zoom);

            window.currentMapUnits = units;
            if (units && units.length > 0) {
                units.forEach(unit => {
                    let coords = typeof unit.map_coordinates === 'string' ? JSON.parse(unit.map_coordinates) : unit
                        .map_coordinates;
                    if (coords && coords.length > 0) {
                        unit.map_coordinates = coords;
                        createInteractivePlot(unit, bookingCanvas);
                    }
                });
            }
            bookingCanvas.renderAll();
            enablePanAndZoom(bookingCanvas);
        }

        function calculateSplitCoordinates(coords, boundaries, takeRatio, splitAxis, pushDirection) {
            let pts = typeof coords === 'string' ? JSON.parse(coords) : coords;
            let minX = Math.min(...pts.map(p => p.x)), maxX = Math.max(...pts.map(p => p.x));
            let minY = Math.min(...pts.map(p => p.y)), maxY = Math.max(...pts.map(p => p.y));
            let bCoords = [], rCoords = [];

            if (splitAxis === 'Y') {
                if (pushDirection === 'north') {
                    let cutY = maxY - ((maxY - minY) * takeRatio);
                    bCoords = [{ x: minX, y: cutY }, { x: maxX, y: cutY }, { x: maxX, y: maxY }, { x: minX, y: maxY }];
                    rCoords = [{ x: minX, y: minY }, { x: maxX, y: minY }, { x: maxX, y: cutY }, { x: minX, y: cutY }];
                } else {
                    let cutY = minY + ((maxY - minY) * takeRatio);
                    bCoords = [{ x: minX, y: minY }, { x: maxX, y: minY }, { x: maxX, y: cutY }, { x: minX, y: cutY }];
                    rCoords = [{ x: minX, y: cutY }, { x: maxX, y: cutY }, { x: maxX, y: maxY }, { x: minX, y: maxY }];
                }
            } else {
                if (pushDirection === 'west') {
                    let cutX = maxX - ((maxX - minX) * takeRatio);
                    bCoords = [{ x: cutX, y: minY }, { x: maxX, y: minY }, { x: maxX, y: maxY }, { x: cutX, y: maxY }];
                    rCoords = [{ x: minX, y: minY }, { x: cutX, y: minY }, { x: cutX, y: maxY }, { x: minX, y: maxY }];
                } else {
                    let cutX = minX + ((maxX - minX) * takeRatio);
                    bCoords = [{ x: minX, y: minY }, { x: cutX, y: minY }, { x: cutX, y: maxY }, { x: minX, y: maxY }];
                    rCoords = [{ x: cutX, y: minY }, { x: maxX, y: minY }, { x: maxX, y: maxY }, { x: cutX, y: maxY }];
                }
            }
            return { booked_coords: bCoords, rem_coords: rCoords };
        }

        function hexToRgba(hex, alpha) {
            if (!/^#[0-9A-F]{6}$/i.test(hex)) return hex;
            let r = parseInt(hex.slice(1, 3), 16),
                g = parseInt(hex.slice(3, 5), 16),
                b = parseInt(hex.slice(5, 7), 16);
            return `rgba(${r},${g},${b},${alpha})`;
        }

        function createInteractivePlot(unit, targetCanvas) {
            // 🔥 NAYA FIX: Non-Destructive Virtual Column Engine 🔥
            // Agar plot sliced hai, toh uska Virtual Data use hoga, warna Original!
            let rawCoords = (unit.is_sliced && unit.virtual_map_coordinates) ? unit.virtual_map_coordinates : unit.map_coordinates;
            if (!rawCoords) return;
            
            let points = typeof rawCoords === 'string' ? JSON.parse(rawCoords) : rawCoords;
            if(!points || points.length === 0) return;

            let rawBounds = (unit.is_sliced && unit.virtual_boundaries) ? unit.virtual_boundaries : unit.boundaries;
            let bData = typeof rawBounds === 'string' ? JSON.parse(rawBounds) : (rawBounds || {});
            if (unit.entity_type && unit.entity_type.toLowerCase() === 'compass') {
                let svgString = `<svg xmlns="http://www.w3.org/2000/svg" width="100" height="100" viewBox="0 0 100 100"><circle cx="50" cy="50" r="45" fill="#ffffff" stroke="#333333" stroke-width="3"/><polygon points="50,10 60,50 50,45 40,50" fill="#e74c3c"/><polygon points="50,90 60,50 50,55 40,50" fill="#95a5a6"/><text x="50" y="28" font-family="Arial" font-size="16" font-weight="bold" fill="#000000" text-anchor="middle">N</text></svg>`;
                fabric.loadSVGFromString(svgString, function(objects, options) {
                    let compass = fabric.util.groupSVGElements(objects, options);
                    let minX = Math.min(...points.map(p => p.x)), minY = Math.min(...points.map(p => p.y));
                    let maxX = Math.max(...points.map(p => p.x)), maxY = Math.max(...points.map(p => p.y));
                    let cx = minX + (maxX - minX) / 2, cy = minY + (maxY - minY) / 2;
                    let scaleFactor = Math.min((maxX - minX) / 100, (maxY - minY) / 100);
                    let compassAngle = bData.angle ? parseFloat(bData.angle) : 0;

                    compass.set({
                        left: cx, top: cy, originX: 'center', originY: 'center',
                        angle: compassAngle,
                        scaleX: scaleFactor, scaleY: scaleFactor,
                        selectable: false, evented: false
                    });
                    targetCanvas.add(compass);
                    compass.bringToFront();
                    targetCanvas.renderAll();
                });
                return;
            }

            let isBooked = (unit.availability_status === 'booked');
            let isHold = (unit.availability_status === 'hold');

            let entityType = unit.entity_type.toLowerCase();
            let isBookableEntity = (entityType.includes('plot') || entityType.includes('commercial') || entityType.includes('villa') || entityType.includes('simplex') || entityType.includes('duplex'));

            let bgColor = bData.color || 'transparent'; 
            let txtColor = bData.text_color || '#000000';
            
            let fillCol = bgColor;
            if(bgColor !== 'transparent') fillCol = hexToRgba(bgColor, 1);
            
            let strokeCol = '#1a1a1a';
            let sWidth = 1; 

            if (isBookableEntity) {
                if(fillCol === 'transparent') fillCol = 'rgba(255,255,255,0.7)'; 
               if (isBooked) { fillCol = 'rgba(128, 0, 0, 1)'; strokeCol = '#4d0000'; txtColor = '#ffffff'; }
                else if (isHold) { fillCol = 'rgba(255,193,7,1)'; strokeCol = '#d39e00'; }
            } else { strokeCol = 'transparent'; sWidth = 0; }

            let minX = Math.min(...points.map(p => p.x)), minY = Math.min(...points.map(p => p.y));
            let maxX = Math.max(...points.map(p => p.x)), maxY = Math.max(...points.map(p => p.y));
            let cx = minX + (maxX - minX) / 2, cy = minY + (maxY - minY) / 2;
            let polyW = maxX - minX; let polyH = maxY - minY;

            let dispName = unit.display_unit_number || unit.unit_number;
            
            if (typeof finalSelectedPlots !== 'undefined' && finalSelectedPlots.length > 0) {
                let exists = finalSelectedPlots.find(p => p.id === unit.id);
                if (exists) { dispName = finalSelectedPlots[0].unit_number; }
            }

            let unitNumStr = unit.unit_number.toString();
            let dispNameStr = dispName.toString();
            let textToDraw = (unitNumStr === dispNameStr) ? dispNameStr : ""; 
            
            if (unitNumStr !== dispNameStr) { strokeCol = fillCol; sWidth = 2.5; }

            let relativePoints = points.map(p => ({ x: p.x - cx, y: p.y - cy }));
            let poly = new fabric.Polygon(relativePoints, {
                fill: fillCol, stroke: strokeCol, strokeWidth: sWidth,
                originX: 'center', originY: 'center', left: 0, top: 0
            });

            let textAngle = bData.text_angle ? parseFloat(bData.text_angle) : 0;
            let effPolyW = (Math.abs(textAngle) === 90 || Math.abs(textAngle) === 270) ? polyH : polyW;
            let effPolyH = (Math.abs(textAngle) === 90 || Math.abs(textAngle) === 270) ? polyW : polyH;

            let dbTextSize = bData.text_size ? parseFloat(bData.text_size) : 50;
            let maxAllowedHeight = effPolyH * 0.7; 
            let maxAllowedWidth = (effPolyW * 0.8) / Math.max(1, dispNameStr.length * 0.55); 
            
            let textSize = Math.min(dbTextSize, maxAllowedHeight, maxAllowedWidth);
            if(textSize < 8) textSize = 8;

            let text = new fabric.Text(textToDraw, {
                left: 0, top: 0, fontSize: textSize, fill: txtColor, originX: 'center', originY: 'center', fontWeight: 'bold', angle: textAngle
            });

            let group = new fabric.Group([poly, text], {
                left: cx, top: cy, originX: 'center', originY: 'center',
                selectable: false, evented: true,
                hoverCursor: (isBooked || isHold || !isBookableEntity) ? 'not-allowed' : 'pointer',
                db_data: unit
            });

            group.on('mousedown', function() {
                let data = this.db_data;
                let isBookableEntity = (data.property_area_id != null);
                if (!isBookableEntity) return;

                let exists = finalSelectedPlots.find(p => p.id === data.id);
                if (exists) {
                    currentSelectedArea -= exists.area_taken;
                    finalSelectedPlots = finalSelectedPlots.filter(p => p.id !== data.id);
                    
                    let objectsToRemove = targetCanvas.getObjects().filter(obj => obj.db_data && obj.db_data.id === data.id);
                    objectsToRemove.forEach(obj => targetCanvas.remove(obj));

                    // 🔥 REVERT ENGINE: Jab click wapas liya, toh usko as it is Master shape me wapas dikhao
                    let tempRevert = JSON.parse(JSON.stringify(exists.db_record));
                    tempRevert.availability_status = 'available';
                    tempRevert.display_unit_number = tempRevert.unit_number;
                    // Hum is_sliced ko false kar dete hain takki wo master shape padhe
                    tempRevert.is_sliced = false; 
                    
                    createInteractivePlot(tempRevert, targetCanvas);
                    updateMapUI();
                    
                    if(finalSelectedPlots.length === 0) {
                        $('#base_amount').val('0.00'); 
                        $('#priceBreakdownBox').slideUp(); 
                        calculateFinalMath();
                    } else { fetchLivePrice(); }
                    return; 
                }

               let statusLower = (data.availability_status || '').toString().toLowerCase().trim();
                if (statusLower !== 'available') {
                    return Swal.fire('Not Available!', `Plot ${data.unit_number} is already ${statusLower.toUpperCase()}.`, 'warning');
                }

                let selectedTypeText = $('#property_type_id option:selected').text().toLowerCase();
                let selectedCatText = $('#property_category_id option:selected').text().toLowerCase();
                let isSelectingCommercial = selectedTypeText.includes('commercial') || selectedCatText.includes('commercial');
                let isSelectingVilla = selectedTypeText.includes('villa') || selectedTypeText.includes('house') || selectedTypeText.includes('duplex') || selectedTypeText.includes('simplex');

                let eTypeLower = (data.entity_type || '').toLowerCase();
                let eCatLower = (data.category && data.category.category_name) ? data.category.category_name.toLowerCase() : '';
                let isEntityCommercial = eTypeLower.includes('commercial') || eCatLower.includes('commercial');
                let isEntityVilla = eTypeLower.includes('villa') || eTypeLower.includes('simplex') || eTypeLower.includes('duplex') || eTypeLower.includes('house');

                if (isSelectingVilla && !isEntityVilla) return Swal.fire('Hold On!', 'Aapne form mein Villa/House chuna hai, par map par Plot select kar rahe hain.', 'error');
                if (!isSelectingVilla && isEntityVilla) return Swal.fire('Hold On!', 'Aapne form mein Plot chuna hai, par map par bani banayi Villa select kar rahe hain.', 'error');
                if (isSelectingCommercial && !isEntityCommercial) return Swal.fire('Hold On!', 'Aapne Commercial select kiya hai, Residential plot select nahi kar sakte!', 'error');
                if (!isSelectingCommercial && isEntityCommercial) return Swal.fire('Hold On!', 'Aapne Residential select kiya hai, Commercial plot select nahi kar sakte!', 'error');

                // Read accurate bounds for cutting
                let mBData = (data.is_sliced && data.virtual_boundaries) ? (typeof data.virtual_boundaries === 'string' ? JSON.parse(data.virtual_boundaries) : data.virtual_boundaries) : (typeof data.boundaries === 'string' ? JSON.parse(data.boundaries) : (data.boundaries || {}));
                
                let roadCount = 0;
                ['east', 'west', 'north', 'south'].forEach(d => { if (mBData[d] && mBData[d].toString().toLowerCase().includes('road')) roadCount++; });
                let isCornerPlot = roadCount >= 2;

                // 🔥 AREA CALCULATOR: Virtual Area vs Original Area 🔥
                let plotArea = 0;
                if (data.is_sliced && data.virtual_area) {
                    plotArea = parseFloat(data.virtual_area);
                } else {
                    plotArea = parseFloat(data.area?.area_name) || (parseFloat(data.area?.front) * parseFloat(data.area?.length));
                }

                if (!plotArea) return Swal.fire('Error', 'Dimensions missing in DB.', 'error');

                let neededArea = targetArea - currentSelectedArea;
                if (isCornerPlot && plotArea > neededArea) return Swal.fire('Action Blocked!', 'Corner plots cannot be sliced.', 'error');

                if (finalSelectedPlots.length > 0) {
                    let selectedChainDbData = finalSelectedPlots.map(fp => fp.db_record);
                    let guardCheck = checkSlicingGuardrails(selectedChainDbData, data);
                    if (!guardCheck.valid) return Swal.fire('Action Blocked!', guardCheck.msg, 'error');
                }

                if (neededArea <= 0) return Swal.fire('Done', 'Required area already selected!', 'info');

                if (plotArea <= neededArea) {
                    currentSelectedArea += plotArea;
                    finalSelectedPlots.push({
                        id: data.id, unit_number: data.unit_number, area_taken: plotArea, is_sliced: false,
                        db_record: data 
                    });
                    
                    let anchorName = finalSelectedPlots[0].unit_number;
                    targetCanvas.remove(this); 
                    
                    let tempFull = JSON.parse(JSON.stringify(data));
                    tempFull.display_unit_number = anchorName; 
                    tempFull.availability_status = 'hold';
                    createInteractivePlot(tempFull, targetCanvas);

                    if (plotArea === neededArea) Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: 'Target Area Reached!', showConfirmButton: false, timer: 2000 });

                } else {
                    let takeArea = neededArea;
                    let remainingArea = plotArea - takeArea;
                    let takeRatio = takeArea / plotArea;

                    let anchorPlot = (finalSelectedPlots.length > 0) ? (finalSelectedPlots[0].db_record || finalSelectedPlots[0]) : data;
                    let bAnchor = (anchorPlot.is_sliced && anchorPlot.virtual_boundaries) ? (typeof anchorPlot.virtual_boundaries === 'string' ? JSON.parse(anchorPlot.virtual_boundaries) : anchorPlot.virtual_boundaries) : (typeof anchorPlot.boundaries === 'string' ? JSON.parse(anchorPlot.boundaries) : (anchorPlot.boundaries || {}));
                    
                    let bCurrent = mBData;
                    let anchorNameStr = anchorPlot.unit_number.toString();
                    let slicedNameStr = data.unit_number.toString();

                    let baseCoords = (data.is_sliced && data.virtual_map_coordinates) ? data.virtual_map_coordinates : data.map_coordinates;
                    let currPts = typeof baseCoords === 'string' ? JSON.parse(baseCoords) : baseCoords;
                    let currCx = (Math.min(...currPts.map(p => p.x)) + Math.max(...currPts.map(p => p.x))) / 2;
                    let currCy = (Math.min(...currPts.map(p => p.y)) + Math.max(...currPts.map(p => p.y))) / 2;

                    let splitAxis = 'X';
                    let pushDirection = 'east';

                    if (finalSelectedPlots.length > 0 && anchorPlot.id !== data.id) {
                        let anchorRaw = (anchorPlot.is_sliced && anchorPlot.virtual_map_coordinates) ? anchorPlot.virtual_map_coordinates : anchorPlot.map_coordinates;
                        let anchorPts = typeof anchorRaw === 'string' ? JSON.parse(anchorRaw) : anchorRaw;
                        let anchorCx = (Math.min(...anchorPts.map(p => p.x)) + Math.max(...anchorPts.map(p => p.x))) / 2;
                        let anchorCy = (Math.min(...anchorPts.map(p => p.y)) + Math.max(...anchorPts.map(p => p.y))) / 2;

                        let dx = currCx - anchorCx;
                        let dy = currCy - anchorCy;

                        if (Math.abs(dx) >= Math.abs(dy)) {
                            splitAxis = 'X';
                            pushDirection = (dx >= 0) ? 'east' : 'west';
                        } else {
                            splitAxis = 'Y';
                            pushDirection = (dy >= 0) ? 'south' : 'north';
                        }
                    } else {
                        let pMinX = Math.min(...currPts.map(p => p.x)), pMaxX = Math.max(...currPts.map(p => p.x));
                        let pMinY = Math.min(...currPts.map(p => p.y)), pMaxY = Math.max(...currPts.map(p => p.y));
                        let roadOnTopBottom = false, roadOnLeftRight = false;
                        let tol = 30;

                        (window.currentMapUnits || []).forEach(u => {
                            if ((u.entity_type || '').toLowerCase().includes('road') && u.map_coordinates) {
                                let rPts = typeof u.map_coordinates === 'string' ? JSON.parse(u.map_coordinates) : u.map_coordinates;
                                if (!Array.isArray(rPts) || rPts.length === 0) return;
                                let rMinX = Math.min(...rPts.map(p => p.x)), rMaxX = Math.max(...rPts.map(p => p.x));
                                let rMinY = Math.min(...rPts.map(p => p.y)), rMaxY = Math.max(...rPts.map(p => p.y));

                                let overlapX = Math.min(pMaxX, rMaxX) - Math.max(pMinX, rMinX);
                                let overlapY = Math.min(pMaxY, rMaxY) - Math.max(pMinY, rMinY);

                                if (overlapX > 5 && (Math.abs(rMaxY - pMinY) <= tol || Math.abs(rMinY - pMaxY) <= tol)) roadOnTopBottom = true;
                                if (overlapY > 5 && (Math.abs(rMaxX - pMinX) <= tol || Math.abs(rMinX - pMaxX) <= tol)) roadOnLeftRight = true;
                            }
                        });

                        if (roadOnTopBottom && !roadOnLeftRight) { splitAxis = 'X'; pushDirection = 'east'; }
                        else if (roadOnLeftRight && !roadOnTopBottom) { splitAxis = 'Y'; pushDirection = 'south'; }
                        else {
                            let pW = pMaxX - pMinX, pH = pMaxY - pMinY;
                            splitAxis = (pH >= pW) ? 'X' : 'Y';
                            pushDirection = (splitAxis === 'X') ? 'east' : 'south';
                        }
                    }

                    let remName = data.unit_number.toString();
                    let lastChar = remName.slice(-1);
                    remName = (!isNaN(lastChar)) ? remName + 'A' : remName + '1';
                    let bBooked = JSON.parse(JSON.stringify(bCurrent));
                    let bRem = JSON.parse(JSON.stringify(bCurrent));

                    if (pushDirection === 'south') { bBooked.south = remName; bRem.north = anchorNameStr; }
                    else if (pushDirection === 'north') { bBooked.north = remName; bRem.south = anchorNameStr; }
                    else if (pushDirection === 'east') { bBooked.east = remName; bRem.west = anchorNameStr; }
                    else if (pushDirection === 'west') { bBooked.west = remName; bRem.east = anchorNameStr; }

                    let splitCoords = calculateSplitCoordinates(baseCoords, bCurrent, takeRatio, splitAxis, pushDirection);

                    currentSelectedArea += takeArea;
                    
                    finalSelectedPlots.push({
                        id: data.id, unit_number: data.unit_number, area_taken: takeArea, is_sliced: true,
                        original_area: plotArea, remaining_area: remainingArea, 
                        booked_coords: splitCoords.booked_coords, rem_coords: splitCoords.rem_coords,
                        booked_boundaries: bBooked, rem_boundaries: bRem,
                        db_record: data 
                    });

                    targetCanvas.remove(this); 

                    // 1. Updated Cut Plot (Yellow Hold)
                    let tempBooked = JSON.parse(JSON.stringify(data));
                    tempBooked.is_sliced = true;
                    tempBooked.virtual_map_coordinates = splitCoords.booked_coords;
                    tempBooked.virtual_boundaries = bBooked; 
                    tempBooked.display_unit_number = anchorNameStr; 
                    tempBooked.availability_status = 'hold'; 
                    createInteractivePlot(tempBooked, targetCanvas);

                    // 2. Remaining Uncut Plot (Blue Available)
                    let tempRem = JSON.parse(JSON.stringify(data));
                    tempRem.unit_number = remName;
                    tempRem.is_sliced = false; // TemRem will be saved as new, so it uses normal bounds visually
                    tempRem.boundaries = bRem;       
                    tempRem.display_unit_number = tempRem.unit_number; 
                    tempRem.map_coordinates = splitCoords.rem_coords;
                    tempRem.area = { area_name: remainingArea, measurement_unit: 'Sq Ft' };
                    createInteractivePlot(tempRem, targetCanvas);

                    Swal.fire({ title: 'Sliced! ✂️', html: `Front Cut Applied! Took <b>${takeArea} SqFt</b>.`, icon: 'success' });
                }
                
                updateMapUI();
                targetCanvas.renderAll();
            });
            targetCanvas.add(group);
        }

        function updateMapUI() {
            $('#ui_selected_area').text(currentSelectedArea);
            if (currentSelectedArea >= targetArea) $('#ui_selected_area').removeClass('text-success').addClass(
                'text-danger fw-bold');
            else $('#ui_selected_area').removeClass('text-danger fw-bold').addClass('text-success');
        }

        window.confirmMapSelection = function() {
            if (currentSelectedArea < targetArea) return Swal.fire('Wait',
                `Need ${targetArea - currentSelectedArea} SqFt more.`, 'warning');

            let plotNames = finalSelectedPlots.map(p => p.is_sliced ? `${p.unit_number} (Sliced: ${p.area_taken})` : p
                .unit_number).join(' + ');
            $('#selected_plots_text').val(plotNames);
            $('#booking_plot_data').val(JSON.stringify(finalSelectedPlots));
            $('#bookingMapModal').modal('hide');
            fetchLivePrice();
        }

        function fetchLivePrice() {
            if (!finalSelectedPlots || finalSelectedPlots.length === 0) return;
            Swal.fire({
                title: 'Calculating Price...',
                allowOutsideClick: false,
                didOpen: () => { Swal.showLoading(); }
            });

            $.post('/api/v1/bookings/calculate-live-price', {
                plots: JSON.stringify(finalSelectedPlots),
                property_type_id: $('#property_type_id').val(),
                property_category_id: $('#property_category_id').val(),
                property_sub_type_id: $('#property_sub_type_id').val(),
                emi_plan_id: $('#emi_plan_id').val(),
                _token: $('meta[name="csrf-token"]').attr('content')
            }, function(res) {
                if (res.success) {
                    Swal.close();
                    $('#base_amount').val(res.original_base_amount.toFixed(2));
                    window.currentEmiDiscount = res.total_emi_discount || 0;

                    let breakdownHtml = '<ul class="mb-0 ps-3">';
                    res.details.forEach(d => {
                        let emiText = d.emi_discount_per_sqft > 0
                            ? `<span class="text-danger fw-bold">(EMI Discount: ₹${d.emi_discount_per_sqft}/SqFt)</span>`
                            : '';
                        breakdownHtml += `<li class="mb-1"><b>${d.unit}:</b> Orig. Rate: ₹${d.original_rate}/SqFt ${emiText}. <br> <span class="ms-3 text-muted">Plot Value: ₹${d.plot_cost.toFixed(2)} + Additional Charges: ₹${d.charges_amount.toFixed(2)} = <b>Total: ₹${d.total_effective_value.toFixed(2)}</b></span></li>`;
                    });
                    breakdownHtml += '</ul>';
                    if (res.total_emi_discount > 0) {
                        breakdownHtml += `<div class="mt-2 text-success fw-bold"><i class="fas fa-check"></i> Total EMI Savings: ₹${res.total_emi_discount.toFixed(2)}</div>`;
                    }
                    $('#priceBreakdownContent').html(breakdownHtml);
                    $('#priceBreakdownBox').slideDown();
                    calculateFinalMath();
                } else {
                    Swal.fire('Pricing Error', res.message, 'error');
                    $('#base_amount').val('0.00');
                    $('#priceBreakdownBox').slideUp();
                }
            }).fail(function() {
                Swal.fire('Error', 'Server failed to calculate price.', 'error');
            });
        }

        function enablePanAndZoom(canvas) {
            canvas.on('mouse:wheel', function(opt) {
                let delta = opt.e.deltaY;
                let zoom = canvas.getZoom() * (0.999 ** delta);
                if (zoom > 20) zoom = 20;
                if (zoom < 0.1) zoom = 0.1;
                canvas.zoomToPoint({
                    x: opt.e.offsetX,
                    y: opt.e.offsetY
                }, zoom);
                opt.e.preventDefault();
                opt.e.stopPropagation();
            });
            canvas.on('mouse:down', function(opt) {
                let evt = opt.e;
                if (evt.altKey === true) {
                    this.isDragging = true;
                    this.selection = false;
                    this.lastPosX = evt.clientX;
                    this.lastPosY = evt.clientY;
                }
            });
            canvas.on('mouse:move', function(opt) {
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
            canvas.on('mouse:up', function(opt) {
                this.setViewportTransform(this.viewportTransform);
                this.isDragging = false;
                this.selection = false;
            });
        }
    </script>
@endpush
