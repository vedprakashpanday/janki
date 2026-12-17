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
                    <div class="col-md-3">
                        <label class="form-label small fw-bold">Booking Date <span class="text-danger">*</span></label>
                        <input type="date" class="form-control" id="booking_date" name="booking_date"
                            value="{{ date('Y-m-d') }}" required>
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
                            <button type="button" class="btn btn-primary btn-sm fw-bold" onclick="openQuickCustomerModal()"
                                title="Add New Customer">
                                <i class="fas fa-user-plus"></i>
                            </button>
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
                            placeholder="e.g. 1000">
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
                    <div id="priceBreakdownBox" class="alert alert-secondary p-2 mb-3 border-info shadow-sm"
                        style="display:none;">
                        <h6 class="fw-bold mb-1 text-info"><i class="fas fa-info-circle"></i> Calculation Breakdown (Staff
                            Only)</h6>
                        <div id="priceBreakdownContent" class="small text-dark"></div>
                    </div>

                    <!-- STANDARD DISCOUNT BOX -->
                    <div class="row g-3 mb-3 border-bottom pb-3" id="standardDiscountBox">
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

                    <!-- Cadre Discount Box -->
                    <div class="mb-3 p-3 bg-light rounded border border-danger shadow-sm" id="cadreDiscountBox"
                        style="display:none;">
                        <h6 class="fw-bold text-danger border-bottom pb-2 mb-3"><i class="fas fa-users"></i> Associate
                            Cadre Sacrifice Pool</h6>
                        <div class="row g-2 mb-1 d-none d-md-flex text-muted small fw-bold">
                            <div class="col-md-3">Associate Member</div>
                            <div class="col-md-3">From Designation</div>
                            <div class="col-md-3">To Designation</div>
                            <div class="col-md-2">Sacrifice Type</div>
                            <div class="col-md-1 text-center">Action</div>
                        </div>
                        <div id="sacrificeRowsContainer"></div>
                        <div class="row mt-3 align-items-center">
                            <div class="col-md-6">
                                <button type="button" class="btn btn-sm btn-outline-danger fw-bold"
                                    onclick="addSacrificeRow()"><i class="fas fa-plus"></i> Add Associate Member</button>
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
                        <!-- 🔥 FIX 2: EMI PLAN UI FIX (Sirf Toggle Dikhayi Dega Start Me) 🔥 -->
                        <div class="col-md-3">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <label class="form-label small fw-bold mb-0">EMI Plan</label>
                                <div class="form-check form-switch mb-0">
                                    <input class="form-check-input" type="checkbox" id="customEmiToggle">
                                    <label class="form-check-label small text-primary" style="font-size: 0.75rem;"
                                        for="customEmiToggle">Turn On For EMI Plan</label>
                                </div>
                            </div>

                            <!-- Ye poora box chhupa rahega jab tak toggle on na ho -->
                            <div id="customEmiWrapper" style="display: none;" class="mb-2">
                                <div class="input-group input-group-sm shadow-sm mb-2">
                                    <span class="input-group-text bg-primary text-white border-primary"><i
                                            class="fas fa-calendar-alt"></i></span>
                                    <input type="number" class="form-control border-primary fw-bold"
                                        id="custom_emi_months" name="custom_emi_months"
                                        placeholder="Total Months (e.g. 15)">
                                </div>
                                <select class="form-select select2-init mb-2" id="emi_plan_id" name="emi_plan_id">
                                    <option value="">Select Option</option>
                                </select>

                                <!-- 🔥 NAYA: Downpayment Input 🔥 -->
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
                        <div class="col-md-2">
                            <label class="form-label small fw-bold text-primary">Final Rate (₹/SqFt)</label>
                            <input type="text" class="form-control bg-light text-primary fw-bold" id="final_rate"
                                name="final_rate" readonly value="0.00">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label small fw-bold">Base Amount (₹)</label>
                            <input type="number" step="0.01" class="form-control bg-light fw-bold" id="base_amount"
                                name="base_amount" readonly value="0.00">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label small fw-bold text-danger">Total Discount (₹)</label>
                            <input type="text" class="form-control bg-light text-danger fw-bold" id="discount_amount"
                                name="discount_amount" readonly value="0.00">
                        </div>
                        <div class="col-md-3">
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

    <!-- 🟢 IMPORTED CUSTOMER ENTRY MODAL 🟢 -->
    <div class="modal fade" id="customerModal" data-bs-backdrop="static" tabindex="-1" style="z-index: 1055;">
        <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content border-0 shadow">
                <div class="modal-header bg-light border-bottom-0">
                    <h5 class="modal-title fw-bold" style="color: var(--sidebar-bg);"><i
                            class="fas fa-user-plus me-2 text-primary"></i> Register Quick Customer</h5>
                    <button type="button" class="btn-close shadow-none" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4 bg-light">
                    <form id="customerForm" enctype="multipart/form-data">
                        <input type="hidden" id="edit_id">

                        <ul class="nav nav-tabs px-4 pt-3 bg-light" role="tablist">
                            <li class="nav-item" role="presentation">
                                <button class="nav-link active fw-bold" data-bs-toggle="tab"
                                    data-bs-target="#tab-personal" type="button" role="tab"><i
                                        class="fas fa-user me-1"></i> Personal Info</button>
                            </li>
                            <li class="nav-item" role="presentation">
                                <button class="nav-link fw-bold" data-bs-toggle="tab" data-bs-target="#tab-bank"
                                    type="button" role="tab"><i class="fas fa-university me-1"></i> Bank
                                    Details</button>
                            </li>
                            <li class="nav-item" role="presentation">
                                <button class="nav-link fw-bold" data-bs-toggle="tab" data-bs-target="#tab-nominee"
                                    type="button" role="tab"><i class="fas fa-user-shield me-1"></i> Nominee
                                    Info</button>
                            </li>
                            <li class="nav-item" role="presentation">
                                <button class="nav-link fw-bold" data-bs-toggle="tab" data-bs-target="#tab-docs"
                                    type="button" role="tab"><i class="fas fa-file-upload me-1"></i>
                                    Documents</button>
                            </li>
                        </ul>

                        <div class="tab-content p-4">
                            <!-- PERSONAL TAB -->
                            <div class="tab-pane fade show active" id="tab-personal" role="tabpanel">
                                <div class="row g-3">
                                    <div class="col-12 mb-3 pb-3 border-bottom bg-light p-3 rounded"
                                        id="old_customer_block">
                                        <div class="form-check form-switch mb-2">
                                            <input class="form-check-input" type="checkbox" id="is_old_customer"
                                                name="is_old_customer" value="true">
                                            <label class="form-check-label fw-bold text-primary" for="is_old_customer">Is
                                                it an Old Customer?</label>
                                        </div>
                                        <div id="old_customer_sec" style="display:none;" class="row g-2">
                                            <div class="col-md-5">
                                                <select class="form-select fw-bold" id="old_search_company">
                                                    <option value="">-- All Companies --</option>
                                                </select>
                                            </div>
                                            <div class="col-md-7 position-relative">
                                                <input type="text" class="form-control" id="old_search_input"
                                                    list="oldCustomerList" placeholder="Search by Name/ID/Code..."
                                                    autocomplete="off">
                                                <datalist id="oldCustomerList"></datalist>
                                                <input type="hidden" name="old_customer_code" id="old_customer_code">
                                            </div>
                                        </div>
                                    </div>

                                    <div class="row g-3 mb-4 pb-3 border-bottom" id="standardFormFields">
                                        <div class="col-md-3" id="wrap_company">
                                            <label class="form-label text-secondary small">Select Company <span
                                                    class="text-danger">*</span></label>
                                            <select class="form-select" id="f_company" name="company_id" required>
                                                <option value="">Select Company</option>
                                            </select>
                                        </div>
                                        <div class="col-md-3" id="wrap_branch">
                                            <label class="form-label text-secondary small">Select Branch <span
                                                    class="text-info">(Leave blank for HO)</span></label>
                                            <select class="form-select" id="f_branch" name="branch_id">
                                                <option value="">Head Office</option>
                                            </select>
                                        </div>
                                        <div class="col-md-3">
                                            <label class="form-label text-secondary small">Customer ID <span
                                                    class="text-danger">*</span></label>
                                            <input type="text" name="customer_id"
                                                class="form-control fw-bold text-primary bg-light" id="f_cust_id"
                                                readonly>
                                        </div>
                                        <div class="col-md-3">
                                            <label class="form-label text-secondary small">Customer Code <span
                                                    class="text-danger">*</span></label>
                                            <input type="text" name="customer_code"
                                                class="form-control fw-bold text-success bg-light" id="f_cust_code"
                                                readonly>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label text-secondary small">Team Head <span
                                                    class="text-danger">*</span></label>
                                            <div class="d-flex gap-2">
                                                <div class="flex-grow-1">
                                                    <select class="form-select border-warning" name="team_head"
                                                        id="f_team_head" required>
                                                        <option value="">Select Team Head</option>
                                                    </select>
                                                </div>
                                                <button type="button"
                                                    class="btn btn-warning fw-bold px-3 text-dark text-nowrap"
                                                    id="btnOpenDeclaration" disabled>
                                                    <i class="fas fa-sitemap me-1"></i> Declaration
                                                </button>
                                            </div>
                                            <input type="hidden" name="declaration_token" id="f_declaration_token">
                                        </div>
                                        <div class="col-md-4">
                                            <label class="form-label text-secondary small">Associate Member
                                                (Optional)</label>
                                            <select class="form-select" name="member_id" id="f_member_id">
                                                <option value="">Select Associate Member</option>
                                            </select>
                                        </div>
                                        <div class="col-md-3">
                                            <label class="form-label text-secondary small">Login Password <span
                                                    class="text-danger">*</span></label>
                                            <input type="text" name="password"
                                                class="form-control fw-bold text-danger bg-light" id="f_password"
                                                required>
                                        </div>
                                        <div class="col-md-3">
                                            <label class="form-label text-secondary small">Registration Date <span
                                                    class="text-danger">*</span></label>
                                            <input type="date" name="registration_date" class="form-control"
                                                id="f_joining" required>
                                        </div>
                                    </div>

                                    <div class="col-md-4"><label class="form-label text-secondary small">Name in Full
                                            <span class="text-danger">*</span></label><input type="text"
                                            name="customer_name" class="form-control" id="f_name" required
                                            autocomplete="off"></div>
                                    <div class="col-md-4"><label class="form-label text-secondary small">Father's
                                            Name</label><input type="text" name="father_name" class="form-control"
                                            id="f_father"></div>
                                    <div class="col-md-4"><label class="form-label text-secondary small">Spouse's
                                            Name</label><input type="text" name="spouse_name" class="form-control"
                                            id="f_spouse"></div>
                                    <div class="col-md-4"><label class="form-label text-secondary small">Mother's
                                            Name</label><input type="text" name="mothers_name" class="form-control"
                                            id="f_mother"></div>
                                    <div class="col-md-4"><label
                                            class="form-label text-secondary small">Occupation</label><input
                                            type="text" name="occupation" class="form-control" id="f_occupation">
                                    </div>
                                    <div class="col-md-4"><label class="form-label text-secondary small">Date of
                                            Birth</label><input type="date" name="dob" class="form-control"
                                            id="f_dob"></div>

                                    <div class="col-md-4">
                                        <label class="form-label text-secondary small d-block">Gender</label>
                                        <div class="form-check form-check-inline mt-2"><input class="form-check-input"
                                                type="radio" name="gender" value="Male" id="gender_male"><label
                                                class="form-check-label" for="gender_male">Male</label></div>
                                        <div class="form-check form-check-inline mt-2"><input class="form-check-input"
                                                type="radio" name="gender" value="Female" id="gender_female"><label
                                                class="form-check-label" for="gender_female">Female</label></div>
                                        <div class="form-check form-check-inline mt-2"><input class="form-check-input"
                                                type="radio" name="gender" value="Others" id="gender_other"><label
                                                class="form-check-label" for="gender_other">Others</label></div>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label text-secondary small d-block">Marital Status</label>
                                        <div class="form-check form-check-inline mt-2"><input
                                                class="form-check-input marital-radio" type="radio"
                                                name="marital_status" value="Married" id="ms_married"><label
                                                class="form-check-label" for="ms_married">Married</label></div>
                                        <div class="form-check form-check-inline mt-2"><input
                                                class="form-check-input marital-radio" type="radio"
                                                name="marital_status" value="Unmarried" id="ms_unmarried"><label
                                                class="form-check-label" for="ms_unmarried">Unmarried</label></div>
                                    </div>

                                    <div class="col-md-4"><label
                                            class="form-label text-secondary small">Nationality</label><input
                                            type="text" name="nationality" class="form-control" value="Indian"
                                            readonly></div>
                                    <div class="col-md-4"><label class="form-label text-secondary small">Contact No. (+91)
                                            <span class="text-danger">*</span></label><input type="text"
                                            name="customer_mobile" class="form-control" id="f_mobile" maxlength="10"
                                            required></div>
                                    <div class="col-md-4"><label class="form-label text-secondary small">Alternate Mobile
                                            No.</label><input type="text" name="alternate_mobile" class="form-control"
                                            id="f_alt_mobile" maxlength="10"></div>
                                    <div class="col-md-4"><label class="form-label text-secondary small">Email
                                            ID</label><input type="email" name="customer_email" class="form-control"
                                            id="f_email"></div>
                                    <div class="col-md-4"><label class="form-label text-secondary small">Aadhar Card
                                            No.<span class="text-danger">*</span></label><input type="text"
                                            name="aadhar_number" class="form-control" id="f_aadhar" maxlength="12"
                                            placeholder="XXXX XXXX XXXX" required></div>
                                    <div class="col-md-4"><label class="form-label text-secondary small">PAN
                                            NO.</label><input type="text" name="pan_number"
                                            class="form-control text-uppercase" id="f_pan" maxlength="10"></div>
                                    <!-- ================= COMMUNICATION ADDRESS ================= -->
                                    <div class="col-12 mt-4">
                                        <h6 class="text-primary fw-bold border-bottom pb-2 mb-3"><i
                                                class="fas fa-map-marker-alt me-1"></i> Communication Address</h6>
                                    </div>
                                    <div class="col-md-3"><label class="form-label text-secondary small">Ward
                                            No</label><input type="text" name="comm_ward_no" id="comm_ward_no"
                                            class="form-control"></div>
                                    <div class="col-md-3"><label
                                            class="form-label text-secondary small">Mohalla/Village</label><input
                                            type="text" name="comm_mohalla" id="comm_mohalla" class="form-control">
                                    </div>
                                    <div class="col-md-3"><label
                                            class="form-label text-secondary small">Panchayat/Circle</label><input
                                            type="text" name="comm_panchayat" id="comm_panchayat"
                                            class="form-control"></div>
                                    <div class="col-md-3"><label class="form-label text-secondary small">P.O</label><input
                                            type="text" name="comm_po" id="comm_po" class="form-control"></div>
                                    <div class="col-md-3"><label
                                            class="form-label text-secondary small">P.S.</label><input type="text"
                                            name="comm_ps" id="comm_ps" class="form-control"></div>
                                    <div class="col-md-3"><label
                                            class="form-label text-secondary small">Block</label><input type="text"
                                            name="comm_block" id="comm_block" class="form-control"></div>
                                    <div class="col-md-3"><label
                                            class="form-label text-secondary small">District</label><input type="text"
                                            name="comm_district" id="comm_district" class="form-control"></div>
                                    <div class="col-md-3"><label
                                            class="form-label text-secondary small">State</label><input type="text"
                                            name="comm_state" id="comm_state" class="form-control"></div>
                                    <div class="col-md-6"><label
                                            class="form-label text-secondary small">Pincode</label><input type="text"
                                            name="comm_pincode" id="comm_pincode" class="form-control" maxlength="6">
                                    </div>
                                    <div class="col-md-6"><label
                                            class="form-label text-secondary small">Landmark</label><input type="text"
                                            name="comm_landmark" id="comm_landmark" class="form-control"></div>

                                    <!-- ================= CORRESPONDENCE ADDRESS ================= -->
                                    <div class="col-12 mt-3 mb-2 border-top pt-3">
                                        <div class="form-check">
                                            <input class="form-check-input border-primary shadow-sm" type="checkbox"
                                                id="same_as_comm">
                                            <label class="form-check-label fw-bold text-primary" for="same_as_comm">Same
                                                as Communication Address</label>
                                        </div>
                                    </div>
                                    <div class="col-md-3"><label class="form-label text-secondary small">Ward
                                            No</label><input type="text" name="corr_ward_no" id="corr_ward_no"
                                            class="form-control"></div>
                                    <div class="col-md-3"><label
                                            class="form-label text-secondary small">Mohalla/Village</label><input
                                            type="text" name="corr_mohalla" id="corr_mohalla" class="form-control">
                                    </div>
                                    <div class="col-md-3"><label
                                            class="form-label text-secondary small">Panchayat/Circle</label><input
                                            type="text" name="corr_panchayat" id="corr_panchayat"
                                            class="form-control"></div>
                                    <div class="col-md-3"><label class="form-label text-secondary small">P.O</label><input
                                            type="text" name="corr_po" id="corr_po" class="form-control"></div>
                                    <div class="col-md-3"><label
                                            class="form-label text-secondary small">P.S.</label><input type="text"
                                            name="corr_ps" id="corr_ps" class="form-control"></div>
                                    <div class="col-md-3"><label
                                            class="form-label text-secondary small">Block</label><input type="text"
                                            name="corr_block" id="corr_block" class="form-control"></div>
                                    <div class="col-md-3"><label
                                            class="form-label text-secondary small">District</label><input type="text"
                                            name="corr_district" id="corr_district" class="form-control"></div>
                                    <div class="col-md-3"><label
                                            class="form-label text-secondary small">State</label><input type="text"
                                            name="corr_state" id="corr_state" class="form-control"></div>
                                    <div class="col-md-6"><label
                                            class="form-label text-secondary small">Pincode</label><input type="text"
                                            name="corr_pincode" id="corr_pincode" class="form-control" maxlength="6">
                                    </div>
                                    <div class="col-md-6"><label
                                            class="form-label text-secondary small">Landmark</label><input type="text"
                                            name="corr_landmark" id="corr_landmark" class="form-control"></div>
                                </div>
                            </div>

                            <!-- BANK TAB -->
                            <div class="tab-pane fade" id="tab-bank" role="tabpanel">
                                <div class="row g-3">
                                    <div class="col-md-4"><label class="form-label text-secondary small">Account Holder
                                            Name</label><input type="text" name="account_name"
                                            class="form-control fw-medium" id="f_acc_name"></div>
                                    <div class="col-md-4"><label class="form-label text-secondary small">Bank A/c
                                            No.</label><input type="text" name="account_no"
                                            class="form-control fw-medium" id="f_acc_no"></div>
                                    <div class="col-md-4">
                                        <label class="form-label text-secondary small">Select Account Type</label>
                                        <select class="form-select" name="account_type" id="f_acc_type">
                                            <option value="">-- Select Account Type --</option>
                                            <option value="saving">Saving Account</option>
                                            <option value="current">Current Account</option>
                                            <option value="cc">Cash Credit Account</option>
                                            <option value="od">Over Draft Account</option>
                                        </select>
                                    </div>
                                    <div class="col-md-4"><label class="form-label text-secondary small">Bank
                                            Name</label><input type="text" name="bank_name"
                                            class="form-control fw-medium" id="f_bank_name"></div>
                                    <div class="col-md-4"><label class="form-label text-secondary small">Branch
                                            Name</label><input type="text" name="branch"
                                            class="form-control fw-medium" id="f_bank_branch"></div>
                                    <div class="col-md-4"><label class="form-label text-secondary small">IFSC
                                            Code</label><input type="text" name="ifsc_code"
                                            class="form-control fw-medium text-uppercase" id="f_ifsc"></div>
                                </div>
                            </div>

                            <!-- NOMINEE TAB -->
                            <div class="tab-pane fade" id="tab-nominee" role="tabpanel">
                                <div class="row g-3">
                                    <div class="col-md-3"><label class="form-label text-secondary small">Nominee
                                            Name</label><input type="text" name="nominee_name" class="form-control"
                                            id="f_nom_name"></div>
                                    <div class="col-md-3"><label
                                            class="form-label text-secondary small">Relation</label><input type="text"
                                            name="nominee_relation" class="form-control" id="f_nom_relation"
                                            placeholder="e.g. Father, Wife"></div>
                                    <div class="col-md-3"><label class="form-label text-secondary small">S/o, D/o,
                                            W/o</label><input type="text" name="nominee_so_do_wo" class="form-control"
                                            id="f_nom_sodowo"></div>
                                    <div class="col-md-3"><label class="form-label text-secondary small">Date of
                                            Birth</label><input type="date" name="nominee_dob" class="form-control"
                                            id="f_nom_dob"></div>
                                    <div class="col-md-4"><label class="form-label text-secondary small">Nominee Mobile
                                            No</label><input type="text" name="nominee_mobile" class="form-control"
                                            id="f_nom_mobile" maxlength="10"></div>
                                    <div class="col-md-4"><label class="form-label text-secondary small">Alternate Mobile
                                            No</label><input type="text" name="nominee_alternate_mobile"
                                            class="form-control" id="f_nom_alt_mobile" maxlength="10"></div>
                                    <div class="col-md-4"><label class="form-label text-secondary small">Nominee Email
                                            Id</label><input type="email" name="nominee_email" class="form-control"
                                            id="f_nom_email"></div>
                                    <div class="col-md-4"><label class="form-label text-secondary small">Nominee
                                            Aadhar</label><input type="text" name="nominee_aadhar"
                                            class="form-control" id="f_nom_aadhar" maxlength="12"></div>
                                    <div class="col-md-4"><label class="form-label text-secondary small">Nominee
                                            PAN</label><input type="text" name="nominee_pan"
                                            class="form-control text-uppercase" id="f_nom_pan" maxlength="10"></div>
                                    <div class="col-md-4"><label class="form-label text-secondary small">Nominee
                                            Address</label><input type="text" name="nominee_address"
                                            class="form-control" id="f_nom_address"></div>
                                    <div class="col-md-4"><label class="form-label text-secondary small">Nominee PIN
                                            Code</label><input type="text" name="nominee_pincode" class="form-control"
                                            id="f_nom_pincode" maxlength="6"></div>
                                    <div class="col-md-4"><label class="form-label text-secondary small">Nominee
                                            State</label><input type="text" name="nominee_state" class="form-control"
                                            id="f_nom_state"></div>
                                    <div class="col-md-4"><label class="form-label text-secondary small">Nominee
                                            District</label><input type="text" name="nominee_district"
                                            class="form-control" id="f_nom_district"></div>
                                </div>
                            </div>

                            <!-- DOCUMENTS TAB -->
                            <div class="tab-pane fade" id="tab-docs" role="tabpanel">
                                <h6 class="text-primary fw-bold border-bottom pb-2 mb-3"><i
                                        class="fas fa-user-circle me-1"></i> Customer Documents</h6>
                                <div class="row g-3 mb-4">
                                    <div class="col-md-4"><label class="form-label text-secondary small">Upload Aadhar
                                            Card (.pdf)</label><input type="file" name="aadharcard"
                                            class="form-control form-control-sm" accept=".pdf"></div>
                                    <div class="col-md-4"><label class="form-label text-secondary small">Upload PAN Card
                                            (.pdf)</label><input type="file" name="pancard"
                                            class="form-control form-control-sm" accept=".pdf"></div>
                                    <div class="col-md-4"><label class="form-label text-secondary small">Upload Bank
                                            Passbook (.pdf)</label><input type="file" name="bank_passbook_pdf"
                                            class="form-control form-control-sm" accept=".pdf"></div>
                                    <div class="col-md-4"><label class="form-label text-secondary small">Upload Driving
                                            License (.pdf)</label><input type="file" name="drivinglicense"
                                            class="form-control form-control-sm" accept=".pdf"></div>
                                    <div class="col-md-4"><label class="form-label text-secondary small">Upload Passport
                                            (.pdf)</label><input type="file" name="passport"
                                            class="form-control form-control-sm" accept=".pdf"></div>
                                    <div class="col-md-4"><label class="form-label text-secondary small">Passport Size
                                            Photo (Image)</label><input type="file" name="passport_photo"
                                            class="form-control form-control-sm" accept="image/jpeg,image/png,image/webp">
                                    </div>
                                    <div class="col-md-4"><label class="form-label text-secondary small">10th Marksheet
                                            (.pdf)</label><input type="file" name="tenthmarksheet"
                                            class="form-control form-control-sm" accept=".pdf"></div>
                                    <div class="col-md-4"><label class="form-label text-secondary small">12th Marksheet
                                            (.pdf)</label><input type="file" name="twelvethmarksheet"
                                            class="form-control form-control-sm" accept=".pdf"></div>
                                    <div class="col-md-4"><label class="form-label text-secondary small">Graduation
                                            Certificate (.pdf)</label><input type="file" name="graduationcertificate"
                                            class="form-control form-control-sm" accept=".pdf"></div>
                                    <div class="col-md-4"><label class="form-label text-secondary small">PG Certificate
                                            (.pdf)</label><input type="file" name="pgcertificate"
                                            class="form-control form-control-sm" accept=".pdf"></div>
                                    <div class="col-md-4"><label class="form-label text-secondary small">Other Documents
                                            (.pdf)</label><input type="file" name="otherdoc"
                                            class="form-control form-control-sm" accept=".pdf"></div>
                                </div>

                                <h6 class="text-primary fw-bold border-bottom pb-2 mb-3"><i
                                        class="fas fa-user-shield me-1"></i> Nominee Documents</h6>
                                <div class="row g-3">
                                    <div class="col-md-4"><label class="form-label text-secondary small">Nominee Aadhar
                                            Card (.pdf)</label><input type="file" name="nom_aadharcard"
                                            class="form-control form-control-sm" accept=".pdf"></div>
                                    <div class="col-md-4"><label class="form-label text-secondary small">Nominee PAN
                                            Card
                                            (.pdf)</label><input type="file" name="nom_pancard"
                                            class="form-control form-control-sm" accept=".pdf"></div>
                                    <div class="col-md-4"><label class="form-label text-secondary small">Nominee Bank
                                            Passbook (.pdf)</label><input type="file" name="nom_bankpassbook"
                                            class="form-control form-control-sm" accept=".pdf"></div>
                                    <div class="col-md-4"><label class="form-label text-secondary small">Nominee Driving
                                            License (.pdf)</label><input type="file" name="nom_drivinglicense"
                                            class="form-control form-control-sm" accept=".pdf"></div>
                                    <div class="col-md-4"><label class="form-label text-secondary small">Nominee
                                            Passport
                                            (.pdf)</label><input type="file" name="nom_passport"
                                            class="form-control form-control-sm" accept=".pdf"></div>
                                    <div class="col-md-4"><label class="form-label text-secondary small">Nominee
                                            Passport
                                            Photo (Img)</label><input type="file" name="nom_passport_photo"
                                            class="form-control form-control-sm"
                                            accept="image/jpeg,image/png,image/webp">
                                    </div>
                                    <div class="col-md-4"><label class="form-label text-secondary small">Nominee 10th
                                            Marksheet (.pdf)</label><input type="file" name="nom_tenthmarksheet"
                                            class="form-control form-control-sm" accept=".pdf"></div>
                                    <div class="col-md-4"><label class="form-label text-secondary small">Nominee 12th
                                            Marksheet (.pdf)</label><input type="file" name="nom_twelvethmarksheet"
                                            class="form-control form-control-sm" accept=".pdf"></div>
                                    <div class="col-md-4"><label class="form-label text-secondary small">Nominee
                                            Graduation Cert (.pdf)</label><input type="file"
                                            name="nom_graduationcertificate" class="form-control form-control-sm"
                                            accept=".pdf"></div>
                                    <div class="col-md-4"><label class="form-label text-secondary small">Nominee PG
                                            Certificate (.pdf)</label><input type="file" name="nom_pgcertificate"
                                            class="form-control form-control-sm" accept=".pdf"></div>
                                    <div class="col-md-4"><label class="form-label text-secondary small">Nominee Other
                                            Docs (.pdf)</label><input type="file" name="nom_otherdoc"
                                            class="form-control form-control-sm" accept=".pdf"></div>
                                </div>
                            </div>
                        </div>

                        <div class="modal-footer bg-light border-top-0">
                            <button type="button" class="btn btn-secondary px-4"
                                data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" class="btn text-white px-5 shadow-sm fw-medium"
                                style="background-color: var(--brand-primary);" id="saveBtn">Save Customer
                                Details</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- 🟢 IMPORTED DECLARATION FORM MODAL 🟢 -->
    <div class="modal fade" id="declarationModal" tabindex="-1" style="z-index: 1060;" data-bs-backdrop="static">
        <div class="modal-dialog modal-xl modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg">
                <div class="modal-header bg-warning text-dark border-0">
                    <h5 class="modal-title fw-bold"><i class="fas fa-sitemap me-2"></i> Unified Commission Declaration
                        Form</h5>
                    <button type="button" class="btn-close shadow-none" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body bg-light">
                    <div class="row mb-3 bg-white p-3 rounded shadow-sm border border-warning" id="unified_th_row"
                        style="display: none;">
                        <div class="col-md-6">
                            <label class="form-label fw-bold text-dark mb-1"><i
                                    class="fas fa-crown text-warning me-1"></i> Select Unified Team Head for this Group
                                Booking</label>
                            <input type="text" id="unified_team_head_search"
                                class="form-control border-warning fw-bold" list="unifiedTeamHeadList"
                                placeholder="Search Team Head..." autocomplete="off">
                            <datalist id="unifiedTeamHeadList"></datalist>
                            <input type="hidden" id="unified_team_head_id">
                        </div>
                        <div class="col-md-6 d-flex align-items-end">
                            <small class="text-muted fw-bold"><i class="fas fa-info-circle text-primary"></i> Team head
                                select karne ke baad niche hierarchy khud ban jayegi.</small>
                        </div>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-bordered bg-white shadow-sm" id="declarationTable">
                            <thead class="bg-dark text-white">
                                <tr>
                                    <th style="width: 25%;">Select Downline Member</th>
                                    <th style="width: 20%;">Designation From</th>
                                    <th style="width: 20%;">Designation To</th>
                                    <th style="width: 20%;">Commission Type</th>
                                    <th style="width: 15%; text-align: center;">Action</th>
                                </tr>
                            </thead>
                            <tbody id="declarationBody"></tbody>
                        </table>
                    </div>
                </div>
                <div class="modal-footer border-top-0 d-flex justify-content-end">
                    <button type="button" class="btn btn-secondary px-4 fw-bold rounded-pill"
                        data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-success px-5 fw-bold shadow-sm rounded-pill"
                        id="saveQuickDeclarationBtn">Save & Attach Declaration</button>
                </div>
            </div>
        </div>
    </div>

    <!-- 🟢 NAYA: BOOKING PREVIEW & CONFIRMATION MODAL 🟢 -->
    <div class="modal fade" id="bookingConfirmationModal" tabindex="-1" aria-hidden="true"
        data-bs-backdrop="static">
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
                    <h6 class="fw-bold text-primary border-bottom pb-2 mb-3"><i class="fas fa-user-tag me-1"></i> Basic
                        & Property Details</h6>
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
                        <div class="col-md-4"><small class="text-muted d-block">Standard Discount</small><strong
                                id="conf_std_discount" class="text-dark"></strong></div>
                        <div class="col-md-4"><small class="text-muted d-block">Cadre Sacrifice Discount</small><strong
                                id="conf_cadre_discount" class="text-dark"></strong></div>
                        <div class="col-md-4"><small class="text-muted d-block">Total Discount Amount</small><strong
                                id="conf_total_discount" class="text-danger"></strong></div>

                        <!-- 🔥 NAYA: DP AND BALANCE CALCULATION UI 🔥 -->
                        <div class="col-12 mt-3">
                            <div class="d-flex justify-content-end align-items-center bg-light p-2 rounded border mb-2">
                                <span class="text-muted fw-bold me-3">Total Net Payable:</span>
                                <span id="conf_net_payable" class="text-dark fw-bold fs-5"></span>
                            </div>
                            <div
                                class="d-flex justify-content-end align-items-center bg-warning bg-opacity-10 p-2 rounded border border-warning mb-2">
                                <span class="text-muted fw-bold me-3">Downpayment (To Pay Now):</span>
                                <span id="conf_dp_amount" class="text-danger fw-bold fs-5"></span>
                            </div>
                            <div
                                class="d-flex justify-content-end align-items-center bg-white p-2 rounded border border-success shadow-sm">
                                <span class="text-success fw-bold me-3">Left Net Payable Balance:</span>
                                <span id="conf_left_payable" class="text-success fw-bold fs-4"></span>
                            </div>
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
                    <button type="button" class="btn btn-secondary px-4 fw-bold rounded-pill"
                        data-bs-dismiss="modal">Go Back & Edit</button>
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
                        <input type="hidden" id="ir_customer_id" name="customer_id">

                        <div class="row g-3">
                            <div class="col-md-4">
                                <label class="form-label small fw-bold text-info">Admission No.</label>
                                <input type="number" id="ir_admission_no" name="manual_admission_no"
                                    class="form-control fw-bold border-info" placeholder="Auto if empty">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-bold text-info">Receipt No.</label>
                                <input type="number" id="ir_receipt_no" name="manual_receipt_no"
                                    class="form-control fw-bold border-info" placeholder="Auto if empty">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-bold text-warning">Passbook No. <small
                                        class="text-muted">(Optional)</small></label>
                                <input type="text" id="ir_passbook_no" name="passbook_no"
                                    class="form-control fw-bold border-warning" placeholder="Enter Passbook No.">
                            </div>

                            <div class="col-md-4">
                                <label class="form-label small fw-bold">Amount Received (₹) <span
                                        class="text-danger">*</span></label>
                                <input type="number" step="0.01" id="ir_amount" name="amount"
                                    class="form-control fw-bold text-success fs-5" required placeholder="Enter Amount">
                            </div>

                            <div class="col-md-8 d-flex align-items-end">
                                <div id="ir_words_box"
                                    class="alert alert-light border border-success w-100 mb-0 py-2 d-none">
                                    <small class="text-muted fw-bold d-block">Amount in Words (INR):</small>
                                    <span id="ir_words_text" class="fw-bold text-success small"></span>
                                </div>
                            </div>

                            <div class="col-12">
                                <div class="alert alert-info mb-0 py-2 border-info">
                                    <strong><i class="fas fa-layer-group me-1"></i> Auto-Split Preview:</strong>
                                    <span id="ir_split_details_html" class="ms-2">Calculating...</span>
                                </div>
                            </div>

                            <div class="col-md-4">
                                <label class="form-label small fw-bold">Receipt Date <span
                                        class="text-danger">*</span></label>
                                <input type="date" id="ir_receipt_date" name="receipt_date" class="form-control"
                                    value="{{ date('Y-m-d') }}" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-bold">Payment Mode <span
                                        class="text-danger">*</span></label>
                                <select id="ir_payment_mode" name="payment_mode" class="form-select" required>
                                    <option value="Cash">Cash</option>
                                    <option value="Cheque">Cheque</option>
                                    <option value="NEFT">NEFT</option>
                                    <option value="RTGS">RTGS</option>
                                    <option value="IMPS">IMPS</option>
                                    <option value="UPI">UPI</option>
                                </select>
                            </div>

                            <!-- Bank Details -->
                            <div class="col-md-4 ir-bank-details" style="display: none;">
                                <label class="form-label small fw-bold" id="ir_lbl_sender_bank">Sender's Bank</label>
                                <input type="text" name="sender_bank" id="ir_sender_bank" class="form-control"
                                    placeholder="Enter bank name">
                            </div>
                            <div class="col-md-4 ir-bank-details" style="display: none;">
                                <label class="form-label small fw-bold">Receiver's Bank</label>
                                <input type="text" name="bank_name" id="ir_bank_name" class="form-control"
                                    list="ir_ceo_banks_list" placeholder="Type or select bank...">
                                <datalist id="ir_ceo_banks_list"></datalist>
                            </div>
                            <div class="col-md-4 ir-bank-details" style="display: none;">
                                <label class="form-label small fw-bold" id="ir_lbl_chq_no">Trxn / Cheque No.</label>
                                <input type="text" name="chq_no" id="ir_chq_no" class="form-control">
                            </div>
                            <div class="col-md-4 ir-bank-details" style="display: none;">
                                <label class="form-label small fw-bold">Trxn Date</label>
                                <input type="date" name="chq_date" id="ir_chq_date" class="form-control">
                            </div>

                            <!-- CASH OTP SECTION -->
                            <div class="col-12" id="cashOtpSection">
                                <div class="p-3 bg-white border border-danger rounded shadow-sm cash-box">
                                    <label class="form-label small fw-bold text-danger"><i
                                            class="fas fa-shield-alt"></i> Cash Verification OTP</label>
                                    <div class="input-group">
                                        <input type="number" id="ir_cash_otp" name="cash_otp"
                                            class="form-control border-danger fw-bold" placeholder="Enter 6-digit OTP">
                                        <button type="button" class="btn btn-outline-danger fw-bold"
                                            id="btnSendOtp">Send OTP</button>
                                        <button type="button" class="btn btn-danger fw-bold" id="btnVerifyOtp"
                                            disabled>Verify</button>
                                    </div>
                                    <input type="hidden" id="is_cash_verified" value="0">
                                </div>
                            </div>

                            <!-- Signatory Hierarchy -->
                            <div class="col-md-6 border-top pt-3" id="ir_created_by_wrapper" style="display: none;">
                                <label class="form-label small fw-bold text-info">Prepared By (Initiator) <span
                                        class="text-danger">*</span></label>
                                <select id="ir_created_by" name="created_by" class="form-select border-info"></select>
                            </div>
                            <div class="col-md-6 border-top pt-3">
                                <label class="form-label small fw-bold text-success">Authorised Signatory (Checker) <span
                                        class="text-danger">*</span></label>
                                <input type="hidden" id="ir_auth_signatory_id" name="auth_signatory_id">
                                <input type="text" id="ir_auth_signatory_name"
                                    class="form-control bg-success bg-opacity-10 fw-bold border-success text-success"
                                    readonly placeholder="Auto fetching...">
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
        window.currentEmiDpPercent = 0; // 🔥 NAYA: Current DP Percentage track karne ke liye
        window.currentUnitRates = [];
        window.currentEmiDiscountPerSqft = 0;
        let initialBookedPlotIds = [];
        let loggedInTeamHead = null;
        let loggedInTeamHeadDisp = null;
        window.currentBookingIsPlot = true;

        let bookingId = $('#edit_booking_id').val();
        let currentPortal = window.location.pathname.split('/')[1];

        let apiToken = localStorage.getItem(currentPortal + '_token') || localStorage.getItem('admin_token') || localStorage
            .getItem('emp_token');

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

        // ==========================================
        // 2. MAIN DOCUMENT READY (WIZARD LOGIC)
        // ==========================================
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
                    '<i class="fas fa-paper-plane me-2"></i> Request Booking');
                else $('#submitBtnText').html('<i class="fas fa-check-circle me-2"></i> Confirm Booking');

                let isMember = (globalContext.is_member === true || globalContext.role_level === 'member' ||
                    (typeof globalContext.profile_id === 'string' && globalContext.profile_id.includes(
                        '-M/')));
                if (isMember) $('#standardDiscountBox').hide();
                else $('#standardDiscountBox').show();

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
                        bookingId) fetchEditData(bookingId);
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
                calculateFinalMath();
            });

            // 🔥 FIX: Company/Branch/Project/Phase/Type change hone par purana map selection & hold clear karo 🔥
            window.clearSelectedMapPlots = function() {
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

            // Cascading Dropdowns
            $('#company_id').on('change', function(e) {
                if (e.originalEvent || $(this).val()) {
                    clearSelectedMapPlots();
                    let id = $(this).val();
                    $('#branch_id, #project_id, #phase_id, #property_type_id, #property_category_id').html(
                        '<option value="">Select Option</option>').trigger('change.select2');
                    if (id) {
                        loadBranches(id);
                        loadCustomers(id, '');
                    }
                }
            });

            $('#branch_id').on('change', function(e) {
                if (e.originalEvent || $(this).val()) {
                    clearSelectedMapPlots();
                    let cId = $('#company_id').val();
                    let bId = $(this).val();
                    $('#project_id, #phase_id, #property_type_id, #property_category_id').html(
                        '<option value="">Select Option</option>').trigger('change.select2');
                    if (cId && bId) {
                        let apiParam = (bId === 'HO') ? 'null' : bId;
                        let apiBranchId = (bId === 'HO') ? '' : (bId || '');
                        $.get(`/api/v1/projects/get-by-branch/${apiParam}?company_id=${cId}`, function(
                            res) {
                            let o = '<option value="">Select Project</option>';
                            if (res.data) res.data.forEach(p => o +=
                                `<option value="${p.id}">${p.project_name}</option>`);
                            $('#project_id').html(o);
                        });
                        loadCustomers(cId, apiBranchId);
                        loadActiveMembers(cId, apiBranchId);
                    }
                }
            });

            $('#project_id').on('change', function(e) {
                if (e.originalEvent || $(this).val()) {
                    clearSelectedMapPlots(); // 👈 YE LINE ADD KAREIN
                    filterAndLoadPhases($('#company_id').val(), $('#branch_id').val(), $(this).val());
                }
            });

            $('#phase_id').on('change', function(e) {
                if (e.originalEvent || $(this).val()) {
                    clearSelectedMapPlots();
                    let pId = $(this).val();
                    if (pId) {
                        loadEmiPlans(pId);
                        $.get(`/api/v1/property-dependencies/types/${pId}`, function(res) {
                            let o = '<option value="">Select Type</option>';
                            if (res.success && res.data) res.data.forEach(t => o +=
                                `<option value="${t.id}">${t.type_name}</option>`);
                            o +=
                                '<option value="mixed" class="text-primary fw-bold">Mixed Portfolio (Plot + Villa)</option>';
                            $('#property_type_id').html(o).trigger('change');
                        });
                    } else {
                        $('#emi_plan_id').html('<option value="">Select EMI Plan (Optional)</option>');
                        $('#property_type_id').html('<option value="">Select Type</option>');
                    }
                }
            });

            $('#property_type_id').on('change', function(e) {
                if (e.originalEvent || $(this).val()) {
                    clearSelectedMapPlots();
                    let tId = $(this).val();
                    let typeText = $(this).find('option:selected').text().toLowerCase();

                    // 🔥 NAYA: SMART PROPERTY DETECTION + VILLA AREA FIELDS 🔥
                    let isVillaOrMixed = typeText.includes('mixed') || typeText.includes('villa') ||
                        typeText.includes('house') || typeText.includes('duplex') || typeText.includes(
                            'simplex');
                    window.currentBookingIsPlot = !isVillaOrMixed;
                    window.toggleVillaAreaFields(isVillaOrMixed);

                    $('#property_category_id, #villa_category_id, #property_sub_type_id').html(
                        '<option value="">Select Option</option>');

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
                                            'duplex') || catName.includes('villa')) {
                                        o2 +=
                                            `<option value="${c.id}">${c.category_name}</option>`;
                                    } else {
                                        o1 +=
                                            `<option value="${c.id}">${c.category_name}</option>`;
                                    }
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
                                $('#property_category_id').html(o).trigger('change');
                            });
                        }
                    }
                }
            });

            $('#property_category_id, #villa_category_id').on('change', function(e) {
                if (e.originalEvent || $(this).val()) {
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
                            $('#property_sub_type_id').html(o).trigger('change');
                        });
                    }
                }
            });

            // 1. Jab EMI Plan Dropdown Change Ho (Auto DP Fetch)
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
                $('#downpayment_amount').val(dpAmount.toFixed(2));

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
                    if (finalSelectedPlots.length > 0) fetchLivePrice(true);
                }
            });

            // 2. Custom Months Input (Trigger Change Fix)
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
                let downpayment = parseFloat($('#downpayment_amount').val()) ||
                    0; // 🔥 User ka editable DP amount
                let bookingDate = $('#booking_date').val();

                if (!months || months <= 0) return Swal.fire('Wait!',
                    'Please enter a valid number of months.', 'warning');
                if (netPayable <= 0) return Swal.fire('Wait!',
                    'Net payable amount is zero. Please complete map slicing first.', 'warning');
                if (downpayment >= netPayable) return Swal.fire('Wait!',
                    'Downpayment cannot be greater than or equal to Net Payable.', 'warning');
                if (!bookingDate) return Swal.fire('Wait!', 'Please select a Booking Date.', 'warning');

                // 🔥 NAYA FIX: Principal se Downpayment minus karke EMI divide karo
                let emiPrincipal = netPayable - downpayment;
                let emiAmount = (emiPrincipal / months).toFixed(2);

                $('#modal_net_payable').text('₹' + netPayable.toFixed(2));
                $('#modal_tenure').text(months + ' Months');
                $('#modal_emi_amount').text('₹' + emiAmount);

                let html = '';

                // 🔥 NAYA FIX: Table me Downpayment sabse pehle dikhao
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
                    // 🔥 Token Mode: Plot/Map nahi chahiye
                    $('#selected_plots_text').val('Token Booking - No Map Required');
                    $('#multiLocationWrapper').hide();
                    $('#tempPlotWrapper').slideDown();

                    $('#temp_plot').removeAttr('required');
                    $('#total_area').removeAttr('required');

                    // 🔥 NAYA FIX: Base Amount ko free kar diya (0 is allowed)
                    $('#base_amount').removeAttr('readonly').removeClass('bg-light').addClass(
                        'border-primary').attr('placeholder', 'Enter Approx Total Value (Optional)');
                    $('#base_amount').removeAttr('min'); // Remove minimum value validation
                    $('#base_amount').removeAttr('required'); // Remove required

                    $('#btnOpenMap').prop('disabled', true).hide();
                } else {
                    // 🔥 Allotment Mode: Plot aur Exact Values Zaroori Hain
                    $('#base_amount').attr('readonly', true).addClass('bg-light').removeClass(
                        'border-primary');
                    // Wapas minimum 1 validation lagana taaki allotment me 0 na jaye
                    $('#base_amount').attr('min', '1');
                    $('#base_amount').attr('required', true);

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

            // 🔥 UPDATED: Load Cadre Limits with Logged-In Position Tracking 🔥
            window.loadCadreLimits = function(custId, token) {
                Swal.fire({
                    title: 'Loading Hierarchy Limits...',
                    allowOutsideClick: false,
                    didOpen: () => {
                        Swal.showLoading();
                    }
                });
                $.get(`/api/v1/bookings/cadre-limits/${custId}?token_no=${token}&profile_id=${globalContext.profile_id || ''}`,
                    function(limitRes) {
                        Swal.close();
                        if (limitRes.success) {
                            window.cadreAllowedMembers = limitRes.allowed_members;
                            window.loggedInUserPos = limitRes.logged_in_position || 12;
                            $('#cadreDiscountBox').slideDown();
                            if ($('#sacrificeRowsContainer').children().length === 0) window
                                .addSacrificeRow();
                        } else {
                            $('#enableCadreDiscount').prop('checked', false);
                            Swal.fire('Error', limitRes.message, 'error');
                        }
                    });
            };

            // ==============================================================
            // 🔥 NAYA ENGINE: CREATE/EDIT DECLARATION (PLOT VS VILLA SMART LOCK) 🔥
            // ==============================================================

            $('#enableCadreDiscount').off('change').on('change', function() {
                let isChecked = $(this).is(':checked');
                if (!isChecked) {
                    $('#cadreDiscountBox').slideUp();
                    $('#sacrificeRowsContainer').empty();
                    $('#cadre_discount_percentage').val('0 %');
                    calculateFinalMath();
                    return;
                }

                let custIds = $('#customer_id').val();
                if (!custIds || custIds.length === 0) {
                    $(this).prop('checked', false);
                    return Swal.fire('Wait!', 'Please select at least one Customer first!', 'warning');
                }

                let isMultiple = Array.isArray(custIds) && custIds.length > 1;
                let custIdString = Array.isArray(custIds) ? custIds.join(',') : custIds;
                let primaryCustId = Array.isArray(custIds) ? custIds[0] : custIds;

                // Ensure property type is checked before opening modal
                let typeTextCheck = $('#property_type_id').find('option:selected').text().toLowerCase();
                window.currentBookingIsPlot = !(typeTextCheck.includes('mixed') || typeTextCheck.includes(
                    'villa') || typeTextCheck.includes('house') || typeTextCheck.includes('duplex'));

                Swal.fire({
                    title: 'Checking History...',
                    allowOutsideClick: false,
                    didOpen: () => {
                        Swal.showLoading();
                    }
                });

                $.get(`/api/v1/bookings/check-declaration/${custIdString}?profile_id=${globalContext.profile_id || ''}`,
                    function(res) {
                        Swal.close();
                        let loggedInPos = res.logged_in_position || 12;

                        if (isMultiple) {
                            if (res.success && res.has_declaration && res.forms && res.forms.length >
                                0) {
                                let formOptions = {};
                                res.forms.forEach(f => {
                                    formOptions[f.token_no] = `${f.date} — ${f.associate_name}`;
                                });
                                Swal.fire({
                                    title: 'Existing Declaration Found!',
                                    text: 'Is group me kisi customer ka pehle se form majood hai. Ek form choose karein ya naya banayein:',
                                    input: 'select',
                                    inputOptions: formOptions,
                                    inputPlaceholder: 'Select a Form',
                                    showCancelButton: true,
                                    showDenyButton: true,
                                    confirmButtonText: '<i class="fas fa-check"></i> Use Selected',
                                    denyButtonText: '<i class="fas fa-edit"></i> Top-Up / Edit Form',
                                    confirmButtonColor: '#28a745',
                                    denyButtonColor: '#17a2b8',
                                    customClass: {
                                        actions: 'gap-2'
                                    },
                                    inputValidator: (value) => {
                                        return new Promise((resolve) => {
                                            if (value || Swal.getDenyButton()
                                                .contains(document.activeElement))
                                                resolve();
                                            else resolve(
                                                'Please select a form to continue!'
                                            );
                                        });
                                    }
                                }).then((result) => {
                                    if (result.isConfirmed && result.value) {
                                        window.loadCadreLimits(primaryCustId, result.value);
                                    } else if (result.isDenied) {
                                        window.openUnifiedDeclarationModal(res.team_head, res
                                            .team_head_name, res.forms[0].rows || [],
                                            loggedInPos);
                                    } else {
                                        $('#enableCadreDiscount').prop('checked', false);
                                    }
                                });
                            } else {
                                window.openUnifiedDeclarationModal(null, null, [], loggedInPos);
                            }
                        } else {
                            if (res.success && res.has_declaration && res.latest_token) {
                                Swal.fire({
                                    toast: true,
                                    position: 'top-end',
                                    icon: 'success',
                                    title: 'Existing Declaration Auto-Applied!',
                                    showConfirmButton: false,
                                    timer: 3000
                                });
                                window.loadCadreLimits(primaryCustId, res.latest_token);
                            } else {
                                Swal.fire({
                                    title: 'Declaration Missing / Incomplete!',
                                    text: 'Customer ka Declaration Form nahi bhara hai ya Top-Up zaroori hai.',
                                    icon: 'warning',
                                    showCancelButton: true,
                                    confirmButtonColor: '#ffc107',
                                    cancelButtonColor: '#6c757d',
                                    confirmButtonText: '<i class="fas fa-sitemap text-dark"></i> Open Declaration Form',
                                    cancelButtonText: 'Cancel'
                                }).then((result) => {
                                    if (result.isConfirmed) {
                                        let existingRows = (res.forms && res.forms.length > 0) ?
                                            res.forms[0].rows : [];
                                        if (res.team_head && res.team_head_name) window
                                            .openUnifiedDeclarationModal(res.team_head, res
                                                .team_head_name, existingRows, loggedInPos);
                                        else window.openUnifiedDeclarationModal(null, null,
                                            existingRows, loggedInPos);
                                    } else {
                                        $('#enableCadreDiscount').prop('checked', false);
                                    }
                                });
                            }
                        }
                    }).fail(function() {
                    $('#enableCadreDiscount').prop('checked', false);
                    Swal.fire('Error', 'Network connection failed!', 'error');
                });
            });

            // 🔥 FIX 2: Cancel/Close hone par Toggle button wapas OFF karna 🔥
            $('#declarationModal').on('hidden.bs.modal', function() {
                let token = $('#f_declaration_token').val();
                let isQuickCustomerModalOpen = $('#customerModal').hasClass('show');
                if (!token && !isQuickCustomerModalOpen) {
                    $('#enableCadreDiscount').prop('checked', false);
                    $('#cadreDiscountBox').slideUp();
                    $('#sacrificeRowsContainer').empty();
                    $('#cadre_discount_percentage').val('0 %');
                    calculateFinalMath();
                }
            });

            // =========================================================
            // 🔥 NAYA: BOOKING PREVIEW & FINAL SUBMISSION ENGINE 🔥
            // =========================================================

            // 1. PREVIEW BUTTON CLICK (Pehle form ko modal me sajayenge)
            $('#btnPreviewBooking').click(function() {
                // Form HTML5 Validation check
                if (!$('#bookingWizardForm')[0].checkValidity()) {
                    $('#bookingWizardForm')[0].reportValidity();
                    return;
                }

                // 🔥 NAYA FIX: Ensure Customer is selected 🔥
                let custIds = $('#customer_id').val();
                if (!custIds || custIds.length === 0) {
                    return Swal.fire('Error', 'Please select at least one Customer!', 'error');
                }

                let bookingType = $('#booking_type').val(); // Capture early

                // Custom Validations (Allotment specific checks)
                if (bookingType === 'allotment') {
                    if (!$('#booking_plot_data').val()) {
                        return Swal.fire('Error', 'Please select plots from the map first!', 'error');
                    }
                    let baseVal = parseFloat($('#base_amount').val()) || 0;
                    if (baseVal <= 0) {
                        return Swal.fire('Error', 'Base Amount cannot be zero for Instant Allotment.',
                            'error');
                    }
                }

                // 1. Gather Data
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

                // 2. Populate Modal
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

                if ($('#booking_type').val() === 'token') {
                    $('#conf_plots').text('Token Advance: ' + $('#temp_plot').val());
                } else {
                    $('#conf_plots').text($('#selected_plots_text').val());
                }

                $('#conf_booking_type').text($('#booking_type option:selected').text());
                $('#conf_emi_plan').text($('#emi_plan_id').val() ? $('#emi_plan_id option:selected')
                    .text() : 'No EMI (Full Payment)');
                $('#conf_base_amount').text('₹ ' + $('#base_amount').val());
                $('#conf_final_rate').text('₹ ' + ($('#final_rate').val() || '0.00') + ' / SqFt');
                $('#conf_std_discount').text($('#std_discount_percent').val() + '%  (₹' + $(
                    '#std_discount_amount').val() + ')');
                $('#conf_cadre_discount').text($('#cadre_discount_percentage').val());
                $('#conf_total_discount').text('₹ ' + $('#discount_amount').val());

                // 🔥 NAYA FIX: Bootstrap d-flex override issue fixed 🔥
                let netPayable = parseFloat($('#net_payable').val()) || 0;
                bookingType = $('#booking_type').val();
                let isEmiOn = $('#customEmiToggle').is(':checked');

                $('#conf_net_payable').text('₹ ' + netPayable.toFixed(2));

                if (bookingType === 'token') {
                    // TOKEN BOOKING CASE: Remove d-flex and add d-none to completely hide
                    $('#conf_dp_amount').parent().removeClass('d-flex').addClass('d-none');
                    $('#conf_left_payable').parent().removeClass('d-flex').addClass('d-none');
                } else if (bookingType === 'allotment') {
                    // ALLOTMENT CASE: Restore d-flex and remove d-none to show
                    $('#conf_dp_amount').parent().removeClass('d-none').addClass('d-flex');
                    $('#conf_left_payable').parent().removeClass('d-none').addClass('d-flex');

                    if (isEmiOn) {
                        let dpAmount = parseFloat($('#downpayment_amount').val()) || 0;
                        let leftBalance = netPayable - dpAmount;

                        $('#conf_dp_amount').siblings('span.text-muted').text('Downpayment (To Pay Now):');
                        $('#conf_dp_amount').text('₹ ' + dpAmount.toFixed(2));
                        $('#conf_left_payable').text('₹ ' + leftBalance.toFixed(2));
                    } else {
                        // Without EMI
                        $('#conf_dp_amount').siblings('span.text-muted').text('Full Amount (To Pay Now):');
                        $('#conf_dp_amount').text('₹ ' + netPayable.toFixed(2));
                        $('#conf_left_payable').text('₹ 0.00');
                    }
                }
                // 3. Cadre Sacrifice Preview List
                if ($('#enableCadreDiscount').is(':checked') && $('.sacrifice-row').length > 0) {
                    let cadreHtml = '';
                    $('.sacrifice-row').each(function() {
                        let mName = $(this).find('.sac-member option:selected').text();
                        let dFrom = $(this).find('.sac-from option:selected').text();
                        let dTo = $(this).find('.sac-to option:selected').text();
                        let type = $(this).find('.sac-type option:selected').text();
                        if ($(this).find('.sac-member').val()) {
                            cadreHtml +=
                                `<li class="list-group-item px-2 py-1"><i class="fas fa-user-check text-success me-2"></i><b>${mName}</b>: Sacrificed from ${dFrom} to ${dTo} (${type})</li>`;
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

                // Show Confirmation Modal
                $('#bookingConfirmationModal').modal('show');
            });

            // =========================================================
            // 2. FINAL SAVE BUTTON CLICK (Actual API Call Yahan Hogi)
            // =========================================================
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

                let sacrifices = [];
                $('.sacrifice-row').each(function() {
                    let mId = $(this).find('.sac-member').val();
                    let fromId = $(this).find('.sac-from').val();
                    let toId = $(this).find('.sac-to').val();
                    let type = $(this).find('.sac-type').val();
                    if (mId && fromId && toId) sacrifices.push({
                        member_id: mId,
                        from_designation_id: fromId,
                        to_designation_id: toId,
                        discount_type: type
                    });
                });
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

                        bookingType = $('#booking_type').val();
                        let dpAmount = parseFloat($('#downpayment_amount').val()) || 0;
                        let netPayable = parseFloat($('#net_payable').val()) || 0;

                        if (bookingType === 'token') {
                            dpAmount = 0; // Will be manually entered
                        }

                        let isMemberLevel = (globalContext.is_member === true || globalContext
                            .role_level === 'member' || (typeof globalContext.profile_id ===
                                'string' && globalContext.profile_id.includes('-M/')));
                        let hasDirectPermission = globalContext.is_god || (globalContext
                            .permissions && globalContext.permissions.includes(
                                'recp_add_direct'));

                        if ((dpAmount > 0 || bookingType === 'token') && !isMemberLevel &&
                            hasDirectPermission) {
                            let newBookingId = res.booking_id;
                            let cId = $('#company_id').val();
                            let bId = ($('#branch_id').val() === 'HO' ? '' : ($('#branch_id')
                                .val() || ''));

                            // 🔥 Pehle check karo ki kya is customer ki receipt pehle se kati hui hai 🔥
                            $.get(`/api/v1/payments/booking-details/${newBookingId}`, function(
                                bRes) {
                                if (bRes.status === 'success' && bRes.data
                                    .has_existing_receipts) {
                                    // Receipt pehle se kati hai -> Modal skip karo aur seedha redirect karo
                                    Swal.fire('Success!', res.message ||
                                        'Booking saved successfully.', 'success').then(
                                        () => {
                                            window.location.href =
                                                `/${currentPortal}/bookings`;
                                        });
                                    return;
                                }

                                // Receipt nahi kati hai -> Modal populate karke open karo
                                let d = bRes.data || {};
                                $('#ir_company_id').val(cId);
                                $('#ir_branch_id').val(bId);
                                $('#ir_booking_id').val(newBookingId);
                                $('#ir_customer_id').val(d.customer_id || '');
                                $('#ir_receipt_no').val(d.suggested_receipt_no || '');
                                $('#ir_admission_no').val(d.suggested_admission_no || '');
                                $('#ir_passbook_no').val(d.current_passbook_no || '');
                                $('#ir_amount').data('net-payable', d.net_payable ||
                                    netPayable);

                                if (bookingType === 'token') {
                                    $('#ir_amount').val('').prop('readonly', false);
                                } else {
                                    $('#ir_amount').val(dpAmount.toFixed(2)).prop(
                                        'readonly', false);
                                }

                                // CEO Banks datalist load karo
                                $.get('/api/v1/bank-details/ceo-banks?member_id=CEO-01',
                                    function(bankRes) {
                                        if (bankRes.status === 'success') {
                                            let bOpts = '';
                                            bankRes.data.forEach(b => bOpts +=
                                                `<option value="${b.bank_name}">`);
                                            $('#ir_ceo_banks_list').html(bOpts);
                                        }
                                    });

                                // Form Dependencies (Initiators & Signatory)
                                $.get(`/api/v1/payments/form-dependencies?company_id=${cId}&branch_id=${bId}`,
                                    function(depRes) {
                                        if (depRes.status === 'success') {
                                            if (depRes.data.is_god) {
                                                $('#ir_created_by_wrapper').show();
                                                let empOpts =
                                                    '<option value="">Select Prepared By</option>';
                                                (depRes.data.initiators || []).forEach(
                                                    emp => {
                                                        empOpts +=
                                                            `<option value="${emp.id}">${emp.display}</option>`;
                                                    });
                                                $('#ir_created_by').html(empOpts);
                                                $('#ir_auth_signatory_id').val('');
                                                $('#ir_auth_signatory_name').val(
                                                    'Select Initiator First');
                                            } else {
                                                $('#ir_created_by_wrapper').hide();
                                                window.fetchSignatory(depRes.data
                                                    .profile_id, cId, bId);
                                            }
                                        }
                                    });

                                $('#ir_payment_mode').val('Cash').trigger('change');
                                $('#ir_cash_otp').val('').prop('disabled', false);
                                $('#btnSendOtp').text('Send OTP').prop('disabled', false);
                                $('#btnVerifyOtp').text('Verify').removeClass('btn-success')
                                    .addClass('btn-danger').prop('disabled', true);
                                $('.cash-box').removeClass(
                                    'border-success bg-success bg-opacity-10').addClass(
                                    'border-danger');
                                $('#is_cash_verified').val('0');

                                $('#initialReceiptModal').modal('show');
                                window.updateWaterfallPreview();
                            }).fail(function() {
                                Swal.fire('Success!', res.message, 'success').then(() => {
                                    window.location.href =
                                        `/${currentPortal}/bookings`;
                                });
                            });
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

            // =========================================================
            // 💡 RECEIPT MODAL GLOBAL EVENTS & HELPERS 💡
            // =========================================================

            window.fetchSignatory = function(empId, compId, branchId) {
                $('#ir_auth_signatory_name').val('Fetching...');
                $.get(`/api/v1/payments/get-signatory?employee_id=${empId}&company_id=${compId}&branch_id=${branchId}`,
                    function(res) {
                        if (res.status === 'success' && res.data.mapped_auth_signatory) {
                            $('#ir_auth_signatory_id').val(res.data.mapped_auth_signatory.id);
                            $('#ir_auth_signatory_name').val(res.data.mapped_auth_signatory.name);
                        } else {
                            $('#ir_auth_signatory_name').val('No Signatory Mapped!');
                            $('#ir_auth_signatory_id').val('');
                        }
                    });
            };

            $(document).on('change', '#ir_created_by', function() {
                if ($(this).val()) window.fetchSignatory($(this).val(), $('#ir_company_id').val(), $(
                    '#ir_branch_id').val());
                else {
                    $('#ir_auth_signatory_id').val('');
                    $('#ir_auth_signatory_name').val('');
                }
            });

            $(document).off('click', '#btnSendOtp').on('click', '#btnSendOtp', function() {
                let btn = $(this);
                let authId = $('#ir_auth_signatory_id').val();
                let companyId = $('#ir_company_id').val();
                let customerId = $('#ir_customer_id').val();
                if (!authId || !customerId) return Swal.fire('Error', 'Signatory or Customer missing!',
                    'error');

                btn.prop('disabled', true).text('Sending...');
                $.post('/api/v1/payments/send-cash-otp', {
                    _token: $('meta[name="csrf-token"]').attr('content'),
                    amount: $('#ir_amount').val(),
                    auth_signatory_id: authId,
                    company_id: companyId,
                    customer_id: customerId
                }, function(res) {
                    if (res.status === 'success') {
                        Swal.fire({
                            title: 'OTP Generated!',
                            html: `OTP:<br><span class="fs-4 fw-bold text-primary">${res.otp}</span>`,
                            icon: 'success'
                        });
                        $('#btnVerifyOtp, #ir_cash_otp').prop('disabled', false);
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
                let customerId = $('#ir_customer_id').val();
                if (!otp) return Swal.fire('Error', 'Please enter 6-digit OTP', 'error');

                let btn = $(this);
                btn.prop('disabled', true).text('Verifying...');
                $.post('/api/v1/payments/verify-cash-otp', {
                    _token: $('meta[name="csrf-token"]').attr('content'),
                    otp: otp,
                    customer_id: customerId
                }, function(res) {
                    if (res.status === 'success') {
                        $('#is_cash_verified').val('1');
                        $('#btnProcessInitialReceipt').prop('disabled', false);
                        $('.cash-box').removeClass('border-danger').addClass(
                            'border-success bg-success bg-opacity-10');
                        btn.text('Verified!').removeClass('btn-danger').addClass('btn-success');
                        $('#ir_cash_otp, #btnSendOtp').prop('disabled', true);
                    } else {
                        Swal.fire('Error', 'Invalid or Expired OTP', 'error');
                        btn.prop('disabled', false).text('Verify');
                        $('#ir_cash_otp').val('');
                    }
                }).fail(function() {
                    Swal.fire('Error', 'Verification failed.', 'error');
                    btn.prop('disabled', false).text('Verify');
                });
            });

            $(document).on('change', '#ir_payment_mode', function() {
                let mode = $(this).val();
                if (mode === 'Cash') {
                    $('.ir-bank-details').hide().find('input').val('');
                    $('#cashOtpSection').slideDown();
                    $('#is_cash_verified').val('0');
                    $('#btnProcessInitialReceipt').prop('disabled', true);
                } else {
                    $('.ir-bank-details').show();
                    $('#cashOtpSection').slideUp();
                    $('#is_cash_verified').val('1');
                    $('#btnProcessInitialReceipt').prop('disabled', false);
                    $('#ir_lbl_sender_bank').text(mode === 'Cheque' ? "Cheque's Bank" : "Sender's Bank");
                    $('#ir_lbl_chq_no').text(mode === 'Cheque' ? "Cheque No." : "Trxn No.");
                }
            });
            window.updateWaterfallPreview = function() {
                let amount = parseFloat($('#ir_amount').val()) || 0;
                if (amount > 0 && typeof numberToIndianWords === 'function') {
                    $('#ir_words_text').text(numberToIndianWords(amount));
                    $('#ir_words_box').removeClass('d-none');
                } else {
                    $('#ir_words_box').addClass('d-none');
                }
                let netPayable = parseFloat($('#ir_amount').data('net-payable')) || parseFloat($('#net_payable')
                    .val()) || 0;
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

                if (amount === 0) html = '<span class="text-danger fw-bold">No amount received.</span>';
                $('#ir_split_details_html').html(html);
            };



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

            // Dynamically update waterfall split when amount is typed manually
            $(document).on('input', '#ir_amount', function() {
                window.updateWaterfallPreview();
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

        // ==============================================================
        // 3. UNIFIED DECLARATION MODAL LOGIC (SPLIT + STRICT HIERARCHY)
        // ==============================================================
        window.declarationMaxPos = 12; // Global Ceiling for Logged-In User

        // Helper 1: Upar wali rows ko scan karke specific Commission Type (Plot/Const/Both) ki agli starting position nikalna
        window.getMaxPosForCommissionType = function(currentRow, commType, isFirstHeadRow = false) {
            let ceiling = window.declarationMaxPos || 12;
            if (isFirstHeadRow) return ceiling;

            let minPlotToPos = null;
            let minConstToPos = null;
            let currentMemId = currentRow.find('.dec-member-select').val();

            // Current row se upar wali saari rows (locked + active) check karo
            currentRow.prevAll('tr').not('#topup_btn_row').each(function() {
                let r = $(this);
                let rMemId = r.hasClass('locked-row') ? r.data('member') : r.find('.dec-member-select').val();

                // Agar ye split row hai (same member ki dusri row), toh khud ki pehli row ko skip karo
                if (currentMemId && rMemId && currentMemId.toString() === rMemId.toString()) {
                    return true; // continue
                }

                let rType = '';
                let rToPos = null;

                if (r.hasClass('locked-row')) {
                    rType = r.data('type') || 'plot';
                    let dToId = r.data('to');
                    let dObj = allDesignations.find(d => d.id == dToId);
                    if (dObj) rToPos = parseInt(dObj.position);
                } else {
                    rType = r.find('.dec-com-type').val() || 'plot';
                    let posAttr = r.find('.dec-desig-to option:selected').data('pos');
                    if (posAttr !== undefined && posAttr !== '') rToPos = parseInt(posAttr);
                }

                if (rToPos !== null && !isNaN(rToPos)) {
                    if (rType === 'plot' || rType === 'both') {
                        if (minPlotToPos === null || rToPos < minPlotToPos) minPlotToPos = rToPos;
                    }
                    if (rType === 'construction' || rType === 'both') {
                        if (minConstToPos === null || rToPos < minConstToPos) minConstToPos = rToPos;
                    }
                }
            });

            let allowedMax = ceiling;
            if (commType === 'plot') {
                if (minPlotToPos !== null) allowedMax = minPlotToPos - 1;
            } else if (commType === 'construction') {
                if (minConstToPos !== null) allowedMax = minConstToPos - 1;
            } else if (commType === 'both') {
                let pLimit = minPlotToPos !== null ? (minPlotToPos - 1) : ceiling;
                let cLimit = minConstToPos !== null ? (minConstToPos - 1) : ceiling;
                allowedMax = Math.min(pLimit, cLimit);
            }

            return Math.min(allowedMax, ceiling);
        };

        // Helper 2: Kisi bhi row ke 'Designation From' dropdown ko uske Commission Type ke hisaab se refresh karna
        window.refreshRowDesigFrom = function(row) {
            let isFirstHeadRow = (row.attr('data-is-root') === 'true');
            let cType = row.find('.dec-com-type').val() || 'plot';
            let allowedMaxPos = window.getMaxPosForCommissionType(row, cType, isFirstHeadRow);

            let desigFromSelect = row.find('.dec-desig-from');
            let prevVal = desigFromSelect.val();
            let desigFromOptions = '<option value="">-- Select Designation From --</option>';

            allDesignations.forEach(d => {
                if (parseInt(d.position) <= allowedMaxPos) {
                    let sel = (d.id == prevVal) ? 'selected' : '';
                    desigFromOptions +=
                        `<option value="${d.id}" data-pos="${d.position}" ${sel}>${d.designation_name} (Pos: ${d.position})</option>`;
                }
            });

            desigFromSelect.html(desigFromOptions);

            if (!desigFromSelect.val()) {
                row.find('.dec-desig-to').empty().append('<option value="">-- Select Designation To --</option>').prop(
                    'disabled', true);
                row.find('.add-dec-row-btn').prop('disabled', true);
            } else {
                desigFromSelect.trigger('change');
            }
        };

        window.declarationRootSponsorId = '';
        window.declarationTopUpMeta = {
            id: '',
            name: ''
        };

        // Direct + Indirect Downline Loader (Member -> Strictly Own Tree | Admin -> Selected Team Head Tree)
        window.populateDeclarationMemberSelect = function($select, rootSponsorId, preselectId = '', preselectLabel = '',
            includeRootAsOption = false) {
            let isMember = (globalContext.is_member === true || globalContext.role_level === 'member' || (
                typeof globalContext.profile_id === 'string' && globalContext.profile_id.includes('-M/')));
            let effectiveRoot = isMember ? globalContext.profile_id : (rootSponsorId || window
                .declarationRootSponsorId || '');

            if (!effectiveRoot) {
                let fallback = '<option value="">-- Select Member --</option>';
                if (preselectId) fallback +=
                    `<option value="${preselectId}" selected>${preselectLabel || preselectId}</option>`;
                $select.html(fallback);
                return $.Deferred().resolve().promise();
            }

            return $.get({
                url: `/api/v1/declarations/get-downline?sponsor_id=${encodeURIComponent(effectiveRoot)}&all_downline=1`,
                headers: {
                    'Authorization': 'Bearer ' + apiToken
                }
            }).done(function(res) {
                let memOpts = '<option value="">-- Select Member --</option>';
                let addedIds = new Set();

                if (includeRootAsOption && effectiveRoot) {
                    let rootLabel = (String(preselectId) === String(effectiveRoot) && preselectLabel) ?
                        preselectLabel :
                        (isMember ? `My Self (${effectiveRoot})` : (preselectLabel || effectiveRoot));
                    let sel = (String(preselectId) === String(effectiveRoot)) ? 'selected' : '';
                    memOpts += `<option value="${effectiveRoot}" ${sel}>${rootLabel}</option>`;
                    addedIds.add(String(effectiveRoot));
                }

                if (res && res.data && res.data.length > 0) {
                    res.data.forEach(m => {
                        if (!addedIds.has(String(m.member_id))) {
                            let sel = (String(preselectId) === String(m.member_id)) ? 'selected' : '';
                            memOpts +=
                                `<option value="${m.member_id}" ${sel}>${m.member_name} (${m.member_id})</option>`;
                            addedIds.add(String(m.member_id));
                        }
                    });
                }

                if (preselectId && !addedIds.has(String(preselectId))) {
                    memOpts +=
                        `<option value="${preselectId}" selected>${preselectLabel || preselectId}</option>`;
                }

                $select.html(memOpts);
            }).fail(function() {
                let fallback = '<option value="">Failed to load downline</option>';
                if (preselectId) fallback =
                    `<option value="${preselectId}" selected>${preselectLabel || preselectId}</option>`;
                $select.html(fallback);
            });
        };

        window.handleDeclarationTopUp = function() {
            $('#topup_btn_row').remove();
            window.addDeclarationRow(window.declarationTopUpMeta.id, window.declarationMaxPos, true, window
                .declarationTopUpMeta.name);
        };

        window.openUnifiedDeclarationModal = function(prefillThId = null, prefillThName = null, existingRows = [],
            loggedInPos = 12) {
            $('#f_declaration_token').val('');
            let isMember = (globalContext.is_member === true || globalContext.role_level === 'member' || (
                typeof globalContext.profile_id === 'string' && globalContext.profile_id.includes('-M/')));
            let myProfileId = globalContext.profile_id;

            window.declarationMaxPos = parseInt(loggedInPos) || 12;
            $('#declarationBody').empty();
            window.rowCounter = 0;

            let selectedCustomersCount = $('#customer_id').val() ? (Array.isArray($('#customer_id').val()) ? $(
                '#customer_id').val().length : 1) : 0;

            if (prefillThId && prefillThName) {
                if (selectedCustomersCount > 1) {
                    $('#unified_th_row').show();
                    $('#unified_team_head_search').val(prefillThName).prop('readonly', false).removeClass('bg-light')
                        .css('pointer-events', 'auto');
                } else {
                    $('#unified_th_row').hide();
                }
                $('#unified_team_head_id').val(prefillThId);
            } else if (isMember && loggedInTeamHead) {
                $('#unified_th_row').show();
                $('#unified_team_head_search').val(loggedInTeamHeadDisp).prop('readonly', true).addClass('bg-light')
                    .css('pointer-events', 'none');
                $('#unified_team_head_id').val(loggedInTeamHead);
            } else {
                $('#unified_th_row').show();
                $('#unified_team_head_search').val('').prop('readonly', false).removeClass('bg-light').css(
                    'pointer-events', 'auto');
                $('#unified_team_head_id').val('');
            }

            // Root Sponsor Lock: Member -> strictly self | Admin/Employee -> selected Team Head
            window.declarationRootSponsorId = isMember ?
                myProfileId :
                (prefillThId || $('#unified_team_head_id').val() || $('#f_team_head').val() || '');

            if (existingRows && existingRows.length > 0) {
                let highestExistingPos = 0;

                existingRows.forEach(r => {
                    window.rowCounter++;
                    let dFromObj = allDesignations.find(d => d.id == r.designation_from);
                    let pFrom = dFromObj ? parseInt(dFromObj.position) : 0;
                    if (pFrom > highestExistingPos) highestExistingPos = pFrom;

                    let fromDesigName = dFromObj?.designation_name || `ID: ${r.designation_from}`;
                    let toDesigName = allDesignations.find(d => d.id == r.designation_to)?.designation_name ||
                        `ID: ${r.designation_to}`;
                    let cType = r.discount_type || 'plot';
                    let cTypeText = cType === 'both' ? 'Both (Plot+Const)' : (cType === 'construction' ?
                        'Const. Only' : 'Plot Only');

                    let isHidden = (isMember && pFrom > window.declarationMaxPos) ? 'd-none' : '';

                    $('#declarationBody').append(`
                    <tr class="bg-light locked-row ${isHidden}" data-member="${r.member_id}" data-from="${r.designation_from}" data-to="${r.designation_to}" data-type="${cType}">
                        <td><input type="text" class="form-control bg-light text-secondary fw-bold border-0" value="${r.member_id}" readonly></td>
                        <td><input type="text" class="form-control bg-light text-secondary border-0" value="${fromDesigName}" readonly></td>
                        <td><input type="text" class="form-control bg-light text-secondary border-0" value="${toDesigName}" readonly></td>
                        <td><input type="text" class="form-control bg-light text-secondary border-0 text-center fw-bold" value="${cTypeText}" readonly></td>
                        <td class="text-center align-middle"><span class="badge bg-secondary"><i class="fas fa-lock"></i> Locked</span></td>
                    </tr>`);
                });

                let canTopUp = (!isMember) ? (highestExistingPos < 12) : (window.declarationMaxPos >
                    highestExistingPos);

                if (canTopUp) {
                    window.declarationTopUpMeta = {
                        id: isMember ? myProfileId : (prefillThId || ''),
                        name: isMember ? `My Self (${myProfileId})` : (prefillThName || '')
                    };

                    $('#declarationBody').prepend(`
                    <tr id="topup_btn_row">
                        <td colspan="5" class="text-center bg-white py-3 border-bottom-0">
                            <button type="button" class="btn btn-outline-success fw-bold px-4 shadow-sm" onclick="window.handleDeclarationTopUp()">
                                <i class="fas fa-arrow-up me-2"></i> Add Senior Hierarchy (Top-Up)
                            </button>
                        </td>
                    </tr>`);
                }
            } else {
                let startId = prefillThId || (isMember ? loggedInTeamHead : '');
                let startName = prefillThName || (isMember ? loggedInTeamHeadDisp : '');
                if (isMember) {
                    startId = myProfileId;
                    startName = `My Self (${myProfileId})`;
                }
                if (startId) window.addDeclarationRow(startId, window.declarationMaxPos, true, startName);
            }

            $('#declarationModal').modal('show');
        };

        let unifiedTeamHeadMap = {};
        $('#unified_team_head_search').off('input change').on('input change', function() {
            let val = $(this).val();
            let compId = $('#company_id').val();

            if (unifiedTeamHeadMap[val]) {
                let selectedData = unifiedTeamHeadMap[val];
                $('#unified_team_head_id').val(selectedData.id);
                window.declarationRootSponsorId = selectedData.id;
                $('#declarationBody').empty();
                window.rowCounter = 0;
                window.addDeclarationRow(selectedData.id, window.declarationMaxPos || 12, true, val);
                return;
            }

            if (val.length >= 3) {
                let roleLevel = globalContext.role_level || (globalContext.is_member ? 'member' : 'employee');
                let profileId = globalContext.profile_id || '';
                $.get(`/api/v1/declarations/search-team-heads?q=${val}&company_id=${compId||''}&role_level=${roleLevel}&profile_id=${profileId}`,
                    function(res) {
                        let options = '';
                        unifiedTeamHeadMap = {};
                        res.data.forEach(m => {
                            let disp = `${m.member_name} (${m.member_id})`;
                            options += `<option value="${disp}">`;
                            unifiedTeamHeadMap[disp] = {
                                id: m.member_id,
                                pos: m.position
                            };
                        });
                        $('#unifiedTeamHeadList').html(options);
                    });
            }
        });

        let allDesignations = [];
        window.rowCounter = 0;
        $.get('/api/v1/declarations/get-all-designations', function(res) {
            if (res.status === 'success') allDesignations = res.data.sort((a, b) => b.position - a.position);
        });

        window.addDeclarationRow = function(parentSponsorId, maxDesigFromPosition, isFirstRow = false, firstRowName = '',
            forceType = '', isSplitRow = false) {
            window.rowCounter++;
            let rowId = `dec_row_${window.rowCounter}`;

            let defaultType = forceType ? forceType : 'plot';
            let typeOptions = '';
            if (window.currentBookingIsPlot && !forceType) {
                typeOptions = `<option value="plot" selected>Plot Only</option>`;
            } else {
                typeOptions = `
                    <option value="plot" ${defaultType === 'plot' ? 'selected' : ''}>Plot Only</option>
                    <option value="construction" ${defaultType === 'construction' ? 'selected' : ''}>Const. Only</option>
                    <option value="both" ${defaultType === 'both' ? 'selected' : ''}>Both (Plot+Const)</option>
                `;
            }
            let isPlotLocked = (window.currentBookingIsPlot && !forceType);
            let typeDropdown =
                `<select class="form-select border-info fw-bold dec-com-type" required ${isPlotLocked ? 'disabled' : ''}>${typeOptions}</select>`;
            let showSplitBtn = !isPlotLocked && defaultType !== 'both' && !isSplitRow;

            let isRootMember = (isFirstRow && !isSplitRow && $('#declarationBody tr').not('#topup_btn_row').length ===
                0);

            let html = `
                <tr id="${rowId}" data-row="${window.rowCounter}" data-is-root="${isRootMember ? 'true' : 'false'}" data-is-split="${isSplitRow ? 'true' : 'false'}">
                    <td><select class="form-select border-primary fw-bold dec-member-select" required><option value="">Loading...</option></select></td>
                    <td><select class="form-select dec-desig-from" required><option value="">-- Select Designation From --</option></select></td>
                    <td><select class="form-select dec-desig-to" required disabled><option value="">-- Select Designation To --</option></select></td>
                    <td>${typeDropdown}</td>
                    <td class="text-center align-middle text-nowrap">
                        <button type="button" class="btn btn-sm btn-info split-dec-row-btn shadow-sm" style="${showSplitBtn ? '' : 'display:none;'}" title="Split for Const/Plot"><i class="fas fa-code-branch"></i></button>
                        <button type="button" class="btn btn-sm btn-primary add-dec-row-btn shadow-sm" disabled title="Add Downline"><i class="fas fa-plus"></i></button>
                        ${window.rowCounter > 1 ? `<button type="button" class="btn btn-sm btn-danger ms-1 remove-dec-row-btn shadow-sm"><i class="fas fa-trash"></i></button>` : ''}
                    </td>
                </tr>`;

            $('#declarationBody').append(html);
            let newRowObj = $(`#${rowId}`);
            let $memSelect = newRowObj.find('.dec-member-select');

            if (isSplitRow) {
                // Split row same member par locked rahegi
                $memSelect.html(`<option value="${parentSponsorId}" selected>${firstRowName}</option>`)
                    .css('pointer-events', 'none').addClass('bg-light');
                window.refreshRowDesigFrom(newRowObj);
            } else {
                // Har position par Root Sponsor (Member->Self, Admin->Team Head) ke direct + indirect sabhi members
                let rootId = window.declarationRootSponsorId || parentSponsorId;
                let preId = isFirstRow ? parentSponsorId : '';
                let preLabel = isFirstRow ? firstRowName : '';
                window.populateDeclarationMemberSelect($memSelect, rootId, preId, preLabel, isFirstRow)
                    .always(function() {
                        window.refreshRowDesigFrom(newRowObj);
                    });
            }
        };

        // 🔥 THE SPLIT BUTTON LOGIC 🔥
        $(document).off('click', '.split-dec-row-btn').on('click', '.split-dec-row-btn', function() {
            let currentRow = $(this).closest('tr');
            let sponsorId = currentRow.find('.dec-member-select').val();
            let sponsorName = currentRow.find('.dec-member-select option:selected').text();
            let currentType = currentRow.find('.dec-com-type').val();

            if (!sponsorId) return Swal.fire('Error', 'Please select a member first.', 'warning');
            if (currentType === 'both') return Swal.fire('Info',
                'Commission is already set to Both. No need to split.', 'info');

            let newType = (currentType === 'plot') ? 'construction' : 'plot';

            $(this).hide();
            currentRow.find('.add-dec-row-btn').hide();

            window.addDeclarationRow(sponsorId, window.declarationMaxPos, true, sponsorName, newType, true);
        });

        $(document).off('change', '.dec-member-select').on('change', '.dec-member-select', function() {
            let row = $(this).closest('tr');
            window.refreshRowDesigFrom(row);
        });

        $(document).off('change', '.dec-com-type').on('change', '.dec-com-type', function() {
            let row = $(this).closest('tr');
            let isSplitRow = (row.attr('data-is-split') === 'true');
            if ($(this).val() === 'both' || isSplitRow) row.find('.split-dec-row-btn').hide();
            else if (!window.currentBookingIsPlot) row.find('.split-dec-row-btn').show();

            window.refreshRowDesigFrom(row);
        });

        $(document).off('change', '.dec-desig-from').on('change', '.dec-desig-from', function() {
            let row = $(this).closest('tr');
            let selectedPos = $(this).find('option:selected').data('pos');
            let desigToSelect = row.find('.dec-desig-to');
            let prevToVal = desigToSelect.val();

            desigToSelect.empty().append('<option value="">-- Select Designation To --</option>').prop('disabled',
                true);
            row.find('.add-dec-row-btn').prop('disabled', true);

            if (selectedPos !== undefined && selectedPos !== '') {
                allDesignations.forEach(d => {
                    if (parseInt(d.position) <= parseInt(selectedPos)) {
                        let sel = (d.id == prevToVal) ? 'selected' : '';
                        desigToSelect.append(
                            `<option value="${d.id}" data-pos="${d.position}" ${sel}>${d.designation_name} (Pos: ${d.position})</option>`
                        );
                    }
                });
                desigToSelect.prop('disabled', false);
                if (desigToSelect.val()) desigToSelect.trigger('change');
            }
        });

        $(document).off('change', '.dec-desig-to').on('change', '.dec-desig-to', function() {
            let row = $(this).closest('tr');
            let dToVal = $(this).val();
            let cTypeVal = row.find('.dec-com-type').val();

            if (dToVal !== '' && (window.currentBookingIsPlot || (!window.currentBookingIsPlot && cTypeVal !==
                    ''))) {
                row.find('.add-dec-row-btn').prop('disabled', false);
            } else {
                row.find('.add-dec-row-btn').prop('disabled', true);
            }
        });

        $(document).off('click', '.add-dec-row-btn').on('click', '.add-dec-row-btn', function() {
            let currentRow = $(this).closest('tr');
            let selectedMember = currentRow.find('.dec-member-select').val();
            if (!selectedMember) {
                alert('Select a member first!');
                return;
            }

            $(this).hide();
            currentRow.find('.split-dec-row-btn').hide();
            let rootSponsor = window.declarationRootSponsorId || selectedMember;
            window.addDeclarationRow(rootSponsor, window.declarationMaxPos, false);
        });



        $(document).off('click', '.remove-dec-row-btn').on('click', '.remove-dec-row-btn', function() {
            let row = $(this).closest('tr');
            let prevRow = row.prev('tr');
            prevRow.find('.add-dec-row-btn').show();
            if (!window.currentBookingIsPlot && prevRow.find('.dec-com-type').val() !== 'both' && prevRow.attr(
                    'data-is-split') !== 'true') {
                prevRow.find('.split-dec-row-btn').show();
            }
            row.remove();
        });
        // 4. SAVE FINAL FORM TO DB
        $('#saveQuickDeclarationBtn').off('click').on('click', function() {
            let isValid = true;
            let declarationData = [];

            $('#declarationBody tr').not('.locked-row').not('#topup_btn_row').each(function() {
                let memId = $(this).find('.dec-member-select').val();
                let dFrom = $(this).find('.dec-desig-from').val();
                let dTo = $(this).find('.dec-desig-to').val();
                let cType = $(this).find('.dec-com-type').val() || 'plot';

                if (!memId || !dFrom || !dTo || !cType) isValid = false;
                else declarationData.push({
                    member_id: memId,
                    designation_from: dFrom,
                    designation_to: dTo,
                    discount_type: cType
                });
            });

            $('#declarationBody tr.locked-row').each(function() {
                declarationData.push({
                    member_id: $(this).data('member'),
                    designation_from: $(this).data('from'),
                    designation_to: $(this).data('to'),
                    discount_type: $(this).data('type') || 'plot'
                });
            });

            if (!isValid) return Swal.fire('Error', 'Please fill all required fields.', 'error');
            if (declarationData.length === 0) return Swal.fire('Error', 'No data to save.', 'error');

            let isQuickCustomerModalOpen = $('#customerModal').hasClass('show');
            let custIds = $('#customer_id').val();
            let custIdString = Array.isArray(custIds) ? custIds.join(',') : (custIds || '');
            let primaryCustId = Array.isArray(custIds) ? custIds[0] : custIds;
            let thId = $('#unified_team_head_id').val() || $('#f_team_head').val();

            if (isQuickCustomerModalOpen && !custIdString) {
                custIdString = '0';
            } else if (!custIdString) {
                return Swal.fire('Error', 'Select a customer first.', 'error');
            }

            let btn = $(this);
            btn.text('Saving...').prop('disabled', true);
            $.post('/api/v1/declarations/save-declaration', {
                rows: declarationData,
                customer_ids: custIdString,
                team_head_id: thId,
                _token: $('meta[name="csrf-token"]').attr('content')
            }, function(res) {
                if (res.status === 'success') {
                    $('#f_declaration_token').val(res.token_no);
                    $('#declarationModal').modal('hide');

                    if (isQuickCustomerModalOpen) {
                        $('#btnOpenDeclaration').removeClass('btn-warning').addClass(
                            'btn-success text-white').html(
                            '<i class="fas fa-check-circle me-1"></i> Attached');
                        Swal.fire('Success', 'Declaration attached to customer form!', 'success');
                    } else {
                        Swal.fire('Success', 'Declaration Saved! You can now enable Cadre Sacrifice.',
                            'success').then(() => {
                            window.loadCadreLimits(primaryCustId, res.token_no);
                            $('#enableCadreDiscount').prop('checked', true);
                        });
                    }
                } else {
                    Swal.fire('Error', res.message || 'Saving failed', 'error');
                }
            }).always(function() {
                btn.text('Save & Attach Declaration').prop('disabled', false);
            });
        });

        // ==============================================================
        // 4. GENERAL HELPER FUNCTIONS
        // ==============================================================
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

        // 🔥 UPDATED: Self-Only Sacrifice for Members & Full Pool for Admin/Staff 🔥
        window.addSacrificeRow = function() {
            let isMember = (globalContext.is_member === true || globalContext.role_level === 'member' || (
                typeof globalContext.profile_id === 'string' && globalContext.profile_id.includes('-M/')));
            let myProfileId = globalContext.profile_id;

            let selectedMembers = [];
            $('.sac-member').each(function() {
                if ($(this).val()) selectedMembers.push($(this).val());
            });

            // Agar Member login hai aur usne apni row pehle hi add kar li hai (aur split nahi hai)
            if (isMember && selectedMembers.includes(myProfileId)) {
                return Swal.fire('Restricted!', 'Aap sirf apna khud ka Cadre Sacrifice set kar sakte hain.', 'warning');
            }

            let rowId = 'sac_' + Date.now();
            let filteredMembersCache = '<option value="">Select Associate...</option>';
            let autoSelectMember = '';

            if (window.cadreAllowedMembers) {
                window.cadreAllowedMembers.forEach(m => {
                    // Member ko sirf khud ka naam dikhega, Admin/Employee ko sabhi allowed members dikhenge
                    if (isMember) {
                        if (m.member_id.toString() === myProfileId.toString()) {
                            filteredMembersCache +=
                                `<option value="${m.member_id}" selected>${m.member_name} (${m.member_id})</option>`;
                            autoSelectMember = m.member_id;
                        }
                    } else {
                        if (!selectedMembers.includes(m.member_id.toString())) {
                            filteredMembersCache +=
                                `<option value="${m.member_id}">${m.member_name} (${m.member_id})</option>`;
                        }
                    }
                });
            }

            if (isMember && !autoSelectMember) {
                return Swal.fire('Not In Hierarchy!',
                    'Aapka naam is customer ke Declaration Form mein shamil nahi hai.', 'error');
            }

            let lockMemberSelect = isMember ?
                'style="pointer-events: none;" class="form-select select2-sac sac-member bg-light"' :
                'class="form-select select2-sac sac-member"';

            let html = `
                <div class="row g-2 mb-2 sacrifice-row" id="${rowId}">
                    <div class="col-md-3"><select ${lockMemberSelect} required>${filteredMembersCache}</select></div>
                    <div class="col-md-3"><select class="form-select select2-sac sac-from" required><option value="">Select Rank...</option></select></div>
                    <div class="col-md-3"><select class="form-select select2-sac sac-to" required><option value="">Select Rank...</option></select></div>
                    <div class="col-md-2"><select class="form-select sac-type" required><option value=" ">Select One</option><option value="plot">Plot Only</option><option value="construction">Const. Only</option><option value="both">Both</option></select></div>
                    <div class="col-md-1 text-center"><button type="button" class="btn btn-danger btn-sm w-100" onclick="$('#${rowId}').remove(); window.calculateMultiDiscount();"><i class="fas fa-trash"></i></button></div>
                </div>`;

            $('#sacrificeRowsContainer').append(html);
            $('.select2-sac').select2({
                width: '100%'
            });

            // Agar Member login hai toh turant uske ranks load kar do
            if (isMember && autoSelectMember) {
                $(`#${rowId} .sac-member`).trigger('change');
            }
        };

        function populateSacrificeRanks(row) {
            let memId = row.find('.sac-member').val();
            let sacType = row.find('.sac-type').val() || 'plot';
            let fromSelect = row.find('.sac-from');
            let toSelect = row.find('.sac-to');
            let prevFrom = fromSelect.val();
            let prevTo = toSelect.val();

            fromSelect.empty().append('<option value="">Select Rank...</option>');
            toSelect.empty().append('<option value="">Select Rank...</option>');

            if (memId && window.cadreAllowedMembers) {
                let allowedData = window.cadreAllowedMembers.find(m => m.member_id === memId);
                if (allowedData) {
                    let maxPos = allowedData.allowed_from_pos;
                    let minPos = allowedData.allowed_to_pos;

                    if (sacType === 'plot' && allowedData.plot_from_pos !== null) {
                        maxPos = allowedData.plot_from_pos;
                        minPos = allowedData.plot_to_pos;
                    } else if (sacType === 'construction' && allowedData.const_from_pos !== null) {
                        maxPos = allowedData.const_from_pos;
                        minPos = allowedData.const_to_pos;
                    }

                    globalDesignations.forEach(d => {
                        let currentPos = parseInt(d.position);
                        if (currentPos <= maxPos && currentPos >= minPos) {
                            fromSelect.append(
                                `<option value="${d.id}" data-pos="${d.position}" ${d.id == prevFrom ? 'selected' : ''}>${d.designation_name}</option>`
                            );
                            toSelect.append(
                                `<option value="${d.id}" data-pos="${d.position}" ${d.id == prevTo ? 'selected' : ''}>${d.designation_name}</option>`
                            );
                        }
                    });
                    fromSelect.select2({
                        width: '100%'
                    });
                    toSelect.select2({
                        width: '100%'
                    });
                }
            }
        }

        $(document).on('change', '.sac-member', function() {
            populateSacrificeRanks($(this).closest('.sacrifice-row'));
        });

        $(document).on('change', '.sac-type', function() {
            let row = $(this).closest('.sacrifice-row');
            if (row.attr('data-locked') !== '1') {
                populateSacrificeRanks(row);
            }
            window.calculateMultiDiscount();
        });

        window.calculateMultiDiscount = function() {
            let sacrifices = [];
            $('.sacrifice-row').each(function() {
                let fromId = $(this).find('.sac-from').val();
                let toId = $(this).find('.sac-to').val();
                let type = $(this).find('.sac-type').val();
                if (fromId && toId) sacrifices.push({
                    from_designation_id: fromId,
                    to_designation_id: toId,
                    discount_type: type
                });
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

        // 3. Final Math Update
        // 3. Final Math Update
        window.calculateFinalMath = function() {
            let base = parseFloat($('#base_amount').val()) || 0;
            let stdPercent = parseFloat($('#std_discount_percent').val()) || 0;
            let stdFlatAmount = parseFloat($('#std_discount_amount').val()) || 0;
            let cadrePercentStr = $('#cadre_discount_percentage').val() || '0';
            let cadrePercent = parseFloat(cadrePercentStr.replace(' %', '')) || 0;
            let emiDiscount = window.currentEmiDiscount || 0;

            // 1. Pehle base amount me se wo discount minus karo jo base se jude hain
            // (Jaise emiDiscount aur flat amount) taaki "Net Payable (before percentage)" mile.
            let intermediateNet = base - emiDiscount - stdFlatAmount;
            if (intermediateNet < 0) intermediateNet = 0;

            // 2. Ab is "Net Payable (intermediate)" par percentage calculate karo
            // Base amount par apply karne ki jagah ab hum intermediateNet par apply kar rahe hain
            let stdPercentAmount = (intermediateNet * stdPercent) / 100;

            // Cadre discount ko bhi 'intermediateNet' (net payable) pe calculate karenge.
            // (Agar aapko lagta hai ki Cadre discount abhi bhi base amount par hi calculate hona chahiye, toh ise wapis 'base * cadrePercent' kar dena)
            let cadreAmt = (intermediateNet * cadrePercent) / 100;

            // 3. Final Total Discount sum and Net Calculation
            let totalDiscount = emiDiscount + stdPercentAmount + stdFlatAmount + cadreAmt;
            let net = base - totalDiscount;
            net = net < 0 ? 0 : net;

            $('#discount_amount').val(totalDiscount.toFixed(2));
            $('#net_payable').val(net.toFixed(2));

            // 🔥 NAYA FIX: Net Payable change hone par DP wapas calculate hoga
            if (window.currentEmiDpPercent > 0) {
                let dpAmount = (net * window.currentEmiDpPercent) / 100;
                $('#downpayment_amount').val(dpAmount.toFixed(2));
            }
            window.updateFinalRateDisplay();
        }

        window.updateFinalRateDisplay = function() {
            if (!window.currentUnitRates || window.currentUnitRates.length === 0) {
                return;
            }

            let stdPercent = parseFloat($('#std_discount_percent').val()) || 0;
            let stdFlatAmount = parseFloat($('#std_discount_amount').val()) || 0;
            let cadrePercentStr = $('#cadre_discount_percentage').val() || '0';
            let cadrePercent = parseFloat(cadrePercentStr.replace(' %', '')) || 0;
            let totalArea = parseFloat($('#total_area').val()) || 0;
            let flatPerSqft = (totalArea > 0 && stdFlatAmount > 0) ? (stdFlatAmount / totalArea) : 0;

            let uniqueRates = [];
            window.currentUnitRates.forEach(u => {
                let origRate = parseFloat(u.original_rate) || 0;
                let emiOff = (u.emi_discount_per_sqft !== undefined && u.emi_discount_per_sqft !== null) ?
                    (parseFloat(u.emi_discount_per_sqft) || 0) :
                    (window.currentEmiDiscountPerSqft || 0);

                let rateAfterEmi = Math.max(0, origRate - emiOff);
                let rateAfterFlat = Math.max(0, rateAfterEmi - flatPerSqft);
                let finalRate = Math.max(0, rateAfterFlat * (1 - ((stdPercent + cadrePercent) / 100)));
                let formatted = finalRate.toFixed(2);
                if (!uniqueRates.includes(formatted)) uniqueRates.push(formatted);
            });

            if (uniqueRates.length > 0) {
                $('#final_rate').val(uniqueRates.join(' / '));
            }
        };



        // Math call trigger helper (to expose globally if needed)
        $('#std_discount_percent, #std_discount_amount, #base_amount').on('input', function() {
            calculateFinalMath();
        });

        // ==============================================================
        // 5. QUICK CUSTOMER MODAL LOGIC 
        // ==============================================================
        let isSyncingThAssoc = false;

        function loadQuickTeamHeads(selectedVal = '') {
            let cId = $('#f_company').val() || '';
            let bId = $('#f_branch').val() || '';
            let roleLevel = globalContext.role_level || (globalContext.is_member ? 'member' : 'employee');
            let profileId = globalContext.profile_id || '';

            $.get(`/api/v1/declarations/search-team-heads?company_id=${cId}&branch_id=${bId}&role_level=${roleLevel}&profile_id=${profileId}`,
                function(res) {
                    let opts = '<option value="">Select Team Head</option>';
                    if (res.data) {
                        res.data.forEach(m => {
                            opts += `<option value="${m.member_id}">${m.member_name} (${m.member_id})</option>`;
                        });
                    }
                    $('#f_team_head').html(opts);
                    if (selectedVal) {
                        $('#f_team_head').val(selectedVal).trigger('change.select2');
                        $('#btnOpenDeclaration').prop('disabled', false).removeClass('btn-secondary').addClass(
                            'btn-warning');
                    }
                });
        }

        function loadQuickAssociates(teamHeadId = '', selectedVal = '') {
            let cId = $('#f_company').val() || '';
            let url = `/api/v1/declarations/search-associate?company_id=${cId}`;
            if (teamHeadId) url += `&team_head_id=${teamHeadId}`;

            $.get(url, function(res) {
                let opts = '<option value="">Select Associate Member</option>';
                if (res.data) {
                    res.data.forEach(m => {
                        opts += `<option value="${m.member_id}">${m.member_name} (${m.member_id})</option>`;
                    });
                }
                $('#f_member_id').html(opts);
                if (selectedVal) {
                    $('#f_member_id').val(selectedVal).trigger('change.select2');
                }
            });
        }

        window.openQuickCustomerModal = function() {
            $('#customerForm')[0].reset();
            $('#f_declaration_token, #f_cust_id, #f_cust_code').val('');
            $('#old_customer_block').hide();
            $('.file-preview-wrapper').hide();
            $('#btnOpenDeclaration').prop('disabled', true)
                .removeClass('btn-success text-white').addClass('btn-warning text-dark')
                .html('<i class="fas fa-sitemap me-1"></i> Declaration');

            let canSelectAll = (globalContext.is_god === true || globalContext.is_god === 1 || globalContext
                .can_select_all_companies === true);

            $('#f_company, #f_branch, #f_team_head, #f_member_id').select2({
                width: '100%',
                dropdownParent: $('#customerModal')
            });

            $.get('/api/v1/get-active-companies', function(res) {
                let opts = '<option value="">Select Company</option>';
                if (res.data) {
                    res.data.forEach(c => opts += `<option value="${c.id}">${c.company_name}</option>`);
                }
                $('#f_company').html(opts);

                if (canSelectAll) {
                    let preComp = $('#company_id').val() || '';
                    $('#f_company').prop('disabled', false).val(preComp).trigger('change');
                } else {
                    let myCompId = globalContext.company_id || $('#company_id').val();
                    $('#f_company').val(myCompId).trigger('change').prop('disabled', true);
                }
            });

            $('#customerModal').modal('show');
            if (canSelectAll) {
                setTimeout(() => {
                    $('#f_company').select2('open');
                }, 400);
            }
        };

        $('#f_company').on('change', function() {
            let cId = $(this).val();
            $('#f_branch').html('<option value="">Head Office</option>').trigger('change.select2');
            $('#f_team_head').html('<option value="">Select Team Head</option>').trigger('change.select2');
            $('#f_member_id').html('<option value="">Select Associate Member</option>').trigger('change.select2');
            $('#f_cust_id, #f_cust_code').val('');
            $('#btnOpenDeclaration').prop('disabled', true);

            if (!cId) return;

            $.get(`/api/v1/phases/get-branches/${cId}`, function(res) {
                let bOpts = '<option value="">Head Office</option>';
                if (res.data) {
                    res.data.forEach(b => bOpts += `<option value="${b.id}">${b.branch_name}</option>`);
                }
                $('#f_branch').html(bOpts);

                let canSelectAll = (globalContext.is_god === true || globalContext.is_god === 1 ||
                    globalContext.can_select_all_companies === true);
                if (!canSelectAll && globalContext.branch_id) {
                    $('#f_branch').val(globalContext.branch_id).trigger('change.select2').prop('disabled',
                        true);
                } else {
                    $('#f_branch').prop('disabled', false).trigger('change.select2');
                }

                // Company + Branch ready -> Team Head & Associate load karo
                let isMember = (globalContext.profile_id && typeof globalContext.profile_id === 'string' &&
                    globalContext.profile_id.includes('-M/'));
                if (!canSelectAll && isMember) {
                    loadQuickTeamHeads(loggedInTeamHead || '');
                    loadQuickAssociates(loggedInTeamHead || '', globalContext.profile_id);
                    $('#f_member_id').prop('disabled', true);
                } else {
                    $('#f_member_id').prop('disabled', false);
                    loadQuickTeamHeads();
                    loadQuickAssociates();
                }
            });

            $.get(`/api/v1/customers/generate-credentials?company_id=${cId}`, function(res) {
                if (res && res.status === 'success') {
                    $('#f_cust_id').val(res.customer_id);
                    $('#f_cust_code').val(res.customer_code);
                }
            });
        });

        $('#f_branch').on('change', function() {
            if ($('#f_company').val()) {
                loadQuickTeamHeads();
                loadQuickAssociates();
            }
        });

        // Two-Way Sync 1: Team Head select -> Uske Associates load honge
        $('#f_team_head').on('change', function() {
            if (isSyncingThAssoc) return;
            let thId = $(this).val();
            if (thId) {
                $('#btnOpenDeclaration').prop('disabled', false).removeClass('btn-secondary').addClass(
                    'btn-warning');
            } else {
                $('#btnOpenDeclaration').prop('disabled', true).removeClass('btn-warning').addClass(
                    'btn-secondary');
            }
            let currentAssoc = $('#f_member_id').val() || '';
            loadQuickAssociates(thId, currentAssoc);
        });

        // Two-Way Sync 2: Associate select -> Uska Team Head auto-select hoga
        $('#f_member_id').on('change', function() {
            if (isSyncingThAssoc) return;
            let memId = $(this).val();
            if (!memId) return;

            $.get(`/api/v1/declarations/get-upline-team-head?member_id=${memId}`, function(res) {
                if (res.status === 'success' && res.data) {
                    let th = res.data;
                    isSyncingThAssoc = true;
                    if ($('#f_team_head').find(`option[value="${th.member_id}"]`).length === 0) {
                        $('#f_team_head').append(new Option(`${th.member_name} (${th.member_id})`, th
                            .member_id, true, true));
                    }
                    $('#f_team_head').val(th.member_id).trigger('change.select2');
                    $('#btnOpenDeclaration').prop('disabled', false).removeClass('btn-secondary').addClass(
                        'btn-warning');
                    isSyncingThAssoc = false;
                }
            });
        });

        $('#f_name, #f_aadhar').on('input', function() {
            let name = $('#f_name').val() || '';
            let aadhar = $('#f_aadhar').val() || '';
            if (name.length >= 3 && aadhar.length >= 4) {
                let pass = name.substring(0, 3).toLowerCase() + '@' + aadhar.substring(aadhar.length - 4);
                $('#f_password').val(pass.charAt(0).toUpperCase() + pass.slice(1));
            }
        });

        $('#btnOpenDeclaration').click(function() {
            $('#unified_th_row').hide();
            let thId = $('#f_team_head').val();
            let thNameFull = $('#f_team_head option:selected').text();
            let isOldCustomer = $('#is_old_customer').is(':checked');
            let oldCustomerCode = $('#old_customer_code').val();

            // Quick Customer Modal me har type ka commission allow rakhenge
            window.currentBookingIsPlot = false;

            if (!thId) return Swal.fire('Error', 'Select a Team Head first!', 'error');
            if ($('#f_declaration_token').val() !== '') {
                $('#declarationModal').modal('show');
                return;
            }

            // 🔥 FIX: Never pass #f_cust_id (e.g. ABDPL-REG/133) in URL because '/' causes 404 Not Found 🔥
            let custId = $('#edit_id').val() || '0';
            Swal.fire({
                title: 'Checking Hierarchy...',
                allowOutsideClick: false,
                didOpen: () => Swal.showLoading()
            });

            $.get(`/api/v1/bookings/check-declaration/${custId}?profile_id=${globalContext.profile_id || ''}`,
                function(res) {
                    Swal.close();
                    let loggedInPos = res.logged_in_position || 12;

                    if (isOldCustomer && oldCustomerCode && res.success && res.has_declaration && res.forms &&
                        res.forms.length > 0) {
                        Swal.fire({
                            title: 'Existing Declaration Found!',
                            text: 'Is customer ka pehle se Declaration Form majood hai.',
                            icon: 'info',
                            showCancelButton: true,
                            showDenyButton: true,
                            confirmButtonText: '<i class="fas fa-check"></i> Use Existing',
                            denyButtonText: '<i class="fas fa-edit"></i> Top-Up / Edit Form',
                            cancelButtonText: '<i class="fas fa-plus"></i> Make New Form',
                            confirmButtonColor: '#28a745',
                            denyButtonColor: '#17a2b8'
                        }).then((result) => {
                            if (result.isConfirmed) {
                                $('#f_declaration_token').val(res.latest_token);
                                $('#btnOpenDeclaration').removeClass('btn-warning').addClass(
                                    'btn-success text-white').html(
                                    '<i class="fas fa-check-circle me-1"></i> Existing Attached');
                                Swal.fire('Linked!', 'Purana form link kar diya gaya hai.', 'success');
                            } else if (result.isDenied) {
                                window.openUnifiedDeclarationModal(thId, thNameFull, res.forms[0].rows,
                                    loggedInPos);
                            } else if (result.dismiss === Swal.DismissReason.cancel) {
                                window.openUnifiedDeclarationModal(thId, thNameFull, [], loggedInPos);
                            }
                        });
                    } else {
                        window.openUnifiedDeclarationModal(thId, thNameFull, [], loggedInPos);
                    }
                }).fail(function() {
                Swal.close();
                window.openUnifiedDeclarationModal(thId, thNameFull, [], 12);
            });
        });

        $(document).off('change', '#same_as_comm').on('change', '#same_as_comm', function() {
            if ($(this).is(':checked')) {
                $('#corr_ward_no').val($('#comm_ward_no').val());
                $('#corr_mohalla').val($('#comm_mohalla').val());
                $('#corr_panchayat').val($('#comm_panchayat').val());
                $('#corr_po').val($('#comm_po').val());
                $('#corr_ps').val($('#comm_ps').val());
                $('#corr_block').val($('#comm_block').val());
                $('#corr_district').val($('#comm_district').val());
                $('#corr_state').val($('#comm_state').val());
                $('#corr_pincode').val($('#comm_pincode').val());
                $('#corr_landmark').val($('#comm_landmark').val());
            } else {
                $('#corr_ward_no, #corr_mohalla, #corr_panchayat, #corr_po, #corr_ps, #corr_block, #corr_district, #corr_state, #corr_pincode, #corr_landmark')
                    .val('');
            }
        });

        $(document).on('keyup change',
            '#comm_ward_no, #comm_mohalla, #comm_panchayat, #comm_po, #comm_ps, #comm_block, #comm_district, #comm_state, #comm_pincode, #comm_landmark',
            function() {
                if ($('#same_as_comm').is(':checked')) {
                    let fieldName = $(this).attr('id').replace('comm_', 'corr_');
                    $('#' + fieldName).val($(this).val());
                }
            });

        $('#customerForm').submit(function(e) {
            e.preventDefault();
            if (!this.checkValidity()) return;
            let formData = new FormData(this);
            formData.append('_token', $('meta[name="csrf-token"]').attr('content'));
            formData.set('company_id', $('#f_company').val() || '');
            formData.set('branch_id', $('#f_branch').val() || '');
            formData.set('team_head', $('#f_team_head').val() || '');
            formData.set('member_id', $('#f_member_id').val() || '');
            let btn = $('#saveBtn');
            btn.prop('disabled', true).text('Saving...');
            $.ajax({
                url: '/api/v1/customers',
                type: 'POST',
                headers: {
                    'Authorization': 'Bearer ' + apiToken
                },
                data: formData,
                processData: false,
                contentType: false,
                success: function(res) {
                    $('#customerModal').modal('hide');
                    Swal.fire('Success', res.message, 'success');
                    if (res.data) {
                        let newOption = new Option(
                            `${res.data.customer_name} (${res.data.customer_id}) - Mob: ${res.data.customer_mobile}`,
                            res.data.id, true, true);
                        let currentVals = $('#customer_id').val() || [];
                        if (!Array.isArray(currentVals)) currentVals = [currentVals];
                        currentVals.push(res.data.id);
                        $('#customer_id').append(newOption).val(currentVals).trigger('change');
                    }
                },
                error: function(err) {
                    Swal.fire('Error', err.responseJSON?.message || 'Something went wrong!', 'error');
                },
                complete: function() {
                    btn.prop('disabled', false).text('Save Customer Details');
                }
            });
        });

        // ==============================================================
        // 6. MAP ENGINE (RESTORED)
        // ==============================================================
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
            let scaledHeight = (focus.focusH || 2000) * focus.zoom;
            if (scaledHeight > container.clientHeight) {
                vpt[5] = 50;
            } else {
                vpt[5] = (container.clientHeight / 2) - (focus.cy * focus.zoom);
            }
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

        // 🔥 THE FIX: Slicing logic now respects the push direction 🔥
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
                    // Moving North: Anchor is South. Booked should be Bottom.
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
                    }]; // Bottom (touches Anchor)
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
                    }]; // Top
                } else {
                    // Moving South (Default): Anchor is North. Booked should be Top.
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
                    }]; // Top (touches Anchor)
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
                    }]; // Bottom
                }
            } else {
                if (pushDirection === 'west') {
                    // Moving West: Anchor is East. Booked should be Right.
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
                    }]; // Right (touches Anchor)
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
                    }]; // Left
                } else {
                    // Moving East (Default): Anchor is West. Booked should be Left.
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
                    }]; // Left (touches Anchor)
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
                    }]; // Right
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
                    // 🔥 NAYA FIX: Yellow color for Locked / Pending Bookings 🔥
                    fillCol = 'rgba(255,193,7,0.85)'; // Yellow shade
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
            let polyW = maxX - minX;
            let polyH = maxY - minY;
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
                hoverCursor: (isBooked || (isHold && !isMyHold) || !isBookableEntity) ? 'not-allowed' : 'pointer',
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

                // 🔥 STRICT AVAILABILITY CHECK (Booked / Locked / Hold sab block hoga) 🔥
                let statusLower = (data.availability_status || '').toString().toLowerCase().trim();
                if (statusLower !== 'available' && !isMyHold) {
                    return Swal.fire('Not Available!',
                        `Plot ${data.unit_number} is already ${statusLower.toUpperCase()}.`, 'warning');
                }

                // 🔥 STRICT GUARDRAIL: Villa vs Plot + Commercial vs Residential 🔥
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

                                // 🔥 VISUAL GEOMETRY FIX: Anchor ke position se exact cut direction nikalo 🔥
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
                                        // Aaju-baaju (Horizontal row, jaise 138 + 139) -> Vertical cut (X)
                                        splitAxis = 'X';
                                        pushDirection = (dx >= 0) ? 'east' : 'west';
                                    } else {
                                        // Upar-neeche (Vertical column) -> Horizontal cut (Y)
                                        splitAxis = 'Y';
                                        pushDirection = (dy >= 0) ? 'south' : 'north';
                                    }
                                } else {
                                    // 🔥 UNIVERSAL ROAD DETECTION: Map par actual Road entity se check karo ki road kis side hai 🔥
                                    let pMinX = Math.min(...currPts.map(p => p.x)),
                                        pMaxX = Math.max(...currPts.map(p => p.x));
                                    let pMinY = Math.min(...currPts.map(p => p.y)),
                                        pMaxY = Math.max(...currPts.map(p => p.y));
                                    let roadOnTopBottom = false,
                                        roadOnLeftRight = false;
                                    let tol = 30; // Road aur plot ke beech thoda gap tolerance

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

                                            // Road plot ke Top ya Bottom par hai
                                            if (overlapX > 5 && (Math.abs(rMaxY - pMinY) <=
                                                    tol || Math.abs(rMinY - pMaxY) <= tol
                                                )) {
                                                roadOnTopBottom = true;
                                            }
                                            // Road plot ke Left ya Right par hai
                                            if (overlapY > 5 && (Math.abs(rMaxX - pMinX) <=
                                                    tol || Math.abs(rMinX - pMaxX) <= tol
                                                )) {
                                                roadOnLeftRight = true;
                                            }
                                        }
                                    });

                                    if (roadOnTopBottom && !roadOnLeftRight) {
                                        splitAxis = 'X'; // Road upar/neeche hai -> Vertical cut
                                        pushDirection = 'east';
                                    } else if (roadOnLeftRight && !roadOnTopBottom) {
                                        splitAxis = 'Y'; // Road left/right hai -> Horizontal cut
                                        pushDirection = 'south';
                                    } else {
                                        // Fallback agar map me road entity drawn na ho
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
    </script>
@endpush
