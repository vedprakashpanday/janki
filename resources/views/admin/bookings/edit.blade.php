@extends('layout.app')

@section('content')
    <div class="container-fluid">
        <div class="row mb-3 align-items-center">
            <div class="col-md-8">
                <h4 class="mb-0"><i class="fas fa-edit text-brand-primary"></i> Edit Property Booking</h4>
                <p class="text-muted small mb-0">Update existing booking details. Map modification will auto-release old
                    plots.</p>
            </div>
            <div class="col-md-4 text-md-end">
                <a href="/{{ request()->segment(1) }}/bookings" class="btn btn-secondary shadow-sm" id="btnBackToLedger"><i
                        class="fas fa-arrow-left"></i> Back to Ledger</a>
            </div>
        </div>

        <form id="bookingWizardForm">
            <input type="hidden" id="edit_booking_id" value="{{ $id ?? request()->segment(3) }}">
            <input type="hidden" id="is_map_edited" name="is_map_edited" value="false">

            <!-- STEP 1: Core Selection -->
            <div class="card shadow-sm border-0 mb-4 border-top border-primary border-3">
                <div class="card-header bg-white pb-0">
                    <h6 class="fw-bold text-primary"><i class="fas fa-building me-2"></i> Step 1: Core Details</h6>
                </div>
                <div class="card-body row g-3">
                    <div class="col-md-3">
                        <label class="form-label small fw-bold">Booking Date <span class="text-danger">*</span></label>
                        <input type="date" class="form-control" id="booking_date" name="booking_date" required>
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
                        <select class="form-select select2-init" id="phase_id" name="phase_id" required></select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-bold">Property Type <span class="text-danger">*</span></label>
                        <select class="form-select select2-init" id="property_type_id" name="property_type_id" required>
                            <option value="">Select Type</option>
                        </select>
                    </div>
                    <div class="col-md-3" id="categoryWrapper">
                        <label class="form-label small fw-bold" id="lbl_primary_category">Category <span
                                class="text-danger">*</span></label>
                        <select class="form-select select2-init" id="property_category_id" name="property_category_id"
                            required>
                            <option value="">Select Category</option>
                        </select>
                    </div>
                    <div class="col-md-3" id="villaCategoryWrapper" style="display:none;">
                        <label class="form-label small fw-bold text-success">Villa Category <span
                                class="text-danger">*</span></label>
                        <select class="form-select select2-init" id="villa_category_id" name="villa_category_id">
                            <option value="">Select Villa Category</option>
                        </select>
                    </div>
                    <div class="col-md-3" id="subTypeWrapper" style="display:none;">
                        <label class="form-label small fw-bold text-success">Villa Subtype <span
                                class="text-danger">*</span></label>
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
                    <div class="col-md-4">
                        <div class="d-flex justify-content-between mb-1">
                            <label class="form-label small fw-bold">Customer <span class="text-danger">*</span></label>
                        </div>

                        <div class="input-group shadow-sm">
                            <select class="form-select select2-init" id="customer_id" name="customer_ids[]"
                                multiple="multiple" required data-placeholder="Search and add multiple customers...">
                            </select>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-bold">Booking Type <span class="text-danger">*</span></label>
                        <select class="form-select" id="booking_type" name="booking_type">
                            <option value="allotment">Allotment (Instant)</option>
                            <option value="token">Token / Advance</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-bold">Req. Area (SqFt) <span
                                class="text-danger">*</span></label>
                        <input type="number" step="0.01" class="form-control" id="total_area" name="total_area"
                            placeholder="e.g. 1000" required>
                    </div>
                    <!-- 🔥 VILLA AREA FIELDS (Auto-show when Villa / Mixed selected) 🔥 -->
                    <div class="col-md-3 villa-area-field" style="display: none;">
                        <label class="form-label small fw-bold text-success">Built-up Area (SqFt)</label>
                        <input type="number" step="0.01" min="0" class="form-control border-success"
                            id="builtup_area" name="builtup_area" placeholder="e.g. 1200">
                    </div>
                    <div class="col-md-3 villa-area-field" style="display: none;">
                        <label class="form-label small fw-bold text-success">Carpet Area (SqFt)</label>
                        <input type="number" step="0.01" min="0" class="form-control border-success"
                            id="carpet_area" name="carpet_area" placeholder="e.g. 950">
                    </div>
                    <div class="col-md-3 villa-area-field" style="display: none;">
                        <label class="form-label small fw-bold text-success">Super Built-up Area (SqFt)</label>
                        <input type="number" step="0.01" min="0" class="form-control border-success"
                            id="super_builtup_area" name="super_builtup_area" placeholder="e.g. 1450">
                    </div>
                    <div class="col-md-3 villa-area-field" style="display: none;">
                        <label class="form-label small fw-bold text-success">Extent (SqFt)</label>
                        <input type="number" step="0.01" min="0" class="form-control border-success"
                            id="extent" name="extent" placeholder="Auto-filled from Req. Area">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-bold">Selected Entities <small
                                class="text-muted">(Auto-filled)</small></label>
                        <input type="text" class="form-control bg-light" id="selected_plots_text" readonly
                            placeholder="No entities selected">
                        <input type="hidden" id="booking_plot_data" name="booking_plot_data">
                    </div>
                    <div class="col-md-4">
                        <div class="form-check form-switch mt-4" id="multiLocationWrapper">
                            <input class="form-check-input" type="checkbox" id="multiLocationMode">
                            <label class="form-check-label small fw-bold text-primary"
                                for="multiLocationMode">Multi-Location (Cart Mode)</label>
                        </div>
                        <div id="tempPlotWrapper" style="display: none;">
                            <label class="form-label small fw-bold text-info">Enter Plot Number (Token) <span
                                    class="text-danger">*</span></label>
                            <input type="text" class="form-control border-info fw-bold" id="temp_plot"
                                name="temp_plot" placeholder="e.g. A-12, B-45">
                        </div>
                    </div>
                    <div class="col-md-4">
                        <button type="button" class="btn btn-warning w-100 fw-bold shadow-sm" id="btnOpenMap">
                            <i class="fas fa-map"></i> Modify Plot Map
                        </button>
                    </div>
                </div>
            </div>

         <!-- Hidden Sync Fields for Declaration & Cadre Sacrifice -->
            <input type="hidden" id="applied_declaration_form_id" name="declaration_form_id" value="">
            <input type="hidden" id="applied_declaration_token" name="declaration_token" value="">
            <input type="hidden" id="cadre_discount_amount" name="cadre_discount_amount" value="0">

            <!-- STEP 3: Company Discount (Standard Discount % & ₹) -->
            <div class="card shadow-sm border-0 mb-4 border-top border-info border-3" id="companyDiscountCard">
                <div class="card-header bg-white pb-2 d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <h6 class="fw-bold text-info mb-0">
                        <i class="fas fa-building me-2"></i> Step 3: Company Discount
                    </h6>
                    <span class="badge bg-info-subtle text-dark border border-info-subtle fw-bold"
                        id="company_discount_badge">Company Off: ₹0.00</span>
                </div>
                <div class="card-body">
                    <div class="row g-3 align-items-end" id="standardDiscountBox">
                        <div class="col-12 col-sm-6 col-md-3">
                            <label class="form-label small fw-bold text-primary">Standard Discount (%)</label>
                            <input type="number" step="0.01" min="0" class="form-control std-calc"
                                id="std_discount_percent" name="std_discount_percent" value="0">
                        </div>
                        <div class="col-12 col-sm-6 col-md-3">
                            <label class="form-label small fw-bold text-primary">Standard Discount (₹)</label>
                            <input type="number" step="0.01" min="0" class="form-control std-calc"
                                id="std_discount_amount" name="std_discount_amount" value="0">
                        </div>
                        <div class="col-12 col-md-6">
                            <div class="bg-light rounded border p-2 small text-muted">
                                <i class="fas fa-info-circle text-info me-1"></i>
                                EMI Savings + Standard (₹) + Standard (%) pehle minus hokar <strong>Pre-Cadre Net Payable</strong> banega.
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- STEP 4: Member Discount (Declaration Form & Cadre Sacrifice) -->
            <div class="card shadow-sm border-0 mb-4 border-top border-danger border-3" id="memberDiscountCard">
                <div class="card-header bg-white pb-2 d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <div class="d-flex align-items-center flex-wrap gap-2">
                        <h6 class="fw-bold text-danger mb-0">
                            <i class="fas fa-users me-2"></i> Step 4: Member Discount (Declaration &amp; Cadre Sacrifice)
                        </h6>
                        <span id="declStatusBadge" class="badge bg-secondary-subtle text-secondary border"
                            style="display: none; font-size: 11px;"></span>
                    </div>
                    <div class="d-flex align-items-center gap-3 flex-wrap">
                        <button type="button" class="btn btn-sm btn-outline-warning text-dark fw-bold"
                            id="btnEditBookingDeclaration" style="display: none;">
                            <i class="fas fa-sitemap me-1"></i> Open / Edit Declaration
                        </button>
                        <div class="form-check form-switch mb-0">
                            <input class="form-check-input" type="checkbox" id="enableCadreDiscount">
                            <label class="form-check-label small fw-bold text-danger" for="enableCadreDiscount">
                                Enable Member / Cadre Discount
                            </label>
                        </div>
                    </div>
                </div>
                <div class="card-body">
                    <div id="memberDiscountIdleNote" class="small text-muted">
                        <i class="fas fa-info-circle text-danger me-1"></i>
                        Is customer ka Declaration Form bana hone par ye toggle automatically ON ho jayega.
                    </div>

                    <!-- Live Overflow Shortfall Alert Banner -->
                    <div id="cadreOverflowBanner"
                        class="alert alert-danger py-2 px-3 small mb-3 align-items-center justify-content-between flex-wrap gap-2"
                        style="display: none;">
                        <div id="cadreOverflowBannerText"></div>
                        <button type="button" class="btn btn-sm btn-danger fw-bold" id="btnOpenOverflowModal">
                            <i class="fas fa-plus-circle me-1"></i> Cover Shortfall Now
                        </button>
                    </div>

                    <!-- Cadre Discount Pool Box -->
                    <div class="p-3 bg-light rounded border border-danger shadow-sm" id="cadreDiscountBox"
                        style="display:none;">
                        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 border-bottom pb-2 mb-3">
                            <h6 class="fw-bold text-danger mb-0">
                                <i class="fas fa-hand-holding-usd me-1"></i> Associate Cadre Sacrifice Pool
                            </h6>
                            <span class="badge bg-white text-dark border border-warning px-2 py-1" id="pre_cadre_net_badge">
                                Pre-Cadre Net: ₹0.00
                            </span>
                        </div>

                        <div class="row g-2 mb-1 d-none d-lg-flex text-muted small fw-bold">
                            <div class="col-lg-3">Associate Member / Direct</div>
                            <div class="col-lg-2">From Desig.</div>
                            <div class="col-lg-2">To Desig.</div>
                            <div class="col-lg-2">Type</div>
                            <div class="col-lg-2">Flat Amt (₹) <span class="fw-normal">(opt.)</span></div>
                            <div class="col-lg-1 text-center">Action</div>
                        </div>

                        <div id="sacrificeRowsContainer"></div>

                        <div class="row mt-3 align-items-center g-2">
                            <div class="col-12 col-md-5">
                                <button type="button" class="btn btn-sm btn-outline-danger fw-bold"
                                    onclick="addSacrificeRow()">
                                    <i class="fas fa-plus me-1"></i> Add Cadre Sacrifice Row
                                </button>
                            </div>
                            <div class="col-12 col-md-7 text-md-end d-flex flex-wrap justify-content-md-end align-items-center gap-2">
                                <label class="form-label small fw-bold text-danger mb-0">Pooled % Mode:</label>
                                <input type="text"
                                    class="form-control form-control-sm bg-white text-danger fw-bold text-center"
                                    id="cadre_discount_percentage" name="cadre_discount_percentage" readonly
                                    value="0 %" style="width: 95px;">
                                <span class="badge bg-warning text-dark px-2 py-2 fw-bold" id="cadre_total_rupee_badge">
                                    Total Member Off: ₹0.00
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- STEP 5: Financial Summary & EMI -->
            <div class="card shadow-sm border-0 mb-4 border-top border-warning border-3" id="financialSummaryCard">
                <div class="card-header bg-white pb-2">
                    <h6 class="fw-bold text-warning mb-0">
                        <i class="fas fa-rupee-sign me-2"></i> Step 5: Financial Summary &amp; EMI
                    </h6>
                </div>
                <div class="card-body">
                    <div id="priceBreakdownBox" class="alert alert-secondary p-2 mb-3 border-info shadow-sm"
                        style="display:none;">
                        <h6 class="fw-bold mb-1 text-info"><i class="fas fa-info-circle"></i> Calculation Breakdown (Staff Only)</h6>
                        <div id="priceBreakdownContent" class="small text-dark"></div>
                    </div>

                    <div class="row g-3">
                        <div class="col-12 col-md-4 col-lg-3">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <label class="form-label small fw-bold mb-0">EMI Plan</label>
                                <div class="form-check form-switch mb-0">
                                    <input class="form-check-input" type="checkbox" id="customEmiToggle">
                                    <label class="form-check-label small text-primary" style="font-size: 0.75rem;"
                                        for="customEmiToggle">Custom EMI</label>
                                </div>
                            </div>

                            <div id="customEmiWrapper" style="display: none;" class="mb-2">
                                <div class="input-group input-group-sm shadow-sm mb-2">
                                    <span class="input-group-text bg-primary text-white border-primary">
                                        <i class="fas fa-calendar-alt"></i>
                                    </span>
                                    <input type="number" class="form-control border-primary fw-bold"
                                        id="custom_emi_months" name="custom_emi_months"
                                        placeholder="Total Months (e.g. 15)">
                                </div>
                                <select class="form-select select2-init mb-2" id="emi_plan_id" name="emi_plan_id">
                                    <option value="">Select Option</option>
                                </select>

                                <div class="input-group input-group-sm shadow-sm mb-2">
                                    <span class="input-group-text bg-success text-white border-success fw-bold">DP ₹</span>
                                    <input type="number" step="0.01"
                                        class="form-control border-success fw-bold text-success" id="downpayment_amount"
                                        name="downpayment_amount" placeholder="Auto Calculated" value="0.00">
                                </div>

                                <button type="button" class="btn btn-sm btn-outline-info w-100 mt-2 fw-bold shadow-sm"
                                    id="btnViewEmiSchedule">
                                    <i class="fas fa-table me-1"></i> View Schedule
                                </button>
                            </div>
                        </div>

                        <div class="col-6 col-md-4 col-lg-2">
                            <label class="form-label small fw-bold text-primary">Final Rate (₹/SqFt)</label>
                            <input type="text" class="form-control bg-light text-primary fw-bold" id="final_rate"
                                name="final_rate" readonly value="0.00">
                        </div>
                        <div class="col-6 col-md-4 col-lg-2">
                            <label class="form-label small fw-bold">Base Amount (₹)</label>
                            <input type="number" step="0.01" class="form-control bg-light fw-bold" id="base_amount"
                                name="base_amount" readonly value="0.00">
                        </div>
                        <div class="col-6 col-md-4 col-lg-2">
                            <label class="form-label small fw-bold text-info">Company Off (₹)</label>
                            <input type="text" class="form-control bg-light text-info fw-bold" id="company_discount_disp"
                                readonly value="0.00">
                        </div>
                        <div class="col-6 col-md-4 col-lg-3">
                            <label class="form-label small fw-bold text-danger">Member / Cadre Off (₹)</label>
                            <input type="text" class="form-control bg-light text-danger fw-bold" id="member_discount_disp"
                                readonly value="0.00">
                        </div>
                        <div class="col-6 col-md-4 col-lg-3 offset-lg-6">
                            <label class="form-label small fw-bold text-danger">Total Discount (₹)</label>
                            <input type="text" class="form-control bg-light text-danger fw-bold" id="discount_amount"
                                name="discount_amount" readonly value="0.00">
                        </div>
                        <div class="col-6 col-md-4 col-lg-3">
                            <label class="form-label small fw-bold text-success">Net Payable (₹)</label>
                            <input type="text" class="form-control bg-light text-success fw-bold fs-5"
                                id="net_payable" name="net_payable" readonly value="0.00">
                        </div>
                    </div>
                </div>
            </div>
            <div class="text-end mb-5">
                <button type="button" id="btnResetForm" class="btn btn-secondary px-4 me-2">Reset</button>
                <!-- 🔥 NAYA: type="button" kiya aur id="btnPreviewBooking" lagaya 🔥 -->
                <button type="button" id="btnPreviewBooking" class="btn btn-primary px-5 fw-bold fs-5 shadow">
                    <span id="submitBtnText"><i class="fas fa-eye me-2"></i> Review & Confirm</span>
                </button>
            </div>
        </form>
    </div>

    <!-- 🟢 DYNAMIC BOOKING MAP & SLICING MODAL 🟢 -->
    <div class="modal fade" id="bookingMapModal" tabindex="-1" aria-hidden="true" data-bs-backdrop="static">
        <div class="modal-dialog modal-fullscreen">
            <div class="modal-content bg-light">
                <div class="modal-header bg-dark text-white py-2">
                    <h5 class="modal-title"><i class="fas fa-crosshairs text-success"></i> Modify Selection <span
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

    <!-- 🟢 EMI SCHEDULE MODAL 🟢 -->
    <div class="modal fade" id="emiScheduleModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content border-top border-info border-4 shadow-lg">
                <div class="modal-header bg-light pb-2">
                    <h5 class="modal-title fw-bold text-info"><i class="fas fa-calendar-alt me-2"></i> Projected EMI
                        Schedule</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-0">
                    <div class="bg-info bg-opacity-10 p-3 border-bottom">
                        <div class="row text-center">
                            <div class="col-4">
                                <small class="text-muted d-block">Net Payable</small>
                                <strong class="text-dark fs-6" id="modal_net_payable">₹0.00</strong>
                            </div>
                            <div class="col-4 border-start border-end">
                                <small class="text-muted d-block">Tenure</small>
                                <strong class="text-primary fs-6" id="modal_tenure">0 Months</strong>
                            </div>
                            <div class="col-4">
                                <small class="text-muted d-block">Monthly EMI</small>
                                <strong class="text-danger fs-6" id="modal_emi_amount">₹0.00</strong>
                            </div>
                        </div>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-sm table-striped table-hover mb-0 text-center">
                            <thead class="table-light">
                                <tr>
                                    <th>#</th>
                                    <th>Due Date</th>
                                    <th class="text-end pe-4">EMI Amount (₹)</th>
                                </tr>
                            </thead>
                            <tbody id="emiScheduleBody"></tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @include('admin.bookings.partials._unified_declaration_modal')

    <!-- 🟢 CADRE OVERFLOW SHORTFALL COVER POPUP MODAL 🟢 -->
    <div class="modal fade" id="cadreOverflowModal" tabindex="-1" style="z-index: 1068;" data-bs-backdrop="static">
        <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content border-0 shadow-lg border-top border-danger border-4">
                <div class="modal-header bg-danger text-white py-3">
                    <h5 class="modal-title fw-bold">
                        <i class="fas fa-exclamation-triangle me-2"></i> Cadre Percentage Shortfall — Cover Additional Cadre
                    </h5>
                    <button type="button" class="btn-close btn-close-white shadow-none" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body bg-light p-3 p-md-4">
                    <div id="ovfSummaryBox" class="alert alert-warning border-warning small mb-3"></div>

                    <div class="bg-white rounded-3 border p-3 shadow-sm">
                        <h6 class="fw-bold text-primary mb-3">
                            <i class="fas fa-user-plus me-1"></i> Select Member &amp; Additional Cadre to Cover Shortfall
                        </h6>
                        <div class="row g-3">
                            <div class="col-12 col-md-6">
                                <label class="form-label small fw-bold">Shortfall Source Row</label>
                                <select id="ovf_source_row" class="form-select form-select-sm border-danger"></select>
                            </div>
                            <div class="col-12 col-md-6">
                                <label class="form-label small fw-bold">Sacrifice Type</label>
                                <select id="ovf_type" class="form-select form-select-sm">
                                    <option value="plot">Plot Only</option>
                                    <option value="construction">Const. Only</option>
                                    <option value="both">Both (Plot + Const)</option>
                                </select>
                            </div>
                            <div class="col-12 col-md-6">
                                <label class="form-label small fw-bold">Member / Direct Sacrifice</label>
                                <select id="ovf_member" class="form-select form-select-sm border-primary fw-bold"></select>
                            </div>
                            <div class="col-6 col-md-3">
                                <label class="form-label small fw-bold">From Designation</label>
                                <select id="ovf_from" class="form-select form-select-sm"></select>
                            </div>
                            <div class="col-6 col-md-3">
                                <label class="form-label small fw-bold">To Designation</label>
                                <select id="ovf_to" class="form-select form-select-sm"></select>
                            </div>
                            <div class="col-12">
                                <div class="p-2 rounded bg-info-subtle border border-info-subtle small fw-semibold text-dark"
                                    id="ovf_cover_preview">
                                    Select Member &amp; Cadre range to preview coverage.
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-white d-flex justify-content-between flex-wrap gap-2">
                    <button type="button" class="btn btn-outline-secondary rounded-pill px-4"
                        data-bs-dismiss="modal">Go Back &amp; Adjust</button>
                    <button type="button" class="btn btn-danger rounded-pill px-4 fw-bold" id="btnApplyOverflowCover">
                        <i class="fas fa-check-circle me-1"></i> Add to Sacrifice Pool &amp; Recalculate
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- 🟢 NAYA: BOOKING PREVIEW & CONFIRMATION MODAL 🟢 -->
    <div class="modal fade" id="bookingConfirmationModal" tabindex="-1" aria-hidden="true" data-bs-backdrop="static">
        <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content border-0 shadow-lg">
                <div class="modal-header bg-primary text-white border-bottom-0 pb-3">
                    <h5 class="modal-title fw-bold"><i class="fas fa-clipboard-check me-2"></i> Verify Booking Details
                    </h5>
                    <button type="button" class="btn-close btn-close-white shadow-none"
                        data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body bg-light p-4">
                    <div class="alert alert-warning border-warning fw-bold text-dark small mb-4">
                        <i class="fas fa-exclamation-triangle text-danger me-1"></i> Please verify all details carefully
                        before final submission.
                    </div>

                    <!-- 1. Customer & Plot Info -->
                    <h6 class="fw-bold text-primary border-bottom pb-2 mb-3"><i class="fas fa-user-tag me-1"></i> Basic &
                        Property Details</h6>
                    <div class="row g-3 mb-4">
                        <div class="col-md-6"><small class="text-muted d-block">Booking Date</small><strong
                                id="conf_date" class="text-dark"></strong></div>
                        <div class="col-md-6"><small class="text-muted d-block">Company & Branch</small><strong
                                id="conf_company_branch" class="text-dark"></strong></div>
                        <div class="col-md-6"><small class="text-muted d-block">Customer(s)</small><strong
                                id="conf_customer" class="text-dark"></strong></div>
                        <div class="col-md-6"><small class="text-muted d-block">Phase & Project</small><strong
                                id="conf_phase_project" class="text-dark"></strong></div>
                        <div class="col-md-6"><small class="text-muted d-block">Property Type & Category</small><strong
                                id="conf_property_details" class="text-dark"></strong></div>
                        <div class="col-md-6"><small class="text-muted d-block">Selected Area (SqFt)</small><strong
                                id="conf_area" class="text-danger fw-bold fs-6"></strong></div>
                        <div class="col-12" id="conf_villa_areas_box" style="display: none;">
                            <small class="text-muted d-block">Villa Area Details (SqFt)</small>
                            <strong id="conf_villa_areas" class="text-success"></strong>
                        </div>
                        <div class="col-12"><small class="text-muted d-block">Selected Plots / Entities</small><strong
                                id="conf_plots" class="text-primary"></strong></div>
                    </div>

                    <!-- 2. Financials -->
                    <h6 class="fw-bold text-success border-bottom pb-2 mb-3"><i class="fas fa-rupee-sign me-1"></i>
                        Financial Summary</h6>
                    <div class="row g-3 mb-4">
                        <div class="col-md-4"><small class="text-muted d-block">Booking Type</small><strong
                                id="conf_booking_type" class="text-dark"></strong></div>
                        <div class="col-md-4"><small class="text-muted d-block">EMI Plan</small><strong
                                id="conf_emi_plan" class="text-dark"></strong></div>
                        <div class="col-md-4"><small class="text-muted d-block">Base Amount</small><strong
                                id="conf_base_amount" class="text-dark"></strong></div>
                        <div class="col-md-4"><small class="text-muted d-block">Final Rate (₹/SqFt)</small><strong
                                id="conf_final_rate" class="text-primary"></strong></div>
                        <div class="col-md-4"><small class="text-muted d-block">Company Discount</small><strong
                                id="conf_std_discount" class="text-info"></strong></div>
                        <div class="col-md-4"><small class="text-muted d-block">Member / Cadre Discount</small><strong
                                id="conf_cadre_discount" class="text-danger"></strong></div>
                        <div class="col-md-4"><small class="text-muted d-block">Total Discount Amount</small><strong
                                id="conf_total_discount" class="text-danger fw-bold"></strong></div>
                        <div class="col-12 text-end bg-white p-2 rounded border border-success mt-2">
                            <span class="text-muted fw-bold me-3">Final Net Payable:</span>
                            <span id="conf_net_payable" class="text-success fw-bold fs-4"></span>
                        </div>
                    </div>

                    <!-- 3. Cadre Sacrifice Preview (If any) -->
                    <div id="conf_cadre_box" style="display:none;">
                        <h6 class="fw-bold text-danger border-bottom pb-2 mb-2"><i class="fas fa-handshake me-1"></i>
                            Applied Cadre Sacrifices</h6>
                        <ul id="conf_cadre_list" class="list-group list-group-flush small border rounded"></ul>
                    </div>
                </div>
                <div class="modal-footer bg-white border-top-0 d-flex justify-content-between">
                    <button type="button" class="btn btn-secondary px-4 fw-bold rounded-pill" data-bs-dismiss="modal">Go
                        Back & Edit</button>
                    <button type="button" class="btn btn-success px-5 fw-bold shadow-sm rounded-pill"
                        id="btnFinalSaveBooking">
                        <i class="fas fa-save me-1"></i> Final Save Booking
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- 🟢 NAYA: INSTANT PAYMENT RECEIPT MODAL (UPGRADED) 🟢 -->
    <div class="modal fade" id="initialReceiptModal" tabindex="-1" aria-hidden="true" data-bs-backdrop="static">
        <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content border-0 shadow-lg">
                <div class="modal-header bg-success text-white pb-3 border-bottom-0">
                    <h5 class="modal-title fw-bold"><i class="fas fa-file-invoice-dollar me-2"></i> Collect Initial
                        Payment</h5>
                    <button type="button" class="btn-close btn-close-white shadow-none"
                        data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body bg-light p-4">
                    <div class="alert alert-info border-info small mb-4">
                        <i class="fas fa-info-circle me-1"></i> Booking saved successfully! Collect downpayment or token
                        amount to generate the receipt.
                    </div>
                    <form id="initialReceiptForm">
                        <input type="hidden" id="ir_company_id" name="company_id">
                        <input type="hidden" id="ir_branch_id" name="branch_id">
                        <input type="hidden" id="ir_booking_id" name="booking_id">

                        <div class="row g-3">
                            <!-- Dual Receipt Numbers -->
                            <div class="col-md-6">
                                <label class="form-label small fw-bold">Admission Receipt No. <span
                                        class="text-danger">*</span></label>
                                <input type="number" id="ir_admission_no" name="admission_no"
                                    class="form-control fw-bold border-primary text-primary" placeholder="For First ₹1100"
                                    required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-bold">Main Receipt No. <span
                                        class="text-danger">*</span></label>
                                <input type="number" id="ir_receipt_no" name="receipt_no"
                                    class="form-control fw-bold border-success text-success"
                                    placeholder="For Remaining Amount" required>
                            </div>

                            <div class="col-md-4 mt-3">
                                <label class="form-label small fw-bold">Amount Received (₹)</label>
                                <input type="number" step="0.01" id="ir_amount" name="amount"
                                    class="form-control fw-bold text-success fs-5" readonly>
                            </div>

                            <!-- Waterfall Live Preview -->
                            <div class="col-md-8 mt-3 d-flex align-items-end">
                                <div class="alert alert-warning w-100 mb-0 py-2 border-warning">
                                    <strong class="text-dark"><i class="fas fa-layer-group me-1"></i> Payment
                                        Split:</strong> <br>
                                    <span id="ir_split_details_html" class="mt-1 d-inline-block">Calculating...</span>
                                </div>
                            </div>

                            <div class="col-md-4 mt-3">
                                <label class="form-label small fw-bold text-warning">Passbook No. (Optional)</label>
                                <input type="text" id="ir_passbook_no" name="passbook_no"
                                    class="form-control fw-bold border-warning">
                                <small class="text-danger" style="font-size: 11px;">If allotted, Customer ID will
                                    update.</small>
                            </div>
                            <div class="col-md-4 mt-3">
                                <label class="form-label small fw-bold">Payment Mode <span
                                        class="text-danger">*</span></label>
                                <select id="ir_payment_mode" name="payment_mode" class="form-select" required>
                                    <option value="Cash">Cash</option>
                                    <option value="Cheque">Cheque</option>
                                    <option value="NEFT/RTGS">NEFT/RTGS</option>
                                    <option value="UPI">UPI</option>
                                </select>
                            </div>
                            <div class="col-md-4 mt-3">
                                <label class="form-label small fw-bold">Receipt Date <span
                                        class="text-danger">*</span></label>
                                <input type="date" id="ir_receipt_date" name="receipt_date" class="form-control"
                                    value="{{ date('Y-m-d') }}" required>
                            </div>

                            <!-- CASH OTP SECTION (Hidden Default) -->
                            <div class="col-12 mt-3" id="cashOtpSection">
                                <div class="p-3 bg-white border border-danger rounded shadow-sm cash-box">
                                    <label class="form-label small fw-bold text-danger"><i class="fas fa-shield-alt"></i>
                                        Cash Verification OTP</label>
                                    <div class="input-group">
                                        <input type="number" id="ir_cash_otp" name="cash_otp"
                                            class="form-control border-danger fw-bold" placeholder="Enter 6-digit OTP">
                                        <button type="button" class="btn btn-outline-danger fw-bold"
                                            id="btnSendOtp">Send OTP</button>
                                        <button type="button" class="btn btn-danger fw-bold" id="btnVerifyOtp"
                                            disabled>Verify</button>
                                    </div>
                                    <small class="text-muted d-block mt-1">OTP will be sent to Admin/Accounts email for
                                        cash approval.</small>
                                    <input type="hidden" id="is_cash_verified" value="0">
                                </div>
                            </div>

                            <!-- Bank Details -->
                            <div class="col-md-4 ir-bank-details mt-3" style="display: none;">
                                <label class="form-label small fw-bold">Bank Name</label>
                                <input type="text" name="bank_name" class="form-control">
                            </div>
                            <div class="col-md-4 ir-bank-details mt-3" style="display: none;">
                                <label class="form-label small fw-bold">Trxn/Cheque No.</label>
                                <input type="text" name="chq_no" class="form-control">
                            </div>
                            <div class="col-md-4 ir-bank-details mt-3" style="display: none;">
                                <label class="form-label small fw-bold">Trxn Date</label>
                                <input type="date" name="chq_date" class="form-control">
                            </div>

                            <!-- Signatory (MD Removed) -->
                            <div class="col-md-6 mt-4 border-top pt-3">
                                <label class="form-label small fw-bold">Authorised Signatory (Approved By) <span
                                        class="text-danger">*</span></label>
                                <select id="ir_auth_signatory_select" name="auth_signatory_id"
                                    class="form-select d-none"></select>
                                <input type="text" id="ir_auth_signatory_name" class="form-control bg-light" readonly>
                            </div>
                        </div>
                    </form>
                </div>
                <div class="modal-footer bg-white border-top-0 d-flex justify-content-between">
                    <button type="button" class="btn btn-outline-secondary fw-bold rounded-pill px-4"
                        id="btnSkipReceipt">Skip (Pay Later)</button>
                    <button type="button" class="btn btn-success fw-bold px-5 shadow-sm rounded-pill"
                        id="btnProcessInitialReceipt" disabled>
                        <i class="fas fa-check-circle me-1"></i> Generate Receipt
                    </button>
                </div>
            </div>
        </div>
    </div>
@endsection
@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/fabric.js/5.3.1/fabric.min.js"></script>
    <script>
        // ==========================================
        // 1. GLOBAL VARIABLES & SETUP
        // ==========================================
        //console.log("[DEBUG] Script Initialized. Setting up global variables.");
        let globalContext = {};
        let bookingCanvas;
        let targetArea = 0;
        let currentSelectedArea = 0;
        let finalSelectedPlots = [];
        let activeMembersCache = '';
        let cadreDesignationsCache = '';
        let globalDesignations = [];
        let allPhasesData = [];
        let loadedEmiPlans = [];
        window.currentEmiDiscount = 0;
        window.currentEmiDpPercent = 0;
        window.currentUnitRates = [];
        window.currentEmiDiscountPerSqft = 0;
        let initialBookedPlotIds = [];
        let loggedInTeamHead = null;
        let loggedInTeamHeadDisp = null;
        window.currentBookingIsPlot = true;

        let isEditDataLoading = false;

        let bookingId = $('#edit_booking_id').val();
        let currentPortal = window.location.pathname.split('/')[1] || 'admin';

        let apiToken = '';
        if (currentPortal === 'admin' || currentPortal === 'ceo' || currentPortal === 'director') {
            apiToken = localStorage.getItem('admin_token') || '';
        } else if (currentPortal === 'employee') {
            apiToken = localStorage.getItem('emp_token') || '';
        } else if (currentPortal === 'member') {
            apiToken = localStorage.getItem('mem_token') || localStorage.getItem('member_token') || '';
        }

        window.lastCadreEval = null;
        window.currentDeclMeta = {
            id: '',
            token_no: '',
            team_head: '',
            team_head_name: '',
            rows: [],
            cadre_discounts: []
        };
        let lastAutoCheckedCustKey = '';
        let autoDeclCheckTimer = null;

        $.ajaxSetup({
            headers: {
                'Authorization': 'Bearer ' + apiToken,
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            }
        });

        window.addEventListener('beforeunload', function() {
            if ($('#is_map_edited').val() === 'true' && finalSelectedPlots.length > 0) {
                finalSelectedPlots.forEach(p => {
                    if (!initialBookedPlotIds.includes(p.id)) {
                        let fd = new FormData();
                        fd.append('unit_id', p.id);
                        fd.append('action', 'release');
                        fetch('/api/v1/bookings/toggle-hold', {
                            method: 'POST',
                            headers: {
                                'Authorization': 'Bearer ' + apiToken,
                                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                            },
                            body: fd,
                            keepalive: true
                        });
                    }
                });
            }
        });

        window.extentManuallyEdited = false;

        window.toggleVillaAreaFields = function(isVilla, isInitialLoad = false) {
            if (isVilla) {
                $('.villa-area-field').slideDown();
                let reqVal = $('#total_area').val();
                if (!isInitialLoad && reqVal && (!$('#extent').val() || !window.extentManuallyEdited)) {
                    $('#extent').val(reqVal);
                }
            } else {
                $('.villa-area-field').slideUp();
                if (!isInitialLoad) {
                    $('#builtup_area, #carpet_area, #super_builtup_area, #extent').val('');
                    window.extentManuallyEdited = false;
                }
            }
        };

        $(document).on('input', '#total_area', function() {
            if ($('.villa-area-field').is(':visible') && !window.extentManuallyEdited) {
                $('#extent').val($(this).val());
            }
        });

        $(document).on('input', '#extent', function() {
            let val = $(this).val();
            window.extentManuallyEdited = (val !== '' && val !== $('#total_area').val());
        });

        // ==========================================
        // 7. AUTO-FILL DATA FOR EDIT MODE (FLAWLESS FIX)
        // ==========================================
        window.fetchEditData = function(id) {
            //console.log("[DEBUG] === fetchEditData called for Booking ID:", id, "===");
            Swal.fire({
                title: 'Loading Booking Data...',
                allowOutsideClick: false,
                didOpen: () => Swal.showLoading()
            });

            isEditDataLoading = true;

            $.get(`/api/v1/bookings/${id}/edit-data`, function(res) {
                //console.log("[DEBUG] API Response from edit-data:", res);
                if (!res.success) {
                    Swal.close();
                    return Swal.fire('Error', res.message || 'Failed to fetch data.', 'error');
                }

                let data = res.data;

                // 1. DATE FIX
                if (data.booking_date) {
                    let bDate = data.booking_date.substring(0, 10);
                    $('#booking_date').val(bDate);
                    //console.log("[DEBUG] Set Booking Date:", bDate);
                } else {
                    $('#booking_date').val(new Date().toISOString().split('T')[0]);
                }

                function setOption(selector, id, text) {
                    if (!id) return;
                    if ($(selector).find("option[value='" + id + "']").length === 0) {
                        $(selector).append(new Option(text, id, true, true));
                    }
                    $(selector).val(id).trigger('change.select2');
                    //console.log(`[DEBUG] setOption executed for ${selector} | ID: ${id} | Text: ${text}`);
                }

                // Core Details Setup
                setOption('#company_id', data.company_id, data.company?.company_name || 'Selected Company');
                setOption('#branch_id', data.branch_id || 'HO', data.branch?.branch_name || 'Head Office');
                setOption('#project_id', data.project_id, data.project?.project_name || 'Selected Project');
                setOption('#phase_id', data.phase_id, data.phase?.phase_name || 'Selected Phase');

                // 🔥 FIX 1: MULTIPLE CUSTOMERS FULL LIST FIX 🔥
                //console.log("[DEBUG] Fetching all customers for Company:", data.company_id);
                let allCustsToSelect = [];
                if (data.customer) allCustsToSelect.push(data.customer_id);
                if (data.co_applicants && Array.isArray(data.co_applicants)) {
                    data.co_applicants.forEach(c => allCustsToSelect.push(c.id));
                }

                let branchParam = data.branch_id || '';
                $.get(`/api/v1/bookings/customers?company_id=${data.company_id}&branch_id=${branchParam}&booking_id=${id}`,
                    function(res) {
                        let customersHtml = '';
                        if (res.success && res.data) {
                            res.data.forEach(c => {
                                let cCode = c.customer_code || c.customer_id;
                                let isSelected = allCustsToSelect.includes(c.id) ? 'selected' : '';
                                customersHtml +=
                                    `<option value="${c.id}" ${isSelected}>${c.customer_name} (${cCode})</option>`;
                            });
                        }
                        $('#customer_id').html(customersHtml).trigger('change.select2');
                        //console.log("[DEBUG] All Customers loaded and selected:", allCustsToSelect);
                    });

                // Booking Type & Areas
                if (data.booking_type) $('#booking_type').val(data.booking_type).trigger('change');
                if (data.total_area) $('#total_area').val(data.total_area);
                if (data.booking_type === 'token') $('#temp_plot').val(data.temp_plot);
                // Villa Area Fields Prefill
                $('#builtup_area').val(data.builtup_area ?? '');
                $('#carpet_area').val(data.carpet_area ?? '');
                $('#super_builtup_area').val(data.super_builtup_area ?? '');
                $('#extent').val((data.extent !== null && data.extent !== undefined && data.extent !== '') ?
                    data.extent : (data.total_area ?? ''));
                window.extentManuallyEdited = (data.extent !== null && data.extent !== undefined && data
                    .extent !== '' && String(data.extent) !== String(data.total_area));

                // Prevent auto-check from overriding loaded edit customer
                lastAutoCheckedCustKey = allCustsToSelect.join(',');

                // Financials & EMI Discount Recovery
                let baseVal = parseFloat(data.base_amount) || 0;
                let stdPctVal = parseFloat(data.std_discount_percent) || 0;
                let stdFlatVal = parseFloat(data.std_discount_amount) || 0;
                let totalDiscVal = parseFloat(data.discount_amount) || 0;
                let savedCadreOff = parseFloat(data.cadre_discount_amount) || 0;

                let companyDiscSaved = Math.max(0, totalDiscVal - savedCadreOff);
                let pFrac = stdPctVal / 100;
                let recoveredEmiDisc = (pFrac < 1)
                    ? Math.max(0, (companyDiscSaved - stdFlatVal - ((baseVal - stdFlatVal) * pFrac)) / (1 - pFrac))
                    : 0;
                window.currentEmiDiscount = Math.round(recoveredEmiDisc * 100) / 100;

                let preCadreSaved = Math.max(0, baseVal - companyDiscSaved);

                $('#std_discount_percent').val(stdPctVal);
                $('#std_discount_amount').val(stdFlatVal);
                $('#base_amount').val(baseVal.toFixed(2));
                $('#company_discount_disp').val(companyDiscSaved.toFixed(2));
                $('#company_discount_badge').text('Company Off: ₹' + companyDiscSaved.toFixed(2));
                $('#pre_cadre_net_badge').text('Pre-Cadre Net: ₹' + preCadreSaved.toFixed(2));
                $('#member_discount_disp').val(savedCadreOff.toFixed(2));
                $('#cadre_discount_amount').val(savedCadreOff.toFixed(2));
                $('#cadre_total_rupee_badge').text('Total Member Off: ₹' + savedCadreOff.toFixed(2));
                $('#discount_amount').val(totalDiscVal.toFixed(2));
                $('#net_payable').val((parseFloat(data.net_payable) || 0).toFixed(2));
                $('#downpayment_amount').val((parseFloat(data.downpayment_amount) || 0).toFixed(2));

                // CATEGORY & TYPE CASCADING FIX
                let firstUnit = (data.booking_units && data.booking_units.length > 0) ? data.booking_units[0]
                    .property_unit : null;

                if (data.phase_id) {
                    $.get(`/api/v1/property-dependencies/types/${data.phase_id}`, function(resTypes) {
                        let o = '<option value="">Select Type</option>';
                        let selectedTypeName = '';

                        if (resTypes.success && resTypes.data) {
                            resTypes.data.forEach(t => {
                                o += `<option value="${t.id}">${t.type_name}</option>`;
                                if (t.id == data.property_type_id) selectedTypeName = t
                                    .type_name.toLowerCase();
                            });
                        }
                        o +=
                            '<option value="mixed" class="text-primary fw-bold">Mixed Portfolio (Plot + Villa)</option>';
                        $('#property_type_id').html(o);

                        if (data.property_type_id) {
                            $('#property_type_id').val(data.property_type_id).trigger('change.select2');
                        }

                        let isVillaType = selectedTypeName.includes('villa') || selectedTypeName
                            .includes('house') || selectedTypeName.includes('duplex') ||
                            selectedTypeName.includes('simplex');
                        let isMixedType = data.property_type_id === 'mixed' || selectedTypeName
                            .includes('mixed');

                        // 🔥 NAYA: Set Plot/Villa Flag + Villa Area Fields on Load 🔥
                        window.currentBookingIsPlot = !(isVillaType || isMixedType);
                        window.toggleVillaAreaFields(isVillaType || isMixedType, true);

                        if (isMixedType) {
                            $('#lbl_primary_category').html(
                                'Plot Category <span class="text-danger">*</span>');
                            $('#villaCategoryWrapper').show();
                            $('#villa_category_id').attr('required', true);
                            $('#subTypeWrapper').show();
                            $('#property_sub_type_id').attr('required', true);

                            $.get(`/api/v1/property-dependencies/phase-categories/${data.phase_id}`,
                                function(res) {
                                    let o1 = '<option value="">Select Plot Category</option>';
                                    let o2 = '<option value="">Select Villa Category</option>';
                                    if (res.success && res.data) {
                                        res.data.forEach(c => {
                                            let catName = c.category_name.toLowerCase();
                                            if (catName.includes('simplex') || catName
                                                .includes('duplex') || catName.includes(
                                                    'villa')) o2 +=
                                                `<option value="${c.id}">${c.category_name}</option>`;
                                            else o1 +=
                                                `<option value="${c.id}">${c.category_name}</option>`;
                                        });
                                    }
                                    $('#property_category_id').html(o1);
                                    $('#villa_category_id').html(o2);

                                    if (data.property_category_id) $('#property_category_id').val(
                                        data.property_category_id).trigger('change.select2');
                                    if (firstUnit && ((firstUnit.entity_type || '').toLowerCase()
                                            .includes('villa'))) {
                                        $('#villa_category_id').val(firstUnit.property_category_id)
                                            .trigger('change.select2');
                                    }
                                });
                        } else {
                            $('#lbl_primary_category').html(
                                'Category <span class="text-danger">*</span>');
                            $('#villaCategoryWrapper').hide();
                            $('#villa_category_id').removeAttr('required');

                            if (isVillaType) {
                                $('#subTypeWrapper').show();
                                $('#property_sub_type_id').attr('required', true);
                            } else {
                                $('#subTypeWrapper').hide();
                                $('#property_sub_type_id').removeAttr('required');
                            }

                            $.get(`/api/v1/property-dependencies/categories/${data.property_type_id}`,
                                function(res) {
                                    let o = '<option value="">Select Category</option>';
                                    if (res.success && res.data) res.data.forEach(c => o +=
                                        `<option value="${c.id}">${c.category_name}</option>`);
                                    $('#property_category_id').html(o);
                                    if (data.property_category_id) $('#property_category_id').val(
                                        data.property_category_id).trigger('change.select2');
                                });
                        }

                        if (data.property_sub_type_id && data.property_category_id) {
                            $.get(`/api/v1/bookings/sub-types/${data.property_category_id}`, function(
                                res) {
                                let o = '<option value="">Select Subtype</option>';
                                if (res.success && res.data) res.data.forEach(s => o +=
                                    `<option value="${s.id}">${s.sub_type_name}</option>`);
                                $('#property_sub_type_id').html(o);
                                $('#property_sub_type_id').val(data.property_sub_type_id)
                                    .trigger('change.select2');
                            });
                        }
                    });
                }

              // 🔥 CADRE SACRIFICE & 1-TO-1 DECLARATION ASYNC RESTORE 🔥
                window.editBookingPassbookNo = data.passbook_no || '';
                let savedDeclId = data.declaration_form_id || (data.declaration_form ? data.declaration_form.id : '') || '';
                let savedDeclToken = data.declaration_token || (data.declaration_form ? data.declaration_form.token_no : '') || '';

                $('#applied_declaration_form_id').val(savedDeclId);
                $('#applied_declaration_token').val(savedDeclToken);
                window.currentDeclMeta.id = savedDeclId;
                window.currentDeclMeta.token_no = savedDeclToken;

                let renderSavedCadreSection = function() {
                    if (globalDesignations.length === 0) {
                        setTimeout(renderSavedCadreSection, 250);
                        return;
                    }

                    let isMember = (globalContext.is_member === true || globalContext.role_level === 'member' ||
                        (typeof globalContext.profile_id === 'string' && globalContext.profile_id.includes('-M/')));
                    let myProfileId = String(globalContext.profile_id || '');

                    let hasSavedBookingCadres = Array.isArray(data.cadre_discounts) && data.cadre_discounts.length > 0;
                    if (!hasSavedBookingCadres && !savedDeclId && !savedDeclToken) {
                        return;
                    }

                    $.get(`/api/v1/bookings/cadre-limits/${data.customer_id}?booking_id=${encodeURIComponent(bookingId || '')}&declaration_id=${encodeURIComponent(savedDeclId)}&token_no=${encodeURIComponent(savedDeclToken)}&profile_id=${encodeURIComponent(myProfileId)}`,
                        function(limitRes) {
                            if (limitRes && limitRes.success) {
                                window.cadreAllowedMembers = limitRes.allowed_members || [];
                                window.loggedInUserPos = limitRes.logged_in_position || 12;
                                let resolvedDeclId = limitRes.declaration_id || savedDeclId || '';
                                let resolvedToken = limitRes.token_no || savedDeclToken;
                                $('#applied_declaration_form_id').val(resolvedDeclId);
                                $('#applied_declaration_token').val(resolvedToken);
                                window.currentDeclMeta.id = resolvedDeclId;
                                window.currentDeclMeta.token_no = resolvedToken;
                                window.currentDeclMeta.team_head = limitRes.team_head || '';

                                $('#btnEditBookingDeclaration').show();
                                $('#declStatusBadge')
                                    .removeClass('bg-secondary-subtle text-secondary')
                                    .addClass('bg-success-subtle text-success border-success-subtle')
                                    .html(`<i class="fas fa-check-circle me-1"></i> Declaration: ${resolvedToken}`)
                                    .show();
                            }

                            let rowsToRender = [];
                            if (hasSavedBookingCadres) {
                                rowsToRender = data.cadre_discounts.map(sac => {
                                    let isDirect = (!sac.associate_member_id || !sac.member);
                                    return {
                                        member_id: isDirect ? 'DIRECT' : String(sac.member.member_id),
                                        member_name: isDirect ? 'Direct Cadre Sacrifice (No Member)' : sac.member.member_name,
                                        is_direct: isDirect,
                                        from_designation_id: sac.from_designation_id,
                                        to_designation_id: sac.to_designation_id,
                                        discount_type: sac.discount_type || 'both',
                                        discount_amount: parseFloat(sac.discount_amount || 0)
                                    };
                                });
                            } else if (limitRes && limitRes.success && Array.isArray(limitRes.saved_cadre_sacrifices) && limitRes.saved_cadre_sacrifices.length > 0) {
                                rowsToRender = limitRes.saved_cadre_sacrifices;
                            }

                            if (rowsToRender.length > 0 || (limitRes && limitRes.success && savedDeclToken)) {
                                $('#enableCadreDiscount').prop('checked', true);
                                $('#memberDiscountIdleNote').hide();
                                $('#cadreDiscountBox').slideDown();
                                $('#sacrificeRowsContainer').empty();

                                if (rowsToRender.length > 0) {
                                    rowsToRender.forEach(item => window.addSacrificeRow(item));
                                } else {
                                    window.addSacrificeRow();
                                }

                                // Recompute badges & overflow check without overwriting saved downpayment
                                let savedDp = $('#downpayment_amount').val();
                                calculateFinalMath();
                                $('#downpayment_amount').val(savedDp);
                            }
                        });
                };
                renderSavedCadreSection();
                // EMI PLAN FIX
                if (data.phase_id) {
                    $.get(`/api/v1/bookings/emi-plans/${data.phase_id}`, function(resEmi) {
                        let o = '<option value="">Select Option</option>';
                        if (resEmi.success && resEmi.data) {
                            loadedEmiPlans = resEmi.data;
                            resEmi.data.forEach(p => o +=
                                `<option value="${p.id}">${p.plan_name} (${p.emi_tenure} Months)</option>`
                            );
                        }
                        $('#emi_plan_id').html(o);

                        if (data.emi_plan_id || data.custom_emi_months) {
                            $('#customEmiToggle').prop('checked', true);
                            $('#customEmiWrapper').slideDown();
                            $('#btnViewEmiSchedule').slideDown();

                            let tenure = data.custom_emi_months || (data.emi_plan ? data.emi_plan
                                .emi_tenure : '');
                            $('#custom_emi_months').val(tenure);

                            if (data.emi_plan_id) {
                                $('#emi_plan_id').val(data.emi_plan_id).trigger('change.select2');
                            }
                        }
                    });
                }

                // Map Selected Plots
                let initialPlotNames = [];
                if (data.booking_units && data.booking_units.length > 0) {
                    data.booking_units.forEach(bu => {
                        let u = bu.property_unit;
                        if (u) {
                            initialPlotNames.push(u.unit_number);
                            initialBookedPlotIds.push(u.id);
                            finalSelectedPlots.push({
                                id: u.id,
                                unit_number: u.unit_number,
                                area_taken: bu.area_taken,
                                is_sliced: u.is_sliced,
                                db_record: u,
                                added_at: Date.now()
                            });
                            currentSelectedArea += parseFloat(bu.area_taken);
                        }
                    });
                    $('#selected_plots_text').val(initialPlotNames.join(' + '));
                    $('#booking_plot_data').val(JSON.stringify(finalSelectedPlots));
                }

                // Final Rate Autofetch & Autofill
                window.currentEmiDiscountPerSqft = data.emi_plan ?
                    (parseFloat(data.emi_plan.rate_discount_per_sqft) || 0) :
                    0;

                window.currentUnitRates = [];
                let savedFinalRates = [];

                if (data.booking_units && data.booking_units.length > 0) {
                    data.booking_units.forEach(bu => {
                        window.currentUnitRates.push({
                            unit: bu.property_unit ? bu.property_unit.unit_number : '',
                            original_rate: parseFloat(bu.rate_applied) || 0,
                            area_taken: parseFloat(bu.area_taken) || 0
                        });

                        if (bu.final_rate !== null && bu.final_rate !== undefined && bu.final_rate !==
                            '') {
                            let frStr = parseFloat(bu.final_rate).toFixed(2);
                            if (!savedFinalRates.includes(frStr)) savedFinalRates.push(frStr);
                        }
                    });
                }

                if (savedFinalRates.length > 0) {
                    $('#final_rate').val(savedFinalRates.join(' / '));
                } else if (window.currentUnitRates.length > 0) {
                    window.updateFinalRateDisplay();
                } else {
                    $('#final_rate').val('0.00');
                }

                setTimeout(() => {
                    isEditDataLoading = false;
                }, 1200);
                Swal.close();
            });
        };

        $(document).ready(function() {
            $('.select2-init').select2({
                width: '100%',
                placeholder: 'Select Option'
            });

            $('#btnBackToLedger').click(function(e) {
                e.preventDefault();
                let targetUrl = $(this).attr('href');
                if ($('#is_map_edited').val() === 'true' && finalSelectedPlots.length > 0) {
                    let releasePromises = [];
                    finalSelectedPlots.forEach(p => {
                        if (!initialBookedPlotIds.includes(p.id)) {
                            releasePromises.push($.post('/api/v1/bookings/toggle-hold', {
                                unit_id: p.id,
                                action: 'release'
                            }));
                        }
                    });
                    Promise.all(releasePromises).then(() => window.location.href = targetUrl).catch(() =>
                        window.location.href = targetUrl);
                } else {
                    window.location.href = targetUrl;
                }
            });

            $.get('/api/v1/context', function(res) {
                globalContext = res;
                let isGod = globalContext.is_god === true;
                let perms = globalContext.permissions || [];
                let hasDirect = isGod || perms.includes('bookings_add_direct');

                if (!hasDirect) $('#submitBtnText').html(
                    '<i class="fas fa-paper-plane me-2"></i> Update Request');
                else $('#submitBtnText').html('<i class="fas fa-check-circle me-2"></i> Update Booking');

                let isMember = (globalContext.is_member === true || globalContext.role_level === 'member' ||
                    (typeof globalContext.profile_id === 'string' && globalContext.profile_id.includes(
                        '-M/')));

               if (isMember) $('#companyDiscountCard').hide();
                else $('#companyDiscountCard').show();

                loadCompanies(globalContext);

                if (isMember) {
                    $.get(`/api/v1/declarations/get-upline-team-head?member_id=${globalContext.profile_id}`,
                        function(thRes) {
                            if (thRes.status === 'success') {
                                loggedInTeamHead = thRes.data.member_id;
                                loggedInTeamHeadDisp =
                                    `${thRes.data.member_name} (${thRes.data.member_id}) - ${thRes.data.company_name}`;
                            }
                        });
                }

                $.get('/api/v1/phases', function(phaseRes) {
                    if (phaseRes.success && phaseRes.data) allPhasesData = phaseRes.data;
                    loadActiveMembers(null, null);
                    if (typeof fetchEditData === "function" && typeof bookingId !== 'undefined' &&
                        bookingId) {
                        fetchEditData(bookingId);
                    }
                });
            });

            $('#btnResetForm').click(function() {
                if (finalSelectedPlots.length > 0) {
                    finalSelectedPlots.forEach(p => {
                        $.post('/api/v1/bookings/toggle-hold', {
                            unit_id: p.id,
                            action: 'release'
                        });
                    });
                    finalSelectedPlots = [];
                    currentSelectedArea = 0;
                    updateMapUI();
                    $('#selected_plots_text').val('');
                    $('#booking_plot_data').val('');
                    $('#base_amount').val('0.00');
                    window.currentUnitRates = [];
                    window.currentEmiDiscountPerSqft = 0;
                    $('#final_rate').val('0.00');
                    $('#priceBreakdownBox').slideUp();
                }
                $('#bookingWizardForm')[0].reset();
                $('.select2-init').val('').trigger('change.select2');
                $('#customEmiWrapper, #btnViewEmiSchedule').slideUp();
                $('#emi_plan_id').prop('required', false).prop('disabled', false);
                window.extentManuallyEdited = false;
                window.toggleVillaAreaFields(false);
                resetMemberDiscountSection();
                lastAutoCheckedCustKey = '';
                calculateFinalMath();
            });

            window.clearSelectedMapPlots = function() {
                if (isEditDataLoading) return;
                if (finalSelectedPlots.length > 0) {
                    finalSelectedPlots.forEach(p => {
                        if (!initialBookedPlotIds.includes(p.id)) {
                            $.post('/api/v1/bookings/toggle-hold', {
                                unit_id: p.id,
                                action: 'release'
                            });
                        }
                    });
                    finalSelectedPlots = [];
                    currentSelectedArea = 0;
                    $('#selected_plots_text').val('');
                    $('#booking_plot_data').val('');
                    $('#base_amount').val('0.00');
                    window.currentUnitRates = [];
                    window.currentEmiDiscountPerSqft = 0;
                    $('#final_rate').val('0.00');
                    window.currentEmiDiscount = 0;
                    $('#priceBreakdownBox').slideUp();
                    updateMapUI();
                    calculateFinalMath();
                }
            };

            // Company Change
            $('#company_id').on('change', function() {
                clearSelectedMapPlots();
                if (isEditDataLoading) return;
                let id = $(this).val();
                $('#branch_id, #project_id, #phase_id, #property_type_id, #property_category_id, #villa_category_id, #property_sub_type_id')
                    .html('<option value="">Select Option</option>').trigger('change.select2');
                $('#subTypeWrapper, #villaCategoryWrapper').slideUp();
                if (id) {
                    loadBranches(id);
                    loadCustomers(id, '');
                }
            });

            // Branch Change
            $('#branch_id').on('change', function() {
                clearSelectedMapPlots();
                if (isEditDataLoading) return;
                let cId = $('#company_id').val();
                let bId = $(this).val();
                $('#project_id, #phase_id, #property_type_id, #property_category_id, #villa_category_id, #property_sub_type_id')
                    .html('<option value="">Select Option</option>').trigger('change.select2');
                $('#subTypeWrapper, #villaCategoryWrapper').slideUp();
                if (cId && bId) {
                    let apiParam = (bId === 'HO') ? 'null' : bId;
                    $.get(`/api/v1/projects/get-by-branch/${apiParam}?company_id=${cId}`, function(res) {
                        let o = '<option value="">Select Project</option>';
                        if (res.data) res.data.forEach(p => o +=
                            `<option value="${p.id}">${p.project_name}</option>`);
                        $('#project_id').html(o);
                    });
                    loadCustomers(cId, (bId === 'HO') ? '' : bId);
                    loadActiveMembers(cId, (bId === 'HO') ? '' : bId);
                }
            });

            // Project Change
            $('#project_id').on('change', function() {
                clearSelectedMapPlots();
                if (isEditDataLoading) return;
                $('#phase_id, #property_type_id, #property_category_id, #villa_category_id, #property_sub_type_id')
                    .html('<option value="">Select Option</option>').trigger('change.select2');
                $('#subTypeWrapper, #villaCategoryWrapper').slideUp();
                if ($(this).val()) filterAndLoadPhases($('#company_id').val(), $('#branch_id').val(), $(
                    this).val());
            });

            $('#phase_id').on('change', function() {
                clearSelectedMapPlots();
                if (isEditDataLoading) return;
                $('#property_type_id, #property_category_id, #villa_category_id, #property_sub_type_id')
                    .html('<option value="">Select Option</option>').trigger('change.select2');
                $('#subTypeWrapper, #villaCategoryWrapper').slideUp();
                let pId = $(this).val();
                if (pId) {
                    loadEmiPlans(pId);
                    $.get(`/api/v1/property-dependencies/types/${pId}`, function(res) {
                        let o = '<option value="">Select Type</option>';
                        if (res.success && res.data) res.data.forEach(t => o +=
                            `<option value="${t.id}">${t.type_name}</option>`);
                        o +=
                            '<option value="mixed" class="text-primary fw-bold">Mixed Portfolio (Plot + Villa)</option>';
                        $('#property_type_id').html(o).trigger('change.select2');
                    });
                } else {
                    $('#emi_plan_id').html('<option value="">Select EMI Plan (Optional)</option>');
                }
            });

            $('#property_type_id').on('change', function() {
                clearSelectedMapPlots();
                if (isEditDataLoading) return;
                let tId = $(this).val();
                let typeText = $(this).find('option:selected').text().toLowerCase();
                $('#property_category_id, #villa_category_id, #property_sub_type_id').html(
                    '<option value="">Select Option</option>').trigger('change.select2');


                // 🔥 NAYA: SMART PROPERTY DETECTION + VILLA AREA FIELDS 🔥
                let isVillaOrMixed = typeText.includes('mixed') || typeText.includes('villa') || typeText
                    .includes('house') || typeText.includes('duplex') || typeText.includes('simplex');
                window.currentBookingIsPlot = !isVillaOrMixed;
                window.toggleVillaAreaFields(isVillaOrMixed);

                if (typeText.includes('mixed')) {
                    $('#lbl_primary_category').html('Plot Category <span class="text-danger">*</span>');
                    $('#villaCategoryWrapper').slideDown();
                    $('#villa_category_id').attr('required', true);
                    $('#subTypeWrapper').slideDown();
                    $('#property_sub_type_id').attr('required', true);

                    let phaseId = $('#phase_id').val();
                    $.get(`/api/v1/property-dependencies/phase-categories/${phaseId}`, function(res) {
                        let o1 = '<option value="">Select Plot Category</option>';
                        let o2 = '<option value="">Select Villa Category</option>';
                        if (res.success && res.data) {
                            res.data.forEach(c => {
                                let catName = c.category_name.toLowerCase();
                                if (catName.includes('simplex') || catName.includes(
                                        'duplex') || catName.includes('villa')) o2 +=
                                    `<option value="${c.id}">${c.category_name}</option>`;
                                else o1 +=
                                    `<option value="${c.id}">${c.category_name}</option>`;
                            });
                        }
                        $('#property_category_id').html(o1);
                        $('#villa_category_id').html(o2);
                    });
                } else {
                    $('#lbl_primary_category').html('Category <span class="text-danger">*</span>');
                    $('#villaCategoryWrapper').slideUp();
                    $('#villa_category_id').removeAttr('required');

                    if (typeText.includes('villa') || typeText.includes('house')) {
                        $('#subTypeWrapper').slideDown();
                        $('#property_sub_type_id').attr('required', true);
                    } else {
                        $('#subTypeWrapper').slideUp();
                        $('#property_sub_type_id').removeAttr('required');
                    }

                    if (tId) {
                        $.get(`/api/v1/property-dependencies/categories/${tId}`, function(res) {
                            let o = '<option value="">Select Category</option>';
                            if (res.success && res.data) res.data.forEach(c => o +=
                                `<option value="${c.id}">${c.category_name}</option>`);
                            $('#property_category_id').html(o).trigger('change.select2');
                        });
                    }
                }
            });

            $('#property_category_id, #villa_category_id').on('change', function() {
                if (isEditDataLoading) return;
                $('#property_sub_type_id').html('<option value="">Select Option</option>').trigger(
                    'change.select2');
                let catId = $(this).val();
                let typeText = $('#property_type_id').find('option:selected').text().toLowerCase();
                let isMixed = typeText.includes('mixed');
                let isThisVillaCat = $(this).attr('id') === 'villa_category_id';
                let isVillaType = typeText.includes('villa') || typeText.includes('house');

                if ((isMixed && isThisVillaCat && catId) || (!isMixed && isVillaType && catId)) {
                    $.get(`/api/v1/bookings/sub-types/${catId}`, function(res) {
                        let o = '<option value="">Select Villa Subtype</option>';
                        if (res.success && res.data) res.data.forEach(s => o +=
                            `<option value="${s.id}">${s.sub_type_name}</option>`);
                        $('#property_sub_type_id').html(o).trigger('change.select2');
                    });
                }
            });

            $('#emi_plan_id').on('change', function(e) {
                let planId = $(this).val();
                let dpAmount = 0;
                if (planId && loadedEmiPlans.length > 0) {
                    let plan = loadedEmiPlans.find(p => p.id == planId);
                    if (plan) {
                        window.currentEmiDpPercent = parseFloat(plan.downpayment_percentage) || 0;
                        window.currentEmiDiscountPerSqft = parseFloat(plan.rate_discount_per_sqft) || 0;
                        let netPayable = parseFloat($('#net_payable').val()) || 0;
                        dpAmount = (netPayable * window.currentEmiDpPercent) / 100;
                    }
                } else {
                    window.currentEmiDpPercent = 0;
                    window.currentEmiDiscountPerSqft = 0;
                }

                if (!isEditDataLoading && e.originalEvent) {
                    $('#downpayment_amount').val(dpAmount.toFixed(2));
                }
                if (e.originalEvent && finalSelectedPlots.length > 0 && $('#booking_type').val() ===
                    'allotment') fetchLivePrice(true);
            });

            $('#customEmiToggle').on('change', function() {
                if ($(this).is(':checked')) {
                    $('#customEmiWrapper').slideDown();
                    $('#btnViewEmiSchedule').slideDown();
                    $('#emi_plan_id').prop('required', true);
                } else {
                    $('#customEmiWrapper').slideUp();
                    $('#custom_emi_months').val('');
                    $('#emi_plan_id').prop('required', false).val('').trigger('change.select2');
                    $('#downpayment_amount').val('0.00');
                    if (finalSelectedPlots.length > 0 && !isEditDataLoading) fetchLivePrice(true);
                }
            });

            let emiTypingTimer;
            $('#custom_emi_months').on('input', function() {
                let months = parseInt($(this).val());
                let newPlanId = '';
                if (months && months > 0) {
                    let matchedPlan = loadedEmiPlans.find(p => months >= p.tenure_from && months <= p
                        .tenure_to);
                    if (matchedPlan) newPlanId = matchedPlan.id;
                }
                if ($('#emi_plan_id').val() != newPlanId) {
                    $('#emi_plan_id').val(newPlanId).trigger('change');
                    clearTimeout(emiTypingTimer);
                    emiTypingTimer = setTimeout(() => {
                        if (finalSelectedPlots.length > 0 && $('#booking_type').val() ===
                            'allotment') fetchLivePrice(false);
                    }, 800);
                }
            });

            $('#btnViewEmiSchedule').click(function() {
                let months = parseInt($('#custom_emi_months').val());
                let netPayable = parseFloat($('#net_payable').val()) || 0;
                let downpayment = parseFloat($('#downpayment_amount').val()) || 0;
                let bookingDate = $('#booking_date').val();

                if (!months || months <= 0) return Swal.fire('Wait!',
                    'Please enter a valid number of months.', 'warning');
                if (netPayable <= 0) return Swal.fire('Wait!',
                    'Net payable amount is zero. Please complete map slicing first.', 'warning');
                if (downpayment >= netPayable) return Swal.fire('Wait!',
                    'Downpayment cannot be greater than or equal to Net Payable.', 'warning');
                if (!bookingDate) return Swal.fire('Wait!', 'Please select a Booking Date.', 'warning');

                let emiPrincipal = netPayable - downpayment;
                let emiAmount = (emiPrincipal / months).toFixed(2);

                $('#modal_net_payable').text('₹' + netPayable.toFixed(2));
                $('#modal_tenure').text(months + ' Months');
                $('#modal_emi_amount').text('₹' + emiAmount);

                let html = '';
                if (downpayment > 0) {
                    html +=
                        `<tr class="table-success"><td class="fw-bold text-success">DP</td><td><span class="badge bg-success text-white border">Downpayment (Upfront)</span></td><td class="text-end pe-4 fw-bold text-success">₹${downpayment.toFixed(2)}</td></tr>`;
                }

                let bDateObj = new Date(bookingDate);
                for (let i = 1; i <= months; i++) {
                    let d = new Date(bDateObj.getFullYear(), bDateObj.getMonth() + i, bDateObj.getDate());
                    let dateStr = d.toLocaleDateString('en-IN', {
                        day: '2-digit',
                        month: 'short',
                        year: 'numeric'
                    });
                    html +=
                        `<tr><td class="fw-bold text-muted">${i}</td><td><span class="badge bg-light text-dark border"><i class="fas fa-clock text-secondary"></i> ${dateStr}</span></td><td class="text-end pe-4 fw-bold text-danger">₹${emiAmount}</td></tr>`;
                }
                $('#emiScheduleBody').html(html);
                $('#emiScheduleModal').modal('show');
            });

            $('#phase_id, #total_area, #booking_type').on('change input', function() {
                let p = $('#phase_id').val();
                let a = $('#total_area').val();
                let t = $('#booking_type').val();
                if (p && a > 0 && t === 'allotment') $('#btnOpenMap').prop('disabled', false);
                else $('#btnOpenMap').prop('disabled', true);
            });

            $('#booking_type').on('change', function() {
                if ($(this).val() === 'token') {
                    $('#selected_plots_text').val('Token Booking - No Map Required');
                    $('#multiLocationWrapper').hide();
                    $('#tempPlotWrapper').slideDown();

                    $('#temp_plot').removeAttr('required');
                    $('#total_area').removeAttr('required');

                    $('#base_amount').removeAttr('readonly').removeClass('bg-light').addClass(
                        'border-primary').attr('placeholder', 'Enter Approx Total Value (Optional)');
                    $('#base_amount').removeAttr('min').removeAttr('required');

                    $('#btnOpenMap').prop('disabled', true).hide();
                } else {
                    $('#base_amount').attr('readonly', true).addClass('bg-light').removeClass(
                        'border-primary');
                    $('#base_amount').attr('min', '1').attr('required', true);

                    let names = finalSelectedPlots.map(p => p.unit_number).join(', ');
                    $('#selected_plots_text').val(names);
                    $('#tempPlotWrapper').hide();

                    $('#temp_plot').removeAttr('required').val('');
                    $('#total_area').attr('required', true);

                    $('#multiLocationWrapper').show();
                    $('#btnOpenMap').show();
                }
                if (!isEditDataLoading) calculateFinalMath();
            });

            $('#std_discount_percent, #std_discount_amount, #base_amount').on('input', function() {
                calculateFinalMath();
            });

        window.resetMemberDiscountSection = function() {
                $('#enableCadreDiscount').prop('checked', false);
                $('#cadreDiscountBox').slideUp();
                $('#memberDiscountIdleNote').show();
                $('#btnEditBookingDeclaration').hide();
                $('#declStatusBadge').hide().text('');
                $('#cadreOverflowBanner').hide();
                $('#sacrificeRowsContainer').empty();
                $('#applied_declaration_form_id').val('');
                $('#applied_declaration_token').val('');
                $('#cadre_discount_amount').val('0');
                $('#cadre_discount_percentage').val('0 %');
                window.cadreAllowedMembers = [];
                window.lastCadreEval = null;
                window.currentDeclMeta = { id: '', token_no: '', team_head: '', team_head_name: '', rows: [], cadre_discounts: [] };
            };

            window.loadCadreLimits = function(custId, token, autoPopulateSaved = true, silent = false, declId = '') {
                if (!silent) {
                    Swal.fire({ title: 'Loading Declaration & Hierarchy...', allowOutsideClick: false, didOpen: () => Swal.showLoading() });
                }

                let targetDeclId = declId || $('#applied_declaration_form_id').val() || '';
                return $.get(`/api/v1/bookings/cadre-limits/${custId}?booking_id=${encodeURIComponent(bookingId || '')}&declaration_id=${encodeURIComponent(targetDeclId)}&token_no=${encodeURIComponent(token || '')}&profile_id=${encodeURIComponent(globalContext.profile_id || '')}`,
                    function(limitRes) {
                        if (!silent) Swal.close();
                        if (limitRes.success) {
                            window.cadreAllowedMembers = limitRes.allowed_members || [];
                            window.loggedInUserPos = limitRes.logged_in_position || 12;
                            let resolvedDeclId = limitRes.declaration_id || targetDeclId || '';
                            let resolvedToken = limitRes.token_no || token || '';
                            $('#applied_declaration_form_id').val(resolvedDeclId);
                            $('#applied_declaration_token').val(resolvedToken);
                            window.currentDeclMeta.id = resolvedDeclId;
                            window.currentDeclMeta.token_no = resolvedToken;
                            window.currentDeclMeta.team_head = limitRes.team_head || window.currentDeclMeta.team_head || '';

                            $('#enableCadreDiscount').prop('checked', true);
                            $('#memberDiscountIdleNote').hide();
                            $('#cadreDiscountBox').slideDown();
                            $('#btnEditBookingDeclaration').show();
                            $('#declStatusBadge')
                                .removeClass('bg-secondary-subtle text-secondary')
                                .addClass('bg-success-subtle text-success border-success-subtle')
                                .html(`<i class="fas fa-check-circle me-1"></i> Declaration: ${resolvedToken}`)
                                .show();

                            if (autoPopulateSaved) {
                                $('#sacrificeRowsContainer').empty();
                                let savedList = Array.isArray(limitRes.saved_cadre_sacrifices) ? limitRes.saved_cadre_sacrifices : [];
                                if (savedList.length > 0) {
                                    savedList.forEach(s => window.addSacrificeRow(s));
                                } else {
                                    window.addSacrificeRow();
                                }
                            } else if ($('#sacrificeRowsContainer').children().length === 0) {
                                window.addSacrificeRow();
                            }

                            window.calculateMultiDiscount();
                        } else if (!silent) {
                            $('#enableCadreDiscount').prop('checked', false);
                            Swal.fire('Error', limitRes.message, 'error');
                        }
                    }).fail(function() {
                        if (!silent) {
                            Swal.close();
                            $('#enableCadreDiscount').prop('checked', false);
                            Swal.fire('Error', 'Unable to load declaration limits.', 'error');
                        }
                    });
            };

            window.openBookingDeclarationModal = function(prefillMeta = null) {
                let custIds = $('#customer_id').val();
                if (!custIds || custIds.length === 0) {
                    return Swal.fire('Wait!', 'Please select at least one Customer first!', 'warning');
                }
                let custIdString = Array.isArray(custIds) ? custIds.join(',') : String(custIds);
                let primaryCustId = Array.isArray(custIds) ? custIds[0] : custIds;
                let meta = prefillMeta || window.currentDeclMeta || {};

                let typeTextCheck = $('#property_type_id').find('option:selected').text().toLowerCase();
                window.currentBookingIsPlot = !(typeTextCheck.includes('mixed') || typeTextCheck.includes('villa') ||
                    typeTextCheck.includes('house') || typeTextCheck.includes('duplex') || typeTextCheck.includes('simplex'));

                let preCadreNet = computeCurrentPreCadreNet();
                let tempBkgInfo = preCadreNet > 0 ? {
                    booking_number: 'Edit Booking #' + (bookingId || ''),
                    pre_cadre_net: preCadreNet,
                    total_paid_principal: 0
                } : null;

                UnifiedDeclModal.open({
                    title: '<i class="fas fa-sitemap me-2"></i> Declaration Form &amp; Cadre Sacrifice',
                    bookingId: bookingId || '',
                    pbNo: window.editBookingPassbookNo || '',
                    declarationId: meta.id || $('#applied_declaration_form_id').val() || '',
                    tokenNo: meta.token_no || $('#applied_declaration_token').val() || '',
                    companyId: $('#company_id').val() || '',
                    branchId: ($('#branch_id').val() === 'HO' ? '' : ($('#branch_id').val() || '')),
                    customerIds: custIdString,
                    teamHeadId: meta.team_head || '',
                    teamHeadName: meta.team_head_name || '',
                    existingRows: meta.rows || [],
                    activeBooking: tempBkgInfo,
                    isPlotOnly: !!window.currentBookingIsPlot,
                    syncExistingBooking: false,
                    onSaved: function(saveRes) {
                        $('#applied_declaration_form_id').val(saveRes.declaration_id || '');
                        $('#applied_declaration_token').val(saveRes.token_no);
                        window.currentDeclMeta.id = saveRes.declaration_id || window.currentDeclMeta.id;
                        window.currentDeclMeta.token_no = saveRes.token_no;
                        lastAutoCheckedCustKey = custIdString;
                        Swal.fire({
                            toast: true,
                            position: 'top-end',
                            icon: 'success',
                            title: 'Declaration Updated & Applied!',
                            showConfirmButton: false,
                            timer: 2500
                        });
                        window.loadCadreLimits(primaryCustId, saveRes.token_no, true, true, saveRes.declaration_id || '');
                    }
                });
            };

            $('#btnEditBookingDeclaration').off('click').on('click', function() {
                let custIds = $('#customer_id').val();
                if (!custIds || custIds.length === 0) return;
                let custIdString = Array.isArray(custIds) ? custIds.join(',') : String(custIds);

                $.get(`/api/v1/bookings/check-declaration/${custIdString}?booking_id=${encodeURIComponent(bookingId || '')}&profile_id=${encodeURIComponent(globalContext.profile_id || '')}`, function(res) {
                    if (res && res.success && res.has_declaration && res.forms && res.forms.length > 0) {
                        let appliedId = $('#applied_declaration_form_id').val();
                        let appliedToken = $('#applied_declaration_token').val();
                        let matchedForm = res.forms.find(f => (appliedId && String(f.id) === String(appliedId)) || f.token_no === appliedToken) || res.forms[0];
                        window.currentDeclMeta = {
                            id: matchedForm.id || '',
                            token_no: matchedForm.token_no || '',
                            team_head: res.team_head || '',
                            team_head_name: res.team_head_name || '',
                            rows: matchedForm.rows || [],
                            cadre_discounts: matchedForm.cadre_discounts || []
                        };
                        window.openBookingDeclarationModal(window.currentDeclMeta);
                    } else {
                        window.openBookingDeclarationModal({ team_head: res.team_head || '', team_head_name: res.team_head_name || '', rows: [] });
                    }
                });
            });

            // Customer change after initial load -> Auto-check Declaration
            $(document).on('change', '#customer_id', function() {
                if (isEditDataLoading) return;
                clearTimeout(autoDeclCheckTimer);
                autoDeclCheckTimer = setTimeout(function() {
                    let custIds = $('#customer_id').val();
                    if (!custIds || custIds.length === 0) {
                        lastAutoCheckedCustKey = '';
                        window.resetMemberDiscountSection();
                        calculateFinalMath();
                        return;
                    }

                    let custIdString = Array.isArray(custIds) ? custIds.join(',') : String(custIds);
                    if (custIdString === lastAutoCheckedCustKey) return;
                    lastAutoCheckedCustKey = custIdString;

                    let primaryCustId = Array.isArray(custIds) ? custIds[0] : custIds;

                    $.get(`/api/v1/bookings/check-declaration/${custIdString}?booking_id=${encodeURIComponent(bookingId || '')}&profile_id=${encodeURIComponent(globalContext.profile_id || '')}`,
                        function(res) {
                            if (res && res.success && res.has_declaration && res.forms && res.forms.length > 0) {
                                let targetToken = res.latest_token || res.forms[0].token_no;
                                let targetForm = res.forms.find(f => f.token_no === targetToken) || res.forms[0];
                                window.currentDeclMeta = {
                                    id: targetForm.id || '',
                                    token_no: targetForm.token_no || '',
                                    team_head: res.team_head || '',
                                    team_head_name: res.team_head_name || '',
                                    rows: targetForm.rows || [],
                                    cadre_discounts: targetForm.cadre_discounts || []
                                };
                                window.loadCadreLimits(primaryCustId, targetForm.token_no, true, true, targetForm.id || '');
                            } else {
                                window.resetMemberDiscountSection();
                                window.currentDeclMeta.team_head = (res && res.team_head) ? res.team_head : '';
                                window.currentDeclMeta.team_head_name = (res && res.team_head_name) ? res.team_head_name : '';
                                calculateFinalMath();
                            }
                        });
                }, 250);
            });

            // Manual Toggle Switch
            $('#enableCadreDiscount').off('change').on('change', function() {
                if (!$(this).is(':checked')) {
                    $('#cadreDiscountBox').slideUp();
                    $('#memberDiscountIdleNote').show();
                    $('#cadreOverflowBanner').hide();
                    $('#sacrificeRowsContainer').empty();
                    $('#cadre_discount_percentage').val('0 %');
                    $('#cadre_discount_amount').val('0');
                    window.lastCadreEval = null;
                    calculateFinalMath();
                    return;
                }

                let custIds = $('#customer_id').val();
                if (!custIds || custIds.length === 0) {
                    $(this).prop('checked', false);
                    return Swal.fire('Wait!', 'Please select at least one Customer first!', 'warning');
                }

                let custIdString = Array.isArray(custIds) ? custIds.join(',') : String(custIds);
                let primaryCustId = Array.isArray(custIds) ? custIds[0] : custIds;

                $.get(`/api/v1/bookings/check-declaration/${custIdString}?booking_id=${encodeURIComponent(bookingId || '')}&profile_id=${encodeURIComponent(globalContext.profile_id || '')}`,
                    function(res) {
                        if (res && res.success && res.has_declaration && res.forms && res.forms.length > 0) {
                            let f0 = res.forms.find(f => f.token_no === res.latest_token) || res.forms[0];
                            window.currentDeclMeta = { id: f0.id, token_no: f0.token_no, team_head: res.team_head, team_head_name: res.team_head_name, rows: f0.rows || [], cadre_discounts: f0.cadre_discounts || [] };
                            window.loadCadreLimits(primaryCustId, f0.token_no, true, false, f0.id || '');
                        } else {
                            window.openBookingDeclarationModal({ team_head: res.team_head || '', team_head_name: res.team_head_name || '', rows: [] });
                        }
                    }).fail(function() {
                        $('#enableCadreDiscount').prop('checked', false);
                        Swal.fire('Error', 'Network connection failed!', 'error');
                    });
            });

            $('#btnPreviewBooking').click(function() {
                if (!$('#bookingWizardForm')[0].checkValidity()) {
                    $('#bookingWizardForm')[0].reportValidity();
                    return;
                }

                let custIds = $('#customer_id').val();
                if (!custIds || custIds.length === 0) return Swal.fire('Error',
                    'Please select at least one Customer!', 'error');
                if ($('#booking_type').val() === 'allotment' && !$('#booking_plot_data').val()) return Swal
                    .fire('Error', 'Please select plots from the map first!', 'error');

                let bDate = $('#booking_date').val();
                let compBranch = $('#company_id option:selected').text() + ' - ' + ($('#branch_id').val() ?
                    $('#branch_id option:selected').text() : 'Head Office');
                let custNames = [];
                $('#customer_id option:selected').each(function() {
                    custNames.push($(this).text());
                });
                let phaseProj = $('#project_id option:selected').text() + ' / ' + $(
                    '#phase_id option:selected').text();
                let propDetails = $('#property_type_id option:selected').text() + ' (' + $(
                    '#property_category_id option:selected').text() + ')';

                $('#conf_date').text(bDate);
                $('#conf_company_branch').text(compBranch);
                $('#conf_customer').html(custNames.join('<br>'));
                $('#conf_phase_project').text(phaseProj);
                $('#conf_property_details').text(propDetails);
                $('#conf_area').text($('#total_area').val() + ' SqFt');

                if ($('.villa-area-field').is(':visible')) {
                    let bArea = $('#builtup_area').val() || '-';
                    let cArea = $('#carpet_area').val() || '-';
                    let sbArea = $('#super_builtup_area').val() || '-';
                    let extVal = $('#extent').val() || '-';
                    $('#conf_villa_areas').text(
                        `Built-up: ${bArea} | Carpet: ${cArea} | Super Built-up: ${sbArea} | Extent: ${extVal}`
                    );
                    $('#conf_villa_areas_box').show();
                } else {
                    $('#conf_villa_areas_box').hide();
                }

                if ($('#booking_type').val() === 'token') $('#conf_plots').text('Token Advance: ' + $(
                    '#temp_plot').val());
                else $('#conf_plots').text($('#selected_plots_text').val());

                $('#conf_booking_type').text($('#booking_type option:selected').text());
                $('#conf_emi_plan').text($('#emi_plan_id').val() ? $('#emi_plan_id option:selected')
                    .text() : 'No EMI (Full Payment)');
                $('#conf_base_amount').text('₹ ' + $('#base_amount').val());
                $('#conf_final_rate').text('₹ ' + ($('#final_rate').val() || '0.00') + ' / SqFt');
                $('#conf_std_discount').text(
                    '₹ ' + ($('#company_discount_disp').val() || '0.00') +
                    ' (' + ($('#std_discount_percent').val() || '0') + '% + ₹' + ($('#std_discount_amount').val() || '0') + ')'
                );
                $('#conf_cadre_discount').text(
                    '₹ ' + ($('#member_discount_disp').val() || '0.00') +
                    ' [' + ($('#cadre_discount_percentage').val() || '0 %') + ']'
                );
                $('#conf_total_discount').text('₹ ' + $('#discount_amount').val());

                let netPayable = parseFloat($('#net_payable').val()) || 0;
                let bookingType = $('#booking_type').val();
                let isEmiOn = $('#customEmiToggle').is(':checked');

                $('#conf_net_payable').text('₹ ' + netPayable.toFixed(2));

                if (bookingType === 'token') {
                    $('#conf_dp_amount').parent().removeClass('d-flex').addClass('d-none');
                    $('#conf_left_payable').parent().removeClass('d-flex').addClass('d-none');
                } else if (bookingType === 'allotment') {
                    $('#conf_dp_amount').parent().removeClass('d-none').addClass('d-flex');
                    $('#conf_left_payable').parent().removeClass('d-none').addClass('d-flex');
                    if (isEmiOn) {
                        let dpAmount = parseFloat($('#downpayment_amount').val()) || 0;
                        let leftBalance = netPayable - dpAmount;
                        $('#conf_dp_amount').siblings('span.text-muted').text('Downpayment (To Pay Now):');
                        $('#conf_dp_amount').text('₹ ' + dpAmount.toFixed(2));
                        $('#conf_left_payable').text('₹ ' + leftBalance.toFixed(2));
                    } else {
                        $('#conf_dp_amount').siblings('span.text-muted').text('Full Amount (To Pay Now):');
                        $('#conf_dp_amount').text('₹ ' + netPayable.toFixed(2));
                        $('#conf_left_payable').text('₹ 0.00');
                    }
                }

                if ($('#enableCadreDiscount').is(':checked') && $('.sacrifice-row').not('.d-none').length >
                    0) {
                    let cadreHtml = '';
                    $('.sacrifice-row').not('.d-none').each(function() {
                        let mName = $(this).find('.sac-member option:selected').text();
                        let dFrom = $(this).find('.sac-from option:selected').text();
                        let dTo = $(this).find('.sac-to option:selected').text();
                        let type = $(this).find('.sac-type option:selected').text();
                        if ($(this).find('.sac-member').val()) {
                            let amtVal = parseFloat($(this).find('.sac-amount').val()) || 0;
                            let modeTxt = amtVal > 0 ? ` | Flat ₹${amtVal.toFixed(2)}` : ' | Cadre %';
                            cadreHtml +=
                                `<li class="list-group-item px-2 py-1"><i class="fas fa-user-check text-success me-2"></i><b>${mName}</b>: Sacrificed from ${dFrom} to ${dTo} (${type}${modeTxt})</li>`;
                        }
                    });
                    if (cadreHtml !== '') {
                        $('#conf_cadre_list').html(cadreHtml);
                        $('#conf_cadre_box').show();
                    } else {
                        $('#conf_cadre_box').hide();
                    }
                } else {
                    $('#conf_cadre_box').hide();
                }

                $('#bookingConfirmationModal').modal('show');
            });

            $('#btnFinalSaveBooking').off('click').on('click', function() {
                let hasExpired = false;
                let nowTime = Date.now();
                finalSelectedPlots.forEach(p => {
                    if (!initialBookedPlotIds.includes(p.id) && p.added_at) {
                        if (nowTime - p.added_at > 300000) {
                            hasExpired = true;
                        }
                    }
                });
                if (hasExpired) {
                    $('#bookingConfirmationModal').modal('hide');
                    return Swal.fire('Session Expired!',
                        'Aapka plot 5min se adhik time lene ke karan release ho gaya hai.', 'error');
                }

                let btn = $(this);
                let originalText = btn.html();
                btn.prop('disabled', true).html(
                    '<i class="fas fa-spinner fa-spin me-1"></i> Saving Data...');

                let formData = $('#bookingWizardForm').serializeArray();
                if (typeof bookingId !== 'undefined' && bookingId) formData.push({
                    name: '_method',
                    value: 'PUT'
                });

                if (window.lastCadreEval && window.lastCadreEval.has_overflow) {
                    $('#bookingConfirmationModal').modal('hide');
                    openCadreOverflowModal();
                    return;
                }

                let sacrifices = collectSacrificeRowsFromUI();
                formData.push({
                    name: 'cadre_sacrifices_data',
                    value: JSON.stringify(sacrifices)
                });

                let submitUrl = (typeof bookingId !== 'undefined' && bookingId) ?
                    `/api/v1/bookings/${bookingId}` : '/api/v1/bookings/store';

                $.post(submitUrl, $.param(formData), function(res) {
                    if (res.success) {
                        finalSelectedPlots = [];
                        $('#is_map_edited').val('false');
                        $('#bookingConfirmationModal').modal('hide');

                        let bookingType = $('#booking_type').val();
                        let dpAmount = parseFloat($('#downpayment_amount').val()) || 0;
                        let netPayable = parseFloat($('#net_payable').val()) || 0;
                        if (bookingType === 'token') dpAmount = 0;

                        let isMemberLevel = (globalContext.is_member === true || globalContext
                            .role_level === 'member' || (typeof globalContext.profile_id ===
                                'string' && globalContext.profile_id.includes('-M/')));
                        let hasDirectPermission = globalContext.is_god || (globalContext
                            .permissions && globalContext.permissions.includes(
                                'recp_add_direct'));

                        if ((dpAmount > 0 || bookingType === 'token') && !isMemberLevel &&
                            hasDirectPermission) {
                            let newBookingId = res.booking_id || bookingId;
                            let cId = $('#company_id').val();
                            let bId = $('#branch_id').val() || '';

                            $.get(`/api/v1/payments/form-dependencies?company_id=${cId}&branch_id=${bId}`,
                                function(depRes) {
                                    if (depRes.status === 'success') {
                                        if (depRes.data.is_god) {
                                            $('#ir_created_by_wrapper').show();
                                            let empOpts =
                                                '<option value="">Select Employee</option>';
                                            depRes.data.employees.forEach(emp => {
                                                let mId = emp.member_id || emp.id;
                                                empOpts +=
                                                    `<option value="${mId}">${emp.full_name} (${mId})</option>`;
                                            });
                                            $('#ir_created_by').html(empOpts);
                                        } else {
                                            $('#ir_created_by_wrapper').hide();
                                            window.fetchSignatory(depRes.data.profile_id);
                                        }
                                    }
                                });

                            $.get(`/api/v1/payments/booking-details/${newBookingId}`, function(
                                bRes) {
                                if (bRes.status === 'success') {
                                    $('#ir_receipt_no').val(bRes.data.suggested_receipt_no);
                                    $('#ir_admission_no').val(bRes.data
                                        .suggested_admission_no);
                                    $('#ir_amount').attr('data-net-payable', bRes.data
                                        .net_payable);
                                }
                            });

                            $('#ir_company_id').val(cId);
                            $('#ir_branch_id').val(bId);
                            $('#ir_booking_id').val(newBookingId);

                            if (bookingType === 'token') {
                                $('#ir_amount').val('').prop('readonly', false).focus();
                            } else {
                                $('#ir_amount').val(dpAmount.toFixed(2)).prop('readonly', true);
                            }

                            $('#ir_payment_mode').val('Cash').trigger('change');
                            $('#ir_cash_otp').val('').prop('disabled', false);
                            $('#btnSendOtp').text('Send OTP').prop('disabled', false);
                            $('#btnVerifyOtp').text('Verify').removeClass('btn-success').addClass(
                                'btn-danger').prop('disabled', true);
                            $('.cash-box').removeClass('border-success bg-success bg-opacity-10')
                                .addClass('border-danger');
                            $('#is_cash_verified').val('0');
                            $('#initialReceiptModal').modal('show');
                        } else {
                            let msgTitle = isMemberLevel ? 'Booking Requested!' : 'Success!';
                            let msgText = isMemberLevel ?
                                'Your booking has been requested and plot is locked. Downpayment noted.' :
                                res.message;
                            Swal.fire(msgTitle, msgText, 'success').then(() => {
                                window.location.href = `/${currentPortal}/bookings`;
                            });
                        }
                    }
                }).fail(function(err) {
                    btn.prop('disabled', false).html(originalText);
                    $('#bookingConfirmationModal').modal('hide');
                    Swal.fire('Error', err.responseJSON?.message || 'Update failed', 'error');
                });
            });

            window.fetchSignatory = function(empId) {
                $('#ir_auth_signatory_name').val('Fetching...');
                $.get('/api/v1/payments/get-signatory?employee_id=' + empId, function(res) {
                    if (res.status === 'success') {
                        $('#ir_auth_signatory_id').val(res.data.id);
                        $('#ir_auth_signatory_name').val(res.data.name);
                    } else {
                        $('#ir_auth_signatory_name').val('No Signatory Mapped!');
                        $('#ir_auth_signatory_id').val('');
                    }
                });
            };

            $(document).on('change', '#ir_created_by', function() {
                if ($(this).val()) window.fetchSignatory($(this).val());
                else {
                    $('#ir_auth_signatory_id').val('');
                    $('#ir_auth_signatory_name').val('');
                }
            });

            window.updateWaterfallPreview = function() {
                let amount = parseFloat($('#ir_amount').val()) || 0;
                let savedNet = $('#ir_amount').attr('data-net-payable');
                let netPayable = savedNet ? parseFloat(savedNet) : (parseFloat($('#net_payable').val()) || 0);

                let html = '';
                let rem = amount;
                let admCap = 1100;
                let enrCap = 15000;
                let allCap = Math.max(0, (netPayable * 0.25) - 16100);

                if (rem > 0) {
                    let fill = Math.min(rem, admCap);
                    html +=
                        `<span class="badge bg-primary me-1 mb-1 fs-6">Admission: ₹${fill.toFixed(2)}</span>`;
                    rem -= fill;
                }
                if (rem > 0) {
                    let fill = Math.min(rem, enrCap);
                    html +=
                        `<span class="badge bg-info text-dark me-1 mb-1 fs-6">Enrollment: ₹${fill.toFixed(2)}</span>`;
                    rem -= fill;
                }
                if (rem > 0) {
                    let fill = Math.min(rem, allCap);
                    html +=
                        `<span class="badge bg-warning text-dark me-1 mb-1 fs-6">Allotment: ₹${fill.toFixed(2)}</span>`;
                    rem -= fill;
                }
                if (rem > 0) {
                    html += `<span class="badge bg-success mb-1 fs-6">Premium: ₹${rem.toFixed(2)}</span>`;
                }
                if (amount === 0) html =
                    '<span class="text-danger fw-bold">No amount received. Please enter manually.</span>';
                $('#ir_split_details_html').html(html);
            };

            $(document).on('input', '#ir_amount', function() {
                window.updateWaterfallPreview();
            });

            $(document).on('change', '#ir_payment_mode', function() {
                let mode = $(this).val();
                if (mode === 'Cash') {
                    $('.ir-bank-details').hide();
                    $('.ir-bank-details input').prop('required', false).val('');
                    $('#cashOtpSection').slideDown();
                    $('#is_cash_verified').val('0');
                    $('#btnProcessInitialReceipt').prop('disabled', true);
                } else {
                    $('.ir-bank-details').show();
                    $('input[name="chq_no"], input[name="chq_date"]').prop('required', true);
                    $('#cashOtpSection').slideUp();
                    $('#is_cash_verified').val('1');
                    $('#btnProcessInitialReceipt').prop('disabled', false);
                }
            });

            $(document).off('click', '#btnSendOtp').on('click', '#btnSendOtp', function() {
                let btn = $(this);
                let authId = $('#ir_auth_signatory_id').val();
                let companyId = $('#ir_company_id').val();
                let bookingId = $('#ir_booking_id').val();
                if (!authId) return Swal.fire('Error', 'No Approved By Signatory mapped!', 'error');
                if (!bookingId) return Swal.fire('Error', 'Booking ID missing!', 'error');

                btn.prop('disabled', true).text('Sending...');
                $.post('/api/v1/payments/send-cash-otp', {
                    _token: $('meta[name="csrf-token"]').attr('content'),
                    amount: $('#ir_amount').val(),
                    auth_signatory_id: authId,
                    company_id: companyId,
                    booking_id: bookingId
                }, function(res) {
                    if (res.status === 'success') {
                        Swal.fire('Sent!', 'OTP sent to Accounts/Admin email.', 'success');
                        $('#btnVerifyOtp').prop('disabled', false);
                        $('#ir_cash_otp').prop('disabled', false).val('');
                        btn.text('Resend OTP').prop('disabled', false);
                    } else {
                        Swal.fire('Error', res.message, 'error');
                        btn.text('Send OTP').prop('disabled', false);
                    }
                }).fail(function() {
                    Swal.fire('Error', 'Failed to send OTP.', 'error');
                    btn.prop('disabled', false).text('Send OTP');
                });
            });

            $(document).off('click', '#btnVerifyOtp').on('click', '#btnVerifyOtp', function() {
                let otp = $('#ir_cash_otp').val();
                let authId = $('#ir_auth_signatory_id').val();
                let bookingId = $('#ir_booking_id').val();
                if (!otp) return Swal.fire('Error', 'Please enter 6-digit OTP', 'error');

                let btn = $(this);
                btn.prop('disabled', true).text('Verifying...');
                $.post('/api/v1/payments/verify-cash-otp', {
                    _token: $('meta[name="csrf-token"]').attr('content'),
                    auth_signatory_id: authId,
                    otp: otp,
                    booking_id: bookingId
                }, function(res) {
                    if (res.status === 'success') {
                        $('#is_cash_verified').val('1');
                        $('#btnProcessInitialReceipt').prop('disabled', false);
                        $('.cash-box').removeClass('border-danger').addClass(
                            'border-success bg-success bg-opacity-10');
                        btn.text('Verified!').removeClass('btn-danger').addClass('btn-success');
                        $('#ir_cash_otp').prop('disabled', true);
                        $('#btnSendOtp').prop('disabled', true);
                    } else {
                        Swal.fire('Error', 'Invalid or Expired OTP', 'error');
                        btn.prop('disabled', false).text('Verify');
                        $('#ir_cash_otp').prop('disabled', false).val('');
                    }
                }).fail(function() {
                    Swal.fire('Error', 'Failed to verify.', 'error');
                    btn.prop('disabled', false).text('Verify');
                    $('#ir_cash_otp').prop('disabled', false);
                });
            });

            $(document).on('shown.bs.modal', '#initialReceiptModal', function() {
                window.updateWaterfallPreview();
            });

            $(document).on('click', '#btnProcessInitialReceipt', function() {
                if ($('#is_cash_verified').val() === '0') return Swal.fire('Wait!',
                    'Please verify Cash Payment via OTP first.', 'warning');
                if (!$('#initialReceiptForm')[0].checkValidity()) {
                    $('#initialReceiptForm')[0].reportValidity();
                    return;
                }

                let btn = $(this);
                btn.prop('disabled', true).html(
                    '<i class="fas fa-spinner fa-spin me-1"></i> Processing...');
                $.post('/api/v1/payments/store', $('#initialReceiptForm').serialize(), function(res) {
                    if (res.status === 'success') {
                        $('#initialReceiptModal').modal('hide');
                        Swal.fire('Done!', 'Receipt generated successfully.', 'success').then(
                            () => {
                                window.location.href = `/${currentPortal}/bookings`;
                            });
                    } else {
                        btn.prop('disabled', false).html(
                            '<i class="fas fa-check-circle me-1"></i> Generate Receipt');
                        Swal.fire('Error', res.message, 'error');
                    }
                }).fail(function(err) {
                    btn.prop('disabled', false).html(
                        '<i class="fas fa-check-circle me-1"></i> Generate Receipt');
                    Swal.fire('Error', err.responseJSON?.message || 'Payment processing failed.',
                        'error');
                });
            });

            $(document).on('click', '#btnSkipReceipt', function() {
                $('#initialReceiptModal').modal('hide');
                window.location.href = `/${currentPortal}/bookings`;
            });
        });

        $('#btnOpenMap').on('click', function() {
            $('#is_map_edited').val('true');
            let phaseId = $('#phase_id').val();
            targetArea = parseFloat($('#total_area').val()) || 0;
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
                updateMapUI();
                $('#bookingMapModal').modal('show');
                setTimeout(() => {
                    initBookingCanvas(res.map_url, res.units);
                }, 500);
            });
        });

      

        function loadCompanies(ctx = null) {
            $.get('/api/v1/get-active-companies', function(res) {
                let o = '<option value="">Select Company</option>';
                if (res.data) res.data.forEach(c => o += `<option value="${c.id}">${c.company_name}</option>`);
                $('#company_id').html(o);
                if (ctx && !ctx.is_god && ctx.company_id) {
                    $('#company_id').val(ctx.company_id).trigger('change').css('pointer-events', 'none').addClass(
                        'bg-light');
                }
            });
        }

        function loadBranches(companyId) {
            let companyName = $('#company_id option:selected').text();
            $.get(`/api/v1/phases/get-branches/${companyId}`, function(res) {
                let o =
                    '<option value="">Select Branch...</option><option value="HO" class="fw-bold text-primary">Head Office</option>';
                if (res.data) res.data.forEach(b => o += `<option value="${b.id}">${b.branch_name}</option>`);
                $('#branch_id').html(o);
            });
        }

        function loadCustomers(companyId, branchId) {
            $.get(`/api/v1/bookings/customers?company_id=${companyId}&branch_id=${branchId}`, function(res) {
                let o = '<option value="">Select Customer...</option>';
                if (res.success && res.data) res.data.forEach(c => o +=
                    `<option value="${c.id}">${c.customer_name} (${c.customer_id})</option>`);
                $('#customer_id').html(o).trigger('change');
            });
        }

        function loadEmiPlans(phaseId) {
            $.get(`/api/v1/bookings/emi-plans/${phaseId}`, function(res) {
                let o = '<option value="">Select EMI Plan (Optional)</option>';
                if (res.success && res.data) {
                    loadedEmiPlans = res.data;
                    res.data.forEach(p => o +=
                        `<option value="${p.id}">${p.plan_name} (${p.emi_tenure} Months)</option>`);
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
                if ((!cId || cId === c) && (!bId || (bId === 'HO' && b === '') || bId === b) && (!pId || pId ===
                        proj)) o += `<option value="${p.id}">${p.phase_name}</option>`;
            });
            $('#phase_id').html(o).trigger('change');
        }

        function loadActiveMembers(companyId, branchId) {
            $.get('/api/v1/bookings/cadre-designations', function(res) {
                cadreDesignationsCache = '<option value="">Select Rank...</option>';
                if (res.success && res.data) {
                    globalDesignations = res.data.sort((a, b) => b.position - a.position);
                    globalDesignations.forEach(d => cadreDesignationsCache +=
                        `<option value="${d.id}" data-pos="${d.position}">${d.designation_name}</option>`);
                }
            });
        }

       window.collectSacrificeRowsFromUI = function() {
            let sacrifices = [];
            $('.sacrifice-row').each(function() {
                let $r = $(this);
                let mId = String($r.find('.sac-member').val() || '');
                let fromId = $r.find('.sac-from').val();
                let toId = $r.find('.sac-to').val();
                let type = $r.find('.sac-type').val() || 'both';
                let amtRaw = $r.find('.sac-amount').val();
                let amt = (amtRaw !== '' && amtRaw !== undefined) ? (parseFloat(amtRaw) || 0) : 0;

                if (mId && fromId && toId) {
                    sacrifices.push({
                        row_dom_id: $r.attr('id'),
                        member_id: (mId.toUpperCase() === 'DIRECT') ? '' : mId,
                        is_direct: (mId.toUpperCase() === 'DIRECT'),
                        from_designation_id: fromId,
                        to_designation_id: toId,
                        discount_type: type,
                        discount_amount: Math.max(0, amt)
                    });
                }
            });
            return sacrifices;
        };

        window.calcRangePctLocal = function(fromId, toId, type) {
            let list = globalDesignations.length ? globalDesignations : [];
            let fObj = list.find(d => String(d.id) === String(fromId));
            let tObj = list.find(d => String(d.id) === String(toId));
            if (!fObj || !tObj) return { plot: 0, construction: 0, total: 0 };

            let t = String(type || 'both').toLowerCase();
            let minP = Math.min(parseInt(fObj.position), parseInt(tObj.position));
            let maxP = Math.max(parseInt(fObj.position), parseInt(tObj.position));
            let seen = new Set();
            let plot = 0, cons = 0;

            list.forEach(d => {
                let p = parseInt(d.position);
                if (p >= minP && p <= maxP && !seen.has(p)) {
                    seen.add(p);
                    if (t === 'plot' || t === 'both') plot += parseFloat(d.plot_commission) || 0;
                    if (t === 'construction' || t === 'both') cons += parseFloat(d.construction_commission) || 0;
                }
            });
            plot = Math.round(plot * 100) / 100;
            cons = Math.round(cons * 100) / 100;
            return { plot: plot, construction: cons, total: Math.round((plot + cons) * 100) / 100 };
        };

        function computeCurrentPreCadreNet() {
            let base = parseFloat($('#base_amount').val()) || 0;
            let stdPercent = parseFloat($('#std_discount_percent').val()) || 0;
            let stdFlatAmount = parseFloat($('#std_discount_amount').val()) || 0;
            let emiDiscount = window.currentEmiDiscount || 0;
            let intermediate = Math.max(0, base - emiDiscount - stdFlatAmount);
            let stdPctAmt = (intermediate * stdPercent) / 100;
            return Math.max(0, intermediate - stdPctAmt);
        }

        window.addSacrificeRow = function(prefill = null) {
            let isMember = (globalContext.is_member === true || globalContext.role_level === 'member' || (
                typeof globalContext.profile_id === 'string' && globalContext.profile_id.includes('-M/')));
            let myProfileId = String(globalContext.profile_id || '');
            let rowId = 'sac_' + Date.now() + '_' + Math.floor(Math.random() * 1000);

            let preMem = prefill ? (prefill.is_direct || !prefill.member_id || String(prefill.member_id).toUpperCase() === 'DIRECT' ? 'DIRECT' : String(prefill.member_id)) : '';
            let preFrom = prefill ? String(prefill.from_designation_id || '') : '';
            let preTo = prefill ? String(prefill.to_designation_id || '') : '';
            let preType = prefill ? String(prefill.discount_type || 'plot') : (window.currentBookingIsPlot ? 'plot' : 'both');
            let preAmt = (prefill && parseFloat(prefill.discount_amount) > 0) ? parseFloat(prefill.discount_amount) : '';

            let isLockedRow = false;
            let isSeniorHidden = false;
            if (isMember && !globalContext.is_god && preMem && preMem !== 'DIRECT' && preMem !== myProfileId) {
                isLockedRow = true;
                let fromObj = globalDesignations.find(d => String(d.id) === String(preFrom));
                let sacPos = fromObj ? parseInt(fromObj.position) : 0;
                let myPos = parseInt(window.loggedInUserPos) || 12;
                if (sacPos > myPos) isSeniorHidden = true;
            }
            if (isMember && !globalContext.is_god && preMem && preMem !== 'DIRECT' && preMem !== myProfileId) {
                isLockedRow = true;
            }

            let memOpts = '<option value="">Select Associate...</option>';
            if (!isMember || globalContext.is_god) {
                memOpts += `<option value="DIRECT" ${preMem === 'DIRECT' ? 'selected' : ''}>-- No Member (Direct Sacrifice) --</option>`;
            }
            let added = new Set();
            if (Array.isArray(window.cadreAllowedMembers)) {
                window.cadreAllowedMembers.forEach(m => {
                    let mid = String(m.member_id);
                    if (isMember && !globalContext.is_god && !prefill && mid !== myProfileId) return;
                    added.add(mid);
                    let sel = (preMem === mid || (!prefill && isMember && !globalContext.is_god && mid === myProfileId)) ? 'selected' : '';
                    memOpts += `<option value="${mid}" ${sel}>${m.member_name} (${mid})</option>`;
                });
            }
            if (preMem && preMem !== 'DIRECT' && !added.has(preMem)) {
                let lbl = (prefill && prefill.member_name) ? `${prefill.member_name} (${preMem})` : preMem;
                memOpts += `<option value="${preMem}" selected>${lbl}</option>`;
            }

            let lockCls = isLockedRow ? 'bg-light text-secondary' : '';
            let lockStyle = isLockedRow ? 'pointer-events:none;opacity:0.85;' : '';
            let actionHtml = isLockedRow
                ? `<span class="badge bg-secondary py-2 w-100"><i class="fas fa-lock"></i></span>`
                : `<button type="button" class="btn btn-danger btn-sm w-100" onclick="$('#${rowId}').remove(); window.calculateMultiDiscount();"><i class="fas fa-trash"></i></button>`;

            let html = `
                <div class="row g-2 mb-2 sacrifice-row align-items-center bg-white p-2 rounded border ${isSeniorHidden ? 'd-none' : ''}" id="${rowId}"
                     data-init-from="${preFrom}" data-init-to="${preTo}" data-locked="${isLockedRow ? '1' : '0'}">
                    <div class="col-12 col-md-6 col-lg-3" style="${lockStyle}">
                        <select class="form-select form-select-sm select2-sac sac-member ${lockCls}" required>${memOpts}</select>
                    </div>
                    <div class="col-6 col-md-3 col-lg-2" style="${lockStyle}">
                        <select class="form-select form-select-sm select2-sac sac-from ${lockCls}" required><option value="">From...</option></select>
                    </div>
                    <div class="col-6 col-md-3 col-lg-2" style="${lockStyle}">
                        <select class="form-select form-select-sm select2-sac sac-to ${lockCls}" required><option value="">To...</option></select>
                    </div>
                    <div class="col-6 col-md-4 col-lg-2" style="${lockStyle}">
                        <select class="form-select form-select-sm sac-type ${lockCls}" required>
                            <option value="plot" ${preType === 'plot' ? 'selected' : ''}>Plot Only</option>
                            <option value="construction" ${preType === 'construction' ? 'selected' : ''}>Const. Only</option>
                            <option value="both" ${preType === 'both' ? 'selected' : ''}>Both</option>
                        </select>
                    </div>
                    <div class="col-6 col-md-6 col-lg-2" style="${lockStyle}">
                        <div class="input-group input-group-sm">
                            <span class="input-group-text bg-warning-subtle border-warning fw-bold">₹</span>
                            <input type="number" step="0.01" min="0" class="form-control border-warning fw-bold sac-amount ${lockCls}"
                                value="${preAmt}" placeholder="Blank=%">
                        </div>
                        <small class="d-block text-muted sac-mode-note" style="font-size:10px;"></small>
                    </div>
                    <div class="col-12 col-md-2 col-lg-1 text-center">${actionHtml}</div>
                </div>`;

            $('#sacrificeRowsContainer').append(html);
            let $row = $('#' + rowId);
            populateSacrificeRanks($row);
            $row.find('.select2-sac').select2({ width: '100%' });
        };

        function populateSacrificeRanks(row) {
            let memId = String(row.find('.sac-member').val() || '');
            let sacType = row.find('.sac-type').val() || 'plot';
            let fromSelect = row.find('.sac-from');
            let toSelect = row.find('.sac-to');
            let prevFrom = row.attr('data-init-from') || fromSelect.val() || '';
            let prevTo = row.attr('data-init-to') || toSelect.val() || '';

            let maxPos = 12, minPos = 1;
            if (memId && memId !== 'DIRECT' && Array.isArray(window.cadreAllowedMembers)) {
                let allowedData = window.cadreAllowedMembers.find(m => String(m.member_id) === memId);
                if (allowedData) {
                    maxPos = allowedData.allowed_from_pos;
                    minPos = allowedData.allowed_to_pos;
                    if (sacType === 'plot' && allowedData.plot_from_pos !== null) {
                        maxPos = allowedData.plot_from_pos;
                        minPos = allowedData.plot_to_pos;
                    } else if (sacType === 'construction' && allowedData.const_from_pos !== null) {
                        maxPos = allowedData.const_from_pos;
                        minPos = allowedData.const_to_pos;
                    }
                }
            }

            let fromOpts = '<option value="">From...</option>';
            globalDesignations.forEach(d => {
                let cp = parseInt(d.position);
                if (cp <= maxPos && cp >= minPos) {
                    fromOpts += `<option value="${d.id}" data-pos="${d.position}" ${String(d.id) === String(prevFrom) ? 'selected' : ''}>${d.designation_name} (P${d.position})</option>`;
                }
            });
            fromSelect.html(fromOpts);

            let selFromPos = parseInt(fromSelect.find('option:selected').data('pos'));
            let toOpts = '<option value="">To...</option>';
            if (!isNaN(selFromPos)) {
                globalDesignations.forEach(d => {
                    let cp = parseInt(d.position);
                    if (cp <= selFromPos && cp >= minPos) {
                        let sel = String(d.id) === String(prevTo) || (!prevTo && String(d.id) === String(fromSelect.val()));
                        toOpts += `<option value="${d.id}" data-pos="${d.position}" ${sel ? 'selected' : ''}>${d.designation_name} (P${d.position})</option>`;
                    }
                });
            }
            toSelect.html(toOpts);
            row.removeAttr('data-init-from').removeAttr('data-init-to');
        }

        $(document).on('change', '.sac-member', function() {
            let row = $(this).closest('.sacrifice-row');
            row.find('.sac-from, .sac-to').val('');
            populateSacrificeRanks(row);
            window.calculateMultiDiscount();
        });

        $(document).on('change', '.sac-from', function() {
            let row = $(this).closest('.sacrifice-row');
            row.find('.sac-to').val('');
            populateSacrificeRanks(row);
            window.calculateMultiDiscount();
        });

        $(document).on('change', '.sac-to', function() {
            window.calculateMultiDiscount();
        });

        $(document).on('change', '.sac-type', function() {
            let row = $(this).closest('.sacrifice-row');
            if (row.attr('data-locked') !== '1') {
                populateSacrificeRanks(row);
            }
            window.calculateMultiDiscount();
        });

        $(document).on('input', '.sac-amount', function() {
            window.calculateMultiDiscount();
        });

        window.calculateMultiDiscount = function() {
            calculateFinalMath();
        };

        window.calculateFinalMath = function() {
            let base = parseFloat($('#base_amount').val()) || 0;
            let stdPercent = parseFloat($('#std_discount_percent').val()) || 0;
            let stdFlatAmount = parseFloat($('#std_discount_amount').val()) || 0;
            let emiDiscount = window.currentEmiDiscount || 0;

            let intermediate = Math.max(0, base - emiDiscount - stdFlatAmount);
            let stdPercentAmount = (intermediate * stdPercent) / 100;
            let companyDiscount = emiDiscount + stdFlatAmount + stdPercentAmount;
            let preCadreNet = Math.max(0, intermediate - stdPercentAmount);

            $('#pre_cadre_net_badge').text('Pre-Cadre Net: ₹' + preCadreNet.toFixed(2));
            $('#company_discount_badge').text('Company Off: ₹' + companyDiscount.toFixed(2));
            $('#company_discount_disp').val(companyDiscount.toFixed(2));

            // Step 4: Member / Cadre Discount Evaluation (Matching BookingCadreSyncService identically)
            let totalPctModePct = 0;
            let totalCadreRupeeOff = 0;
            let evalRows = [];
            let overflowRows = [];

            if ($('#enableCadreDiscount').is(':checked')) {
                let uiRows = window.collectSacrificeRowsFromUI();

                uiRows.forEach((sr, idx) => {
                    let pct = window.calcRangePctLocal(sr.from_designation_id, sr.to_designation_id, sr.discount_type);
                    let mode = sr.discount_amount > 0 ? 'amount' : 'percent';
                    let rupeeOff = mode === 'amount' ? sr.discount_amount : ((preCadreNet * pct.total) / 100);
                    if (mode === 'percent') totalPctModePct += pct.total;
                    totalCadreRupeeOff += rupeeOff;

                    evalRows.push({
                        ...sr,
                        rowNum: idx + 1,
                        mode,
                        maxPct: pct.total,
                        rupeeOff
                    });
                });

                totalCadreRupeeOff = Math.min(preCadreNet, totalCadreRupeeOff);
                let tentativeNet = Math.max(0, preCadreNet - totalCadreRupeeOff);

                evalRows.forEach(er => {
                    let $domRow = $('#' + er.row_dom_id);
                    if (er.mode === 'amount') {
                        let reqPct = tentativeNet > 0 ? (er.discount_amount / tentativeNet) * 100 : 0;
                        let maxCoverAmt = (tentativeNet * er.maxPct) / 100;
                        let shortPct = Math.max(0, reqPct - er.maxPct);
                        let shortAmt = Math.max(0, er.discount_amount - maxCoverAmt);

                        $domRow.find('.sac-mode-note')
                            .text(`Flat ₹ (${reqPct.toFixed(2)}% of Net | Max ${er.maxPct.toFixed(2)}%)`)
                            .toggleClass('text-danger fw-bold', shortPct > 0.01)
                            .toggleClass('text-muted', shortPct <= 0.01);

                        if (tentativeNet > 0 && shortPct > 0.01) {
                            overflowRows.push({
                                ...er,
                                reqPct: Math.round(reqPct * 100) / 100,
                                maxCoverAmt: Math.round(maxCoverAmt * 100) / 100,
                                shortPct: Math.round(shortPct * 100) / 100,
                                shortAmt: Math.round(shortAmt * 100) / 100
                            });
                        }
                    } else {
                        $domRow.find('.sac-mode-note')
                            .text(`Cadre %: ${er.maxPct.toFixed(2)}% (= ₹${er.rupeeOff.toFixed(2)})`)
                            .removeClass('text-danger fw-bold').addClass('text-muted');
                    }
                });
            }

            let net = Math.max(0, preCadreNet - totalCadreRupeeOff);
            let totalDiscount = companyDiscount + totalCadreRupeeOff;

            $('#cadre_discount_percentage').val(totalPctModePct.toFixed(2) + ' %');
            $('#cadre_discount_amount').val(totalCadreRupeeOff.toFixed(2));
            $('#cadre_total_rupee_badge').text('Total Member Off: ₹' + totalCadreRupeeOff.toFixed(2));
            $('#member_discount_disp').val(totalCadreRupeeOff.toFixed(2));
            $('#discount_amount').val(totalDiscount.toFixed(2));
            $('#net_payable').val(net.toFixed(2));

            window.lastCadreEval = {
                preCadreNet,
                totalCadreRupeeOff,
                netPayable: net,
                has_overflow: overflowRows.length > 0,
                overflow_rows: overflowRows
            };

            if (overflowRows.length > 0) {
                let first = overflowRows[0];
                $('#cadreOverflowBannerText').html(
                    `<i class="fas fa-exclamation-triangle me-1"></i> ` +
                    `<strong>Shortfall:</strong> Flat ₹${first.discount_amount.toFixed(2)} (${first.reqPct.toFixed(2)}%) selected cadres (${first.maxPct.toFixed(2)}%) se ` +
                    `<strong>${first.shortPct.toFixed(2)}% (~₹${first.shortAmt.toFixed(2)}) zyada</strong> hai.`
                );
                $('#cadreOverflowBanner').css('display', 'flex');
            } else {
                $('#cadreOverflowBanner').hide();
            }

            if (window.currentEmiDpPercent > 0) {
                let dpAmount = (net * window.currentEmiDpPercent) / 100;
                $('#downpayment_amount').val(dpAmount.toFixed(2));
            }
            window.updateFinalRateDisplay(preCadreNet, totalCadreRupeeOff);
        };

        window.updateFinalRateDisplay = function(preCadreNetArg = null, cadreOffArg = null) {
            if (!window.currentUnitRates || window.currentUnitRates.length === 0) {
                return;
            }

            let stdPercent = parseFloat($('#std_discount_percent').val()) || 0;
            let stdFlatAmount = parseFloat($('#std_discount_amount').val()) || 0;
            let totalArea = parseFloat($('#total_area').val()) || 0;
            let flatPerSqft = (totalArea > 0 && stdFlatAmount > 0) ? (stdFlatAmount / totalArea) : 0;

            let preCadreNet = preCadreNetArg !== null ? preCadreNetArg : computeCurrentPreCadreNet();
            let cadreOff = cadreOffArg !== null ? cadreOffArg : (parseFloat($('#cadre_discount_amount').val()) || 0);
            let cadreFactor = preCadreNet > 0 ? Math.max(0, (preCadreNet - cadreOff) / preCadreNet) : 1;

            let uniqueRates = [];
            window.currentUnitRates.forEach(u => {
                let origRate = parseFloat(u.original_rate) || 0;
                let emiOff = (u.emi_discount_per_sqft !== undefined && u.emi_discount_per_sqft !== null)
                    ? (parseFloat(u.emi_discount_per_sqft) || 0)
                    : (window.currentEmiDiscountPerSqft || 0);

                let rateAfterEmi = Math.max(0, origRate - emiOff);
                let rateAfterFlat = Math.max(0, rateAfterEmi - flatPerSqft);
                let ratePreCadre = Math.max(0, rateAfterFlat * (1 - (stdPercent / 100)));
                let finalRate = Math.max(0, ratePreCadre * cadreFactor);
                let formatted = finalRate.toFixed(2);
                if (!uniqueRates.includes(formatted)) uniqueRates.push(formatted);
            });

            if (uniqueRates.length > 0) {
                $('#final_rate').val(uniqueRates.join(' / '));
            }
        };

        // ==============================================================
        // CADRE OVERFLOW SHORTFALL POPUP MODAL
        // ==============================================================
        window.openCadreOverflowModal = function() {
            if (!window.lastCadreEval || !window.lastCadreEval.has_overflow) return;
            let ovf = window.lastCadreEval.overflow_rows;

            let srcOpts = '';
            ovf.forEach((o, i) => {
                let mLbl = o.is_direct ? 'Direct Sacrifice' : o.member_id;
                srcOpts += `<option value="${o.row_dom_id}" data-short-pct="${o.shortPct}" data-short-amt="${o.shortAmt}" data-cover-amt="${o.maxCoverAmt}">Row #${o.rowNum} (${mLbl}) — Short ${o.shortPct}% (~₹${o.shortAmt.toFixed(2)})</option>`;
            });
            $('#ovf_source_row').html(srcOpts);

            let first = ovf[0];
            $('#ovfSummaryBox').html(
                `<strong>Required:</strong> ${first.reqPct.toFixed(2)}% (₹${first.discount_amount.toFixed(2)}) &nbsp;|&nbsp; ` +
                `<strong>Currently Covered:</strong> ${first.maxPct.toFixed(2)}% (₹${first.maxCoverAmt.toFixed(2)}) &nbsp;|&nbsp; ` +
                `<strong class="text-danger">Shortfall: ${first.shortPct.toFixed(2)}% (~₹${first.shortAmt.toFixed(2)})</strong>`
            );

            let mOpts = `<option value="DIRECT">-- No Member (Direct Cadre Sacrifice) --</option>`;
            (window.cadreAllowedMembers || []).forEach(m => {
                mOpts += `<option value="${m.member_id}">${m.member_name} (${m.member_id})</option>`;
            });
            $('#ovf_member').html(mOpts);
            $('#ovf_type').val(first.discount_type || 'plot');
            refreshOverflowRankDropdowns();
            $('#cadreOverflowModal').modal('show');
        };

        function refreshOverflowRankDropdowns() {
            let memId = String($('#ovf_member').val() || '');
            let type = $('#ovf_type').val() || 'plot';
            let maxPos = 12, minPos = 1;

            if (memId && memId !== 'DIRECT' && Array.isArray(window.cadreAllowedMembers)) {
                let a = window.cadreAllowedMembers.find(m => String(m.member_id) === memId);
                if (a) {
                    maxPos = a.allowed_from_pos;
                    minPos = a.allowed_to_pos;
                    if (type === 'plot' && a.plot_from_pos !== null) { maxPos = a.plot_from_pos; minPos = a.plot_to_pos; }
                    else if (type === 'construction' && a.const_from_pos !== null) { maxPos = a.const_from_pos; minPos = a.const_to_pos; }
                }
            }

            let fOpts = '<option value="">From...</option>';
            globalDesignations.forEach(d => {
                let p = parseInt(d.position);
                if (p <= maxPos && p >= minPos) fOpts += `<option value="${d.id}" data-pos="${p}">${d.designation_name} (P${p})</option>`;
            });
            $('#ovf_from').html(fOpts);
            updateOverflowToDropdown();
        }

        function updateOverflowToDropdown() {
            let fPos = parseInt($('#ovf_from option:selected').data('pos'));
            let tOpts = '<option value="">To...</option>';
            if (!isNaN(fPos)) {
                globalDesignations.forEach(d => {
                    let p = parseInt(d.position);
                    if (p <= fPos) tOpts += `<option value="${d.id}" data-pos="${p}">${d.designation_name} (P${p})</option>`;
                });
            }
            $('#ovf_to').html(tOpts);
            updateOverflowCoverPreview();
        }

        function updateOverflowCoverPreview() {
            let fId = $('#ovf_from').val();
            let tId = $('#ovf_to').val();
            let type = $('#ovf_type').val() || 'plot';
            let shortPct = parseFloat($('#ovf_source_row option:selected').data('short-pct')) || 0;
            if (!fId || !tId) {
                $('#ovf_cover_preview').text('Select Member & Cadre range to preview coverage.');
                return;
            }
            let pct = window.calcRangePctLocal(fId, tId, type);
            let ok = pct.total + 0.01 >= shortPct;
            $('#ovf_cover_preview').html(
                `Selected range covers <strong>${pct.total.toFixed(2)}%</strong> vs Shortfall <strong>${shortPct.toFixed(2)}%</strong> ` +
                (ok ? '<span class="badge bg-success ms-1">Fully Covered</span>' : '<span class="badge bg-warning text-dark ms-1">Partially Covered</span>')
            );
        }

        $(document).on('click', '#btnOpenOverflowModal', openCadreOverflowModal);
        $(document).on('change', '#ovf_member, #ovf_type', refreshOverflowRankDropdowns);
        $(document).on('change', '#ovf_from', updateOverflowToDropdown);
        $(document).on('change', '#ovf_to', updateOverflowCoverPreview);

        $(document).on('click', '#btnApplyOverflowCover', function() {
            let srcRowId = $('#ovf_source_row').val();
            let $srcOpt = $('#ovf_source_row option:selected');
            let coverAmt = parseFloat($srcOpt.data('cover-amt')) || 0;
            let shortAmt = parseFloat($srcOpt.data('short-amt')) || 0;

            let mId = $('#ovf_member').val();
            let fId = $('#ovf_from').val();
            let tId = $('#ovf_to').val();
            let type = $('#ovf_type').val() || 'plot';

            if (!mId || !fId || !tId) {
                return Swal.fire('Wait!', 'Member, From aur To Designation select karein.', 'warning');
            }

            // Source row ko uske max coverable ₹ par cap karke bacha hua ₹ naye row me split karein (Zero double-deduction)
            if (srcRowId && $('#' + srcRowId).length && coverAmt > 0) {
                $('#' + srcRowId).find('.sac-amount').val(coverAmt.toFixed(2));
            }

            window.addSacrificeRow({
                member_id: mId,
                is_direct: (mId === 'DIRECT'),
                from_designation_id: fId,
                to_designation_id: tId,
                discount_type: type,
                discount_amount: shortAmt > 0 ? shortAmt.toFixed(2) : ''
            });

            $('#cadreOverflowModal').modal('hide');
            window.calculateMultiDiscount();
        });

        $('#std_discount_percent, #std_discount_amount, #base_amount').on('input', function() {
            calculateFinalMath();
        });

        window.openQuickCustomerModal = function() {
            $('#customerForm')[0].reset();
            $('#branch_id_hidden, #hidden_company_id, #f_member_id, #f_team_head, #f_declaration_token').val('');
            $('#old_customer_block').hide();
            $('.file-preview-wrapper').hide();
            $('#btnOpenDeclaration').prop('disabled', true).removeClass('btn-success text-white').addClass(
                'btn-warning text-dark').html('<i class="fas fa-sitemap me-1"></i> Declaration Form');

            let isGodMode = globalContext.is_god === true || globalContext.is_god === 1;

            if (!isGodMode) {
                let mainCompId = globalContext.company_id || $('#company_id').val();
                let mainCompText = $('#company_id option:selected').text() || "Assigned Company";
                $('#f_company').val(mainCompText).css('pointer-events', 'none').addClass('bg-light').prop('readonly',
                    true);
                $('#hidden_company_id').val(mainCompId);

                let mainBranchId = globalContext.branch_id || $('#branch_id').val() || '';
                let mainBranchText = $('#branch_id option:selected').text() || "Head Office";
                $('#f_branch').val(mainBranchText).css('pointer-events', 'none').addClass('bg-light').prop('readonly',
                    true);
                $('#branch_id_hidden').val(mainBranchId);

                let isMember = (globalContext.profile_id && typeof globalContext.profile_id === 'string' &&
                    globalContext.profile_id.includes('-M/'));
                if (isMember) {
                    $('#member_search_input').val(`Loading... (${globalContext.profile_id})`).css('pointer-events',
                        'none').addClass('bg-light').prop('readonly', true);
                    $('#f_member_id').val(globalContext.profile_id);
                    $.get(`/api/v1/declarations/search-associate?q=${globalContext.profile_id}`, function(memRes) {
                        if (memRes.status === 'success' && memRes.data.length > 0) {
                            $('#member_search_input').val(
                                `${memRes.data[0].member_name} (${globalContext.profile_id})`);
                        } else {
                            $('#member_search_input').val(
                                `${globalContext.profile_id} (${globalContext.profile_id})`);
                        }
                        $.get(`/api/v1/declarations/get-upline-team-head?member_id=${globalContext.profile_id}`,
                            function(res) {
                                if (res.status === 'success') {
                                    $('#team_head_search_input').val(
                                        `${res.data.member_name} (${res.data.member_id})`).prop(
                                        'readonly', false).removeClass('bg-light').css('pointer-events',
                                        'auto');
                                    $('#f_team_head').val(res.data.member_id);
                                    $('#btnOpenDeclaration').prop('disabled', false);
                                }
                            });
                    });
                } else {
                    $('#team_head_search_input, #member_search_input').css('pointer-events', 'auto').removeClass(
                        'bg-light').prop('readonly', false);
                }
            } else {
                $('#f_company, #f_branch, #member_search_input, #team_head_search_input').css('pointer-events', 'auto')
                    .removeClass('bg-light').prop('readonly', false);
            }

            let cId = $('#hidden_company_id').val() || 1;
            $.get(`/api/v1/customers/generate-id?company_id=${cId}`, function(res) {
                if (res && res.status === 'success') {
                    $('#f_cust_id').val(res.customer_id);
                    $('#f_cust_code').val(res.customer_code);
                }
            });
            $('#customerModal').modal('show');
        };

        let modalCompanyMap = {};
        let modalBranchMap = {};
        let modalMemberMap = {};
        let modalTeamHeadMap = {};

        $('#f_company').on('input', function() {
            let val = $(this).val();
            if (val.length >= 3) {
                $.get('/api/v1/companies/search-dynamic?q=' + val, function(res) {
                    let options = '';
                    modalCompanyMap = {};
                    if (res.data) res.data.forEach(c => {
                        options += `<option value="${c.company_name}">`;
                        modalCompanyMap[c.company_name] = c.id;
                    });
                    $('#companyList').html(options);
                });
            }
        });

        $('#f_company').on('change', function() {
            let val = $(this).val();
            if (modalCompanyMap[val]) {
                let cId = modalCompanyMap[val];
                $('#hidden_company_id').val(cId);
                $('#branchList').html(`<option value="Head Office (${val})">`);
                modalBranchMap[`Head Office (${val})`] = '';
                $.get(`/api/v1/customers/generate-id?company_id=${cId}`, function(res) {
                    if (res && res.status === 'success') {
                        $('#f_cust_id').val(res.customer_id);
                        $('#f_cust_code').val(res.customer_code);
                    }
                });
            } else {
                $('#hidden_company_id').val('');
            }
        });

        $('#f_branch').on('input', function() {
            let val = $(this).val();
            let compId = $('#hidden_company_id').val();
            if (val.length >= 3 && compId) {
                $.get(`/api/v1/branches/search-dynamic?q=${val}&company_id=${compId}`, function(res) {
                    let compName = $('#f_company').val();
                    let options = `<option value="Head Office (${compName})">`;
                    modalBranchMap = {};
                    modalBranchMap[`Head Office (${compName})`] = '';
                    if (res.data) res.data.forEach(b => {
                        options += `<option value="${b.branch_name}">`;
                        modalBranchMap[b.branch_name] = b.id;
                    });
                    $('#branchList').html(options);
                });
            }
        });

        $('#f_branch').on('change', function() {
            let val = $(this).val();
            if (modalBranchMap[val] !== undefined) $('#branch_id_hidden').val(modalBranchMap[val]);
            else $('#branch_id_hidden').val('');
        });

        $('#member_search_input').on('input change', function() {
            let val = $(this).val();
            let compId = $('#hidden_company_id').val();
            let teamHeadId = $('#f_team_head').val();
            if (modalMemberMap[val]) {
                let selectedMemId = modalMemberMap[val];
                $('#f_member_id').val(selectedMemId);
                if (!teamHeadId) {
                    $.get(`/api/v1/declarations/get-upline-team-head?member_id=${selectedMemId}`, function(res) {
                        if (res.status === 'success') {
                            let th = res.data;
                            let thDisp = `${th.member_name} (${th.member_id})`;
                            $('#team_head_search_input').val(thDisp);
                            $('#f_team_head').val(th.member_id);
                            modalTeamHeadMap[thDisp] = th.member_id;
                            $('#btnOpenDeclaration').prop('disabled', false).removeClass('btn-secondary')
                                .addClass('btn-warning');
                        }
                    });
                }
                return;
            }
            $('#f_member_id').val('');
            if (val.length >= 3) {
                let url = `/api/v1/declarations/search-associate?q=${val}`;
                if (teamHeadId) url += `&team_head_id=${teamHeadId}`;
                if (compId) url += `&company_id=${compId}`;
                $.get(url, function(res) {
                    let options = '';
                    modalMemberMap = {};
                    if (res.data) {
                        res.data.forEach(m => {
                            let compName = m.company ? m.company.company_name : 'N/A';
                            let disp = `${m.member_name} (${m.member_id}) - ${compName}`;
                            options += `<option value="${disp}">`;
                            modalMemberMap[disp] = m.member_id;
                        });
                    }
                    $('#memberListOptions').html(options);
                });
            } else {
                $('#memberListOptions').empty();
            }
        });

        $('#team_head_search_input').on('input change', function() {
            let val = $(this).val();
            let compId = $('#hidden_company_id').val();
            if (modalTeamHeadMap[val]) {
                $('#f_team_head').val(modalTeamHeadMap[val]);
                $('#btnOpenDeclaration').prop('disabled', false).removeClass('btn-secondary').addClass(
                    'btn-warning');
                return;
            }
            $('#f_team_head').val('');
            $('#btnOpenDeclaration').prop('disabled', true).removeClass('btn-warning').addClass('btn-secondary');
            if (val.length >= 3) {
                let ctx = window.userContext || {};
                let roleLevel = ctx.role_level || (ctx.is_member ? 'member' : 'employee');
                let profileId = ctx.profile_id || '';
                $.get(`/api/v1/declarations/search-team-heads?q=${val}&company_id=${compId||''}&role_level=${roleLevel}&profile_id=${profileId}`,
                    function(res) {
                        let options = '';
                        modalTeamHeadMap = {};
                        res.data.forEach(m => {
                            let disp = `${m.member_name} (${m.member_id})`;
                            options += `<option value="${disp}">`;
                            modalTeamHeadMap[disp] = m.member_id;
                        });
                        $('#teamHeadListOptions').html(options);
                    });
            }
        });

        function hexToRgba(hex, alpha) {
            if (!/^#[0-9A-F]{6}$/i.test(hex)) return hex;
            let r = parseInt(hex.slice(1, 3), 16),
                g = parseInt(hex.slice(3, 5), 16),
                b = parseInt(hex.slice(5, 7), 16);
            return `rgba(${r},${g},${b},${alpha})`;
        }

        function getMapFocusZoom(containerW, containerH, units) {
            let minX = Infinity,
                minY = Infinity,
                maxX = -Infinity,
                maxY = -Infinity;
            let hasShapes = false;

            if (units && units.length > 0) {
                units.forEach(u => {
                    let rawCoords = (u.is_sliced && u.virtual_map_coordinates) ? u.virtual_map_coordinates : u
                        .map_coordinates;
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

            if (!hasShapes) return {
                zoom: 1,
                cx: containerW / 2,
                cy: containerH / 2
            };

            let padding = 30;
            let focusW = (maxX - minX) + (padding * 2);
            let focusH = (maxY - minY) + (padding * 2);
            let cx = minX + (maxX - minX) / 2;
            let cy = minY + (maxY - minY) / 2;

            // Width aur Height dono ke hisaab se exact screen fit
            let zoom = Math.min(containerW / focusW, containerH / focusH);
            if (zoom > 2) zoom = 2;
            if (zoom < 0.05) zoom = 0.05;

            return {
                zoom: zoom,
                cx: cx,
                cy: cy
            };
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

        function checkSlicingGuardrails(selectedChain, newPlot, isMultiMode = false) {
            for (let chainPlot of selectedChain) {
                if (chainPlot.id === newPlot.id) return {
                    valid: true
                };
            }
            let rawNewBounds = (newPlot.is_sliced && newPlot.virtual_boundaries) ? newPlot.virtual_boundaries : newPlot
                .boundaries;
            let bNew = typeof rawNewBounds === 'string' ? JSON.parse(rawNewBounds) : (rawNewBounds || {});
            let nName = newPlot.unit_number.toString().toLowerCase();
            let primaryAnchor = selectedChain[0];
            let rawPrimaryBounds = (primaryAnchor.is_sliced && primaryAnchor.virtual_boundaries) ? primaryAnchor
                .virtual_boundaries : primaryAnchor.boundaries;
            let bPrimary = typeof rawPrimaryBounds === 'string' ? JSON.parse(rawPrimaryBounds) : (rawPrimaryBounds || {});

            let primaryRoads = Object.values(bPrimary).filter(v => v && v.toString().toLowerCase().includes('road')).length;
            let newRoads = Object.values(bNew).filter(v => v && v.toString().toLowerCase().includes('road')).length;
            if (primaryRoads >= 2 && newRoads >= 2) {
                let hasStrictCommonRoad = false;
                ['east', 'west', 'north', 'south'].forEach(d => {
                    if (bPrimary[d]?.toString().toLowerCase().includes('road') && bNew[d]?.toString().toLowerCase()
                        .includes('road')) hasStrictCommonRoad = true;
                });
                if (!hasStrictCommonRoad) return {
                    valid: false,
                    msg: "Two separate corner plots cannot be sliced together."
                };
            }

            if (!isMultiMode) {
                let isAdjacentToChain = false;
                for (let chainPlot of selectedChain) {
                    let bChain = typeof chainPlot.boundaries === 'string' ? JSON.parse(chainPlot.boundaries) : (chainPlot
                        .boundaries || {});
                    let cName = chainPlot.unit_number.toString().toLowerCase();
                    // Smart Matching: 153A se 153 nikalega taaki boundary match fail na ho
                    let baseCName = cName.replace(/[a-z]/gi, '');
                    let baseNName = nName.replace(/[a-z]/gi, '');

                    Object.values(bChain).forEach(val => {
                        if (val) {
                            let vStr = val.toString().toLowerCase();
                            if (vStr.includes(nName) || (baseNName !== '' && vStr.includes(baseNName)))
                                isAdjacentToChain = true;
                        }
                    });
                    Object.values(bNew).forEach(val => {
                        if (val) {
                            let vStr = val.toString().toLowerCase();
                            if (vStr.includes(cName) || (baseCName !== '' && vStr.includes(baseCName)))
                                isAdjacentToChain = true;
                        }
                    });
                    if (isAdjacentToChain) break;
                }
                if (!isAdjacentToChain) return {
                    valid: false,
                    msg: `Plot ${newPlot.unit_number} is not adjacent to any of the currently selected plots in the chain.`
                };

                function hasRoad(b, dir) {
                    return b[dir] && b[dir].toString().toLowerCase().includes('road');
                }
                let oppClash = false;
                let oppMsg = "";
                if ((hasRoad(bPrimary, 'east') && hasRoad(bNew, 'west')) || (hasRoad(bPrimary, 'west') && hasRoad(bNew,
                        'east'))) {
                    oppClash = true;
                    oppMsg = "Opposite road clashing (East vs West). Slicing is not allowed.";
                }
                if ((hasRoad(bPrimary, 'north') && hasRoad(bNew, 'south')) || (hasRoad(bPrimary, 'south') && hasRoad(bNew,
                        'north'))) {
                    oppClash = true;
                    oppMsg = "Opposite road clashing (North vs South). Slicing is not allowed.";
                }
                if (oppClash) return {
                    valid: false,
                    block_slicing: true,
                    msg: oppMsg
                };
            }
            return {
                valid: true
            };
        }

        function calculateSplitCoordinates(coords, boundaries, takeRatio, splitAxis, pushDirection) {
            let pts = typeof coords === 'string' ? JSON.parse(coords) : coords;
            let minX = Math.min(...pts.map(p => p.x)),
                maxX = Math.max(...pts.map(p => p.x));
            let minY = Math.min(...pts.map(p => p.y)),
                maxY = Math.max(...pts.map(p => p.y));
            let bCoords = [];
            let rCoords = [];

            if (splitAxis === 'Y') {
                if (pushDirection === 'north') {
                    let cutY = maxY - ((maxY - minY) * takeRatio);
                    bCoords = [{
                        x: minX,
                        y: cutY
                    }, {
                        x: maxX,
                        y: cutY
                    }, {
                        x: maxX,
                        y: maxY
                    }, {
                        x: minX,
                        y: maxY
                    }];
                    rCoords = [{
                        x: minX,
                        y: minY
                    }, {
                        x: maxX,
                        y: minY
                    }, {
                        x: maxX,
                        y: cutY
                    }, {
                        x: minX,
                        y: cutY
                    }];
                } else {
                    let cutY = minY + ((maxY - minY) * takeRatio);
                    bCoords = [{
                        x: minX,
                        y: minY
                    }, {
                        x: maxX,
                        y: minY
                    }, {
                        x: maxX,
                        y: cutY
                    }, {
                        x: minX,
                        y: cutY
                    }];
                    rCoords = [{
                        x: minX,
                        y: cutY
                    }, {
                        x: maxX,
                        y: cutY
                    }, {
                        x: maxX,
                        y: maxY
                    }, {
                        x: minX,
                        y: maxY
                    }];
                }
            } else {
                if (pushDirection === 'west') {
                    let cutX = maxX - ((maxX - minX) * takeRatio);
                    bCoords = [{
                        x: cutX,
                        y: minY
                    }, {
                        x: maxX,
                        y: minY
                    }, {
                        x: maxX,
                        y: maxY
                    }, {
                        x: cutX,
                        y: maxY
                    }];
                    rCoords = [{
                        x: minX,
                        y: minY
                    }, {
                        x: cutX,
                        y: minY
                    }, {
                        x: cutX,
                        y: maxY
                    }, {
                        x: minX,
                        y: maxY
                    }];
                } else {
                    let cutX = minX + ((maxX - minX) * takeRatio);
                    bCoords = [{
                        x: minX,
                        y: minY
                    }, {
                        x: cutX,
                        y: minY
                    }, {
                        x: cutX,
                        y: maxY
                    }, {
                        x: minX,
                        y: maxY
                    }];
                    rCoords = [{
                        x: cutX,
                        y: minY
                    }, {
                        x: maxX,
                        y: minY
                    }, {
                        x: maxX,
                        y: maxY
                    }, {
                        x: cutX,
                        y: maxY
                    }];
                }
            }
            return {
                booked_coords: bCoords,
                rem_coords: rCoords
            };
        }

        // 🔥 BINARY-TREE SPLIT NAMING (76 -> 76A/76B, 76A -> 76A1/76A2, 76A1 -> 76A1A/76A1B) 🔥
        function getSplitChildNames(parentName) {
            let trimmed = parentName.toString().trim();
            let lastChar = trimmed.slice(-1);
            if (/^\d$/.test(lastChar)) {
                return {
                    booked: trimmed + 'A',
                    remaining: trimmed + 'B'
                };
            }
            return {
                booked: trimmed + '1',
                remaining: trimmed + '2'
            };
        }

        // Merged Display Label: e.g. 77 + 76(sliced) => "77+76A"
        function buildMergedDisplayLabel(plotsArr) {
            let names = [];
            (plotsArr || []).forEach(p => {
                let n = p.is_sliced ? (p.booked_unit_number || getSplitChildNames(p.unit_number).booked) : p
                    .unit_number;
                if (n && !names.includes(n.toString())) names.push(n.toString());
            });
            return names.join('+');
        }

        // Selected plots ka display label live update karna (e.g. 77 -> 77+76A)
        function refreshSelectedGroupLabels(targetCanvas) {
            if (!targetCanvas || finalSelectedPlots.length === 0) return;
            let mergedLabel = buildMergedDisplayLabel(finalSelectedPlots);

            finalSelectedPlots.forEach(fp => {
                let existingObjs = targetCanvas.getObjects().filter(obj =>
                    obj.db_data && obj.db_data.id === fp.id && !obj.db_data.is_temp_rem
                );
                existingObjs.forEach(obj => targetCanvas.remove(obj));

                let tempU = JSON.parse(JSON.stringify(fp.db_record));
                tempU.availability_status = 'hold';
                tempU.display_unit_number = mergedLabel || tempU.unit_number;
                if (fp.is_sliced) {
                    tempU.unit_number = fp.booked_unit_number || getSplitChildNames(fp.unit_number).booked;
                    tempU.is_sliced = true;
                    if (fp.booked_coords) tempU.virtual_map_coordinates = fp.booked_coords;
                    if (fp.booked_boundaries) tempU.virtual_boundaries = fp.booked_boundaries;
                }
                createInteractivePlot(tempU, targetCanvas);
            });
            targetCanvas.renderAll();
        }

        function createInteractivePlot(unit, targetCanvas) {
            let rawCoords = (unit.is_sliced && unit.virtual_map_coordinates) ? unit.virtual_map_coordinates : unit
                .map_coordinates;
            if (!rawCoords) return;
            let points = typeof rawCoords === 'string' ? JSON.parse(rawCoords) : rawCoords;
            if (!points || points.length === 0) return;
            let rawBounds = (unit.is_sliced && unit.virtual_boundaries) ? unit.virtual_boundaries : unit.boundaries;
            let bData = typeof rawBounds === 'string' ? JSON.parse(rawBounds) : (rawBounds || {});

            if (unit.entity_type && unit.entity_type.toLowerCase() === 'compass') {
                let svgString =
                    `<svg xmlns="http://www.w3.org/2000/svg" width="100" height="100" viewBox="0 0 100 100"><circle cx="50" cy="50" r="45" fill="#ffffff" stroke="#333333" stroke-width="3"/><polygon points="50,10 60,50 50,45 40,50" fill="#e74c3c"/><polygon points="50,90 60,50 50,55 40,50" fill="#95a5a6"/><text x="50" y="28" font-family="Arial" font-size="16" font-weight="bold" fill="#000000" text-anchor="middle">N</text></svg>`;
                fabric.loadSVGFromString(svgString, function(objects, options) {
                    let compass = fabric.util.groupSVGElements(objects, options);
                    let minX = Math.min(...points.map(p => p.x)),
                        minY = Math.min(...points.map(p => p.y));
                    let maxX = Math.max(...points.map(p => p.x)),
                        maxY = Math.max(...points.map(p => p.y));
                    let cx = minX + (maxX - minX) / 2,
                        cy = minY + (maxY - minY) / 2;
                    let scaleFactor = Math.min((maxX - minX) / 100, (maxY - minY) / 100);
                    let compassAngle = bData.angle ? parseFloat(bData.angle) : 0;

                    compass.set({
                        left: cx,
                        top: cy,
                        originX: 'center',
                        originY: 'center',
                        angle: compassAngle,
                        scaleX: scaleFactor,
                        scaleY: scaleFactor,
                        selectable: false,
                        evented: false
                    });
                    targetCanvas.add(compass);
                    compass.bringToFront();
                    targetCanvas.renderAll();
                });
                return;
            }

            let isBooked = (unit.availability_status === 'booked');
            let isHold = (unit.availability_status === 'hold');
            let isLocked = (unit.availability_status === 'locked');
            let entityType = unit.entity_type.toLowerCase();
            let isBookableEntity = (entityType.includes('plot') || entityType.includes('commercial') || entityType.includes(
                'villa') || entityType.includes('simplex') || entityType.includes('duplex'));
            let bgColor = bData.color || 'transparent';
            let txtColor = bData.text_color || '#000000';
            let fillCol = bgColor !== 'transparent' ? hexToRgba(bgColor, 1) : bgColor;
            let strokeCol = '#1a1a1a';
            let sWidth = 1;

            let isMyHold = false;
            let dispName = unit.display_unit_number || unit.unit_number;

            if (initialBookedPlotIds.includes(unit.id)) {
                isMyHold = true;
                if (!finalSelectedPlots.find(p => p.id === unit.id)) {
                    finalSelectedPlots.push({
                        id: unit.id,
                        unit_number: unit.unit_number,
                        area_taken: unit.virtual_area || unit.area?.area_name,
                        is_sliced: unit.is_sliced,
                        db_record: unit,
                        added_at: Date.now()
                    });
                }
            } else if (finalSelectedPlots.find(p => p.id === unit.id)) {
                isMyHold = true;
            }

            if (unit.is_temp_rem) {
                isMyHold = false;
            }

            if (isBookableEntity) {
                if (fillCol === 'transparent') fillCol = 'rgba(255,255,255,0.7)';
                if (isMyHold) {
                    fillCol = 'rgba(0,123,255,0.6)';
                    strokeCol = '#0056b3';
                    isBooked = false;
                    isHold = false;
                    isLocked = false;
                } else if (isBooked) {
                    fillCol = 'rgba(128, 0, 0, 1)';
                    strokeCol = '#4d0000';
                    txtColor = '#ffffff';
                } else if (isHold) {
                    fillCol = 'rgba(255,193,7,1)';
                    strokeCol = '#d39e00';
                } else if (isLocked) {
                    fillCol = 'rgba(255,193,7,0.85)';
                    strokeCol = '#d39e00';
                }
            } else {
                strokeCol = 'transparent';
                sWidth = 0;
            }

            let minX = Math.min(...points.map(p => p.x)),
                minY = Math.min(...points.map(p => p.y));
            let maxX = Math.max(...points.map(p => p.x)),
                maxY = Math.max(...points.map(p => p.y));
            let cx = minX + (maxX - minX) / 2,
                cy = minY + (maxY - minY) / 2;
            let polyW = maxX - minX,
                polyH = maxY - minY;
            let unitNumStr = unit.unit_number.toString().trim();
            let dispNameStr = dispName.toString().trim();
            let isMergedGroup = (unitNumStr !== dispNameStr);
            let anchorPart = dispNameStr.split('+')[0].trim();
            let isGroupAnchor = (!isMergedGroup || unitNumStr === anchorPart);
            let textToDraw = isGroupAnchor ? dispNameStr : "";
            if (isMergedGroup) {
                strokeCol = fillCol;
                sWidth = 2.5;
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
                top: 0
            });

            let textAngle = bData.text_angle ? parseFloat(bData.text_angle) : 0;
            let dbTextSize = bData.text_size ? parseFloat(bData.text_size) : 50;
            let isRotated = (Math.abs(textAngle) === 90 || Math.abs(textAngle) === 270);
            let textLenLimit = Math.max(1, dispNameStr.length * 0.55);
            let maxAllowedWidth = (isRotated ? polyH : polyW) * 0.8 / textLenLimit;
            let maxAllowedHeight = (isRotated ? polyW : polyH) * 0.7;
            let textSize = Math.min(dbTextSize, maxAllowedHeight, maxAllowedWidth);
            if (textSize < 8) textSize = 8;

            let text = new fabric.Text(textToDraw, {
                left: 0,
                top: 0,
                fontSize: textSize,
                fill: txtColor,
                originX: 'center',
                originY: 'center',
                fontWeight: 'bold',
                angle: textAngle
            });

            let group = new fabric.Group([poly, text], {
                left: cx,
                top: cy,
                originX: 'center',
                originY: 'center',
                selectable: false,
                evented: true,
                hoverCursor: (isBooked || (isHold && !isMyHold) || isLocked || !isBookableEntity) ? 'not-allowed' :
                    'pointer',
                db_data: unit
            });

            group.on('mousedown', function() {
                let data = this.db_data;
                let isBookableEntity = (data.virtual_area != null || data.property_area_id != null);
                if (!isBookableEntity) return;

                if (data.is_temp_rem) {
                    return Swal.fire('Info',
                        `Ye bacha hua tukda (${data.unit_number}) hai. Current booking save hone ke baad ye naye booking ke liye available hoga.`,
                        'info');
                }

                if (isMyHold) {
                    let exists = finalSelectedPlots.find(p => p.id === data.id);
                    if (exists) {
                        currentSelectedArea -= parseFloat(exists.area_taken);
                        finalSelectedPlots = finalSelectedPlots.filter(p => p.id !== data.id);

                        let objectsToRemove = targetCanvas.getObjects().filter(obj =>
                            obj.db_data && (
                                obj.db_data.id === data.id ||
                                obj.db_data.temp_parent_id === data.id ||
                                (exists.rem_unit_number && obj.db_data.unit_number === exists.rem_unit_number)
                            )
                        );
                        objectsToRemove.forEach(obj => targetCanvas.remove(obj));

                        let tempRevert = JSON.parse(JSON.stringify(exists.db_record));
                        tempRevert.availability_status = 'available';
                        tempRevert.display_unit_number = tempRevert.unit_number;
                        tempRevert.is_sliced = false;
                        initialBookedPlotIds = initialBookedPlotIds.filter(id => id !== data.id);
                        createInteractivePlot(tempRevert, targetCanvas);

                        // Baaki selected plots ka merged label wapas refresh karo
                        refreshSelectedGroupLabels(targetCanvas);
                        updateMapUI();

                        if (finalSelectedPlots.length === 0) {
                            $('#base_amount').val('0.00');
                            $('#priceBreakdownBox').slideUp();
                            calculateFinalMath();
                        } else {
                            fetchLivePrice(true);
                        }
                        $.post('/api/v1/bookings/toggle-hold', {
                            unit_id: data.id,
                            action: 'release',
                            _token: $('meta[name="csrf-token"]').attr('content')
                        });
                    }
                    return;
                }

                let statusLower = (data.availability_status || '').toString().toLowerCase().trim();
                if (statusLower !== 'available' && !isMyHold) {
                    return Swal.fire('Not Available!',
                        `Plot ${data.unit_number} is already ${statusLower.toUpperCase()}.`, 'warning');
                }

                let selectedTypeText = $('#property_type_id option:selected').text().toLowerCase();
                let selectedCatText = $('#property_category_id option:selected').text().toLowerCase();
                let isSelectingMixed = selectedTypeText.includes('mixed');
                let isSelectingCommercial = selectedTypeText.includes('commercial') || selectedCatText.includes(
                    'commercial');
                let isSelectingVilla = selectedTypeText.includes('villa') || selectedTypeText.includes('house') ||
                    selectedTypeText.includes('duplex') || selectedTypeText.includes('simplex');

                let eTypeLower = (data.entity_type || '').toLowerCase();
                let eCatLower = (data.category && data.category.category_name) ? data.category.category_name
                    .toLowerCase() : '';
                let isEntityCommercial = eTypeLower.includes('commercial') || eCatLower.includes('commercial');
                let isEntityVilla = eTypeLower.includes('villa') || eTypeLower.includes('simplex') || eTypeLower
                    .includes('duplex') || eTypeLower.includes('house');
                let isEntityPlot = eTypeLower.includes('plot') || isEntityCommercial;

                if (isSelectingMixed) {
                    if (!isEntityPlot && !isEntityVilla) return Swal.fire('Error', 'Invalid entity clicked.',
                        'error');
                } else {
                    if (isSelectingVilla && !isEntityVilla) return Swal.fire('Hold On!',
                        'Aapne form mein Villa/House chuna hai, par map par Plot select kar rahe hain.',
                        'error');
                    if (!isSelectingVilla && isEntityVilla) return Swal.fire('Hold On!',
                        'Aapne form mein Plot chuna hai, par map par bani banayi Villa select kar rahe hain.',
                        'error');
                    if (isSelectingCommercial && !isEntityCommercial) return Swal.fire('Hold On!',
                        'Aapne Commercial select kiya hai, Residential plot select nahi kar sakte!', 'error'
                    );
                    if (!isSelectingCommercial && isEntityCommercial) return Swal.fire('Hold On!',
                        'Aapne Residential select kiya hai, Commercial plot select nahi kar sakte!', 'error'
                    );
                }

                let mBData = (data.is_sliced && data.virtual_boundaries) ? (typeof data.virtual_boundaries ===
                    'string' ? JSON.parse(data.virtual_boundaries) : data.virtual_boundaries) : (typeof data
                    .boundaries === 'string' ? JSON.parse(data.boundaries) : (data.boundaries || {}));
                let roadCount = 0;
                ['east', 'west', 'north', 'south'].forEach(d => {
                    if (mBData[d] && mBData[d].toString().toLowerCase().includes('road')) roadCount++;
                });
                let plotArea = data.virtual_area ? parseFloat(data.virtual_area) : (parseFloat(data.area
                    ?.area_name) || (parseFloat(data.area?.front) * parseFloat(data.area?.length)));
                if (!plotArea) return Swal.fire('Error', 'Dimensions missing in DB.', 'error');
                let neededArea = targetArea - currentSelectedArea;

                if (roadCount >= 2 && plotArea > neededArea) return Swal.fire('Action Blocked!',
                    'Corner plots cannot be sliced.', 'error');

                let isMultiMode = $('#multiLocationMode').is(':checked');
                let forceFullTake = false;
                if (finalSelectedPlots.length > 0) {
                    let selectedChainDbData = finalSelectedPlots.map(fp => fp.db_record);
                    let guardCheck = checkSlicingGuardrails(selectedChainDbData, data, isMultiMode);
                    if (!guardCheck.valid) {
                        if (guardCheck.block_slicing) {
                            if (neededArea < plotArea) return Swal.fire('Action Blocked!', guardCheck.msg +
                                ` You don't have enough required area to take this full plot (${plotArea} SqFt).`,
                                'error');
                            forceFullTake = true;
                        } else {
                            return Swal.fire('Action Blocked!', guardCheck.msg, 'error');
                        }
                    }
                }

                if (neededArea <= 0) return Swal.fire('Done', 'Required area already selected!', 'info');

                Swal.fire({
                    title: `Take Space from ${data.unit_number}`,
                    html: `Plot Size: <b>${plotArea} SqFt</b><br>You Still Need: <b>${neededArea} SqFt</b><br><br><label class='small fw-bold'>Enter SqFt to take from this plot:</label>`,
                    input: 'number',
                    inputValue: forceFullTake ? plotArea : Math.min(plotArea, neededArea),
                    showCancelButton: true,
                    confirmButtonText: '<i class="fas fa-cart-plus"></i> Add to Cart',
                    confirmButtonColor: '#28a745',
                    inputValidator: (value) => {
                        if (!value || value <= 0) return 'Please enter a valid area!';
                        if (value > plotArea) return 'Cannot take more than plot size!';
                        if (value > neededArea) return 'Cannot take more than remaining target area!';
                        if (forceFullTake && parseFloat(value) !== plotArea)
                            return `Slicing not allowed for opposite plots! You must take the full plot (${plotArea} SqFt).`;
                    }
                }).then((result) => {
                    if (result.isConfirmed) {
                        let takeArea = parseFloat(result.value);
                        Swal.fire({
                            title: 'Locking Plot...',
                            allowOutsideClick: false,
                            didOpen: () => {
                                Swal.showLoading();
                            }
                        });
                        $.post('/api/v1/bookings/toggle-hold', {
                            unit_id: data.id,
                            action: 'hold',
                            _token: $('meta[name="csrf-token"]').attr('content')
                        }).done(function(res) {
                            if (!res.success) return Swal.fire('Too Late!', res.message ||
                                'Someone else just selected this plot. Please refresh the map.',
                                'error');

                            let addTime = Date.now();
                            if (plotArea === takeArea) {
                                currentSelectedArea += plotArea;
                                finalSelectedPlots.push({
                                    id: data.id,
                                    unit_number: data.unit_number,
                                    area_taken: plotArea,
                                    is_sliced: false,
                                    db_record: data,
                                    added_at: addTime
                                });
                                targetCanvas.remove(group);
                                refreshSelectedGroupLabels(targetCanvas);
                                if (currentSelectedArea >= targetArea) Swal.fire({
                                    toast: true,
                                    position: 'top-end',
                                    icon: 'success',
                                    title: 'Target Area Reached!'
                                });
                                else Swal.close();
                            } else {
                                let remainingArea = plotArea - takeArea;
                                let takeRatio = takeArea / plotArea;
                                let anchorPlot = (finalSelectedPlots.length > 0) ? (
                                        finalSelectedPlots[0].db_record || finalSelectedPlots[0]) :
                                    data;
                                let bAnchor = (anchorPlot.is_sliced && anchorPlot
                                        .virtual_boundaries) ? (typeof anchorPlot
                                        .virtual_boundaries === 'string' ? JSON.parse(anchorPlot
                                            .virtual_boundaries) : anchorPlot.virtual_boundaries) :
                                    (typeof anchorPlot.boundaries === 'string' ? JSON.parse(
                                        anchorPlot.boundaries) : (anchorPlot.boundaries || {}));
                                let bCurrent = mBData;
                                let anchorNameStr = anchorPlot.unit_number.toString();
                                let slicedNameStr = data.unit_number.toString();
                                let baseCoords = (data.is_sliced && data.virtual_map_coordinates) ?
                                    data.virtual_map_coordinates : data.map_coordinates;
                                let currPts = typeof baseCoords === 'string' ? JSON.parse(
                                    baseCoords) : baseCoords;
                                let currCx = (Math.min(...currPts.map(p => p.x)) + Math.max(...
                                    currPts.map(p => p.x))) / 2;
                                let currCy = (Math.min(...currPts.map(p => p.y)) + Math.max(...
                                    currPts.map(p => p.y))) / 2;

                                let splitAxis = 'X';
                                let pushDirection = 'east';

                                if (finalSelectedPlots.length > 0 && anchorPlot.id !== data.id) {
                                    let anchorRaw = (anchorPlot.is_sliced && anchorPlot
                                            .virtual_map_coordinates) ? anchorPlot
                                        .virtual_map_coordinates : anchorPlot.map_coordinates;
                                    let anchorPts = typeof anchorRaw === 'string' ? JSON.parse(
                                        anchorRaw) : anchorRaw;
                                    let anchorCx = (Math.min(...anchorPts.map(p => p.x)) + Math.max(
                                        ...anchorPts.map(p => p.x))) / 2;
                                    let anchorCy = (Math.min(...anchorPts.map(p => p.y)) + Math.max(
                                        ...anchorPts.map(p => p.y))) / 2;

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
                                    let pMinX = Math.min(...currPts.map(p => p.x)),
                                        pMaxX = Math.max(...currPts.map(p => p.x));
                                    let pMinY = Math.min(...currPts.map(p => p.y)),
                                        pMaxY = Math.max(...currPts.map(p => p.y));
                                    let roadOnTopBottom = false,
                                        roadOnLeftRight = false;
                                    let tol = 30;

                                    (window.currentMapUnits || []).forEach(u => {
                                        if ((u.entity_type || '').toLowerCase().includes(
                                                'road') && u.map_coordinates) {
                                            let rPts = typeof u.map_coordinates ===
                                                'string' ? JSON.parse(u.map_coordinates) : u
                                                .map_coordinates;
                                            if (!Array.isArray(rPts) || rPts.length === 0)
                                                return;
                                            let rMinX = Math.min(...rPts.map(p => p.x)),
                                                rMaxX = Math.max(...rPts.map(p => p.x));
                                            let rMinY = Math.min(...rPts.map(p => p.y)),
                                                rMaxY = Math.max(...rPts.map(p => p.y));

                                            let overlapX = Math.min(pMaxX, rMaxX) - Math
                                                .max(pMinX, rMinX);
                                            let overlapY = Math.min(pMaxY, rMaxY) - Math
                                                .max(pMinY, rMinY);

                                            if (overlapX > 5 && (Math.abs(rMaxY - pMinY) <=
                                                    tol || Math.abs(rMinY - pMaxY) <= tol
                                                )) {
                                                roadOnTopBottom = true;
                                            }
                                            if (overlapY > 5 && (Math.abs(rMaxX - pMinX) <=
                                                    tol || Math.abs(rMinX - pMaxX) <= tol
                                                )) {
                                                roadOnLeftRight = true;
                                            }
                                        }
                                    });

                                    if (roadOnTopBottom && !roadOnLeftRight) {
                                        splitAxis = 'X';
                                        pushDirection = 'east';
                                    } else if (roadOnLeftRight && !roadOnTopBottom) {
                                        splitAxis = 'Y';
                                        pushDirection = 'south';
                                    } else {
                                        let pW = pMaxX - pMinX,
                                            pH = pMaxY - pMinY;
                                        splitAxis = (pH >= pW) ? 'X' : 'Y';
                                        pushDirection = (splitAxis === 'X') ? 'east' : 'south';
                                    }
                                }

                                let childNames = getSplitChildNames(data.unit_number.toString());
                                let bookedName = childNames.booked; // e.g. 76A ya 76A1
                                let remName = childNames.remaining; // e.g. 76B ya 76A2

                                let bBooked = JSON.parse(JSON.stringify(bCurrent));
                                let bRem = JSON.parse(JSON.stringify(bCurrent));
                                if (pushDirection === 'south') {
                                    bBooked.south = remName;
                                    bRem.north = bookedName;
                                } else if (pushDirection === 'north') {
                                    bBooked.north = remName;
                                    bRem.south = bookedName;
                                } else if (pushDirection === 'east') {
                                    bBooked.east = remName;
                                    bRem.west = bookedName;
                                } else if (pushDirection === 'west') {
                                    bBooked.west = remName;
                                    bRem.east = bookedName;
                                }

                                let splitCoords = calculateSplitCoordinates(baseCoords, bCurrent,
                                    takeRatio, splitAxis, pushDirection);

                                currentSelectedArea += takeArea;
                                finalSelectedPlots.push({
                                    id: data.id,
                                    unit_number: data.unit_number,
                                    booked_unit_number: bookedName,
                                    rem_unit_number: remName,
                                    push_direction: pushDirection,
                                    area_taken: takeArea,
                                    is_sliced: true,
                                    original_area: plotArea,
                                    remaining_area: remainingArea,
                                    booked_coords: splitCoords.booked_coords,
                                    rem_coords: splitCoords.rem_coords,
                                    booked_boundaries: bBooked,
                                    rem_boundaries: bRem,
                                    db_record: data,
                                    added_at: addTime
                                });

                                targetCanvas.remove(group);
                                refreshSelectedGroupLabels(targetCanvas);

                                let tempRem = JSON.parse(JSON.stringify(data));
                                tempRem.id = 'temp_rem_' + data.id;
                                tempRem.temp_parent_id = data.id;
                                tempRem.is_temp_rem = true;
                                tempRem.unit_number = remName;
                                tempRem.display_unit_number = remName;
                                tempRem.availability_status = 'available';
                                tempRem.is_sliced = false;
                                tempRem.boundaries = bRem;
                                tempRem.map_coordinates = splitCoords.rem_coords;
                                tempRem.virtual_boundaries = null;
                                tempRem.virtual_map_coordinates = null;
                                tempRem.virtual_area = remainingArea;
                                tempRem.area = {
                                    area_name: remainingArea,
                                    measurement_unit: 'Sq Ft'
                                };
                                createInteractivePlot(tempRem, targetCanvas);

                                Swal.fire({
                                    toast: true,
                                    position: 'top-end',
                                    icon: 'success',
                                    title: 'Added to Cart! 🛒',
                                    html: `Took <b>${takeArea} SqFt</b> as <b>${bookedName}</b> (Remaining: <b>${remName}</b>).`,
                                    showConfirmButton: false,
                                    timer: 3000
                                });
                            }
                            updateMapUI();
                            targetCanvas.renderAll();
                        }).fail(function() {
                            Swal.fire('Network Error', 'Failed to lock the plot.', 'error');
                        });
                    }
                });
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
            if (currentSelectedArea < targetArea) return Swal.fire('Wait',
                `You still need ${targetArea - currentSelectedArea} SqFt.`, 'warning');
            let plotNames = finalSelectedPlots.map(p => p.is_sliced ?
                `${p.booked_unit_number || getSplitChildNames(p.unit_number).booked} (Sliced: ${p.area_taken})` :
                p.unit_number
            ).join(' + ');
            $('#selected_plots_text').val(plotNames);
            $('#booking_plot_data').val(JSON.stringify(finalSelectedPlots));
            $('#bookingMapModal').modal('hide');
            fetchLivePrice(true);
        }

        function fetchLivePrice(showLoader = true) {
            if (!finalSelectedPlots || finalSelectedPlots.length === 0) return;
            if (showLoader) {
                Swal.fire({
                    title: 'Calculating Price...',
                    allowOutsideClick: false,
                    didOpen: () => {
                        Swal.showLoading();
                    }
                });
            }

            $.post('/api/v1/bookings/calculate-live-price', {
                plots: JSON.stringify(finalSelectedPlots),
                property_type_id: $('#property_type_id').val(), // 👈 NAYA ADD KIYA
                property_category_id: $('#property_category_id').val(), // 👈 NAYA ADD KIYA
                villa_category_id: $('#villa_category_id').val(), // 👈 NAYA ADD KIYA
                property_sub_type_id: $('#property_sub_type_id').val(),
                emi_plan_id: $('#emi_plan_id').val(),
                _token: $('meta[name="csrf-token"]').attr('content')
            }, function(res) {
                if (res.success) {
                    if (showLoader) Swal.close();
                    $('#base_amount').val(res.original_base_amount.toFixed(2));
                    window.currentEmiDiscount = res.total_emi_discount;
                    window.currentUnitRates = (res.details || []).map(d => ({
                        unit: d.unit,
                        original_rate: parseFloat(d.original_rate) || 0,
                        effective_rate: parseFloat(d.effective_rate) || 0,
                        emi_discount_per_sqft: parseFloat(d.emi_discount_per_sqft) || 0
                    }));
                    window.currentEmiDiscountPerSqft = (res.details && res.details.length > 0) ?
                        (parseFloat(res.details[0].emi_discount_per_sqft) || 0) :
                        0;

                    let breakdownHtml = '<ul class="mb-0 ps-3">';
                    res.details.forEach(d => {
                        let emiText = d.emi_discount_per_sqft > 0 ?
                            `<span class="text-danger fw-bold">(EMI Discount: ₹${d.emi_discount_per_sqft}/SqFt)</span>` :
                            '';
                        breakdownHtml +=
                            `<li class="mb-1"><b>${d.unit}:</b> Orig. Rate: ₹${d.original_rate}/SqFt ${emiText} | <span class="text-primary fw-bold">Final Rate: ₹${parseFloat(d.effective_rate).toFixed(2)}/SqFt</span>. <br> <span class="ms-3 text-muted">Plot Value: ₹${d.plot_cost.toFixed(2)} + Additional Charges: ₹${d.charges_amount.toFixed(2)} = <b>Total Original: ₹${d.total_original_value.toFixed(2)}</b></span></li>`;
                    });
                    breakdownHtml += '</ul>';
                    let emiTextVal = $('#emi_plan_id option:selected').text();
                    if (emiTextVal && emiTextVal !== 'Select EMI Plan (Optional)' && emiTextVal !==
                        'Select Option') {
                        breakdownHtml +=
                            `<div class="mt-2 text-success fw-bold"><i class="fas fa-check"></i> Applied EMI Plan: ${emiTextVal} <br> Total EMI Savings: ₹${res.total_emi_discount.toFixed(2)}</div>`;
                    }
                    $('#priceBreakdownContent').html(breakdownHtml);
                    $('#priceBreakdownBox').slideDown();
                    calculateFinalMath();
                    if (showLoader) {
                        Swal.fire({
                            toast: true,
                            position: 'top-end',
                            icon: 'success',
                            title: 'Live Price Updated!',
                            showConfirmButton: false,
                            timer: 3000
                        });
                    }
                } else {
                    if (showLoader) Swal.fire('Pricing Error', res.message, 'error');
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
                this.selection = false;
            });
        }
    </script>
@endpush
