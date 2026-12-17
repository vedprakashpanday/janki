@extends('layout.app')

@section('content')
    <style>
        .my-swal-zindex {
            z-index: 99999 !important;
        }

        #masterMapModal .modal-dialog {
            margin: 0;
            max-width: 100%;
            width: 100%;
            height: 100%;
        }

        #masterMapModal .modal-content {
            height: 100%;
            border: 0;
            border-radius: 0;
            display: flex;
            flex-direction: column;
            overflow: hidden;
        }

        #masterMapModal .modal-header {
            flex: 0 0 auto;
        }

        #masterMapModal .modal-body {
            flex: 1 1 0%;
            min-height: 0;
            display: flex;
            overflow: hidden;
            position: relative;
        }

        #viewerCanvasContainer {
            flex: 1 1 0%;
            min-width: 0;
            min-height: 0;
            position: relative;
            overflow: hidden;
            background: #ffffff;
            touch-action: none;
            -webkit-user-select: none;
            user-select: none;
        }

        #viewerCanvas {
            display: block;
            width: 100%;
            height: 100%;
            cursor: grab;
        }

        #viewerCanvas.is-panning {
            cursor: grabbing;
        }

        .map-zoom-controls {
            position: absolute;
            right: 14px;
            bottom: 14px;
            z-index: 20;
            display: flex;
            flex-direction: column;
            gap: 6px;
        }

        .map-zoom-controls .btn {
            width: 40px;
            height: 40px;
            padding: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            box-shadow: 0 3px 8px rgba(0, 0, 0, 0.2);
        }

        .map-legend-box {
            position: absolute;
            bottom: 14px;
            left: 14px;
            z-index: 20;
            opacity: 0.96;
            font-size: 11px;
            max-width: 190px;
        }

        #mapEmptyNotice {
            position: absolute;
            inset: 0;
            display: none;
            align-items: center;
            justify-content: center;
            background: rgba(255, 255, 255, 0.92);
            z-index: 15;
            pointer-events: none;
        }
    </style>

    <div class="container-fluid">
        <div class="row mb-3 align-items-center">
            <div class="col-md-12">
                <h4 class="mb-0"><i class="fas fa-map text-success"></i> Master Layout Map Viewer</h4>
                <p class="text-muted small mb-0">Select company, branch, project, and phase to view the interactive layout
                    map.</p>
            </div>
        </div>

        <!-- Quick Map Selector Box -->
        <div class="card shadow-sm border-0 mb-4 border-top border-primary border-3">
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-12 col-sm-6 col-md-3">
                        <label class="small fw-bold">Company</label>
                        <select id="v_company_id" class="form-select form-select-sm">
                            <option value="">Select Company</option>
                            @foreach ($companies as $comp)
                                <option value="{{ $comp->id }}">{{ $comp->company_name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-12 col-sm-6 col-md-3">
                        <label class="small fw-bold">Branch</label>
                        <select id="v_branch_id" class="form-select form-select-sm">
                            <option value="">Select Branch</option>
                        </select>
                    </div>
                    <div class="col-12 col-sm-6 col-md-3">
                        <label class="small fw-bold">Project</label>
                        <select id="v_project_id" class="form-select form-select-sm">
                            <option value="">Select Project</option>
                        </select>
                    </div>
                    <div class="col-12 col-sm-6 col-md-3">
                        <label class="small fw-bold text-primary">Phase <span class="text-danger">*</span></label>
                        <select id="v_phase_id" class="form-select form-select-sm border-primary">
                            <option value="">Select Phase</option>
                        </select>
                    </div>
                </div>
                <div class="text-end mt-3">
                    <button type="button" class="btn btn-primary w-100 w-sm-auto px-4" onclick="loadSelectedMap()">
                        <i class="fas fa-search me-1"></i> Open Map
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- MASTER LAYOUT VIEWER MODAL -->
    <div class="modal fade" id="masterMapModal" tabindex="-1" aria-hidden="true" data-bs-backdrop="static">
        <div class="modal-dialog modal-fullscreen">
            <div class="modal-content bg-light">
                <div class="modal-header bg-primary text-white py-2 px-3 d-flex align-items-center justify-content-between gap-2"
                    style="border-bottom: 2px solid #0d6efd;">
                    <div class="d-flex flex-column" style="min-width: 0;">
                        <h5 class="modal-title fs-6 fs-md-5 mb-1 d-flex align-items-center flex-wrap">
                            <i class="fas fa-map me-2"></i>
                            <span class="me-1">Master Layout Plan</span>
                            <small id="viewerPhaseName" class="text-warning fw-normal" style="font-size: 0.8rem;"></small>
                        </h5>
                        <div class="d-flex gap-1 flex-wrap">
                            <span class="badge bg-success rounded-pill px-2 py-1" style="font-size: 10px;">
                                <i class="fas fa-check-circle me-1"></i>Available
                            </span>
                            <span class="badge bg-danger rounded-pill px-2 py-1" style="font-size: 10px;">
                                <i class="fas fa-times-circle me-1"></i>Booked
                            </span>
                            <span class="badge bg-warning text-dark rounded-pill px-2 py-1" style="font-size: 10px;">
                                <i class="fas fa-pause-circle me-1"></i>Hold / Pending
                            </span>
                        </div>
                    </div>

                    <div class="d-flex align-items-center gap-2 flex-shrink-0">
                        <button type="button" class="btn btn-sm btn-outline-light d-md-none"
                            onclick="$('#mapLegendBox').toggleClass('d-none')" title="Toggle Legend">
                            <i class="fas fa-layer-group"></i>
                        </button>
                        <button id="viewerPrintBtn"
                            class="btn btn-sm btn-outline-light align-items-center d-none secured-item"
                            data-permission="p_map_print" onclick="printViewerMap()" title="Print Map">
                            <i class="fas fa-print me-1"></i> <span class="d-none d-sm-inline">Print</span>
                        </button>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"
                            aria-label="Close"></button>
                    </div>
                </div>

                <div class="modal-body p-0">
                    <div id="viewerCanvasContainer">
                        <canvas id="viewerCanvas"></canvas>

                        <div id="mapEmptyNotice">
                            <div class="text-center text-muted p-3">
                                <i class="fas fa-map-marked-alt fa-2x mb-2"></i>
                                <div class="fw-bold">Is phase me koi drawn map unit nahi mila.</div>
                            </div>
                        </div>

                        <!-- Legend -->
                        <div id="mapLegendBox" class="map-legend-box bg-white p-2 rounded shadow border d-none d-md-block">
                            <h6 class="fw-bold mb-2 border-bottom pb-1" style="font-size: 12px;">Map Legend</h6>
                            <div class="d-flex align-items-center mb-1">
                                <span class="border me-2"
                                    style="width:14px; height:14px; background:#ffffff; border-color:#28a745 !important;"></span>
                                Residential Plot
                            </div>
                            <div class="d-flex align-items-center mb-1">
                                <span class="border me-2"
                                    style="width:14px; height:14px; background:#ffc107; border-color:#e0a800 !important;"></span>
                                Commercial
                            </div>
                            <div class="d-flex align-items-center mb-1">
                                <span class="border me-2"
                                    style="width:14px; height:14px; background:#646464; border-color:#000000 !important;"></span>
                                Road
                            </div>
                            <div class="d-flex align-items-center">
                                <span class="border me-2"
                                    style="width:14px; height:14px; background:#28a745; border-color:#1e7e34 !important;"></span>
                                Park / Garden
                            </div>
                        </div>

                        <!-- Zoom / Fit Controls -->
                        <div class="map-zoom-controls">
                            <button type="button" class="btn btn-light border" onclick="zoomViewerBy(1.25)"
                                title="Zoom In">
                                <i class="fas fa-plus text-dark"></i>
                            </button>
                            <button type="button" class="btn btn-light border" onclick="zoomViewerBy(0.8)"
                                title="Zoom Out">
                                <i class="fas fa-minus text-dark"></i>
                            </button>
                            <button type="button" class="btn btn-primary" onclick="fitMapToScreen()"
                                title="Fit Map to Screen">
                                <i class="fas fa-compress-arrows-alt"></i>
                            </button>
                        </div>
                    </div>

                    <!-- Right Side Details Panel (Desktop >= 992px) -->
                    <div class="bg-white border-start shadow-sm p-3 d-none"
                        style="width: 320px; flex: 0 0 320px; overflow-y: auto;" id="viewerRightPanel">
                        <div class="d-flex justify-content-end mb-1">
                            <button type="button" class="btn-close btn-sm" onclick="closeViewerRightPanel()"
                                aria-label="Close details"></button>
                        </div>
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
    <script>
        let globalContext = {};
        let currentMapUnits = [];
        let renderedShapes = [];
        let mapBounds = null;
        let mapView = {
            scale: 1,
            tx: 0,
            ty: 0
        };
        let canvasCssW = 0;
        let canvasCssH = 0;
        let mapEventsAttached = false;
        let resizeObserverInstance = null;
        let viewerResizeTimer = null;

        const ALL_MAP_BRANCHES = @json($branches ?? []);
        const ALL_MAP_PROJECTS = @json($projects ?? []);
        const ALL_MAP_PHASES = @json($phases ?? []);

        const ENTITY_HEX_COLORS = {
            'plot': '#ffffff',
            'road': '#646464',
            'park': '#28a745',
            'commercial': '#ffc107',
            'temple': '#fd7e14'
        };

        function safeJsonParse(val, fallback) {
            if (val === null || val === undefined || val === '') return fallback;
            if (typeof val !== 'string') return val;
            try {
                return JSON.parse(val);
            } catch (e) {
                return fallback;
            }
        }

        function getViewerAuthToken() {
            try {
                let urlToken = new URLSearchParams(window.location.search).get('token');
                if (urlToken) return urlToken;
            } catch (e) {}

            let portal = (window.location.pathname.split('/')[1] || '').toLowerCase();
            let priorityKeys = [];

            if (portal === 'employee') priorityKeys = ['emp_token', 'employee_token'];
            else if (portal === 'member') priorityKeys = ['member_token', 'mem_token'];
            else if (portal === 'director') priorityKeys = ['directors_token', 'director_token'];
            else if (portal === 'ceo') priorityKeys = ['ceo_token', 'admin_token'];
            else priorityKeys = ['admin_token'];

            let allKeys = priorityKeys.concat([
                'emp_token', 'employee_token', 'member_token', 'mem_token',
                'directors_token', 'director_token', 'ceo_token', 'admin_token', 'token'
            ]);

            for (let i = 0; i < allKeys.length; i++) {
                let val = localStorage.getItem(allKeys[i]);
                if (val && val !== 'null' && val !== 'undefined') return val;
            }
            return '';
        }

        function getViewerAjaxHeaders() {
            let headers = {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') || ''
            };
            let tk = getViewerAuthToken();
            if (tk) headers['Authorization'] = 'Bearer ' + tk;
            return headers;
        }

        function pointInPolygon(x, y, pts) {
            if (!Array.isArray(pts) || pts.length < 3) return false;
            let inside = false;
            for (let i = 0, j = pts.length - 1; i < pts.length; j = i++) {
                let xi = pts[i].x,
                    yi = pts[i].y;
                let xj = pts[j].x,
                    yj = pts[j].y;
                let intersect = ((yi > y) !== (yj > y)) &&
                    (x < ((xj - xi) * (y - yi)) / ((yj - yi) || 1e-10) + xi);
                if (intersect) inside = !inside;
            }
            return inside;
        }

        $(document).ready(function() {
            // Modal ko direct body me rakho taaki layout wrappers clip/white-out na karein
            $('#masterMapModal').appendTo('body');

            // Print Button RBAC Check (Sirf print restricted rahega, viewing sabke liye open)
            $.ajax({
                url: '/api/v1/context',
                type: 'GET',
                headers: getViewerAjaxHeaders(),
                xhrFields: {
                    withCredentials: true
                },
                success: function(res) {
                    globalContext = res || {};
                    let perms = globalContext.permissions || window.userPerms || [];
                    if (globalContext.is_god === true || perms.includes('p_map_print')) {
                        $('#viewerPrintBtn').removeClass('d-none').addClass('d-flex');
                    }
                }
            });

            // Cascading Dropdowns (Preloaded Master Lists - Zero Role Restrictions)
            $('#v_company_id').on('change', function() {
                let cId = $(this).val();
                $('#v_branch_id').html('<option value="">Select Branch</option>');
                $('#v_project_id').html('<option value="">Select Project</option>');
                $('#v_phase_id').html('<option value="">Select Phase</option>');

                if (cId) {
                    let oB =
                        '<option value="">Select Branch</option><option value="HO">Head Office</option>';
                    ALL_MAP_BRANCHES
                        .filter(b => String(b.company_id) === String(cId))
                        .forEach(b => oB += `<option value="${b.id}">${b.branch_name}</option>`);
                    $('#v_branch_id').html(oB);
                }
            });

            $('#v_branch_id').on('change', function() {
                let bId = $(this).val();
                let cId = $('#v_company_id').val();
                $('#v_project_id').html('<option value="">Select Project</option>');
                $('#v_phase_id').html('<option value="">Select Phase</option>');

                if (cId && bId !== '') {
                    let oP = '<option value="">Select Project</option>';
                    ALL_MAP_PROJECTS
                        .filter(p => {
                            if (String(p.company_id) !== String(cId)) return false;
                            if (bId === 'HO') {
                                return (p.branch_id === null || p.branch_id === '' || Number(p
                                    .branch_id) === 0);
                            }
                            return String(p.branch_id) === String(bId);
                        })
                        .forEach(p => oP += `<option value="${p.id}">${p.project_name}</option>`);
                    $('#v_project_id').html(oP);
                }
            });

            $('#v_project_id').on('change', function() {
                let pId = $(this).val();
                $('#v_phase_id').html('<option value="">Select Phase</option>');

                if (pId) {
                    let oPh = '<option value="">Select Phase</option>';
                    ALL_MAP_PHASES
                        .filter(ph => String(ph.project_id) === String(pId))
                        .forEach(ph => oPh += `<option value="${ph.id}">${ph.phase_name}</option>`);
                    $('#v_phase_id').html(oPh);
                }
            });

            $(window).on('resize orientationchange', function() {
                if (!$('#masterMapModal').hasClass('show')) return;
                clearTimeout(viewerResizeTimer);
                viewerResizeTimer = setTimeout(() => syncCanvasSizeAndDraw(true), 150);
            });

            $('#masterMapModal').on('shown.bs.modal', function() {
                syncCanvasSizeAndDraw(true);
            });

            $('#masterMapModal').on('hidden.bs.modal', function() {
                $('#viewerRightPanel').addClass('d-none');
            });

            attachNativeCanvasEvents();
        });

        // ============================================================
        // MAP DATA LOADING (Same-URL Primary + API Fallback)
        // ============================================================
        window.loadSelectedMap = function() {
            let phaseId = $('#v_phase_id').val();
            if (!phaseId) {
                return Swal.fire('Wait!', 'Please select a Phase first.', 'warning');
            }

            $('#viewerPhaseName').text(' - Loading...');
            Swal.fire({
                title: 'Loading Map...',
                allowOutsideClick: false,
                didOpen: () => Swal.showLoading()
            });

            let tk = getViewerAuthToken();
            let samePageUrl = window.location.pathname + `?fetch_phase_id=${encodeURIComponent(phaseId)}` + (tk ?
                `&token=${encodeURIComponent(tk)}` : '');
            let apiFallbackUrl = `/api/v1/property-units/phase-map/${encodeURIComponent(phaseId)}` + (tk ?
                `?token=${encodeURIComponent(tk)}` : '');

            $.ajax({
                url: samePageUrl,
                type: 'GET',
                dataType: 'json',
                headers: getViewerAjaxHeaders(),
                xhrFields: {
                    withCredentials: true
                },
                success: function(res) {
                    if (res && res.success) {
                        Swal.close();
                        openViewerWithUnits(phaseId, res.units || []);
                    } else {
                        loadViaApiFallback(phaseId, apiFallbackUrl);
                    }
                },
                error: function() {
                    loadViaApiFallback(phaseId, apiFallbackUrl);
                }
            });
        };

        function loadViaApiFallback(phaseId, apiFallbackUrl) {
            $.ajax({
                url: apiFallbackUrl,
                type: 'GET',
                dataType: 'json',
                headers: getViewerAjaxHeaders(),
                xhrFields: {
                    withCredentials: true
                },
                success: function(res) {
                    Swal.close();
                    if (res && res.success) {
                        openViewerWithUnits(phaseId, res.units || []);
                    } else {
                        Swal.fire('Error', (res && res.message) ? res.message : 'Map load nahi ho paya.',
                            'error');
                    }
                },
                error: function(xhr) {
                    Swal.close();
                    let msg = xhr.responseJSON?.message ||
                        `Map load nahi ho paya (HTTP ${xhr.status || 'Network'}).`;
                    Swal.fire('Error', msg, 'error');
                }
            });
        }

        function openViewerWithUnits(phaseId, units) {
            let phaseText = $('#v_phase_id option:selected').text().trim();
            $('#viewerPhaseName').text(` (${phaseText || ('Phase ID: ' + phaseId)})`);
            $('#viewerRightPanel').addClass('d-none');

            prepareRenderShapes(units);

            let $modal = $('#masterMapModal');
            if ($modal.hasClass('show')) {
                syncCanvasSizeAndDraw(true);
            } else {
                $modal.modal('show');
                setTimeout(() => syncCanvasSizeAndDraw(true), 250);
            }
        }

        // ============================================================
        // PURE NATIVE 2D CANVAS ENGINE (Fast, Sharp, Crash-Free)
        // ============================================================
        function prepareRenderShapes(units) {
            currentMapUnits = Array.isArray(units) ? units : [];
            renderedShapes = [];

            let minX = Infinity,
                minY = Infinity,
                maxX = -Infinity,
                maxY = -Infinity;
            let hasAny = false;

            currentMapUnits.forEach(unit => {
                let rawCoords = (unit.is_sliced && unit.virtual_map_coordinates) ?
                    unit.virtual_map_coordinates : unit.map_coordinates;
                let parsedPts = safeJsonParse(rawCoords, []);
                if (!Array.isArray(parsedPts) || parsedPts.length < 2) return;

                let points = parsedPts
                    .map(p => ({
                        x: Number(p.x),
                        y: Number(p.y)
                    }))
                    .filter(p => !isNaN(p.x) && !isNaN(p.y));
                if (points.length < 2) return;

                let pMinX = Infinity,
                    pMinY = Infinity,
                    pMaxX = -Infinity,
                    pMaxY = -Infinity;
                points.forEach(p => {
                    if (p.x < pMinX) pMinX = p.x;
                    if (p.y < pMinY) pMinY = p.y;
                    if (p.x > pMaxX) pMaxX = p.x;
                    if (p.y > pMaxY) pMaxY = p.y;

                    if (p.x < minX) minX = p.x;
                    if (p.y < minY) minY = p.y;
                    if (p.x > maxX) maxX = p.x;
                    if (p.y > maxY) maxY = p.y;
                    hasAny = true;
                });

                let rawBounds = (unit.is_sliced && unit.virtual_boundaries) ?
                    unit.virtual_boundaries : unit.boundaries;
                let bData = safeJsonParse(rawBounds, {}) || {};

                let cx = (pMinX + pMaxX) / 2;
                let cy = (pMinY + pMaxY) / 2;
                let polyW = Math.max(1, pMaxX - pMinX);
                let polyH = Math.max(1, pMaxY - pMinY);

                let eTypeLower = (unit.entity_type || '').toLowerCase();
                let isCompass = (eTypeLower === 'compass');

                let isBookableEntity = (unit.virtual_area != null || unit.property_area_id != null);
                let fillCol = bData.color || ENTITY_HEX_COLORS[eTypeLower] || '#ffffff';
                let txtColor = bData.text_color || '#000000';
                let strokeCol = '#000000';
                let strokeWidth = 2.5;

                if (isBookableEntity) {
                    let st = (unit.availability_status || '').toLowerCase();
                    if (st === 'booked') {
                        fillCol = '#dc3545';
                        strokeCol = '#000000';
                        txtColor = '#ffffff';
                    } else if (st === 'hold' || st === 'locked') {
                        fillCol = '#ffc107';
                        strokeCol = '#000000';
                    }
                }

                let dispName = (unit.display_unit_number || unit.unit_number || '').toString().trim();
                let unitNumStr = (unit.unit_number ?? '').toString().trim();
                let isMergedGroup = (unitNumStr !== dispName);
                let anchorPart = dispName.split('+')[0].trim();
                let isGroupAnchor = (!isMergedGroup || unitNumStr === anchorPart);
                let textToDraw = isGroupAnchor ? dispName : '';

                if (isMergedGroup) {
                    strokeCol = fillCol;
                    strokeWidth = 2.5;
                }

                let textAngle = bData.text_angle ? parseFloat(bData.text_angle) : 0;
                let dbTextSize = bData.text_size ? parseFloat(bData.text_size) : 50;
                let isRotated = (Math.abs(textAngle) === 90 || Math.abs(textAngle) === 270);
                let textLenLimit = Math.max(1, dispName.length * 0.55);
                let maxAllowedW = (isRotated ? polyH : polyW) * 0.8 / textLenLimit;
                let maxAllowedH = (isRotated ? polyW : polyH) * 0.7;
                let textSize = Math.min(dbTextSize, maxAllowedH, maxAllowedW);
                if (isNaN(textSize) || textSize < 8) textSize = 8;

                renderedShapes.push({
                    unit: unit,
                    points: points,
                    minX: pMinX,
                    minY: pMinY,
                    maxX: pMaxX,
                    maxY: pMaxY,
                    cx: cx,
                    cy: cy,
                    polyW: polyW,
                    polyH: polyH,
                    isCompass: isCompass,
                    compassAngle: bData.angle ? parseFloat(bData.angle) : 0,
                    fillCol: fillCol,
                    strokeCol: strokeCol,
                    strokeWidth: strokeWidth,
                    txtColor: txtColor,
                    textToDraw: textToDraw,
                    textSize: textSize,
                    textAngle: textAngle
                });
            });

            mapBounds = hasAny ? {
                minX,
                minY,
                maxX,
                maxY
            } : null;
            $('#mapEmptyNotice').css('display', hasAny ? 'none' : 'flex');
        }

        function syncCanvasSizeAndDraw(refit = false) {
            let container = document.getElementById('viewerCanvasContainer');
            let canvas = document.getElementById('viewerCanvas');
            if (!container || !canvas) return;

            let rect = container.getBoundingClientRect();
            let headerH = $('#masterMapModal .modal-header').outerHeight() || 76;
            let w = Math.floor(rect.width > 50 ? rect.width : window.innerWidth);
            let h = Math.floor(rect.height > 50 ? rect.height : Math.max(280, window.innerHeight - headerH));

            let dpr = Math.min(window.devicePixelRatio || 1, 2);
            canvasCssW = w;
            canvasCssH = h;

            if (canvas.width !== Math.floor(w * dpr) || canvas.height !== Math.floor(h * dpr)) {
                canvas.width = Math.floor(w * dpr);
                canvas.height = Math.floor(h * dpr);
            }

            if (refit) {
                fitMapToScreen();
            } else {
                drawMapCanvas();
            }

            if (!resizeObserverInstance && typeof ResizeObserver !== 'undefined') {
                resizeObserverInstance = new ResizeObserver(() => {
                    if ($('#masterMapModal').hasClass('show')) {
                        syncCanvasSizeAndDraw(false);
                    }
                });
                resizeObserverInstance.observe(container);
            }
        }

        window.fitMapToScreen = function() {
            if (!mapBounds || canvasCssW <= 0 || canvasCssH <= 0) {
                drawMapCanvas();
                return;
            }

            let pad = (canvasCssW < 768) ? 16 : 36;
            let bW = Math.max(1, mapBounds.maxX - mapBounds.minX);
            let bH = Math.max(1, mapBounds.maxY - mapBounds.minY);

            let scale = Math.min((canvasCssW - pad * 2) / bW, (canvasCssH - pad * 2) / bH);
            if (scale > 3) scale = 3;
            if (scale < 0.01) scale = 0.01;

            let cx = (mapBounds.minX + mapBounds.maxX) / 2;
            let cy = (mapBounds.minY + mapBounds.maxY) / 2;

            mapView.scale = scale;
            mapView.tx = (canvasCssW / 2) - (cx * scale);
            mapView.ty = (canvasCssH / 2) - (cy * scale);

            drawMapCanvas();
        };

        window.zoomViewerBy = function(factor) {
            zoomAtScreenPoint(canvasCssW / 2, canvasCssH / 2, factor);
        };

        function zoomAtScreenPoint(px, py, factor) {
            let newScale = mapView.scale * factor;
            if (newScale > 25) newScale = 25;
            if (newScale < 0.01) newScale = 0.01;

            let wx = (px - mapView.tx) / mapView.scale;
            let wy = (py - mapView.ty) / mapView.scale;

            mapView.scale = newScale;
            mapView.tx = px - (wx * newScale);
            mapView.ty = py - (wy * newScale);

            drawMapCanvas();
        }

        function drawShapesOnContext(ctx, dpr, scale, tx, ty, totalW, totalH) {
            ctx.setTransform(1, 0, 0, 1, 0, 0);
            ctx.fillStyle = '#ffffff';
            ctx.fillRect(0, 0, totalW, totalH);

            ctx.setTransform(dpr * scale, 0, 0, dpr * scale, dpr * tx, dpr * ty);
            ctx.lineJoin = 'round';
            ctx.lineCap = 'round';

            // 1. Pehle saare polygons + labels draw karo
            renderedShapes.forEach(s => {
                if (s.isCompass) return;

                ctx.beginPath();
                ctx.moveTo(s.points[0].x, s.points[0].y);
                for (let i = 1; i < s.points.length; i++) {
                    ctx.lineTo(s.points[i].x, s.points[i].y);
                }
                ctx.closePath();

                ctx.fillStyle = s.fillCol;
                ctx.fill();

                if (s.strokeWidth > 0) {
                    ctx.strokeStyle = s.strokeCol;
                    ctx.lineWidth = s.strokeWidth;
                    ctx.stroke();
                }

                if (s.textToDraw) {
                    ctx.save();
                    ctx.translate(s.cx, s.cy);
                    if (s.textAngle) ctx.rotate((s.textAngle * Math.PI) / 180);
                    ctx.fillStyle = s.txtColor;
                    ctx.font = `bold ${s.textSize}px Arial, sans-serif`;
                    ctx.textAlign = 'center';
                    ctx.textBaseline = 'middle';
                    ctx.fillText(s.textToDraw, 0, 0);
                    ctx.restore();
                }
            });

            // 2. Compass sabse upar draw karo
            renderedShapes.forEach(s => {
                if (!s.isCompass) return;
                let r = Math.min(s.polyW, s.polyH) * 0.45;
                if (r < 5) r = 5;

                ctx.save();
                ctx.translate(s.cx, s.cy);
                if (s.compassAngle) ctx.rotate((s.compassAngle * Math.PI) / 180);

                ctx.beginPath();
                ctx.arc(0, 0, r, 0, Math.PI * 2);
                ctx.fillStyle = '#ffffff';
                ctx.fill();
                ctx.strokeStyle = '#333333';
                ctx.lineWidth = Math.max(1, r * 0.06);
                ctx.stroke();

                // North Red Needle
                ctx.beginPath();
                ctx.moveTo(0, -r * 0.85);
                ctx.lineTo(r * 0.22, 0);
                ctx.lineTo(0, -r * 0.12);
                ctx.lineTo(-r * 0.22, 0);
                ctx.closePath();
                ctx.fillStyle = '#e74c3c';
                ctx.fill();

                // South Grey Needle
                ctx.beginPath();
                ctx.moveTo(0, r * 0.85);
                ctx.lineTo(r * 0.22, 0);
                ctx.lineTo(0, r * 0.12);
                ctx.lineTo(-r * 0.22, 0);
                ctx.closePath();
                ctx.fillStyle = '#95a5a6';
                ctx.fill();

                ctx.fillStyle = '#000000';
                ctx.font = `bold ${Math.max(8, r * 0.36)}px Arial, sans-serif`;
                ctx.textAlign = 'center';
                ctx.textBaseline = 'middle';
                ctx.fillText('N', 0, -r * 0.48);

                ctx.restore();
            });
        }

        function drawMapCanvas() {
            let canvas = document.getElementById('viewerCanvas');
            if (!canvas) return;
            let ctx = canvas.getContext('2d');
            if (!ctx) return;

            let dpr = Math.min(window.devicePixelRatio || 1, 2);
            drawShapesOnContext(ctx, dpr, mapView.scale, mapView.tx, mapView.ty, canvas.width, canvas.height);
        }

        // ============================================================
        // HIT TEST + INTERACTION (Desktop Mouse + Mobile Touch)
        // ============================================================
        function findUnitAtClientPoint(clientX, clientY) {
            let canvas = document.getElementById('viewerCanvas');
            if (!canvas || renderedShapes.length === 0) return null;

            let rect = canvas.getBoundingClientRect();
            let sx = clientX - rect.left;
            let sy = clientY - rect.top;
            let wx = (sx - mapView.tx) / mapView.scale;
            let wy = (sy - mapView.ty) / mapView.scale;

            // Exact polygon check (top-most first)
            for (let i = renderedShapes.length - 1; i >= 0; i--) {
                let s = renderedShapes[i];
                if (s.isCompass) continue;
                if (wx >= s.minX && wx <= s.maxX && wy >= s.minY && wy <= s.maxY) {
                    if (pointInPolygon(wx, wy, s.points)) {
                        return s.unit;
                    }
                }
            }

            // Slight touch-padding fallback for small plots
            let pad = 6 / mapView.scale;
            for (let i = renderedShapes.length - 1; i >= 0; i--) {
                let s = renderedShapes[i];
                if (s.isCompass) continue;
                if (wx >= s.minX - pad && wx <= s.maxX + pad && wy >= s.minY - pad && wy <= s.maxY + pad) {
                    return s.unit;
                }
            }
            return null;
        }

        function attachNativeCanvasEvents() {
            if (mapEventsAttached) return;
            let canvas = document.getElementById('viewerCanvas');
            if (!canvas) return;
            mapEventsAttached = true;

            let isMouseDown = false;
            let mouseDragged = false;
            let downX = 0,
                downY = 0;
            let lastX = 0,
                lastY = 0;
            let lastTouchTs = 0;

            // Desktop Wheel Zoom
            canvas.addEventListener('wheel', function(e) {
                e.preventDefault();
                let rect = canvas.getBoundingClientRect();
                let px = e.clientX - rect.left;
                let py = e.clientY - rect.top;
                let factor = e.deltaY < 0 ? 1.15 : 0.87;
                zoomAtScreenPoint(px, py, factor);
            }, {
                passive: false
            });

            // Desktop Drag Pan + Click
            canvas.addEventListener('mousedown', function(e) {
                if (Date.now() - lastTouchTs < 500) return;
                isMouseDown = true;
                mouseDragged = false;
                downX = lastX = e.clientX;
                downY = lastY = e.clientY;
            });

            window.addEventListener('mousemove', function(e) {
                if (!isMouseDown) return;
                if (Math.abs(e.clientX - downX) > 5 || Math.abs(e.clientY - downY) > 5) {
                    mouseDragged = true;
                    canvas.classList.add('is-panning');
                }
                if (mouseDragged) {
                    mapView.tx += (e.clientX - lastX);
                    mapView.ty += (e.clientY - lastY);
                    lastX = e.clientX;
                    lastY = e.clientY;
                    drawMapCanvas();
                }
            });

            window.addEventListener('mouseup', function(e) {
                if (!isMouseDown) return;
                let wasDragged = mouseDragged;
                isMouseDown = false;
                mouseDragged = false;
                canvas.classList.remove('is-panning');

                if (!wasDragged && (Date.now() - lastTouchTs >= 500)) {
                    let hitUnit = findUnitAtClientPoint(e.clientX, e.clientY);
                    if (hitUnit) showViewerDetails(hitUnit);
                }
            });

            // Mobile & Tablet Touch (1-Finger Pan, 2-Finger Pinch Zoom, Single Tap)
            let isTouchPanning = false;
            let isPinching = false;
            let touchMoved = false;
            let tStartX = 0,
                tStartY = 0;
            let tLastX = 0,
                tLastY = 0;
            let pinchStartDist = 0;
            let pinchStartScale = 1;
            let pinchWorldX = 0,
                pinchWorldY = 0;

            canvas.addEventListener('touchstart', function(e) {
                lastTouchTs = Date.now();
                e.preventDefault();

                if (e.touches.length === 1) {
                    isTouchPanning = true;
                    isPinching = false;
                    touchMoved = false;
                    tStartX = tLastX = e.touches[0].clientX;
                    tStartY = tLastY = e.touches[0].clientY;
                } else if (e.touches.length === 2) {
                    isTouchPanning = false;
                    isPinching = true;
                    touchMoved = true;

                    let dx = e.touches[0].clientX - e.touches[1].clientX;
                    let dy = e.touches[0].clientY - e.touches[1].clientY;
                    pinchStartDist = Math.hypot(dx, dy);
                    pinchStartScale = mapView.scale;

                    let rect = canvas.getBoundingClientRect();
                    let midX = ((e.touches[0].clientX + e.touches[1].clientX) / 2) - rect.left;
                    let midY = ((e.touches[0].clientY + e.touches[1].clientY) / 2) - rect.top;
                    pinchWorldX = (midX - mapView.tx) / mapView.scale;
                    pinchWorldY = (midY - mapView.ty) / mapView.scale;
                }
            }, {
                passive: false
            });

            canvas.addEventListener('touchmove', function(e) {
                lastTouchTs = Date.now();
                e.preventDefault();

                if (e.touches.length === 1 && isTouchPanning && !isPinching) {
                    let cx = e.touches[0].clientX;
                    let cy = e.touches[0].clientY;
                    if (Math.abs(cx - tStartX) > 6 || Math.abs(cy - tStartY) > 6) {
                        touchMoved = true;
                    }
                    if (touchMoved) {
                        mapView.tx += (cx - tLastX);
                        mapView.ty += (cy - tLastY);
                        tLastX = cx;
                        tLastY = cy;
                        drawMapCanvas();
                    }
                } else if (e.touches.length === 2) {
                    isPinching = true;
                    touchMoved = true;

                    let dx = e.touches[0].clientX - e.touches[1].clientX;
                    let dy = e.touches[0].clientY - e.touches[1].clientY;
                    let dist = Math.hypot(dx, dy);

                    if (pinchStartDist > 0 && dist > 0) {
                        let newScale = pinchStartScale * (dist / pinchStartDist);
                        if (newScale > 25) newScale = 25;
                        if (newScale < 0.01) newScale = 0.01;

                        let rect = canvas.getBoundingClientRect();
                        let midX = ((e.touches[0].clientX + e.touches[1].clientX) / 2) - rect.left;
                        let midY = ((e.touches[0].clientY + e.touches[1].clientY) / 2) - rect.top;

                        mapView.scale = newScale;
                        mapView.tx = midX - (pinchWorldX * newScale);
                        mapView.ty = midY - (pinchWorldY * newScale);
                        drawMapCanvas();
                    }
                }
            }, {
                passive: false
            });

            canvas.addEventListener('touchend', function(e) {
                lastTouchTs = Date.now();
                e.preventDefault();

                if (e.touches.length === 0) {
                    if (!touchMoved && !isPinching && e.changedTouches && e.changedTouches.length === 1) {
                        let cx = e.changedTouches[0].clientX;
                        let cy = e.changedTouches[0].clientY;
                        let hitUnit = findUnitAtClientPoint(cx, cy);
                        if (hitUnit) showViewerDetails(hitUnit);
                    }
                    isTouchPanning = false;
                    isPinching = false;
                }
            }, {
                passive: false
            });

            canvas.addEventListener('touchcancel', function() {
                isTouchPanning = false;
                isPinching = false;
            });
        }

        // ============================================================
        // DETAILS PANEL (Desktop) & POPUP (Mobile)
        // ============================================================
        window.closeViewerRightPanel = function() {
            $('#viewerRightPanel').addClass('d-none');
            setTimeout(() => syncCanvasSizeAndDraw(false), 60);
        };

        window.showViewerDetails = function(data) {
            if (!data) return;

            let dispName = (data.display_unit_number || data.unit_number || 'N/A').toString().trim();
            let groupUnits = currentMapUnits.filter(u => {
                let uDisp = (u.display_unit_number || u.unit_number || '').toString().trim();
                let uNum = (u.unit_number || '').toString().trim();
                return (uDisp === dispName || uNum === dispName) && u.availability_status === data
                    .availability_status;
            });
            if (groupUnits.length === 0) groupUnits = [data];

            let anchorPart = dispName.split('+')[0].trim();
            let anchorUnit = groupUnits.find(u => (u.unit_number ?? '').toString().trim() === anchorPart) || data;

            let displayType = (anchorUnit.entity_type || 'Unit').toString().replace('_temp', '');
            let typeLower = displayType.toLowerCase();
            let isBookable = typeLower.includes('plot') || typeLower.includes('commercial') ||
                typeLower.includes('shop') || typeLower.includes('villa') ||
                typeLower.includes('simplex') || typeLower.includes('duplex');

            let stLower = (anchorUnit.availability_status || '').toLowerCase();
            let statusBadge = '<span class="badge bg-warning text-dark fs-6">HOLD</span>';
            if (stLower === 'available') statusBadge = '<span class="badge bg-success fs-6">AVAILABLE</span>';
            else if (stLower === 'booked') statusBadge = '<span class="badge bg-danger fs-6">BOOKED</span>';
            else if (stLower === 'locked') statusBadge =
                '<span class="badge bg-warning text-dark fs-6">PENDING / LOCKED</span>';

            let totalArea = 0;
            let isMerged = groupUnits.length > 1;
            let displayArea = 'N/A';
            let chargesText = 'None';
            let boundEast = 'N/A',
                boundWest = 'N/A',
                boundNorth = 'N/A',
                boundSouth = 'N/A';

            if (isBookable) {
                groupUnits.forEach(u => {
                    if (u.virtual_area) totalArea += parseFloat(u.virtual_area) || 0;
                    else if (u.area && u.area.area_name) totalArea += parseFloat(u.area.area_name) || 0;
                });
                displayArea = `${totalArea} Sq Ft`;
                if (isMerged) displayArea += ' (Combined)';
                else if (anchorUnit.is_sliced || anchorUnit.parent_id) displayArea += ' (Sliced)';

                chargesText = (Array.isArray(anchorUnit.charge_names) && anchorUnit.charge_names.length > 0) ?
                    anchorUnit.charge_names.join(', ') : 'None';

                function getExternalBoundary(direction) {
                    let myGroupNames = groupUnits.map(g => (g.unit_number ?? '').toString().trim());
                    let externalName = 'N/A';

                    for (let u of groupUnits) {
                        let uBounds = (u.is_sliced && u.virtual_boundaries) ? u.virtual_boundaries : u.boundaries;
                        let uBData = safeJsonParse(uBounds, {}) || {};
                        let neighborName = uBData[direction] ? uBData[direction].toString().trim() : '';
                        if (neighborName && !myGroupNames.includes(neighborName)) {
                            externalName = neighborName;
                            break;
                        }
                    }

                    if (externalName !== 'N/A' &&
                        !externalName.toLowerCase().includes('road') &&
                        !externalName.toLowerCase().includes('park') &&
                        !externalName.toLowerCase().includes('future')) {
                        let oppositeDir = {
                            east: 'west',
                            west: 'east',
                            north: 'south',
                            south: 'north'
                        } [direction];
                        let exactMatch = currentMapUnits.find(u => (u.unit_number ?? '').toString().trim() ===
                            externalName && !u.is_sliced);
                        if (exactMatch) return externalName;

                        let touchingPiece = currentMapUnits.find(u => {
                            if (groupUnits.some(gu => gu.id === u.id)) return false;
                            let uNum = (u.unit_number ?? '').toString().trim();
                            if (uNum.includes(externalName) || externalName.includes(uNum.replace(/[A-Za-z]/g,
                                    ''))) {
                                let nBounds = (u.is_sliced && u.virtual_boundaries) ? u.virtual_boundaries : u
                                    .boundaries;
                                let nBData = safeJsonParse(nBounds, {}) || {};
                                return myGroupNames.includes((nBData[oppositeDir] ?? '').toString().trim());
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

            if (window.innerWidth < 992) {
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
                mobileHtml += `<div class="mt-3 pt-3 border-top text-center">${statusBadge}</div>`;

                Swal.fire({
                    html: mobileHtml,
                    showConfirmButton: true,
                    confirmButtonText: '<i class="fas fa-times me-1"></i> Close',
                    confirmButtonColor: '#6c757d',
                    width: '92%',
                    padding: '1em',
                    customClass: {
                        container: 'my-swal-zindex'
                    }
                });
            } else {
                let wasHidden = $('#viewerRightPanel').hasClass('d-none');
                $('#viewerRightPanel').removeClass('d-none');
                if (wasHidden) {
                    setTimeout(() => syncCanvasSizeAndDraw(false), 60);
                }

                $('#vu_name').text(dispName);
                $('#vu_type').text(displayType);
                $('#vu_status').html(statusBadge);

                if (isBookable) {
                    $('#vu_plot_details').show();
                    $('#vu_area').text(displayArea);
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

        // ============================================================
        // HIGH-RES PRINT EXPORT (Permission Gated: p_map_print)
        // ============================================================
        window.printViewerMap = function() {
            if (!mapBounds || renderedShapes.length === 0) return;

            Swal.fire({
                title: 'Loading Print View...',
                text: 'Please wait a second',
                allowOutsideClick: false,
                didOpen: () => Swal.showLoading()
            });

            setTimeout(() => {
                let pad = 40;
                let worldW = Math.max(1, (mapBounds.maxX - mapBounds.minX) + pad * 2);
                let worldH = Math.max(1, (mapBounds.maxY - mapBounds.minY) + pad * 2);

                let maxDim = 2200;
                let exportScale = Math.min(1, maxDim / Math.max(worldW, worldH));
                let outW = Math.max(400, Math.round(worldW * exportScale));
                let outH = Math.max(300, Math.round(worldH * exportScale));

                let offCanvas = document.createElement('canvas');
                offCanvas.width = outW;
                offCanvas.height = outH;
                let offCtx = offCanvas.getContext('2d');

                let tx = (pad - mapBounds.minX) * exportScale;
                let ty = (pad - mapBounds.minY) * exportScale;
                drawShapesOnContext(offCtx, 1, exportScale, tx, ty, outW, outH);

                window.printMapDataImage = offCanvas.toDataURL('image/jpeg', 0.95);

                let projName = $('#v_project_id option:selected').text().trim();
                let phaseName = $('#v_phase_id option:selected').text().trim();
                window.printMapTitle = `${projName} - ${phaseName}`;

                let compId = $('#v_company_id').val() || '';
                let branchId = $('#v_branch_id').val() || '';
                let portalPath = window.location.pathname.split('/')[1] || 'admin';
                let apiToken = getViewerAuthToken();
                let printBranch = (branchId === 'HO') ? '' : branchId;

                let printUrl =
                    `/${portalPath}/master-map-print?company_id=${compId}&branch_id=${printBranch}&token=${encodeURIComponent(apiToken)}`;

                Swal.close();
                window.open(printUrl, '_blank');
            }, 80);
        };
    </script>
@endpush
