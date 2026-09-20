@extends('layout.app')

@section('content')
    <div class="container-fluid">
        <div class="row mb-3 align-items-center">
            <div class="col-md-8">
                <h4 class="mb-0"><i class="fas fa-file-signature text-brand-primary"></i> New Property Booking</h4>
                <p class="text-muted small mb-0">Step-by-step booking wizard with dynamic map, AI guardrails, and cadre
                    discount engine.</p>
            </div>
        </div>

        <form id="bookingWizardForm">
           <!-- STEP 1: Core Selection -->
            <div class="card shadow-sm border-0 mb-4 border-top border-primary border-3">
                <div class="card-header bg-white pb-0">
                    <h6 class="fw-bold text-primary"><i class="fas fa-building me-2"></i> Step 1: Core Details</h6>
                </div>
                <div class="card-body row g-3">
                    <!-- 1. Booking Date -->
                    <div class="col-md-3">
                        <label class="form-label small fw-bold">Booking Date <span class="text-danger">*</span></label>
                        <input type="date" class="form-control" id="booking_date" name="booking_date" value="{{ date('Y-m-d') }}" required>
                    </div>
                    <!-- 2. Company -->
                    <div class="col-md-3 secured-item" data-permission="public" id="companyWrapper">
                        <label class="form-label small fw-bold">Company <span class="text-danger">*</span></label>
                        <select class="form-select select2-init" id="company_id" name="company_id" required></select>
                    </div>
                    <!-- 3. Branch -->
                    <div class="col-md-3 secured-item" data-permission="public" id="branchWrapper">
                        <label class="form-label small fw-bold">Branch <span class="text-danger">*</span></label>
                        <select class="form-select select2-init" id="branch_id" name="branch_id"></select>
                    </div>
                    <!-- 4. Project -->
                    <div class="col-md-3 secured-item" data-permission="public" id="projectWrapper">
                        <label class="form-label small fw-bold">Project <span class="text-danger">*</span></label>
                        <select class="form-select select2-init" id="project_id" name="project_id"></select>
                    </div>
                    <!-- 5. Phase -->
                    <div class="col-md-3">
                        <label class="form-label small fw-bold">Phase <span class="text-danger">*</span></label>
                        <select class="form-select select2-init" id="phase_id" name="phase_id" required></select>
                    </div>
                    <!-- 6. Property Type Dropdown -->
                    <div class="col-md-3">
                        <label class="form-label small fw-bold">Property Type <span class="text-danger">*</span></label>
                        <select class="form-select select2-init" id="property_type_id" name="property_type_id" required>
                            <option value="">Select Type</option>
                        </select>
                    </div>
                    <!-- 7. Category Dropdown -->
                    <div class="col-md-3">
                        <label class="form-label small fw-bold">Category <span class="text-danger">*</span></label>
                        <select class="form-select select2-init" id="property_category_id" name="property_category_id" required>
                            <option value="">Select Category</option>
                        </select>
                    </div>
                    <!-- 8. Villa Subtype Dropdown (Hidden by default) -->
                    <div class="col-md-3" id="subTypeWrapper" style="display:none;">
                        <label class="form-label small fw-bold text-success">Villa Subtype <span class="text-danger">*</span></label>
                        <select class="form-select select2-init" id="property_sub_type_id" name="property_sub_type_id">
                            <option value="">Select Subtype</option>
                        </select>
                    </div>
                </div>
            </div>

            <!-- STEP 2: Area & Map Selection -->
            <div class="card shadow-sm border-0 mb-4 border-top border-success border-3">
                <div class="card-header bg-white pb-0">
                    <h6 class="fw-bold text-success"><i class="fas fa-map-marked-alt me-2"></i> Step 2: Customer & Plot
                        Selection</h6>
                </div>
                <div class="card-body row g-3 align-items-end">
                    <div class="col-md-3">
                        <label class="form-label small fw-bold">Customer <span class="text-danger">*</span></label>
                        <select class="form-select select2-init" id="customer_id" name="customer_id" required>
                            <option value="">Search Customer...</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small fw-bold">Booking Type <span class="text-danger">*</span></label>
                        <select class="form-select" id="booking_type" name="booking_type">
                            <option value="allotment">Allotment (Instant)</option>
                            <option value="token">Token / Advance</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small fw-bold">Req. Area (SqFt) <span class="text-danger">*</span></label>
                        <input type="number" step="0.01" class="form-control" id="total_area" name="total_area"
                            placeholder="e.g. 1000" required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-bold">Selected Entities <small
                                class="text-muted">(Auto-filled)</small></label>
                        <input type="text" class="form-control bg-light" id="selected_plots_text" readonly
                            placeholder="No entities selected">
                        <input type="hidden" id="booking_plot_data" name="booking_plot_data">
                    </div>
                    <div class="col-md-2">
                        <button type="button" class="btn btn-success w-100 fw-bold shadow-sm" id="btnOpenMap" disabled>
                            <i class="fas fa-map"></i> Open Map
                        </button>
                    </div>
                </div>
            </div>

            <!-- STEP 3: Finance & Cadre Discount Engine -->
            <div class="card shadow-sm border-0 mb-4 border-top border-warning border-3">
                <div class="card-header bg-white pb-0 d-flex justify-content-between align-items-center">
                    <h6 class="fw-bold text-warning mb-0"><i class="fas fa-rupee-sign me-2"></i> Step 3: Finance &
                        Discounts</h6>
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" id="enableCadreDiscount">
                        <label class="form-check-label small fw-bold text-danger" for="enableCadreDiscount">Enable Cadre
                            Sacrifice</label>
                    </div>
                </div>
                <div class="card-body">

                    <!-- 🔥 NAYA: Price Breakdown Alert Box 🔥 -->
                    <div id="priceBreakdownBox" class="alert alert-secondary p-2 mb-3 border-info shadow-sm" style="display:none;">
                        <h6 class="fw-bold mb-1 text-info"><i class="fas fa-info-circle"></i> Calculation Breakdown (Staff Only)</h6>
                        <div id="priceBreakdownContent" class="small text-dark"></div>
                    </div>

                    <!-- STANDARD DISCOUNT BOX -->
                    <div class="row g-3 mb-3 border-bottom pb-3">
                        <div class="col-md-3">
                            <label class="form-label small fw-bold text-primary">Standard Discount (%)</label>
                            <input type="number" step="0.01" class="form-control std-calc" id="std_discount_percent"
                                name="std_discount_percent" value="0">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-bold text-primary">Standard Discount (₹)</label>
                            <input type="number" step="0.01" class="form-control std-calc" id="std_discount_amount"
                                name="std_discount_amount" value="0">
                        </div>
                    </div>

                    <!-- Cadre Discount Box (Multi-Member Engine) -->
                    <div class="mb-3 p-3 bg-light rounded border border-danger shadow-sm" id="cadreDiscountBox"
                        style="display:none;">
                        <h6 class="fw-bold text-danger border-bottom pb-2 mb-3"><i class="fas fa-users"></i> Associate
                            Commission Sacrifice Pool</h6>

                        <!-- Headers -->
                        <div class="row g-2 mb-1 d-none d-md-flex text-muted small fw-bold">
                            <div class="col-md-3">Associate Member</div>
                            <div class="col-md-3">From Designation</div>
                            <div class="col-md-3">To Designation</div>
                            <div class="col-md-2">Sacrifice Type</div>
                            <div class="col-md-1 text-center">Action</div>
                        </div>

                        <!-- Rows Container -->
                        <div id="sacrificeRowsContainer"></div>

                        <!-- Add Button & Total -->
                        <div class="row mt-3 align-items-center">
                            <div class="col-md-6">
                                <button type="button" class="btn btn-sm btn-outline-danger fw-bold"
                                    onclick="addSacrificeRow()">
                                    <i class="fas fa-plus"></i> Add Associate Member
                                </button>
                            </div>
                            <div class="col-md-6 text-end">
                                <label class="form-label small fw-bold text-danger mb-0">Pooled Cadre Discount:</label>
                                <input type="text"
                                    class="form-control bg-white text-danger fw-bold d-inline-block ms-2 text-center"
                                    id="cadre_discount_percentage" name="cadre_discount_percentage" readonly
                                    value="0 %" style="width: 100px;">
                            </div>
                        </div>
                    </div>

                    <div class="row g-3">
                        <div class="col-md-3">
                            <label class="form-label small fw-bold">EMI Plan (Required) <span class="text-danger">*</span></label>
                            <select class="form-select select2-init" id="emi_plan_id" name="emi_plan_id" required></select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-bold">Base Amount (₹)</label>
                            <!-- Ab ye hamesha original price dikhayega bina kisi discount ke -->
                            <input type="number" step="0.01" class="form-control bg-light fw-bold" id="base_amount" name="base_amount" readonly value="0.00">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-bold text-danger">Total Discount (₹)</label>
                            <!-- Isme ab (EMI + Standard + Cadre) sab jod kar dikhega -->
                            <input type="text" class="form-control bg-light text-danger fw-bold" id="discount_amount" name="discount_amount" readonly value="0.00">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-bold text-success">Net Payable (₹)</label>
                            <input type="text" class="form-control bg-light text-success fw-bold fs-5" id="net_payable" name="net_payable" readonly value="0.00">
                        </div>
                    </div>
                </div>
            </div>

            <div class="text-end mb-5">
                <button type="button" class="btn btn-secondary px-4 me-2">Reset</button>
                <button type="submit" class="btn btn-primary px-5 fw-bold fs-5 shadow"><i
                        class="fas fa-check-circle me-2"></i> Confirm Booking</button>
            </div>
        </form>
    </div>

    <!-- ============================================================== -->
    <!-- 🟢 DYNAMIC BOOKING MAP & SLICING MODAL 🟢 -->
    <!-- ============================================================== -->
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
        // Global Variables
        let globalContext = {};
        let bookingCanvas;
        let targetArea = 0;
        let currentSelectedArea = 0;
        let finalSelectedPlots = [];
        let activeMembersCache = '';
        let cadreDesignationsCache = '';
        let allPhasesData = [];
        window.currentEmiDiscount = 0;

        $(document).ready(function() {
            $('.select2-init').select2({
                width: '100%',
                placeholder: 'Select Option'
            });

           // Context load for Companies aur phases cache karna
            $.get('/api/v1/context', function(res) {
                globalContext = res;
                loadCompanies();
                
                // Form open hote hi saare phases cache kar lenge taaki fast filter ho
                $.get('/api/v1/phases', function(phaseRes) {
                    if (phaseRes.success && phaseRes.data) {
                        allPhasesData = phaseRes.data;
                    }
                });
            });

            // Cascading Lookups
            $('#company_id').on('change', function() {
                let id = $(this).val();$('#branch_id, #project_id, #phase_id, #property_type_id, #property_category_id').html('<option value="">Select Option</option>').trigger('change');
                if (id) {
                    loadBranches(id);
                    loadCustomers(id, '');
                }
            });

           $('#branch_id').on('change', function() {
                let cId = $('#company_id').val();
                let bId = $(this).val();
                let apiBranchId = (bId === 'HO') ? '' : (bId || '');
                $('#project_id, #phase_id, #property_type_id, #property_category_id').html('<option value="">Select Option</option>').trigger('change');

                if (cId && bId) {
                    let apiParam = (bId === 'HO') ? 'null' : bId;
                    // 🔥 NAYA: Company ID URL me bhej rahe hain strict filtering ke liye
                    $.get(`/api/v1/projects/get-by-branch/${apiParam}?company_id=${cId}`, function(res) {
                        let o = '<option value="">Select Project</option>';
                        if(res.data && res.data.length > 0) {
                            res.data.forEach(p => o += `<option value="${p.id}">${p.project_name}</option>`);
                        } else {
                            o = '<option value="" disabled>No Project Found</option>'; // Empty Handle
                        }
                        $('#project_id').html(o);
                    });

                    loadCustomers(cId, apiBranchId);
                    loadActiveMembers(cId, apiBranchId);
                }
            });

            $('#project_id').on('change', function() {
                let pId = $(this).val();
                let cId = $('#company_id').val();
                let bId = $('#branch_id').val();
                $('#phase_id, #property_type_id, #property_category_id').html('<option value="">Select Option</option>').trigger('change');
                
                filterAndLoadPhases(cId, bId, pId);
            });

            // Phase select -> Load Types & EMI Plans
            $('#phase_id').on('change', function() {
                let pId = $(this).val();
                if (pId) {
                    loadEmiPlans(pId);
                    $.get(`/api/v1/property-dependencies/types/${pId}`, function(res) {
                        let o = '<option value="">Select Type</option>';
                        if (res.success && res.data) res.data.forEach(t => o +=
                            `<option value="${t.id}">${t.type_name}</option>`);
                        $('#property_type_id').html(o).trigger('change');
                    });
                } else {
                    $('#emi_plan_id').html('<option value="">Select EMI Plan (Optional)</option>');
                    $('#property_type_id').html('<option value="">Select Type</option>');
                }
            });

            // Type select -> Load Categories & Check for Villa
            $('#property_type_id').on('change', function() {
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
                } else {
                    $('#property_category_id').html('<option value="">Select Category</option>');
                }
            });

            // Category select -> Load Subtypes (Agar Type Villa hai)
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

            // EMI Plan Change -> Auto Recalculate Live Price!
            $('#emi_plan_id').on('change', function() {
                if (finalSelectedPlots.length > 0 && $('#booking_type').val() === 'allotment') {
                    fetchLivePrice(); // Re-trigger live pricing since rate modifier changed
                }
            });

            // Map Button Enable Rules
            $('#phase_id, #total_area, #booking_type').on('change input', function() {
                let p = $('#phase_id').val();
                let a = $('#total_area').val();
                let t = $('#booking_type').val();
                if (p && a > 0 && t === 'allotment') {
                    $('#btnOpenMap').prop('disabled', false);
                } else {
                    $('#btnOpenMap').prop('disabled', true);
                }
            });

            // Advance/Token booking rules
            $('#booking_type').on('change', function() {
                if ($(this).val() === 'token') {
                    $('#base_amount').removeAttr('readonly').removeClass('bg-light').addClass(
                        'border-primary');
                    $('#base_amount').attr('placeholder', 'Enter Approx Total Value');
                    $('#selected_plots_text').val('Token Booking - No Map Required');
                } else {
                    $('#base_amount').attr('readonly', true).addClass('bg-light').removeClass(
                        'border-primary');
                    $('#selected_plots_text').val('');
                }
                calculateFinalMath();
            });

          // 🔥 FIX: Standard Discount Listeners (Ab Percentage aur Amount alag-alag kaam karenge) 🔥
            $('#std_discount_percent, #std_discount_amount').on('input', function() {
                calculateFinalMath();
            });

            $('#base_amount').on('input', function() {
                calculateFinalMath();
            });

            // Toggle Cadre Discount
            $('#enableCadreDiscount').on('change', function() {
                if ($(this).is(':checked')) {
                    $('#cadreDiscountBox').slideDown();
                    if ($('#sacrificeRowsContainer').children().length === 0) window.addSacrificeRow();
                } else {
                    $('#cadreDiscountBox').slideUp();
                    $('#sacrificeRowsContainer').empty();
                    $('#cadre_discount_percentage').val('0 %');
                    calculateFinalMath();
                }
            });

            // Live calculation on Repeater change
            $(document).on('change', '.sac-from, .sac-to, .sac-type', function() {
                window.calculateMultiDiscount();
            });

            // Final Submit Logic
            $('#bookingWizardForm').on('submit', function(e) {
                e.preventDefault();

                if ($('#booking_type').val() === 'allotment' && !$('#booking_plot_data').val()) {
                    return Swal.fire('Error', 'Please select plots from the map first!', 'error');
                }

                let submitBtn = $(this).find('button[type="submit"]');
                submitBtn.prop('disabled', true).html(
                    '<i class="fas fa-spinner fa-spin"></i> Processing...');

                // Prepare Data
                let formData = $(this).serializeArray();
                let sacrifices = [];
                $('.sacrifice-row').each(function() {
                    let mId = $(this).find('.sac-member').val();
                    let fromId = $(this).find('.sac-from').val();
                    let toId = $(this).find('.sac-to').val();
                    let type = $(this).find('.sac-type').val();
                    if (mId && fromId && toId) {
                        sacrifices.push({
                            member_id: mId,
                            from_designation_id: fromId,
                            to_designation_id: toId,
                            discount_type: type
                        });
                    }
                });
                formData.push({
                    name: 'cadre_sacrifices_data',
                    value: JSON.stringify(sacrifices)
                });

                $.post('/api/v1/bookings/store', $.param(formData), function(res) {
                    if (res.success) {
                        Swal.fire('Success!', res.message, 'success').then(() => {
                            window.location.reload();
                        });
                    }
                }).fail(function(err) {
                    submitBtn.prop('disabled', false).html(
                        '<i class="fas fa-check-circle me-2"></i> Confirm Booking');
                    Swal.fire('Error', err.responseJSON?.message || 'Something went wrong!',
                        'error');
                });
            });
        });

        // ==========================================
        // HELPER FUNCTIONS
        // ==========================================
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
                if (res.data) {
                    res.data.forEach(b => o += `<option value="${b.id}">${b.branch_name}</option>`);
                }
                $('#branch_id').html(o).trigger('change');
            });
        }

        function loadCustomers(companyId, branchId) {
            $.get(`/api/v1/bookings/customers?company_id=${companyId}&branch_id=${branchId}`, function(res) {
                let o = '<option value="">Select Customer...</option>';
                if (res.success && res.data) {
                    res.data.forEach(c => {
                        o +=
                        `<option value="${c.id}">${c.customer_name} (${c.customer_id}) - Mob: ${c.customer_mobile}</option>`;
                    });
                }
                $('#customer_id').html(o).trigger('change');
            });
        }

        function loadEmiPlans(phaseId) {
            $.get(`/api/v1/bookings/emi-plans/${phaseId}`, function(res) {
                let o = '<option value="">Select EMI Plan (Optional)</option>';
                if (res.success && res.data) {
                    res.data.forEach(p => {
                        o +=
                        `<option value="${p.id}">${p.plan_name} (${p.emi_tenure} Months | DP: ${p.downpayment_percentage}%)</option>`;
                    });
                }
                $('#emi_plan_id').html(o).trigger('change');
            });
        }

       window.filterAndLoadPhases = function(cId, bId, pId) {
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

        function loadActiveMembers(companyId, branchId) {
            $.get(`/api/v1/bookings/members?company_id=${companyId}&branch_id=${branchId}`, function(res) {
                activeMembersCache = '<option value="">Select Associate...</option>';
                if (res.success && res.data) {
                    res.data.forEach(m => activeMembersCache +=
                        `<option value="${m.id}">${m.member_name} (${m.member_id})</option>`);
                }
            });
            $.get('/api/v1/bookings/cadre-designations', function(res) {
                cadreDesignationsCache = '<option value="">Select Rank...</option>';
                if (res.success && res.data) {
                    res.data.forEach(d => cadreDesignationsCache +=
                        `<option value="${d.id}">${d.designation_name} (Pos: ${d.position})</option>`);
                }
            });
        }

        // ==========================================
        // MULTI-DISCOUNT & FINANCE ENGINE
        // ==========================================
        window.addSacrificeRow = function() {
            let rowId = 'sac_' + Date.now();
            let html = `
            <div class="row g-2 mb-2 sacrifice-row" id="${rowId}">
                <div class="col-md-3">
                    <select class="form-select select2-sac sac-member" required>${activeMembersCache}</select>
                </div>
                <div class="col-md-3">
                    <select class="form-select select2-sac sac-from" required>${cadreDesignationsCache}</select>
                </div>
                <div class="col-md-3">
                    <select class="form-select select2-sac sac-to" required>${cadreDesignationsCache}</select>
                </div>
                <div class="col-md-2">
                    <select class="form-select sac-type" required>
                        <option value="both">Both (Plot+Const)</option>
                        <option value="plot">Plot Only</option>
                        <option value="construction">Const. Only</option>
                    </select>
                </div>
                <div class="col-md-1 text-center">
                    <button type="button" class="btn btn-danger btn-sm w-100" onclick="$('#${rowId}').remove(); window.calculateMultiDiscount();"><i class="fas fa-trash"></i></button>
                </div>
            </div>
        `;
            $('#sacrificeRowsContainer').append(html);
            $('.select2-sac').select2({
                width: '100%'
            });
        };

        window.calculateMultiDiscount = function() {
            let sacrifices = [];
            $('.sacrifice-row').each(function() {
                let fromId = $(this).find('.sac-from').val();
                let toId = $(this).find('.sac-to').val();
                let type = $(this).find('.sac-type').val();
                if (fromId && toId) {
                    sacrifices.push({
                        from_designation_id: fromId,
                        to_designation_id: toId,
                        discount_type: type
                    });
                }
            });

            if (sacrifices.length === 0) {
                $('#cadre_discount_percentage').val('0 %');
                calculateFinalMath();
                return;
            }

            $.post('/api/v1/bookings/calculate-multi-discount', {
                sacrifices: JSON.stringify(sacrifices),
                _token: $('meta[name="csrf-token"]').attr('content')
            }, function(res) {
                if (res.success) {
                    let total = parseFloat(res.data.plot_discount_percentage) + parseFloat(res.data
                        .construction_discount_percentage);
                    $('#cadre_discount_percentage').val(total.toFixed(2) + ' %');
                    calculateFinalMath();
                }
            });
        };

      function calculateFinalMath() {
            let base = parseFloat($('#base_amount').val()) || 0;
            let stdPercent = parseFloat($('#std_discount_percent').val()) || 0;
            let stdFlatAmount = parseFloat($('#std_discount_amount').val()) || 0;

            let cadrePercentStr = $('#cadre_discount_percentage').val() || '0';
            let cadrePercent = parseFloat(cadrePercentStr.replace(' %', '')) || 0;

            let emiDiscount = window.currentEmiDiscount || 0; // Backend se aaya hua total EMI discount
            
            let stdPercentAmount = (base * stdPercent) / 100;
            let cadreAmt = (base * cadrePercent) / 100;
            
            // Total Discount = EMI Discount + Standard (Flat & %) + Cadre
            let totalDiscount = emiDiscount + stdPercentAmount + stdFlatAmount + cadreAmt;
            
            let net = base - totalDiscount;
            if (net < 0) net = 0;

            $('#discount_amount').val(totalDiscount.toFixed(2));
            $('#net_payable').val(net.toFixed(2));
        }

// Token field change hone par math dobara run karein
$('#advance_token_amount').on('input', function() {
    calculateFinalMath();
});

        // ==========================================
        // STAGE 4: MAP SLICING ENGINE (WITH GUARDRAILS)
        // ==========================================
        $('#btnOpenMap').on('click', function() {
            let phaseId = $('#phase_id').val();
            targetArea = parseFloat($('#total_area').val()) || 0;

            let catId = $('#property_category_id').val();
            if (!catId) return Swal.fire('Error', 'Please select a Property Category first!', 'error');

            Swal.fire({
                title: 'Loading Map...',
                allowOutsideClick: false,
                didOpen: () => {
                    Swal.showLoading();
                }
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

        function hexToRgba(hex, alpha) {
            if (!/^#[0-9A-F]{6}$/i.test(hex)) return hex;
            let r = parseInt(hex.slice(1, 3), 16),
                g = parseInt(hex.slice(3, 5), 16),
                b = parseInt(hex.slice(5, 7), 16);
            return `rgba(${r},${g},${b},${alpha})`;
        }

      function getMapFocusZoom(containerW, containerH, units) {
            let minX = Infinity, minY = Infinity, maxX = -Infinity, maxY = -Infinity;
            let hasShapes = false;
            
            if (units && units.length > 0) {
                units.forEach(u => {
                    let eType = (u.entity_type || '').toLowerCase();
                    // 🔥 FIX: Sirf Plots/Villas par focus hoga, baaki extra canvas/roads ignore honge 🔥
                    let isBookable = eType.includes('plot') || eType.includes('commercial') || eType.includes('villa') || eType.includes('simplex') || eType.includes('duplex');
                    if (!isBookable) return;

                    let coords = typeof u.map_coordinates === 'string' ? JSON.parse(u.map_coordinates) : u.map_coordinates;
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
            
            let padding = 80; // Thoda sa margin taaki corner plots na katen
            let focusW = (maxX - minX) + (padding * 2);
            let focusH = (maxY - minY) + (padding * 2);
            let cx = minX + (focusW - padding * 2) / 2, cy = minY + (focusH - padding * 2) / 2;
            
            let zoom = Math.min(containerW / focusW, containerH / focusH);
            if (zoom > 2.5) zoom = 2.5; // Jyada pass bhi zoom na ho
            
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
                        left: 0, top: 0,
                        originX: 'left', originY: 'top',
                        selectable: false, evented: false
                    });
                    bookingCanvas.add(img);
                    
                    // 🔥 MAIN CULPRIT FIXED: Yahan 'img' pass karna zaroori tha! 🔥
                    // Ise na likhne ki wajah se image sabse upar baith rahi thi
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
                    let coords = typeof unit.map_coordinates === 'string' ? JSON.parse(unit.map_coordinates) : unit.map_coordinates;
                    if (coords && coords.length > 0) {
                        unit.map_coordinates = coords;
                        createInteractivePlot(unit, bookingCanvas);
                    }
                });
            }
            bookingCanvas.renderAll();
            enablePanAndZoom(bookingCanvas);
        }

    function checkSlicingGuardrails(selectedChain, newPlot) {
        for(let chainPlot of selectedChain) {
            if (chainPlot.id === newPlot.id) {
                return {valid: true};
            }
        }

        let rawNewBounds = (newPlot.is_sliced && newPlot.virtual_boundaries) ? newPlot.virtual_boundaries : newPlot.boundaries;
        let bNew = typeof rawNewBounds === 'string' ? JSON.parse(rawNewBounds) : (rawNewBounds || {});
        let nName = newPlot.unit_number.toString().toLowerCase();

        let primaryAnchor = selectedChain[0];
        let rawPrimaryBounds = (primaryAnchor.is_sliced && primaryAnchor.virtual_boundaries) ? primaryAnchor.virtual_boundaries : primaryAnchor.boundaries;
        let bPrimary = typeof rawPrimaryBounds === 'string' ? JSON.parse(rawPrimaryBounds) : (rawPrimaryBounds || {});
        


    // 2. NEW: Corner Plot Guardrail (2-Road Rules)
    let primaryRoads = Object.values(bPrimary).filter(v => v && v.toString().toLowerCase().includes('road')).length;
    let newRoads = Object.values(bNew).filter(v => v && v.toString().toLowerCase().includes('road')).length;

    // Agar dono corner plots (2 roads) hain, toh ek direct common road direction (e.g., dono ka East Road) hona zaroori hai
    if (primaryRoads >= 2 && newRoads >= 2) {
        let hasStrictCommonRoad = false;
        ['east', 'west', 'north', 'south'].forEach(d => {
            if (bPrimary[d]?.toString().toLowerCase().includes('road') && bNew[d]?.toString().toLowerCase().includes('road')) {
                hasStrictCommonRoad = true;
            }
        });
        if (!hasStrictCommonRoad) return {valid: false, msg: "Two separate corner plots cannot be sliced together."};
    }

    // 3. Chained Adjacency Check
    let isAdjacentToChain = false;
    for (let chainPlot of selectedChain) {
        let bChain = typeof chainPlot.boundaries === 'string' ? JSON.parse(chainPlot.boundaries) : (chainPlot.boundaries || {});
        let cName = chainPlot.unit_number.toString().toLowerCase();
        
        Object.values(bChain).forEach(val => { if(val && val.toString().toLowerCase().includes(nName)) isAdjacentToChain = true; });
        Object.values(bNew).forEach(val => { if(val && val.toString().toLowerCase().includes(cName)) isAdjacentToChain = true; });
        
        if (isAdjacentToChain) break; 
    }
    
    if(!isAdjacentToChain) return {valid: false, msg: `Plot ${newPlot.unit_number} is not adjacent to any of the currently selected plots in the chain.`};

    // 4. Opposite Road Clash Block (Prevents joining plots on opposite sides of a block)
    function hasRoad(b, dir) { return b[dir] && b[dir].toString().toLowerCase().includes('road'); }
    
    if ((hasRoad(bPrimary, 'east') && hasRoad(bNew, 'west')) || (hasRoad(bPrimary, 'west') && hasRoad(bNew, 'east'))) {
        return {valid: false, msg: "Opposite road clashing (East vs West). Cannot be merged."};
    }
    if ((hasRoad(bPrimary, 'north') && hasRoad(bNew, 'south')) || (hasRoad(bPrimary, 'south') && hasRoad(bNew, 'north'))) {
        return {valid: false, msg: "Opposite road clashing (North vs South). Cannot be merged."};
    }

    return {valid: true};
}



    // 🔥 STAGE 6: THE EXACT COORDINATE SPLITTER ENGINE (PURE MATH FIX) 🔥
        function calculateSplitCoordinates(coords, boundaries, takeRatio, splitAxis) {
            let pts = typeof coords === 'string' ? JSON.parse(coords) : coords;
            let minX = Math.min(...pts.map(p => p.x)), maxX = Math.max(...pts.map(p => p.x));
            let minY = Math.min(...pts.map(p => p.y)), maxY = Math.max(...pts.map(p => p.y));

            let bCoords = [];
            let rCoords = [];

            if (splitAxis === 'Y') {
                // Horizontally Cut (North-South direction)
                let cutY = minY + ((maxY - minY) * takeRatio);
                bCoords = [
                    {x: minX, y: minY}, {x: maxX, y: minY},
                    {x: maxX, y: cutY}, {x: minX, y: cutY}
                ];
                rCoords = [
                    {x: minX, y: cutY}, {x: maxX, y: cutY},
                    {x: maxX, y: maxY}, {x: minX, y: maxY}
                ];
            } else {
                // Vertically Cut (East-West direction)
                let cutX = minX + ((maxX - minX) * takeRatio);
                bCoords = [
                    {x: minX, y: minY}, {x: cutX, y: minY},
                    {x: cutX, y: maxY}, {x: minX, y: maxY}
                ];
                rCoords = [
                    {x: cutX, y: minY}, {x: maxX, y: minY},
                    {x: maxX, y: maxY}, {x: cutX, y: maxY}
                ];
            }
            return { booked_coords: bCoords, rem_coords: rCoords };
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
                if (isBooked) { fillCol = 'rgba(220,53,69,1)'; strokeCol = '#bd2130'; } 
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

                if (data.availability_status !== 'available') return Swal.fire('Oops', 'This entity is not available!', 'warning');

                let selectedTypeText = $('#property_type_id option:selected').text().toLowerCase();
                let isSelectingVilla = selectedTypeText.includes('villa') || selectedTypeText.includes('house') || selectedTypeText.includes('duplex') || selectedTypeText.includes('simplex');
                let isEntityVilla = data.entity_type.toLowerCase().includes('villa') || data.entity_type.toLowerCase().includes('simplex') || data.entity_type.toLowerCase().includes('duplex');

                if (isSelectingVilla && !isEntityVilla) return Swal.fire('Hold On!', 'Selected Villa booking, but clicked a Plot.', 'error');
                if (!isSelectingVilla && isEntityVilla) return Swal.fire('Hold On!', 'Selected Plot booking, but clicked a Villa.', 'error');

                // Read accurate bounds for cutting
                let mBData = (data.is_sliced && data.virtual_boundaries) ? (typeof data.virtual_boundaries === 'string' ? JSON.parse(data.virtual_boundaries) : data.virtual_boundaries) : (typeof data.boundaries === 'string' ? JSON.parse(data.boundaries) : (data.boundaries || {}));
                
                let roadCount = 0;
                ['east', 'west', 'north', 'south'].forEach(d => { if (mBData[d] && mBData[d].toString().toLowerCase().includes('road')) roadCount++; });
                let isCornerPlot = roadCount >= 2;

                // 🔥 AREA CALCULATOR FIX: is_sliced ki zaroorat nahi, direct virtual_area check karega 🔥
                let plotArea = 0;
                if (data.virtual_area) {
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

                    let commonRoad = null;
                    ['east', 'west', 'north', 'south'].forEach(d => { if (bCurrent[d] && bCurrent[d].toString().toLowerCase().includes('road')) commonRoad = d; });

                    let pushDirection = ''; 
                    if (bAnchor.south === slicedNameStr) pushDirection = 'south';      
                    else if (bAnchor.north === slicedNameStr) pushDirection = 'north'; 
                    else if (bAnchor.east === slicedNameStr) pushDirection = 'east';
                    else if (bAnchor.west === slicedNameStr) pushDirection = 'west';
                    else pushDirection = (commonRoad === 'east' || commonRoad === 'west') ? 'south' : 'east';

                    let remName = data.unit_number;
                    let lastChar = remName.slice(-1);
                    remName = (!isNaN(lastChar)) ? remName + 'A' : remName + '1';

                    let bBooked = JSON.parse(JSON.stringify(bCurrent));
                    let bRem = JSON.parse(JSON.stringify(bCurrent));

                    if (pushDirection === 'south') { bBooked.south = remName; bRem.north = anchorNameStr; } 
                    else if (pushDirection === 'north') { bBooked.north = remName; bRem.south = anchorNameStr; } 
                    else if (pushDirection === 'east') { bBooked.east = remName; bRem.west = anchorNameStr; } 
                    else if (pushDirection === 'west') { bBooked.west = remName; bRem.east = anchorNameStr; }

                    let splitAxis = (commonRoad === 'east' || commonRoad === 'west') ? 'Y' : 'X';
                    let baseCoords = (data.is_sliced && data.virtual_map_coordinates) ? data.virtual_map_coordinates : data.map_coordinates;
                    let splitCoords = calculateSplitCoordinates(baseCoords, bCurrent, takeRatio, splitAxis);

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
            if (currentSelectedArea >= targetArea) {
                $('#ui_selected_area').removeClass('text-success').addClass('text-danger fw-bold');
            } else {
                $('#ui_selected_area').removeClass('text-danger fw-bold').addClass('text-success');
            }
        }

        window.confirmMapSelection = function() {
            if (currentSelectedArea < targetArea) {
                return Swal.fire('Wait',
                    `You still need ${targetArea - currentSelectedArea} SqFt to complete the booking.`, 'warning');
            }

            let plotNames = finalSelectedPlots.map(p => p.is_sliced ? `${p.unit_number} (Sliced: ${p.area_taken})` : p
                .unit_number).join(' + ');
            $('#selected_plots_text').val(plotNames);
            $('#booking_plot_data').val(JSON.stringify(finalSelectedPlots));
            $('#bookingMapModal').modal('hide');

            fetchLivePrice();
        }

      function fetchLivePrice() {
            if (!finalSelectedPlots || finalSelectedPlots.length === 0) return;

            Swal.fire({ title: 'Calculating Price...', allowOutsideClick: false, didOpen: () => { Swal.showLoading(); }});

            $.post('/api/v1/bookings/calculate-live-price', {
                plots: JSON.stringify(finalSelectedPlots),
                property_sub_type_id: $('#property_sub_type_id').val(),
                emi_plan_id: $('#emi_plan_id').val(), 
                _token: $('meta[name="csrf-token"]').attr('content')
            }, function(res) {
                if (res.success) {
                    Swal.close();
                    
                    // Naye variables set karna
                    $('#base_amount').val(res.original_base_amount.toFixed(2));
                    window.currentEmiDiscount = res.total_emi_discount; 
                    
                    let breakdownHtml = '<ul class="mb-0 ps-3">';
                    res.details.forEach(d => {
                        let emiText = d.emi_discount_per_sqft > 0 ? `<span class="text-danger fw-bold">(EMI Discount: ₹${d.emi_discount_per_sqft}/SqFt)</span>` : '';
                        
                        breakdownHtml += `<li class="mb-1"><b>${d.unit}:</b> Orig. Rate: ₹${d.original_rate}/SqFt ${emiText}. <br> <span class="ms-3 text-muted">Plot Value: ₹${d.plot_cost.toFixed(2)} + Additional Charges: ₹${d.charges_amount.toFixed(2)} = <b>Total Original: ₹${d.total_original_value.toFixed(2)}</b></span></li>`;
                    });
                    breakdownHtml += '</ul>';
                    
                    let emiTextVal = $('#emi_plan_id option:selected').text();
                    if(emiTextVal && emiTextVal !== 'Select EMI Plan (Optional)' && emiTextVal !== 'Select Option') {
                        breakdownHtml += `<div class="mt-2 text-success fw-bold"><i class="fas fa-check"></i> Applied EMI Plan: ${emiTextVal} <br> Total EMI Savings: ₹${res.total_emi_discount.toFixed(2)}</div>`;
                    }

                    $('#priceBreakdownContent').html(breakdownHtml);
                    $('#priceBreakdownBox').slideDown();

                    calculateFinalMath();
                    Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: 'Live Price Updated!', showConfirmButton: false, timer: 3000 });
                } else {
                    Swal.fire('Pricing Error', res.message, 'error');
                    $('#base_amount').val('0.00');
                    $('#priceBreakdownBox').slideUp();
                }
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
                // 🔥 FIX 2: Ise 'false' kiya taaki next click par drag/blue box na bane 🔥
                this.selection = false; 
            });
        }
       
    </script>
@endpush
