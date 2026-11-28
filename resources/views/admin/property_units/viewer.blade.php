@extends('layout.app')

@section('content')
<style>
   .my-swal-zindex { z-index: 99999 !important; } 
</style>
    <div class="container-fluid">
        <div class="row mb-3 align-items-center">
            <div class="col-md-12">
                <h4 class="mb-0"><i class="fas fa-map text-success"></i> Master Layout Map Viewer</h4>
                <p class="text-muted small">Select your project and phase to view the interactive real estate map.</p>
            </div>
        </div>

        <!-- Quick Map Selector Box on the Page -->
        <div class="card shadow-sm border-0 mb-4 border-top border-primary border-3">
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-3">
                        <label class="small fw-bold">Company</label>
                        <select id="v_company_id" class="form-select form-select-sm">
                            <option value="">Select Company</option>
                            @foreach($companies as $comp)
                                <option value="{{ $comp->id }}">{{ $comp->company_name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="small fw-bold">Branch</label>
                        <select id="v_branch_id" class="form-select form-select-sm">
                            <option value="">Select Branch</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="small fw-bold">Project</label>
                        <select id="v_project_id" class="form-select form-select-sm">
                            <option value="">Select Project</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="small fw-bold text-primary">Phase <span class="text-danger">*</span></label>
                        <select id="v_phase_id" class="form-select form-select-sm border-primary">
                            <option value="">Select Phase</option>
                        </select>
                    </div>
                </div>
                <div class="text-end mt-3">
                    <button type="button" class="btn btn-primary" onclick="loadSelectedMap()">
                        <i class="fas fa-search me-1"></i> Open Map
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- 🟢 MASTER LAYOUT VIEWER MODAL 🟢 (Same as your current one) -->
    <div class="modal fade" id="masterMapModal" tabindex="-1" aria-hidden="true" data-bs-backdrop="static">
        <div class="modal-dialog modal-fullscreen">
            <div class="modal-content bg-light">
                <div class="modal-header bg-primary text-white py-2 px-3 d-flex flex-wrap align-items-center justify-content-between" style="border-bottom: 2px solid #0d6efd;">
                <!-- Left Side: Title & Badges (Responsive Stack) -->
                <div class="d-flex flex-column mb-2 mb-md-0" style="max-width: 70%;">
                    <h5 class="modal-title fs-5 mb-1 d-flex align-items-center flex-wrap">
                        <i class="fas fa-map me-2"></i> 
                        <span class="me-2">Master Layout Plan</span> 
                        <small id="viewerPhaseName" class="text-warning fw-normal" style="font-size: 0.85rem;"></small>
                    </h5>
                    <div class="d-flex gap-2 flex-wrap">
                        <span class="badge bg-success rounded-pill px-2 py-1"><i class="fas fa-check-circle me-1"></i>Available</span>
                        <span class="badge bg-danger rounded-pill px-2 py-1"><i class="fas fa-times-circle me-1"></i>Booked</span>
                        <span class="badge bg-warning text-dark rounded-pill px-2 py-1"><i class="fas fa-pause-circle me-1"></i>Hold</span>
                    </div>
                </div>

                <!-- Right Side: Action Buttons -->
                <div class="d-flex align-items-center gap-2">
                    <button id="viewerPrintBtn" class="btn btn-sm btn-outline-light align-items-center d-none secured-item" data-permission="p_map_print" onclick="printViewerMap()" title="Print Map">
                        <i class="fas fa-print me-1"></i> <span class="d-none d-sm-inline">Print</span>
                    </button>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
            </div>
                <div class="modal-body p-0 d-flex overflow-hidden">
                    <div class="flex-grow-1 position-relative" id="viewerCanvasContainer"
                        style="overflow: auto; background: #e9ecef;">
                        <canvas id="viewerCanvas"></canvas>

                        <!-- Legend -->
                        <div class="position-absolute bottom-0 start-0 m-3 bg-white p-2 rounded shadow border"
                            style="z-index: 10; opacity: 0.95; font-size: 11px;">
                            <h6 class="fw-bold mb-2 border-bottom pb-1" style="font-size: 12px;">Map Legend</h6>
                            <div class="d-flex align-items-center mb-1"><span class="border me-2"
                                    style="width:15px; height:15px; background:rgba(255, 255, 255, 1); border-color:#28a745 !important;"></span>Residential
                                Plot</div>
                            <div class="d-flex align-items-center mb-1"><span class="border me-2"
                                    style="width:15px; height:15px; background:rgba(255, 193, 7, 1); border-color:#e0a800 !important;"></span>Commercial
                            </div>
                            <div class="d-flex align-items-center mb-1"><span class="border me-2"
                                    style="width:15px; height:15px; background:rgba(100, 100, 100, 1); border-color:#000000 !important;"></span>Road
                            </div>
                            <div class="d-flex align-items-center mb-1"><span class="border me-2"
                                    style="width:15px; height:15px; background:rgba(40, 167, 69, 1); border-color:#1e7e34 !important;"></span>Park
                                / Garden</div>
                        </div>
                    </div>

                    <!-- Right Side Details Panel -->
                 <div class="bg-white border-start shadow-sm p-3 d-none d-lg-block" style="width: 320px; display: none;" id="viewerRightPanel">
    <div class="text-center mb-3 pb-2 border-bottom">
                            <h4 id="vu_name" class="fw-bold text-primary mb-0"></h4>
                            <span id="vu_type" class="badge bg-secondary text-uppercase mt-1"></span>
                        </div>

                        <div id="vu_plot_details">
                            <p class="mb-2"><i class="fas fa-vector-square text-muted me-2"></i> <strong>Area:</strong>
                                <span id="vu_area"></span></p>
                            <p class="mb-2"><i class="fas fa-rupee-sign text-muted me-2"></i> <strong>Charges:</strong>
                                <span id="vu_charges"></span></p>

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
    <script src="https://cdnjs.cloudflare.com/ajax/libs/fabric.js/5.3.1/fabric.min.js"></script>
    <script>
        let globalContext = {},
            viewerCanvas, currentMapUnits = [];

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
                cy: h / 2  // Map ka exact center point Y
            };
        };

        $(document).ready(function() {
            // Fetch context for Cascading Dropdowns
          $.get('/api/v1/context', function(res) {
                    globalContext = res;

                    // RBAC Check: Sirf God ya 'p_map_print' permission wale ko Print button dikhega
                    let perms = res.permissions || window.userPerms || [];
                    if (res.is_god || perms.includes('p_map_print')) {
                        $('#viewerPrintBtn').removeClass('d-none').addClass('d-flex');
                    }
                });
            $('#v_company_id').on('change', function() {
                let cId = $(this).val();
                if (cId) {
                    $.get(`/api/v1/phases/get-branches/${cId}`, function(res) {
                        let oB =
                            '<option value="">Select Branch</option><option value="null">Head Office</option>';
                        res.data.forEach(b => oB +=
                            `<option value="${b.id}">${b.branch_name}</option>`);
                        $('#v_branch_id').html(oB);
                    });
                }
            });

            $('#v_branch_id').on('change', function() {
                let bId = $(this).val();
                let cId = $('#v_company_id').val();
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
                                `<option value="${p.id}">${p.project_name}</option>`);
                            $('#v_project_id').html(oP);
                        }
                    });
                }
            });

            $('#v_project_id').on('change', function() {
                let pId = $(this).val();
                if (pId) {
                    $.get(`/api/v1/phases/get-by-project/${pId}`, function(res) {
                        let oPh = '<option value="">Select Phase</option>';
                        res.data.forEach(p => oPh +=
                            `<option value="${p.id}">${p.phase_name}</option>`);
                        $('#v_phase_id').html(oPh);
                    });
                }
            });
        });

        window.loadSelectedMap = function() {
            let phaseId = $('#v_phase_id').val();
            if (!phaseId) return Swal.fire('Wait!', 'Please select a Phase first.', 'warning');

            $('#viewerPhaseName').text(' - Loading...');
            Swal.fire({
                title: 'Loading Map...',
                allowOutsideClick: false,
                didOpen: () => Swal.showLoading()
            });

            $.get(`/api/v1/property-units/phase-map/${phaseId}`, function(mapRes) {
                Swal.close();
                if (!mapRes.success) return Swal.fire('Error', mapRes.message, 'error');

                $('#viewerPhaseName').text(` (Phase ID: ${phaseId})`);
                $('#viewerRightPanel').hide();
                $('#viewerPlaceholder').show();
                $('#masterMapModal').modal('show');
                setTimeout(() => {
                    initViewerCanvas(mapRes.units);
                }, 500);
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
                allowTouchScrolling: false // Canvas par touch fabric hamesha handle karega
            });

            let minX = Infinity, minY = Infinity, maxX = -Infinity, maxY = -Infinity;
            let hasShapes = false;

            if (existingUnits && Array.isArray(existingUnits) && existingUnits.length > 0) {
                existingUnits.forEach(u => {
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

            if (hasShapes) {
                let padding = 30;
                let focusW = (maxX - minX) + (padding * 2);
                let focusH = (maxY - minY) + (padding * 2);
                let cx = minX + (maxX - minX) / 2;
                let cy = minY + (maxY - minY) / 2;

                let zoom = Math.min(container.clientWidth / focusW, container.clientHeight / focusH);
                if (zoom > 2) zoom = 2;
                if (zoom < 0.05) zoom = 0.05;

                viewerCanvas.setZoom(zoom);
                let vpt = viewerCanvas.viewportTransform;
                vpt[4] = (container.clientWidth / 2) - (cx * zoom);
                vpt[5] = (container.clientHeight / 2) - (cy * zoom);
            }

            renderExistingUnits(existingUnits, viewerCanvas);
            attachCanvasEvents(viewerCanvas);
            viewerCanvas.renderAll();
        }

        function hexToRgba(hex, alpha) {
            if (!/^#[0-9A-F]{6}$/i.test(hex)) return hex;
            let r = parseInt(hex.slice(1, 3), 16),
                g = parseInt(hex.slice(3, 5), 16),
                b = parseInt(hex.slice(5, 7), 16);
            return `rgba(${r},${g},${b},${alpha})`;
        }

        const ENTITY_HEX_COLORS = {
            'plot': '#ffffff',
            'road': '#646464',
            'park': '#28a745',
            'commercial': '#ffc107',
            'temple': '#fd7e14'
        };

       window.createEntityGroup = function(unitData, targetCanvas, isViewer, hideText = false) {
            let rawCoords = (unitData.is_sliced && unitData.virtual_map_coordinates) ? unitData.virtual_map_coordinates : unitData.map_coordinates;
            if (!rawCoords || rawCoords.length === 0) return null;
            let points = typeof rawCoords === 'string' ? JSON.parse(rawCoords) : rawCoords;
            let rawBounds = (unitData.is_sliced && unitData.virtual_boundaries) ? unitData.virtual_boundaries : unitData.boundaries;
            let bData = typeof rawBounds === 'string' ? JSON.parse(rawBounds) : (rawBounds || {});

          // 🔥 YEH REPLACE KAREIN 🔥
            if (unitData.entity_type && unitData.entity_type.toLowerCase() === 'compass') {
                let svgString = `<svg xmlns="http://www.w3.org/2000/svg" width="100" height="100" viewBox="0 0 100 100"><circle cx="50" cy="50" r="45" fill="#ffffff" stroke="#333333" stroke-width="3"/><polygon points="50,10 60,50 50,45 40,50" fill="#e74c3c"/><polygon points="50,90 60,50 50,55 40,50" fill="#95a5a6"/><text x="50" y="28" font-family="Arial" font-size="16" font-weight="bold" fill="#000000" text-anchor="middle">N</text></svg>`;
                fabric.loadSVGFromString(svgString, function(objects, options) {
                    let compass = fabric.util.groupSVGElements(objects, options);
                    let minX = Math.min(...points.map(p => p.x)), minY = Math.min(...points.map(p => p.y));
                    let maxX = Math.max(...points.map(p => p.x)), maxY = Math.max(...points.map(p => p.y));
                    
                    let cx = minX + (maxX - minX) / 2;
                    let cy = minY + (maxY - minY) / 2;
                    let w = maxX - minX;
                    let h = maxY - minY;

                    // Safely scale compass to fit the drawn box
                    let scaleFactor = Math.min(w / 100, h / 100);
                    let compassAngle = bData.angle ? parseFloat(bData.angle) : 0;

                    compass.set({ 
                        left: cx, 
                        top: cy, 
                        originX: 'center', 
                        originY: 'center', 
                        angle: compassAngle,
                        scaleX: scaleFactor, 
                        scaleY: scaleFactor, 
                        lockUniScaling: true, 
                        selectable: !isViewer, 
                        evented: true, 
                        hasControls: !isViewer, 
                        hasBorders: !isViewer,
                        lockMovementX: isViewer,
                        lockMovementY: isViewer, 
                        db_id: unitData.id, 
                        db_data: unitData, 
                        id: 'compass_icon', 
                        original_cx: cx, 
                        original_cy: cy, 
                        original_points: points 
                    });
                    compass.setCoords();
                    if (isViewer) {
                        compass.on('mousedown', function() { 
                            if(this.db_data) showViewerDetails(this.db_data); 
                        });
                    }
                    
                    targetCanvas.add(compass); 
                    compass.bringToFront(); 
                    targetCanvas.renderAll();
                });
                return null;
            }

            let isBookableEntity = (unitData.virtual_area != null || unitData.property_area_id != null);
            let eTypeLower = (unitData.entity_type || '').toLowerCase();
            let bgColor = bData.color || ENTITY_HEX_COLORS[eTypeLower] || '#ffffff';
            let txtColor = bData.text_color || '#000000';
            let fillCol = hexToRgba(bgColor, 1);
            let strokeCol = '#000000';
            let sWidth = 2.5; // Agar aur mota chahiye toh 3 kar sakte hain

            if (isBookableEntity) {
                if (unitData.availability_status === 'booked') { 
                    fillCol = 'rgba(220,53,69,1)'; 
                    strokeCol = '#000000'; // Booked par bhi dark black border
                } 
                else if (unitData.availability_status === 'hold') { 
                    fillCol = 'rgba(255,193,7,1)'; 
                    strokeCol = '#000000'; // Hold par bhi dark black border
                }
            }
            let minX = Math.min(...points.map(p => p.x)), minY = Math.min(...points.map(p => p.y));
            let maxX = Math.max(...points.map(p => p.x)), maxY = Math.max(...points.map(p => p.y));
            let cx = minX + (maxX - minX) / 2, cy = minY + (maxY - minY) / 2;
            let polyW = maxX - minX, polyH = maxY - minY;

            let dispName = unitData.display_unit_number || unitData.unit_number;
            let dispNameStr = dispName.toString();
            let textToDraw = (unitData.unit_number === dispName) ? dispNameStr : "";

            if (unitData.unit_number !== dispName) { strokeCol = fillCol; sWidth = 1; }

            let relativePoints = points.map(p => ({ x: p.x - cx, y: p.y - cy }));
            let poly = new fabric.Polygon(relativePoints, { fill: fillCol, stroke: strokeCol, strokeWidth: sWidth, originX: 'center', originY: 'center', left: 0, top: 0, objectCaching: false });

            let textAngle = bData.text_angle ? parseFloat(bData.text_angle) : 0;
            let dbTextSize = bData.text_size ? parseFloat(bData.text_size) : 50;
            let isRotated = (Math.abs(textAngle) === 90 || Math.abs(textAngle) === 270);
            let textLenLimit = Math.max(1, dispNameStr.length * 0.55);
            let maxAllowedWidth = (isRotated ? polyH : polyW) * 0.8 / textLenLimit;
            let maxAllowedHeight = (isRotated ? polyW : polyH) * 0.7;
            let textSize = Math.min(dbTextSize, maxAllowedHeight, maxAllowedWidth);
            if (textSize < 8) textSize = 8;

           // FIX: Removed hideText condition to ensure label renders
          // 🔥 YEH REPLACE KAREIN 🔥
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
            
         // 🔥 YEH REPLACE KAREIN 🔥
            let group = new fabric.Group([poly, text], { 
                left: cx, 
                top: cy, 
                originX: 'center', 
                originY: 'center', 
                selectable: false,    // Hamesha false (chahe viewer ho ya nahi, viewer custom tap event se chalega)
                evented: isViewer,    // Viewer mein hi tap event chahiye
                hasControls: false, 
                hasBorders: false,
                lockMovementX: true,  // Hamesha locked
                lockMovementY: true,  // Hamesha locked
                lockScalingX: true,
                lockScalingY: true,
                lockRotation: true,
                db_id: unitData.id, 
                db_data: unitData, 
                original_cx: cx, 
                original_cy: cy, 
                original_points: points,
                hoverCursor: 'pointer' 
            });

            if (isViewer) {
                // 'mouseup' event desktop (mouse) clicks handle karega
                group.on('mouseup', function(opt) { 
                    if(!targetCanvas.isDragging && this.db_data) {
                        showViewerDetails(this.db_data); 
                    }
                });
            }
            targetCanvas.add(group); 
            return group;
        }

        
       window.renderExistingUnits = function(existingUnits, targetCanvas) {
            currentMapUnits = existingUnits;
            if (existingUnits) {
                existingUnits.forEach(unit => {
                    // 🔥 ASLI BUG YAHAN THA: 'true' miss ho gaya tha jisse click nahi chal raha tha aur entity hilti thi 🔥
                    createEntityGroup(unit, targetCanvas, true);
                });
            }
        };

    window.attachCanvasEvents = function(targetCanvas) {
            // 💻 Desktop Wheel Zoom
            targetCanvas.on('mouse:wheel', function(opt) {
                let delta = opt.e.deltaY;
                let zoom = targetCanvas.getZoom() * (0.999 ** delta);
                if (zoom > 20) zoom = 20;
                if (zoom < 0.05) zoom = 0.05;
                targetCanvas.zoomToPoint({ x: opt.e.offsetX, y: opt.e.offsetY }, zoom);
                opt.e.preventDefault();
                opt.e.stopPropagation();
            });

            // 💻 Desktop Panning
            targetCanvas.on('mouse:down', function(opt) {
                let evt = opt.e;
                if (evt.altKey === true) {
                    targetCanvas.isDragging = true;
                    targetCanvas.lastPosX = evt.clientX;
                    targetCanvas.lastPosY = evt.clientY;
                }
            });

            targetCanvas.on('mouse:move', function(opt) {
                if (targetCanvas.isDragging) {
                    let evt = opt.e;
                    // 🔥 Protection against NaN in desktop 🔥
                    if(evt.clientX !== undefined && evt.clientY !== undefined) {
                        let vpt = targetCanvas.viewportTransform;
                        vpt[4] += evt.clientX - targetCanvas.lastPosX;
                        vpt[5] += evt.clientY - targetCanvas.lastPosY;
                        targetCanvas.requestRenderAll();
                        targetCanvas.lastPosX = evt.clientX;
                        targetCanvas.lastPosY = evt.clientY;
                    }
                }
            });

            targetCanvas.on('mouse:up', function(opt) {
                targetCanvas.setViewportTransform(targetCanvas.viewportTransform);
                targetCanvas.isDragging = false;
            });

            // 🔥 PERFECT NATIVE MOBILE EVENTS (Pan, Pinch-Zoom, Tap) 🔥
            let upperEl = targetCanvas.upperCanvasEl;
            let initialPinchDist = 0;
            let initialZoom = 0;
            let touchStartX = 0;
            let touchStartY = 0;
            let hasMoved = false;

            upperEl.addEventListener('touchstart', function(e) {
                e.preventDefault();
                hasMoved = false;

                if (e.touches.length === 1) {
                    // Start panning (Single Finger)
                    let clientX = e.touches[0].clientX;
                    let clientY = e.touches[0].clientY;
                    
                    // 🔥 THE FIX: Validate numbers before starting 🔥
                    if (clientX !== undefined && clientY !== undefined && !isNaN(clientX) && !isNaN(clientY)) {
                        targetCanvas.isDragging = true;
                        touchStartX = clientX;
                        touchStartY = clientY;
                        targetCanvas.lastPosX = clientX;
                        targetCanvas.lastPosY = clientY;
                    }
                } else if (e.touches.length === 2) {
                    // Start Pinch Zoom (Double Finger)
                    targetCanvas.isDragging = false;
                    let dx = e.touches[0].clientX - e.touches[1].clientX;
                    let dy = e.touches[0].clientY - e.touches[1].clientY;
                    initialPinchDist = Math.sqrt(dx * dx + dy * dy);
                    initialZoom = targetCanvas.getZoom();
                }
            }, { passive: false });

            upperEl.addEventListener('touchmove', function(e) {
                e.preventDefault();
                hasMoved = true;

                if (e.touches.length === 1 && targetCanvas.isDragging) {
                    let clientX = e.touches[0].clientX;
                    let clientY = e.touches[0].clientY;
                    
                    // 🔥 THE FIX: Ensure clientX/Y and lastPosX/Y are strictly numbers before Math 🔥
                    if (clientX !== undefined && clientY !== undefined && !isNaN(clientX) && !isNaN(clientY) && !isNaN(targetCanvas.lastPosX) && !isNaN(targetCanvas.lastPosY)) {
                        
                        // Thoda margin rakha hai taaki false swipe map gayab na kare
                        if (Math.abs(clientX - touchStartX) > 2 || Math.abs(clientY - touchStartY) > 2) {
                            let vpt = targetCanvas.viewportTransform;
                            
                            // Safe math calculation
                            let moveX = clientX - targetCanvas.lastPosX;
                            let moveY = clientY - targetCanvas.lastPosY;
                            
                            if (!isNaN(moveX) && !isNaN(moveY)) {
                                vpt[4] += moveX;
                                vpt[5] += moveY;
                                targetCanvas.requestRenderAll();
                            }
                            
                            targetCanvas.lastPosX = clientX;
                            targetCanvas.lastPosY = clientY;
                        }
                    }
                } else if (e.touches.length === 2) {
                    let dx = e.touches[0].clientX - e.touches[1].clientX;
                    let dy = e.touches[0].clientY - e.touches[1].clientY;
                    let dist = Math.sqrt(dx * dx + dy * dy);
                    
                    if (!isNaN(dist) && !isNaN(initialPinchDist) && initialPinchDist > 0) {
                        let scale = dist / initialPinchDist;
                        let zoom = initialZoom * scale;
                        
                        if (zoom > 20) zoom = 20;
                        if (zoom < 0.05) zoom = 0.05;

                        let centerX = (e.touches[0].clientX + e.touches[1].clientX) / 2;
                        let centerY = (e.touches[0].clientY + e.touches[1].clientY) / 2;
                        let rect = upperEl.getBoundingClientRect();
                        
                        targetCanvas.zoomToPoint({ x: centerX - rect.left, y: centerY - rect.top }, zoom);
                    }
                }
            }, { passive: false });

            upperEl.addEventListener('touchend', function(e) {
                e.preventDefault();
                targetCanvas.isDragging = false;
                
                // Safe viewport reset
                let currentVpt = targetCanvas.viewportTransform;
                if (!isNaN(currentVpt[4]) && !isNaN(currentVpt[5])) {
                    targetCanvas.setViewportTransform(currentVpt);
                }

                // 🔥 MOBILE TAP EVENT FIRING (Guaranteed Click) 🔥
                if (e.changedTouches.length === 1 && !hasMoved) {
                    let clientX = e.changedTouches[0].clientX;
                    let clientY = e.changedTouches[0].clientY;
                    
                    if(clientX !== undefined && clientY !== undefined && !isNaN(clientX) && !isNaN(clientY)) {
                        let pointer = targetCanvas.getPointer({ clientX: clientX, clientY: clientY });
                        let objects = targetCanvas.getObjects();
                        let target = null;
                        
                        for (let i = objects.length - 1; i >= 0; i--) {
                            if (objects[i].containsPoint(pointer)) {
                                target = objects[i];
                                break;
                            }
                        }

                        if (target && target.db_data) {
                            showViewerDetails(target.db_data);
                        }
                    }
                }
            }, { passive: false });
        };

        window.showViewerDetails = function(data) {
            let dispName = data.display_unit_number || data.unit_number;
            let groupUnits = currentMapUnits.filter(u => (u.display_unit_number === dispName || u.unit_number === dispName) && u.availability_status === data.availability_status);
            let anchorUnit = groupUnits.find(u => u.unit_number === dispName) || data;

            let displayType = anchorUnit.entity_type.replace('_temp', '');
            let typeLower = displayType.toLowerCase();
            let isBookable = typeLower.includes('plot') || typeLower.includes('commercial') || typeLower.includes('shop') || typeLower.includes('villa') || typeLower.includes('simplex') || typeLower.includes('duplex');

            let statusBadge = '';
            if (anchorUnit.availability_status === 'available') statusBadge = '<span class="badge bg-success fs-6">AVAILABLE</span>';
            else if (anchorUnit.availability_status === 'booked') statusBadge = '<span class="badge bg-danger fs-6">BOOKED</span>';
            else statusBadge = '<span class="badge bg-warning text-dark fs-6">HOLD</span>';

            let totalArea = 0, isMerged = groupUnits.length > 1;
            let displayArea = 'N/A', catStr = 'N/A', chargesText = 'None';
            let boundEast = 'N/A', boundWest = 'N/A', boundNorth = 'N/A', boundSouth = 'N/A';

            if (isBookable) {
                catStr = (anchorUnit.area && anchorUnit.area.category) ? anchorUnit.area.category.category_name : 'N/A';
                groupUnits.forEach(u => {
                    if (u.virtual_area) totalArea += parseFloat(u.virtual_area);
                    else if (u.area && u.area.area_name) totalArea += parseFloat(u.area.area_name);
                });
                displayArea = `${totalArea} Sq Ft`;
                if (isMerged) displayArea += ' (Combined)';
                else if (anchorUnit.is_sliced || data.virtual_area) displayArea += ' (Sliced)';
                chargesText = (anchorUnit.charge_names && anchorUnit.charge_names.length > 0) ? anchorUnit.charge_names.join(', ') : 'None';

                function getExternalBoundary(direction) {
                    let myGroupNames = groupUnits.map(g => g.unit_number.toString());
                    let externalName = 'N/A';
                    for (let u of groupUnits) {
                        let uBounds = (u.is_sliced && u.virtual_boundaries) ? u.virtual_boundaries : u.boundaries;
                        let uBData = typeof uBounds === 'string' ? JSON.parse(uBounds) : (uBounds || {});
                        let neighborName = uBData[direction]?.toString();
                        if (neighborName && !myGroupNames.includes(neighborName)) { externalName = neighborName; break; }
                    }
                    if (externalName !== 'N/A' && !externalName.toLowerCase().includes('road') && !externalName.toLowerCase().includes('park') && !externalName.toLowerCase().includes('future')) {
                        let oppositeDir = { 'east': 'west', 'west': 'east', 'north': 'south', 'south': 'north' }[direction];
                        let exactMatch = currentMapUnits.find(u => u.unit_number.toString() === externalName && !u.is_sliced);
                        if (exactMatch) return externalName;
                        let touchingPiece = currentMapUnits.find(u => {
                            if (groupUnits.some(gu => gu.id === u.id)) return false;
                            if (u.unit_number.toString().includes(externalName) || externalName.includes(u.unit_number.toString().replace(/[A-Za-z]/g, ''))) {
                                let nBData = typeof ((u.is_sliced && u.virtual_boundaries) ? u.virtual_boundaries : u.boundaries) === 'string' ? JSON.parse((u.is_sliced && u.virtual_boundaries) ? u.virtual_boundaries : u.boundaries) : ((u.is_sliced && u.virtual_boundaries) ? u.virtual_boundaries : u.boundaries) || {};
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

                Swal.fire({
                    html: mobileHtml,
                    showConfirmButton: true,
                    confirmButtonText: '<i class="fas fa-times me-1"></i> Close',
                    confirmButtonColor: '#6c757d',
                    width: '95%',
                    padding: '1em',
                    customClass: {
                        container: 'my-swal-zindex'
                    }
                });

            } else {
                $('#viewerRightPanel').show(); 

                $('#vu_name').text(dispName);
                $('#vu_type').text(displayType);
                
                let statusObj = $('#vu_status');
                statusObj.html(statusBadge);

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
            
            // Fast loading UI
            Swal.fire({
                title: 'Loading Print View...',
                text: 'Please wait a second',
                allowOutsideClick: false,
                didOpen: () => {
                    Swal.showLoading();
                }
            });

            // Thoda timeout denge taaki Swal render ho jaye
            setTimeout(() => {
                let originalVpt = viewerCanvas.viewportTransform.slice();
                viewerCanvas.setViewportTransform([1, 0, 0, 1, 0, 0]);
                viewerCanvas.renderAll();

                let minX = Infinity, minY = Infinity, maxX = -Infinity, maxY = -Infinity;
                let hasShapes = false;
                
                viewerCanvas.getObjects().forEach(o => {
                    if (o.visible) {
                        let br = o.getBoundingRect(true, true);
                        if (br.left < minX) minX = br.left;
                        if (br.top < minY) minY = br.top;
                        if (br.left + br.width > maxX) maxX = br.left + br.width;
                        if (br.top + br.height > maxY) maxY = br.top + br.height;
                        hasShapes = true;
                    }
                });

                // 🔥 SPEED OPTIMIZATION: PNG with 1x scale (Lightweight & Fast)
                let exportOptions = { format: 'jpeg', quality: 0.95, multiplier: 1 };
                if (hasShapes && minX !== Infinity) {
                    let padding = 40;
                    exportOptions.left = Math.max(0, minX - padding);
                    exportOptions.top = Math.max(0, minY - padding);
                    exportOptions.width = (maxX - minX) + (padding * 2);
                    exportOptions.height = (maxY - minY) + (padding * 2);
                }
                
                let dataUrl = viewerCanvas.toDataURL(exportOptions);
                viewerCanvas.setViewportTransform(originalVpt);
                viewerCanvas.renderAll();
                
                window.printMapDataImage = dataUrl;

                let projName = $('#v_project_id option:selected').text().trim();
                let phaseName = $('#v_phase_id option:selected').text().trim();
                window.printMapTitle = `${projName} - ${phaseName}`;
                
                let compId = $('#v_company_id').val() || '';
                let branchId = $('#v_branch_id').val() || '';
                let currentPortal = window.location.pathname.split('/')[1];
                if (currentPortal == 'employee') { currentPortal = 'emp'; }
                let apiToken = localStorage.getItem(currentPortal + '_token') || localStorage.getItem('admin_token');

                let printUrl = `/${currentPortal}/master-map-print?company_id=${compId}&branch_id=${branchId}&token=${apiToken}`;
                
                Swal.close();
                // Turant naya tab open karo
                window.open(printUrl, '_blank');
            }, 100); 
        };
    </script>
@endpush
