@extends('layout.app')

@section('content')
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/buttons/2.4.1/css/buttons.bootstrap5.min.css">
    <style>
        .step-card {
            border-left: 4px solid #cbd5e1;
            transition: all 0.3s ease;
            opacity: 0.5;
            pointer-events: none;
        }

        .step-card.active {
            border-left-color: var(--brand-primary);
            opacity: 1;
            pointer-events: auto;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.05);
        }

        .step-card.completed {
            border-left-color: #10b981;
            opacity: 0.8;
        }

        .form-switch .form-check-input {
            width: 2.5em;
            height: 1.25em;
            cursor: pointer;
        }

        .val-box {
            background: #f8fafc;
            border: 1px dashed #cbd5e1;
            border-radius: 6px;
            padding: 10px;
            text-align: center;
        }

        .val-box .title {
            font-size: 11px;
            color: #64748b;
            font-weight: bold;
            text-transform: uppercase;
        }

        .val-box .amount {
            font-size: 18px;
            color: #0f172a;
            font-weight: 900;
        }

       .floating-actions {
            position: fixed;
            bottom: 20px;
            left: 50%;
            transform: translateX(-50%);
            z-index: 1050;
            display: none; /* Default hidden */
            background: #fff;
            padding: 12px 25px;
            border-radius: 50px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.3);
            border: 1px solid #cbd5e1;
            align-items: center;
            gap: 15px;
        }
    </style>

    <div class="container-fluid p-0">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h4 class="fw-bold mb-0 text-primary"><i class="fas fa-file-invoice-dollar me-2"></i> Salary Management</h4>
            <div class="d-flex gap-2">
                <button id="btnExportExcel" class="btn btn-success btn-sm fw-bold shadow-sm secured-item"
                    data-permission="emp_salary_export"><i class="fas fa-file-excel me-1"></i> Export Excel</button>
                <button id="btnPrintSalary" class="btn btn-info btn-sm fw-bold shadow-sm text-white secured-item"
                    data-permission="emp_salary_print"><i class="fas fa-print me-1"></i> Print Register</button>
            </div>
        </div>

        <!-- 1. FILTER SECTION -->
        <div class="card shadow-sm border-0 mb-4 secured-item" data-permission="emp_salary_view"
            style="border-radius: 12px;">
            <div class="card-body p-3">
                <form id="salaryFilterForm" class="row g-2 align-items-end">
                    <div class="col-md-2">
                        <label class="small fw-bold text-muted mb-1">Company <span class="text-danger">*</span></label>
                        <select class="form-select form-select-sm select2-dynamic" id="filter_company" name="company_id"
                            required>
                            <option value="">Select Company</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="small fw-bold text-muted mb-1">Branch</label>
                        <select class="form-select form-select-sm select2-dynamic" id="filter_branch" name="branch_id"
                            disabled>
                            <option value="">Select Branch</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="small fw-bold text-muted mb-1">Department</label>
                        <select class="form-select form-select-sm select2-dynamic" id="filter_department"
                            name="department_id" disabled>
                            <option value="">Select Department</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="small fw-bold text-muted mb-1">Designation</label>
                        <select class="form-select form-select-sm select2-dynamic" id="filter_designation"
                            name="designation_id" disabled>
                            <option value="">Select Designation</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="small fw-bold text-muted mb-1">Employee (Optional)</label>
                        <select class="form-select form-select-sm select2-dynamic" id="filter_employee" name="employee_id"
                            disabled>
                            <option value="">All Employees</option>
                        </select>
                    </div>
                    <div class="col-md-1">
                        <label class="small fw-bold text-muted mb-1">Month <span class="text-danger">*</span></label>
                        <input type="month" class="form-control form-control-sm border-warning fw-bold" id="filter_month"
                            name="month" value="{{ date('Y-m') }}" required>
                    </div>
                    <div class="col-md-1 text-end">
                        <button type="button" class="btn btn-primary btn-sm w-100 fw-bold" id="btnInitiateCalculation"
                            title="Generate Branch Register">
                            <i class="fas fa-cogs"></i>
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- 2. TEMP SALARY REGISTER (NEW BATCH UI) -->
        <div class="card shadow-sm border-0 mb-4 d-none" id="tempRegisterContainer"
            style="border-radius: 12px; border-top: 4px solid var(--brand-primary) !important;">
            <div class="card-header bg-white pt-3 pb-2">
                <h6 class="fw-bold m-0 text-primary"><i class="fas fa-users-cog me-2"></i> Temp Salary Register
                    (Auto-Calculated)</h6>
            </div>
            <div class="card-body p-2">
                <div class="table-responsive d-none d-md-block">
                    <table class="table table-bordered table-hover table-sm align-middle text-center mb-0"
                        id="tempRegisterTable" style="font-size: 11.5px;">
                        <thead class="bg-light">
                            <tr>
                                <th>EMP Code</th>
                                <th class="text-start" style="max-width: 140px;">Name</th>
                                <th class="text-success">P</th>
                                <th class="text-danger">A</th>
                                <th class="text-warning">HD</th>
                                <th class="text-secondary">L</th>
                                <th class="text-primary">SL</th>
                                <th class="text-dark">ED</th>
                                <th style="color: #6b21a8;">OD</th>
                                <th>Actual(₹)</th>
                                <th class="text-success">S.V.(₹)</th>
                                <th class="text-info">Inc.(₹)</th>
                                <th class="text-danger">L.Cut(₹)</th>
                                <th>TA(₹)</th>
                                <th class="fw-bold text-primary">Net Pay(₹)</th>
                                <th>Status</th>
                                <th style="width: 80px;">Action</th>
                            </tr>
                        </thead>
                        <tbody id="tempRegisterBody">
                            <!-- JS will populate rows here -->
                        </tbody>
                    </table>
                </div>
                <div id="tempMobileCards" class="d-block d-md-none row g-3 mt-1"></div>
                <div class="d-flex justify-content-end gap-3 mt-3 p-2 bg-light rounded border d-none" id="bulkActionArea">
                    <button class="btn btn-warning fw-bold text-dark px-4 shadow-sm" onclick="submitBulkData('save')">
                        <i class="fas fa-save me-2"></i> Save as Pending
                    </button>
                    <button class="btn btn-success fw-bold px-4 shadow-sm" onclick="submitBulkData('finalize')">
                        <i class="fas fa-paper-plane me-2"></i> Finalize & Email
                    </button>
                </div>
            </div>
        </div>

        <!-- 3. MAIN DB SALARY LIST (PAST RECORDS) -->
        <div class="card shadow-sm border-0 secured-item" data-permission="emp_salary_view" style="border-radius: 12px;">
            <div class="card-header bg-white border-0 pt-3 pb-0 d-flex justify-content-between">
                <h6 class="fw-bold text-secondary m-0"><i class="fas fa-list me-2"></i> Saved Salary Records (Database)
                </h6>
            </div>
            <div class="card-body">
                <div class="table-responsive d-none d-md-block">
                    <table id="salariesTable" class="table table-sm table-bordered table-hover align-middle w-100"
                        style="font-size: 12px;">
                        <thead class="table-light">
                            <tr>
                                <th class="text-center"><input type="checkbox" id="selectAllDesktop"></th>
                                <th>EMP Code</th>
                                <th style="max-width: 140px;">Name</th>
                                <th title="Present" class="text-success">P</th>
                                <th title="Absent" class="text-danger">A</th>
                                <th title="Half Day" class="text-warning">HD</th>
                                <th title="Leave" class="text-secondary">L</th>
                                <th title="Short Leave" class="text-primary">SL</th>
                                <th title="Extra Days" class="text-dark">ED</th>
                                <th class="text-end">Actual(₹)</th>
                                <th class="text-end text-success">S.V.(₹)</th>
                                <th class="text-end text-danger">L.Cut(₹)</th>
                                <th class="text-end text-danger">L.Bal(₹)</th>
                                <th class="text-end text-primary fw-bold">Payable(₹)</th>
                                <th class="text-center">Status</th>
                                <th class="text-center" style="width: 120px;">Actions</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>
                <div id="savedMobileCards" class="d-block d-md-none row g-3 mt-1"></div>
            </div>
        </div>

       <div class="floating-actions" id="bulkActionBtns">
            <span class="fw-bold text-primary pe-2 border-end"><span id="floatingSelectedCount">0</span> Selected</span>
            <button class="btn btn-outline-primary btn-sm rounded-pill fw-bold" onclick="selectAllVisible()"><i class="fas fa-check-double me-1"></i> Select All</button>
            <button class="btn btn-danger btn-sm rounded-pill fw-bold secured-item" data-permission="emp_salary_delete" onclick="executeBulkDelete()"><i class="fas fa-trash-alt me-1"></i> Delete</button>
        </div>
    </div>

    <!-- 🌟 MODAL FOR EDITING SALARY WIZARD 🌟 -->
    <div class="modal fade" id="wizardModal" data-bs-backdrop="static" tabindex="-1">
        <div class="modal-dialog modal-xl modal-dialog-scrollable">
            <div class="modal-content border-0 shadow-lg">
                <div class="modal-header bg-light border-0">
                    <h5 class="modal-title fw-bold text-primary"><i class="fas fa-user-edit me-2"></i> Edit Employee
                        Salary: <span id="modalEmpName" class="text-dark"></span></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body bg-light pt-3">

                    <div id="calculationWorkspace" class="row g-3">
                        <!-- STEP 1 -->
                        <div class="col-md-12">
                            <div class="card step-card active p-3" id="step1_card">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <h6 class="fw-bold text-primary m-0">Step 1: Attendance Verification</h6><span
                                        class="badge bg-light text-dark border">Base Salary: ₹<span
                                            id="disp_base_salary">0</span></span>
                                </div>
                                <div class="row mt-2 g-2">
                                    <div class="col">
                                        <div class="val-box">
                                            <div class="title">P</div>
                                            <div class="amount text-success" id="disp_present">0</div>
                                        </div>
                                    </div>
                                    <div class="col">
                                        <div class="val-box">
                                            <div class="title">LT</div>
                                            <div class="amount" style="color: #dd6b20;" id="disp_lt">0</div>
                                        </div>
                                    </div>
                                    <div class="col">
                                        <div class="val-box">
                                            <div class="title">A</div>
                                            <div class="amount text-danger" id="disp_absent">0</div>
                                        </div>
                                    </div>
                                    <div class="col">
                                        <div class="val-box">
                                            <div class="title">HD</div>
                                            <div class="amount text-warning" id="disp_hd">0</div>
                                        </div>
                                    </div>
                                    <div class="col">
                                        <div class="val-box">
                                            <div class="title">SL</div>
                                            <div class="amount text-primary" id="disp_sl">0</div>
                                        </div>
                                    </div>
                                    <div class="col">
                                        <div class="val-box border-danger">
                                            <div class="title text-danger">Unpaid (L)</div>
                                            <div class="amount text-danger" id="disp_leaves">0</div>
                                        </div>
                                    </div>
                                    <div class="col">
                                        <div class="val-box">
                                            <div class="title">CL</div>
                                            <div class="amount text-info" id="disp_cl">0</div>
                                        </div>
                                    </div>
                                    <div class="col">
                                        <div class="val-box">
                                            <div class="title">Paid (PL)</div>
                                            <div class="amount text-success" id="disp_pl">0</div>
                                        </div>
                                    </div>
                                    <div class="col">
                                        <div class="val-box">
                                            <div class="title">WO</div>
                                            <div class="amount text-secondary" id="disp_wo">0</div>
                                        </div>
                                    </div>
                                    <div class="col">
                                        <div class="val-box">
                                            <div class="title">HO</div>
                                            <div class="amount text-secondary" id="disp_ho">0</div>
                                        </div>
                                    </div>
                                </div>
                                <div class="row mt-3 g-2 align-items-center">
                                    <div class="col-md-2">
                                        <div class="val-box bg-dark text-white border-dark">
                                            <div class="title text-light">System ED</div>
                                            <div class="amount text-white" id="disp_sys_ed">0</div>
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="val-box border-primary bg-white shadow-sm">
                                            <div class="title text-primary">Total Payable Days</div>
                                            <div class="amount text-primary fs-4" id="disp_payable_days">0</div>
                                        </div>
                                    </div>
                                    <div class="col-md-6 d-flex justify-content-end align-items-center ms-auto">
                                        <div class="form-check form-switch me-3 mt-1"><input class="form-check-input"
                                                type="checkbox" id="toggle_ed"><label class="form-check-label fw-bold"
                                                for="toggle_ed">Want to reward paid days?</label></div>
                                        <input type="number" class="form-control text-center border-dark fw-bold d-none"
                                            style="width: 120px;" id="input_ed_days" placeholder="Reward Days"
                                            min="0" step="0.5">
                                    </div>
                                </div>
                                <div class="d-flex justify-content-between align-items-center mt-3 pt-2 border-top">
                                    <h6 class="m-0 fw-bold">Actual Salary Generated: <span
                                            class="text-success fs-5">₹<span id="calc_actual_salary">0</span></span></h6>
                                    <button class="btn btn-primary btn-sm fw-bold px-4 step-btn" id="btnStep1Next">Confirm
                                        Attendances <i class="fas fa-arrow-right ms-1"></i></button>
                                </div>
                            </div>
                        </div>

                        <!-- STEP 2 -->
                        <div class="col-md-12">
                            <div class="card step-card p-3" id="step2_card">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <h6 class="fw-bold text-danger m-0">Step 2: Fines & Penalties (Auto-Deducted)</h6>
                                    <div class="form-check form-switch"><input class="form-check-input" type="checkbox"
                                            id="toggle_fine"><label class="form-check-label small fw-bold"
                                            for="toggle_fine">Adjust Fine Manually?</label></div>
                                </div>
                                <div class="row align-items-center mt-2">
                                    <div class="col-md-8 text-muted small"><i class="fas fa-info-circle"></i> System
                                        automatically fetched approved fines. Toggle switch to modify.</div>
                                    <div class="col-md-4">
                                        <div class="input-group input-group-sm"><span
                                                class="input-group-text bg-danger text-white fw-bold">Deduct ₹</span><input
                                                type="number" class="form-control fw-bold text-danger"
                                                id="input_fine_amount" value="0" min="0" readonly></div>
                                    </div>
                                </div>
                                <div class="text-end mt-3 pt-2 border-top"><button
                                        class="btn btn-danger btn-sm fw-bold px-4 step-btn" id="btnStep2Next">Confirm Fine
                                        Deduction <i class="fas fa-arrow-right ms-1"></i></button></div>
                            </div>
                        </div>

                        <!-- STEP 3: Hybrid Loan Logic -->
                        <div class="col-md-12">
                            <div class="card step-card p-3" id="step3_card">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <h6 class="fw-bold text-warning m-0">Step 3: Loans & Advances Deduction</h6>
                                </div>
                                <div class="row align-items-center mt-2" id="loan_calculation_area">
                                    <input type="hidden" id="hidden_active_loan_id">
                                    <div class="col-md-3">
                                        <div class="val-box border-warning">
                                            <div class="title text-warning">Active Loan Remaining</div>
                                            <div class="amount">₹<span id="disp_remaining_loan">0</span></div>
                                        </div>
                                    </div>
                                    <div class="col-md-3"><label class="small fw-bold text-muted">Deduct via Percentage
                                            (%)</label>
                                        <input type="number" class="form-control form-control-sm text-center fw-bold"
                                            id="input_loan_percentage" placeholder="Base Salary %" value="0"
                                            min="0" max="100">
                                    </div>
                                    <div class="col-md-3"><label class="small fw-bold text-muted">Deduct Fixed Amount
                                            (₹)</label>
                                        <input type="number" class="form-control form-control-sm text-center fw-bold"
                                            id="input_loan_fixed" placeholder="Direct amount" value="0"
                                            min="0">
                                    </div>
                                    <div class="col-md-3"><label class="small fw-bold text-muted">Total EMI Deduction
                                            (₹)</label>
                                        <input type="number"
                                            class="form-control form-control-sm text-center fw-bold text-danger bg-light"
                                            id="input_loan_deduction_amount" value="0" min="0" readonly>
                                    </div>
                                </div>
                                <div class="text-end mt-3 pt-2 border-top"><button
                                        class="btn btn-warning btn-sm fw-bold px-4 text-dark step-btn"
                                        id="btnStep3Next">Verify Incentives & Payouts <i
                                            class="fas fa-arrow-right ms-1"></i></button></div>
                            </div>
                        </div>

                        <!-- STEP 4 -->
                        <div class="col-md-12">
                            <div class="card step-card p-3" id="step4_card">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <h6 class="fw-bold text-info m-0">Step 4: Pending Incentives & Site Visit Payouts</h6>
                                    <div class="form-check form-switch"><input class="form-check-input" type="checkbox"
                                            id="toggle_incentive"><label class="form-check-label small fw-bold"
                                            for="toggle_incentive">Want to give Extra incentive?</label></div>
                                </div>
                                <div class="row align-items-center mt-2">
                                    <div class="col-md-4">
                                        <div class="val-box border-success">
                                            <div class="title text-success" id="title_sv_payout">Site Visit Payout</div>
                                            <div class="amount text-success">₹<span id="disp_sv_amount">0</span></div>
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="val-box border-info">
                                            <div class="title text-info">Total Pending Incentive</div>
                                            <div class="amount">₹<span id="disp_pending_incentive">0</span></div>
                                        </div>
                                    </div>
                                    <div class="col-md-4 d-none" id="incentive_input_area">
                                        <label class="small fw-bold text-muted">How much extra you want to give?</label>
                                        <div class="input-group"><span
                                                class="input-group-text bg-info text-white fw-bold">Add ₹</span><input
                                                type="number" class="form-control fw-bold text-info"
                                                id="input_incentive_amount" value="0" min="0"></div>
                                    </div>
                                </div>
                                <div class="text-end mt-3 pt-2 border-top"><button
                                        class="btn btn-info btn-sm fw-bold px-4 text-white step-btn"
                                        id="btnStep4Next">Configure PF/ESI <i
                                            class="fas fa-arrow-right ms-1"></i></button></div>
                            </div>
                        </div>

                        <!-- STEP 5 -->
                        <div class="col-md-12">
                            <div class="card step-card p-3" id="step5_card">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <h6 class="fw-bold text-secondary m-0">Step 5: Statutory Deductions (PF / ESI)</h6>
                                </div>
                                <div class="row align-items-center mt-2" id="pf_esi_input_area">
                                    <div class="col-md-12 text-muted small mb-2"><i class="fas fa-info-circle"></i>
                                        Default is set to 0. You can apply deductions directly below if required.</div>
                                    <div class="col-md-4">
                                        <label class="small fw-bold text-muted">PF Deduction (₹)</label>
                                        <div class="input-group input-group-sm"><span
                                                class="input-group-text bg-secondary text-white fw-bold">₹</span><input
                                                type="number" class="form-control fw-bold" id="input_pf_amount"
                                                value="0" min="0"></div>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="small fw-bold text-muted">ESI Deduction (₹)</label>
                                        <div class="input-group input-group-sm"><span
                                                class="input-group-text bg-secondary text-white fw-bold">₹</span><input
                                                type="number" class="form-control fw-bold" id="input_esi_amount"
                                                value="0" min="0"></div>
                                    </div>
                                </div>
                                <div class="text-end mt-3 pt-2 border-top"><button
                                        class="btn btn-secondary btn-sm fw-bold px-4 text-white step-btn"
                                        id="btnStep5Next">Review Summary <i class="fas fa-arrow-right ms-1"></i></button>
                                </div>
                            </div>
                        </div>

                        <!-- STEP 6 -->
                        <div class="col-md-12">
                            <div class="card step-card p-3 bg-white" id="step6_card">
                                <h6 class="fw-bold text-success mb-3 text-center border-bottom pb-2">Final Salary Summary
                                </h6>
                                <div class="row justify-content-center text-center align-items-center">
                                    <div class="col-md-2"><small class="fw-bold text-muted d-block">Actual
                                            Salary</small><span class="fs-6 fw-bold">₹<span
                                                id="summary_actual">0</span></span></div>
                                    <div class="col-md-1"><i class="fas fa-minus text-danger mt-3"></i></div>
                                    <div class="col-md-2"><small class="fw-bold text-danger d-block">All
                                            Deductions</small><span class="fs-6 fw-bold text-danger">₹<span
                                                id="summary_deductions">0</span></span></div>
                                    <div class="col-md-1"><i class="fas fa-plus text-success mt-3"></i></div>
                                    <div class="col-md-1"><small class="fw-bold text-success d-block">TA</small><span
                                            class="fs-6 fw-bold text-success">₹<span id="summary_ta">0</span></span></div>
                                    <div class="col-md-1"><i class="fas fa-plus text-success mt-3"></i></div>
                                    <div class="col-md-1"><small class="fw-bold text-success d-block">S.V.</small><span
                                            class="fs-6 fw-bold text-success">₹<span id="summary_sv">0</span></span></div>
                                    <div class="col-md-1"><i class="fas fa-plus text-info mt-3"></i></div>
                                    <div class="col-md-2"><small class="fw-bold text-info d-block">Incentive</small><span
                                            class="fs-6 fw-bold text-info">₹<span id="summary_incentive">0</span></span>
                                    </div>
                                </div>
                                <div class="text-center mt-4 mb-3">
                                    <h4 class="fw-bold mb-1">Net Payable: <span
                                            class="text-success bg-white px-3 py-1 border rounded shadow-sm">₹<span
                                                id="summary_net_payable">0</span></span></h4>
                                </div>
                            </div>
                        </div>
                    </div>

                </div>
                <div class="modal-footer border-0 bg-white">
                    <button type="button" class="btn btn-success w-100 fw-bold py-2 shadow-sm" id="btnModalUpdate"
                        onclick="handleModalUpdate()"><i class="fas fa-check-circle me-1"></i> Update to Temp
                        Register</button>
                </div>
            </div>
        </div>
    </div>


    <!-- 🌟 ATTENDANCE DATES MODAL 🌟 -->
    <div class="modal fade" id="attendanceDatesModal" tabindex="-1">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content border-0 shadow">
                <div class="modal-header bg-light border-0 pb-2">
                    <h6 class="modal-title fw-bold text-primary" id="attModalTitle">Dates</h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-0">
                    <ul class="list-group list-group-flush" id="attModalList" style="max-height: 300px; overflow-y: auto;">
                        <!-- Dates will load here -->
                    </ul>
                </div>
            </div>
        </div>
    </div>

    <!-- 🌟 FINANCIAL DETAILS MODAL (SV, TA, INC, LOAN) 🌟 -->
    <div class="modal fade" id="financialDetailsModal" tabindex="-1">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content border-0 shadow">
                <div class="modal-header bg-light border-0 pb-2">
                    <h6 class="modal-title fw-bold text-primary" id="finModalTitle">Details</h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-3">
                    <!-- Loan Summary Section (Only visible for Loans) -->
                    <div id="loanSummaryBox" class="mb-3" style="display: none;"></div>
                    
                    <div class="table-responsive">
                        <table class="table table-bordered table-hover table-sm align-middle text-center mb-0" style="font-size: 12px;">
                            <thead class="table-light" id="finModalThead"></thead>
                            <tbody id="finModalTbody"></tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- 🌟 NESTED MODAL 1: SITE VISIT VIEW 🌟 -->
    <div class="modal fade" id="nestedSVModal" tabindex="-1" style="z-index: 1060;">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg">
                <div class="modal-header bg-light border-0">
                    <h5 class="modal-title fw-bold">Site Visit Details</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="row mb-3">
                        <div class="col-md-6"><small class="text-muted d-block">Employee</small><strong id="sv_v_emp"></strong></div>
                        <div class="col-md-6"><small class="text-muted d-block">Phase / Site</small><strong id="sv_v_phase"></strong></div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-md-4"><small class="text-muted d-block">Date & Time</small><strong id="sv_v_datetime"></strong></div>
                        <div class="col-md-4"><small class="text-muted d-block">Contact</small><strong id="sv_v_contact"></strong></div>
                        <div class="col-md-4"><small class="text-muted d-block">Status</small><strong id="sv_v_status"></strong></div>
                    </div>
                    <div class="mb-3"><small class="text-muted d-block">Description</small><span id="sv_v_desc"></span></div>
                    <div class="mb-3 bg-light p-2 rounded border"><small class="text-muted d-block">Admin Remarks</small><strong id="sv_v_remarks" class="text-danger"></strong></div>

                    <h6 class="fw-bold border-bottom pb-2 mt-4">Attached Images/Files</h6>
                    <div class="d-flex flex-wrap gap-2" id="sv_v_images"></div>
                </div>
            </div>
        </div>
    </div>

    <!-- 🌟 NESTED MODAL 2: TA (TRAVEL ALLOWANCE) VIEW 🌟 -->
    <div class="modal fade" id="nestedTAModal" tabindex="-1" style="z-index: 1060;">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content shadow-lg">
                <div class="modal-header border-bottom-0 pb-0">
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body pt-0" id="nestedTABody">
                    <!-- HTML generated by backend (view_partial.blade) will load here -->
                </div>
            </div>
        </div>
    </div>
<!-- 🌟 NESTED MODAL 3: LEAVE REASON VIEW 🌟 -->
    <div class="modal fade" id="leaveReasonModal" tabindex="-1" style="z-index: 1060;">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg">
                <div class="modal-header bg-light border-0 pb-2">
                    <h6 class="modal-title fw-bold text-info"><i class="fas fa-envelope-open-text me-2"></i> Leave Reason</h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-3">
                    <p id="leaveReasonText" class="text-muted small mb-0" style="white-space: pre-wrap;"></p>
                </div>
            </div>
        </div>
    </div>

<!-- 🌟 NESTED MODAL 4: LIVE OD PROOF VERIFICATION 🌟 -->
    <div class="modal fade" id="salaryOdVerifyModal" tabindex="-1" style="z-index: 1065;">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg">
                <div class="modal-header bg-warning text-dark">
                    <h6 class="modal-title fw-bold"><i class="fas fa-briefcase me-2"></i> Verify On Duty (OD) Request</h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form id="salaryOdVerifyForm">
                    <div class="modal-body p-4 bg-light">
                        <input type="hidden" id="sal_od_att_id">
                        <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
                            <div>
                                <h6 class="fw-bold text-primary mb-0" id="sal_od_emp_name"></h6>
                                <small class="text-muted fw-bold">Date: <span id="sal_od_date" class="text-danger"></span> | Time: <span id="sal_od_time"></span></small>
                            </div>
                            <a id="sal_od_map_link" href="#" target="_blank" class="btn btn-sm btn-success fw-bold d-none">
                                <i class="fas fa-map-marker-alt me-1"></i> View GPS Location
                            </a>
                        </div>

                        <div class="bg-white p-3 border rounded shadow-sm mb-3">
                            <span class="badge bg-purple text-white mb-1" style="background-color: #6b21a8;">Duty Description</span>
                            <p class="mb-0 small fw-bold text-dark" id="sal_od_reason"></p>
                        </div>

                        <div class="mb-3">
                            <span class="badge bg-secondary mb-2">Attached Proof Photo(s)</span>
                            <div id="sal_od_proof_gallery" class="d-flex flex-wrap gap-2 p-2 border rounded bg-white"></div>
                        </div>

                        <hr>
                        <div class="row g-2">
                            <div class="col-md-6">
                                <label class="form-label small fw-bold">Action *</label>
                                <select class="form-select form-select-sm border-warning fw-bold" id="sal_od_action" required>
                                    <option value="approved">Approve (Valid Duty)</option>
                                    <option value="rejected">Reject (Invalid)</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-bold">Final Attendance Status *</label>
                                <select class="form-select form-select-sm border-primary fw-bold" id="sal_od_final_status" required>
                                    <option value="P">Present (P)</option>
                                    <option value="HD">Half Day (HD)</option>
                                    <option value="A">Absent (A)</option>
                                </select>
                            </div>
                            <div class="col-12">
                                <label class="form-label small fw-bold">HR Remark *</label>
                                <textarea class="form-control form-control-sm" id="sal_od_hr_remark" rows="2" placeholder="e.g. Verified branch visit proof..." required></textarea>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer bg-white border-top-0">
                        <button type="submit" class="btn btn-warning fw-bold px-4 shadow-sm" id="btnSalOdSubmit">
                            <i class="fas fa-check-circle me-1"></i> Confirm &amp; Recalculate Salary
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>


@endsection

@push('scripts')
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>
    <script>
        $(document).ready(function() {
            let adminToken = localStorage.getItem('admin_token') || localStorage.getItem('emp_token');
            let masterSalaryData = [];
            let currentEditingIndex = null;
            let currentBaseSalary = 0; // for modal recalculations
            let currentTA = 0; // 🔥 NAYA FIX
            let currentSV = 0;

            // Dropdowns (Company, Branch, Dept, Desig)
            $.ajax({
                url: '/api/v1/task-dependencies/companies',
                type: 'GET',
                headers: {
                    'Authorization': 'Bearer ' + adminToken
                },
                success: function(res) {
                    let options = '<option value="">Select Company</option>';
                    let data = res.data || res;
                    if (Array.isArray(data)) {
                        data.forEach(c => {
                            options += `<option value="${c.id}">${c.company_name}</option>`;
                        });
                    }
                    $('#filter_company').html(options);
                }
            });
            $('#filter_company').change(function() {
                let companyId = $(this).val();
                $('#filter_branch, #filter_department, #filter_designation, #filter_employee').html(
                    '<option value="">Select...</option>').prop('disabled', true);
                if (companyId) {
                    $.ajax({
                        url: '/api/v1/task-dependencies/branches',
                        type: 'GET',
                        headers: {
                            'Authorization': 'Bearer ' + adminToken
                        },
                        data: {
                            company_ids: companyId
                        },
                        success: function(res) {
                            let compName = $("#filter_company option:selected").text();
                            let options = '<option value="">Select Branch</option>';
                            if (compName) options +=
                                `<option value="HO" class="fw-bold text-primary">${compName} (Head Office)</option>`;
                            let data = res.data || res;
                            if (Array.isArray(data)) {
                                data.forEach(b => {
                                    options +=
                                        `<option value="${b.id}">${b.branch_name}</option>`;
                                });
                            }
                            $('#filter_branch').html(options).prop('disabled', false);
                        }
                    });
                }
            });
            $('#filter_branch').change(function() {
                let branchId = $(this).val();
                let companyId = $('#filter_company').val();
                $('#filter_department, #filter_designation, #filter_employee').html(
                    '<option value="">Select...</option>').prop('disabled', true);
                if (branchId && companyId) {
                    $.ajax({
                        url: '/api/v1/task-dependencies/departments',
                        type: 'GET',
                        headers: {
                            'Authorization': 'Bearer ' + adminToken
                        },
                        data: {
                            company_ids: companyId,
                            branch_ids: branchId,
                            assignee_type: 'App\\Models\\Employee'
                        },
                        success: function(res) {
                            let options = '<option value="">Select Department</option>';
                            let data = res.data || res;
                            if (Array.isArray(data)) {
                                data.forEach(d => {
                                    options +=
                                        `<option value="${d.id}">${d.department_name}</option>`;
                                });
                            }
                            $('#filter_department').html(options).prop('disabled', false);
                        }
                    });
                }
            });
            $('#filter_department').change(function() {
                let deptId = $(this).val();
                $('#filter_designation, #filter_employee').html('<option value="">Select...</option>').prop(
                    'disabled', true);
                if (deptId) {
                    $.ajax({
                        url: '/api/v1/task-dependencies/designations',
                        type: 'GET',
                        headers: {
                            'Authorization': 'Bearer ' + adminToken
                        },
                        data: {
                            department_ids: deptId
                        },
                        success: function(res) {
                            let options = '<option value="">Select Designation</option>';
                            let data = res.data || res;
                            if (Array.isArray(data)) {
                                data.forEach(desig => {
                                    options +=
                                        `<option value="${desig.id}">${desig.designation_name}</option>`;
                                });
                            }
                            $('#filter_designation').html(options).prop('disabled', false);
                        }
                    });
                }
            });
            $('#filter_designation').change(function() {
                let desigId = $(this).val();
                $('#filter_employee').html('<option value="">All Employees</option>').prop('disabled',
                    false);
                if (desigId) {
                    $.ajax({
                        url: '/api/v1/task-dependencies/employees',
                        type: 'GET',
                        headers: {
                            'Authorization': 'Bearer ' + adminToken
                        },
                        data: {
                            designation_ids: desigId
                        },
                        success: function(res) {
                            let options = '<option value="">All Employees</option>';
                            let data = res.data || res;
                            if (Array.isArray(data)) {
                                data.forEach(emp => {
                                    options +=
                                        `<option value="${emp.id}">${emp.full_name} (${emp.member_id})</option>`;
                                });
                            }
                            $('#filter_employee').html(options).prop('disabled', false);
                        }
                    });
                }
            });


            // 🌟 HELPER: NUMBER KO CLICKABLE LINK BANANA 🌟
            function formatAttLink(count, type, empId, month, empName) {
                if (parseFloat(count) > 0) {
                    let safeName = empName.replace(/'/g, "\\'").replace(/"/g, "&quot;");
                    return `<a href="javascript:void(0)" onclick="viewAttendanceDates(${empId}, '${month}', '${type}', '${safeName}')" class="text-decoration-underline fw-bold">${count}</a>`;
                }
                return count;
            }

       // 🌟 API CALL: MODAL ME DATES DIKHANA 🌟
            window.viewAttendanceDates = function(empId, month, type, empName) {
                let typeNames = { 'A': 'Absent Dates', 'HD': 'Half Days', 'L': 'Unpaid Leaves', 'SL': 'Short Leaves', 'ED': 'Extra Days', 'OD': 'Pending On Duty (OD)' };
                
                $('#attModalTitle').text(typeNames[type] + ' - ' + empName);
                $('#attModalList').html('<li class="list-group-item text-center py-3"><i class="fas fa-spinner fa-spin text-primary"></i> Loading...</li>');
                $('#attendanceDatesModal').modal('show');

                $.ajax({
                    url: '/api/v1/salaries/attendance-dates',
                    type: 'POST',
                    headers: { 'Authorization': 'Bearer ' + adminToken },
                    data: { employee_id: empId, month: month },
                    success: function(res) {
                        if (res.status === 'success') {
                            let dates = res.data[type];
                            let html = '';
                            if (dates && dates.length > 0) {
                                dates.forEach(d => {
                                    if (typeof d === 'object' && d !== null) {
                                        let reasonBtn = '';
                                        if (type === 'L' || type === 'SL') {
                                            // 🔥 NAYA FIX: Text ko 100% safe format me Encode karna 🔥
                                            let rawReason = d.reason ? d.reason : 'No reason provided';
                                            // replace(/'/g, "%27") single quotes ko handle karta hai
                                            let encodedReason = encodeURIComponent(rawReason).replace(/'/g, "%27");
                                            
                                            reasonBtn = `<button class="btn btn-sm btn-outline-info ms-2 py-0 px-2 shadow-sm" onclick="showLeaveReason('${encodedReason}')" style="font-size:11px;"><i class="fas fa-eye"></i> Reason</button>`;
                                       } else if (type === 'OD' && d.att_id) {
                                            let encodedItem = encodeURIComponent(JSON.stringify(d)).replace(/'/g, "%27");
                                            let encodedName = encodeURIComponent(empName).replace(/'/g, "%27");
                                            reasonBtn = `<button class="btn btn-sm btn-warning text-dark fw-bold ms-2 py-0 px-2 shadow-sm" onclick="openSalaryOdVerifyModal('${encodedItem}', '${encodedName}')" style="font-size:11px;"><i class="fas fa-clipboard-check me-1"></i> Verify Proof</button>`;
                                        }
                                        html += `<li class="list-group-item d-flex justify-content-between align-items-center small fw-medium text-dark">
                                                    <span><i class="fas fa-calendar-day text-secondary me-2"></i> ${d.display}</span>
                                                    ${reasonBtn}
                                                 </li>`;
                                    } else {
                                        html += `<li class="list-group-item small fw-medium text-dark"><i class="fas fa-calendar-day text-secondary me-2"></i> ${d}</li>`;
                                    }
                                });
                            } else {
                                html = `<li class="list-group-item text-center text-muted small py-3">No dates found</li>`;
                            }
                            $('#attModalList').html(html);
                        }
                    },
                    error: function() { $('#attModalList').html('<li class="list-group-item text-center text-danger small py-3">Failed to load dates</li>'); }
                });
            };

            // 🌟 NAYA: SHOW LEAVE REASON (Safe Decode) 🌟
            window.showLeaveReason = function(encodedReason) {
                // Decode karke wapas normal text banana
                let decodedReason = decodeURIComponent(encodedReason);
                
                // .text() use kiya hai .html() ki jagah taaki user ke likhe hue tags safe rahein
                $('#leaveReasonText').text(decodedReason); 
                $('#leaveReasonModal').modal('show');
            };

            // 🌟 LIVE OD VERIFY MODAL (FROM SALARY PAGE) 🌟
            window.openSalaryOdVerifyModal = function(encodedItem, encodedEmpName) {
                let d = JSON.parse(decodeURIComponent(encodedItem));
                let empName = decodeURIComponent(encodedEmpName);

                $('#salaryOdVerifyForm')[0].reset();
                $('#sal_od_att_id').val(d.att_id);
                $('#sal_od_emp_name').text(empName);
                $('#sal_od_date').text(d.date || '');
                $('#sal_od_time').text(d.in_time || '--:--');
                $('#sal_od_reason').text(d.reason || 'On Duty Request');

                if (d.in_lat && d.in_lng && d.in_lat !== 'null') {
                    $('#sal_od_map_link').attr('href', `https://www.google.com/maps?q=${d.in_lat},${d.in_lng}`).removeClass('d-none');
                } else {
                    $('#sal_od_map_link').addClass('d-none');
                }

                let gallery = $('#sal_od_proof_gallery').empty();
                let proofs = Array.isArray(d.od_proofs) ? d.od_proofs : [];
                if (proofs.length > 0) {
                    proofs.forEach(img => {
                        gallery.append(`<a href="/${img}" target="_blank"><img src="/${img}" class="border rounded shadow-sm" style="width:85px; height:85px; object-fit:cover;"></a>`);
                    });
                } else {
                    gallery.html('<small class="text-muted">No proof images attached.</small>');
                }

                $('#salaryOdVerifyModal').modal('show');
            };

            $('#salaryOdVerifyForm').submit(function(e) {
                e.preventDefault();
                let btn = $('#btnSalOdSubmit'), orig = btn.html();
                btn.html('<i class="fas fa-spinner fa-spin me-1"></i> Saving...').prop('disabled', true);

                $.ajax({
                    url: '/api/v1/attendance-verify-punch',
                    type: 'POST',
                    headers: { 'Authorization': 'Bearer ' + adminToken },
                    data: {
                        attendance_id: $('#sal_od_att_id').val(),
                        action_status: $('#sal_od_action').val(),
                        final_attendance_status: $('#sal_od_final_status').val(),
                        hr_remark: $('#sal_od_hr_remark').val()
                    },
                    success: function(res) {
                        $('#salaryOdVerifyModal').modal('hide');
                        $('#attendanceDatesModal').modal('hide');
                        Swal.fire({ icon: 'success', title: 'Verified!', text: res.message, timer: 1500, showConfirmButton: false });
                        // Live Temp Salary Register Recalculate karein
                        $('#btnInitiateCalculation').click();
                    },
                    error: function(xhr) {
                        Swal.fire('Error', xhr.responseJSON?.message || 'Verification failed.', 'error');
                    },
                    complete: function() { btn.html(orig).prop('disabled', false); }
                });
            });

            $('#salaryOdVerifyModal').on('hidden.bs.modal', function() {
                if ($('#attendanceDatesModal').hasClass('show')) { $('body').addClass('modal-open'); }
            });

            // 🌟 HELPER: FINANCIAL NUMBERS KO CLICKABLE LINK BANANA 🌟
            function formatFinLink(amount, type, empId, month, empName) {
                let val = parseFloat(amount) || 0;
                if (val > 0) {
                    let safeName = empName.replace(/'/g, "\\'").replace(/"/g, "&quot;");
                    return `<a href="javascript:void(0)" onclick="viewFinancialDetails(${empId}, '${month}', '${type}', '${safeName}')" class="text-decoration-underline fw-bold">₹${val}</a>`;
                }
                return val; // Agar 0 hai toh normal text dikhega
            }

            // 🌟 API CALL: MODAL ME FINANCIAL DETAILS (TABLE) BHARNA 🌟
            window.viewFinancialDetails = function(empId, month, type, empName) {
                let titles = { 'sv': 'Site Visits', 'ta': 'Travel Allowances', 'inc': 'Incentives', 'loan': 'Loan Deduction History' };
                $('#finModalTitle').text(titles[type] + ' - ' + empName);
                $('#finModalThead, #finModalTbody, #loanSummaryBox').empty();
                $('#loanSummaryBox').hide();
                $('#financialDetailsModal').modal('show');

                $('#finModalTbody').html('<tr><td colspan="5" class="py-4 text-center"><i class="fas fa-spinner fa-spin text-primary"></i> Loading details...</td></tr>');

                $.ajax({
                    url: '/api/v1/salaries/financial-details',
                    type: 'POST',
                    headers: { 'Authorization': 'Bearer ' + adminToken },
                    data: { employee_id: empId, month: month, type: type },
                    success: function(res) {
                        if (res.status === 'success') {
                            let data = res.data;
                            let thead = '';
                            let tbody = '';

                            if (type === 'sv') {
                                thead = '<tr><th>Date</th><th>Customer</th><th>Phase</th><th>Action</th></tr>';
                                if (data && data.length > 0) {
                                    data.forEach(item => {
                                        tbody += `<tr>
                                            <td>${item.date}</td><td>${item.customer}</td><td>${item.phase}</td>
                                            <td><button class="btn btn-sm btn-info text-white shadow-sm" onclick="viewNestedVisit(${item.id})"><i class="fas fa-eye"></i> View</button></td>
                                        </tr>`;
                                    });
                                } else { tbody = '<tr><td colspan="4" class="text-center py-3">No records found</td></tr>'; }
                            }
                            else if (type === 'ta') {
                                thead = '<tr><th>Date</th><th>Destination</th><th>Purpose</th><th>Amount</th><th>Action</th></tr>';
                                if (data && data.length > 0) {
                                    data.forEach(item => {
                                        tbody += `<tr>
                                            <td>${item.date}</td><td>${item.destination}</td>
                                            <td class="text-truncate" style="max-width:150px;" title="${item.purpose}">${item.purpose}</td>
                                            <td class="text-success fw-bold">₹${item.amount}</td>
                                            <td><button class="btn btn-sm btn-info text-white shadow-sm" onclick="viewNestedTA(${item.id})"><i class="fas fa-eye"></i> View</button></td>
                                        </tr>`;
                                    });
                                } else { tbody = '<tr><td colspan="5" class="text-center py-3">No records found</td></tr>'; }
                            }
                            else if (type === 'inc') {
                                thead = '<tr><th>Date</th><th>Status</th><th>Amount Cut</th></tr>';
                                if (data && data.length > 0) {
                                    data.forEach(item => {
                                        tbody += `<tr>
                                            <td>${item.date}</td>
                                            <td><span class="badge bg-${item.status === 'calculated' ? 'success' : 'warning'}">${item.status.toUpperCase()}</span></td>
                                            <td class="text-info fw-bold">₹${item.amount}</td>
                                        </tr>`;
                                    });
                                } else { tbody = '<tr><td colspan="3" class="text-center py-3">No records found</td></tr>'; }
                            }
                            else if (type === 'loan') {
                                if (data) {
                                    $('#loanSummaryBox').html(`
                                        <div class="row text-center bg-white p-2 border rounded shadow-sm">
                                            <div class="col-3"><b>Total Loan:</b><br><span class="text-primary">₹${data.total_amount}</span></div>
                                            <div class="col-3"><b>Paid:</b><br><span class="text-success">₹${data.paid_amount}</span></div>
                                            <div class="col-3"><b>Remaining:</b><br><span class="text-danger">₹${data.remaining}</span></div>
                                            <div class="col-3"><b>DV No:</b><br><span class="text-dark fw-bold">${data.dv_no}</span></div>
                                        </div>
                                    `).show();
                                    
                                    thead = '<tr><th>EMI Date</th><th>Salary Month</th><th>Amount Deducted</th></tr>';
                                    if (data.repayments && data.repayments.length > 0) {
                                        data.repayments.forEach(item => {
                                            tbody += `<tr>
                                                <td>${item.date}</td><td>${item.month}</td>
                                                <td class="text-danger fw-bold">₹${item.amount}</td>
                                            </tr>`;
                                        });
                                    } else { tbody = '<tr><td colspan="3" class="text-center py-3">No deductions yet</td></tr>'; }
                                } else {
                                    tbody = '<tr><td colspan="3" class="text-center py-3">No active loan found</td></tr>';
                                }
                            }
                            $('#finModalThead').html(thead);
                            $('#finModalTbody').html(tbody);
                        }
                    },
                    error: function() { $('#finModalTbody').html('<tr><td colspan="5" class="py-3 text-danger text-center">Failed to load details.</td></tr>'); }
                });
            };

            // 1. GENERATE BRANCH REGISTER API CALL
            $('#btnInitiateCalculation').click(function() {
                let compId = $('#filter_company').val();
                let month = $('#filter_month').val();
                if (!compId || !month) return Swal.fire('Warning',
                    'Select Company and Month to generate register!', 'warning');

                Swal.fire({
                    title: 'Auto-Calculating Branch...',
                    text: 'Please wait...',
                    allowOutsideClick: false,
                    didOpen: () => {
                        Swal.showLoading();
                    }
                });

                $.ajax({
                    url: '/api/v1/salaries/preview-branch',
                    type: 'POST',
                    headers: {
                        'Authorization': 'Bearer ' + adminToken
                    },
                    data: $('#salaryFilterForm').serialize(),
                    success: function(res) {
                        Swal.close();
                        if (res.status === 'success') {
                            masterSalaryData = res.data;
                            renderTempTable();
                            $('#tempRegisterContainer').removeClass('d-none');
                        }
                    },
                    error: function() {
                        Swal.fire('Error', 'Failed to generate branch data', 'error');
                    }
                });
            });

            // RENDER TEMP TABLE
            // 🌟 RENDER TEMP TABLE & MOBILE CARDS 🌟
            function renderTempTable() {
                let html = '';
                let mobileHtml = '';

                if (masterSalaryData.length === 0) {
                    html =
                        '<tr><td colspan="13" class="text-danger fw-bold py-4">No active employees found for this selection.</td></tr>';
                    mobileHtml =
                        '<div class="col-12 text-center text-danger fw-bold py-3">No active employees found.</div>';
                    $('#bulkActionArea').addClass('d-none');
                } else {
                    masterSalaryData.forEach((row, index) => {
                       
                       // Status Badge Colors
                        let badgeClass = 'secondary';
                        let statusText = row.status ? row.status.toUpperCase() : 'DRAFT';
                        if (row.status === 'active') badgeClass = 'success';
                        else if (row.status === 'pending') badgeClass = 'warning text-dark';
                        else if (row.status === 'checked') badgeClass = 'info text-dark';

                        // Action Buttons Logic
                        let actionBtn = '';
                        if (row.status === 'active') {
                            actionBtn = `<span class="badge bg-success shadow-sm"><i class="fas fa-check-double"></i> Finalized</span>`;
                        } else {
                            actionBtn = `<button class="btn btn-sm btn-outline-primary shadow-sm" onclick="openWizardModal(${index})" title="Edit"><i class="fas fa-edit"></i></button>`;
                            
                            // 🔥 NAYA: CHECKED & DRAFT TOGGLE BUTTONS 🔥
                            if (row.status === 'checked') {
                                actionBtn += `<button class="btn btn-sm btn-outline-warning text-dark shadow-sm ms-1" onclick="toggleTempStatus(${index}, 'draft')" title="Revert to Draft"><i class="fas fa-undo"></i></button>`;
                            } else {
                                actionBtn += `<button class="btn btn-sm btn-outline-info shadow-sm ms-1" onclick="toggleTempStatus(${index}, 'checked')" title="Mark as Checked"><i class="fas fa-check"></i></button>`;
                            }
                        }

                        // Prepare Clickable Links
                        let currentMonth = $('#filter_month').val();
                        let aLink = formatAttLink(row.absent, 'A', row.employee_id, currentMonth, row.name);
                        let hdLink = formatAttLink(row.hd, 'HD', row.employee_id, currentMonth, row.name);
                        let lLink = formatAttLink(row.l, 'L', row.employee_id, currentMonth, row.name);
                        let slLink = formatAttLink(row.sl, 'SL', row.employee_id, currentMonth, row.name);
                        let edLink = formatAttLink(row.ed, 'ED', row.employee_id, currentMonth, row.name);
                        let odLink = formatAttLink(row.od || 0, 'OD', row.employee_id, currentMonth, row.name);
                        let svLink = formatFinLink(row.sv_amount, 'sv', row.employee_id, currentMonth, row.name);
                        let taLink = formatFinLink(row.ta, 'ta', row.employee_id, currentMonth, row.name);
                        let incLink = formatFinLink(row.incentive, 'inc', row.employee_id, currentMonth, row.name);
                        let loanLink = formatFinLink(row.loan_cut, 'loan', row.employee_id, currentMonth, row.name);

                        // Desktop Table Row
                        html += `<tr>
                            <td>${row.emp_code}</td>
                            <td class="text-start fw-bold text-dark text-truncate" style="max-width: 140px;" title="${row.name}">${row.name}</td>
                            <td class="text-success fw-bold" title="Payable Days">${row.payable_days}</td>
                            <td class="text-danger">${aLink}</td>
                            <td class="text-warning">${hdLink}</td>
                            <td class="text-secondary">${lLink}</td>
                            <td class="text-primary">${slLink}</td>
                            <td class="text-dark">${edLink}</td>
                            <td style="color: #6b21a8;">${odLink}</td>
                            <td>${row.actual_salary}</td>
                            <td class="text-success fw-bold">${svLink}</td>
                            <td class="text-info">${incLink}</td>
                            <td class="text-danger">${loanLink}</td>
                            <td>${taLink}</td>
                            <td class="fw-bold text-primary fs-6">${row.payable}</td>
                            <td><span class="badge bg-${badgeClass}">${statusText}</span></td>
                            <td>${actionBtn}</td>
                        </tr>`;

                        // Mobile Card UI (Stats row me sab dikhana)
                        mobileHtml += `
                        <div class="col-12">
                            <div class="card border-0 shadow-sm p-3 border-start border-4 border-${badgeClass === 'warning text-dark' ? 'warning' : badgeClass}">
                                <div class="d-flex justify-content-between border-bottom pb-2 mb-2">
                                    <div><span class="fw-bold text-primary">${row.name}</span> <br><small class="text-muted">${row.emp_code}</small></div>
                                    <div class="text-end"><span class="badge bg-${badgeClass}">${row.status.toUpperCase()}</span><br><h6 class="fw-bold mt-1 mb-0 text-dark">₹${row.payable}</h6></div>
                                </div>
                                <div class="row text-center mb-2" style="font-size:11px;">
                                    <div class="col-2" title="Payable Days"><strong>P:</strong> <span class="text-success">${row.payable_days}</span></div>
                                    <div class="col-2"><strong>A:</strong> <span class="text-danger">${aLink}</span></div>
                                    <div class="col-2"><strong>HD:</strong> <span class="text-warning">${hdLink}</span></div>
                                    <div class="col-2"><strong>L:</strong> <span class="text-secondary">${lLink}</span></div>
                                    <div class="col-2"><strong>SL:</strong> <span class="text-primary">${slLink}</span></div>
                                    <div class="col-2"><strong>ED:</strong> <span class="text-dark">${edLink}</span></div>
                                    <div class="mb-2 text-center"><span class="badge" style="background:#f3e8ff; color:#6b21a8; border:1px solid #9333ea;">Pending OD: ${odLink}</span></div>
                                </div>
                                <div class="text-end">${actionBtn}</div>
                            </div>
                        </div>`;
                    });

                    let hasDrafts = masterSalaryData.some(r => r.status === 'draft' || r.status === 'pending');
                    if (hasDrafts) $('#bulkActionArea').removeClass('d-none');
                    else $('#bulkActionArea').addClass('d-none');
                }

                $('#tempRegisterBody').html(html);
                $('#tempMobileCards').html(mobileHtml);
            }

            // 🌟 NAYA: MISSING EDIT VARIABLES & FUNCTIONS FIX 🌟
            let isEditingDB = false;
            let editingDbId = null;

            window.openWizardModal = function(index) {
                isEditingDB = false;
                currentEditingIndex = index;
                let d = masterSalaryData[index];

                $('#btnModalUpdate').html('<i class="fas fa-check-circle me-1"></i> Update to Temp Register')
                    .removeClass('btn-danger').addClass('btn-success');
                fillModalData(d);
            };

            // 🌟 FIX: Added AJAX with Authorization Header 🌟
            window.editSavedSalary = function(id) {
                Swal.fire({
                    title: 'Loading...',
                    allowOutsideClick: false,
                    didOpen: () => {
                        Swal.showLoading();
                    }
                });
                $.ajax({
                    // 🔥 FIX: Naya Conflict-Free URL 🔥
                    url: '/api/v1/saved-salaries/fetch/' + id,
                    type: 'GET',
                    headers: {
                        'Authorization': 'Bearer ' + adminToken
                    },
                    success: function(res) {
                        Swal.close();
                        if (res.status === 'success') {
                            isEditingDB = true;
                            editingDbId = res.data.db_id;
                            $('#btnModalUpdate').html(
                                    '<i class="fas fa-save me-1"></i> Update DB Record')
                                .removeClass('btn-success').addClass('btn-danger');
                            fillModalData(res.data);
                        }
                    },
                    error: function() {
                        Swal.close();
                        Swal.fire('Error',
                            'Could not load salary data. Please check authorization.', 'error');
                    }
                });
            };

            function fillModalData(d) {
                currentBaseSalary = parseFloat(d.base_salary) || 0;
                currentTA = parseFloat(d.ta) || 0; // 🔥 Safe Number Conversion
                currentSV = parseFloat(d.sv_amount) || 0; // 🔥 Safe Number Conversion

                $('#modalEmpName').text(d.name + ' (' + d.emp_code + ')');
                $('#disp_base_salary').text(d.base_salary);
                $('#disp_present').text(d.present);
                $('#disp_absent').text(d.absent);
                $('#disp_hd').text(d.hd);
                $('#disp_leaves').text(d.l);
                $('#disp_cl').text(d.cl);
                $('#disp_sl').text(d.sl);
                $('#disp_wo').text(d.wo);
                $('#disp_ho').text(d.h);
                $('#disp_sys_ed').text(d.ed);

                let dedDays = parseFloat(d.absent) + parseFloat(d.l) + (parseFloat(d.hd) * 0.5) + (parseFloat(d
                    .sl) * 0.5);
                let regDays = 30 - dedDays;
                if (regDays < 0) regDays = 0;
              // Toggle aur input ko reset karna
$('#toggle_ed').prop('checked', false);
$('#input_ed_days').addClass('d-none').val('');

// Base days ko memory me save karke display karna
$('#disp_payable_days').data('base-days', d.payable_days || 0).text(d.payable_days || 0);
                $('#calc_actual_salary').text(d.actual_salary);

                $('#input_fine_amount').val(d.fine);

                // 30% LOAN LOGIC
                $('#disp_remaining_loan').text(d.loan_bal || 0);
                let defaultCut = Math.round(currentBaseSalary * 0.30);
                if (d.loan_cut > 0 && d.loan_cut == defaultCut) {
                    $('#input_loan_percentage').val(30);
                    $('#input_loan_fixed').val(0);
                } else {
                    $('#input_loan_percentage').val(0);
                    $('#input_loan_fixed').val(d.loan_cut);
                }
                $('#input_loan_deduction_amount').val(d.loan_cut);

                // 🔥 NAYA: SV Count update karna 🔥
                $('#title_sv_payout').text('Site Visit Payout (' + (d.sv_count || 0) + ')');
                $('#disp_sv_amount').text(currentSV);
                $('#input_incentive_amount').val(d.incentive);

                if (d.incentive > 0) {
                    $('#toggle_incentive').prop('checked', true);
                    $('#incentive_input_area').removeClass('d-none');
                } else {
                    $('#toggle_incentive').prop('checked', false);
                    $('#incentive_input_area').addClass('d-none');
                }
                $('#input_pf_amount, #input_esi_amount').val('0');

                $('.step-card').removeClass('active completed');
                $('#step1_card').addClass('active');
                recalculateNet();
                $('#wizardModal').modal('show');
            }

            function recalculateNet() {
                let currentPayableDays = parseFloat($('#disp_payable_days').text()) || 0;
                let actual = Math.round((currentPayableDays / 30) * currentBaseSalary);
                let fine = Math.round(parseFloat($('#input_fine_amount').val()) || 0);

                // 🔥 Safe Global Variables Used
                let ta = currentTA;
                let svAmount = currentSV;

                let remainingLoan = parseFloat($('#disp_remaining_loan').text()) || 0;
                let loanPercent = parseFloat($('#input_loan_percentage').val()) || 0;
                let loanFixed = parseFloat($('#input_loan_fixed').val()) || 0;

                let pctCut = Math.round(currentBaseSalary * (loanPercent / 100));
                let totalLoanCut = pctCut + loanFixed;
                if (totalLoanCut > remainingLoan) {
                    totalLoanCut = remainingLoan;
                }
                $('#input_loan_deduction_amount').val(totalLoanCut);

                let incentiveAmount = $('#toggle_incentive').is(':checked') ? Math.round(parseFloat($(
                    '#input_incentive_amount').val()) || 0) : 0;
                let pfAmount = Math.round(parseFloat($('#input_pf_amount').val()) || 0);
                let esiAmount = Math.round(parseFloat($('#input_esi_amount').val()) || 0);

                let totalDeductions = fine + totalLoanCut + pfAmount + esiAmount;
                let netPayable = Math.round((actual - totalDeductions) + ta + svAmount + incentiveAmount);
                if (netPayable < 0) netPayable = 0;

                // 👇 YAHAN PAR WO NAYI LINE ADD KI HAI 👇
                $('#calc_actual_salary').text(actual); 

                $('#summary_actual').text(actual.toFixed(2));
                $('#summary_deductions').text(totalDeductions.toFixed(2));
                $('#summary_ta').text(ta.toFixed(2));
                $('#summary_sv').text(svAmount.toFixed(2));
                $('#summary_incentive').text(incentiveAmount.toFixed(2));
                $('#summary_net_payable').text(netPayable.toFixed(2));
            }
            $('#input_fine_amount, #input_loan_percentage, #input_loan_fixed, #input_incentive_amount, #input_pf_amount, #input_esi_amount')
                .on('input', recalculateNet);

            $('#toggle_fine').change(function() {
                if ($(this).is(':checked')) {
                    $('#input_fine_amount').prop('readonly', false);
                } else {
                    $('#input_fine_amount').prop('readonly', true).val(isEditingDB ? 0 : masterSalaryData[
                        currentEditingIndex].fine);
                    recalculateNet();
                }
            });

            // 🌟 REWARD PAID DAYS TOGGLE & CALCULATION 🌟
            $('#toggle_ed').change(function() {
                if ($(this).is(':checked')) {
                    $('#input_ed_days').removeClass('d-none').focus();
                } else {
                    $('#input_ed_days').addClass('d-none').val('');
                    updateRewardDays();
                }
            });

            $('#input_ed_days').on('input', updateRewardDays);

            function updateRewardDays() {
                // Base days ko memory se nikal kar naye reward days jodna
                let baseDays = parseFloat($('#disp_payable_days').data('base-days')) || 0;
                let reward = parseFloat($('#input_ed_days').val()) || 0;
                
                let newPayableDays = baseDays + reward;
                
                // Naye days display karna aur Net Salary wapas calculate karna
                $('#disp_payable_days').text(newPayableDays.toFixed(2));
                recalculateNet();
            }

            $('#toggle_incentive').change(function() {
                if ($(this).is(':checked')) {
                    $('#incentive_input_area').removeClass('d-none');
                } else {
                    $('#incentive_input_area').addClass('d-none');
                    $('#input_incentive_amount').val(0);
                    recalculateNet();
                }
            });

            $('#btnStep1Next').click(function() {
                $('#step1_card').removeClass('active').addClass('completed');
                $('#step2_card').addClass('active');
            });
            $('#btnStep2Next').click(function() {
                $('#step2_card').removeClass('active').addClass('completed');
                $('#step3_card').addClass('active');
            });
            $('#btnStep3Next').click(function() {
                $('#step3_card').removeClass('active').addClass('completed');
                $('#step4_card').addClass('active');
            });
            $('#btnStep4Next').click(function() {
                $('#step4_card').removeClass('active').addClass('completed');
                $('#step5_card').addClass('active');
            });
            $('#btnStep5Next').click(function() {
                recalculateNet();
                $('#step5_card').removeClass('active').addClass('completed');
                $('#step6_card').addClass('active');
            });

            // 🌟 UNIVERSAL MODAL UPDATE HANDLER 🌟
            window.handleModalUpdate = function() {
                if (isEditingDB) {
                    Swal.fire({
                        title: 'Updating Database...',
                        allowOutsideClick: false,
                        didOpen: () => {
                            Swal.showLoading();
                        }
                    });
                    $.ajax({
                        // 🔥 FIX: Naya Conflict-Free URL 🔥
                        url: '/api/v1/saved-salaries/update/' + editingDbId,
                        type: 'PUT',
                        headers: {
                            'Authorization': 'Bearer ' + adminToken
                        },
                        data: {
                            actual_salary: parseFloat($('#summary_actual').text()),
                            fine_deduction: parseFloat($('#input_fine_amount').val()) || 0,
                            loan_deduction: parseFloat($('#input_loan_deduction_amount').val()) || 0,
                            incentive_added: $('#toggle_incentive').is(':checked') ? (parseFloat($(
                                '#input_incentive_amount').val()) || 0) : 0,
                            net_payable_salary: parseFloat($('#summary_net_payable').text()),
                        },
                        success: function(res) {
                            $('#wizardModal').modal('hide');
                            Swal.fire('Updated', res.message, 'success');
                            $('#salariesTable').DataTable().draw();
                        }
                    });
                } else {
                    let d = masterSalaryData[currentEditingIndex];
                    d.actual_salary = parseFloat($('#summary_actual').text());
                    d.fine = parseFloat($('#input_fine_amount').val()) || 0;
                    d.payable_days = parseFloat($('#disp_payable_days').text()) ||
                    0; // 🔥 NAYA: Update in local array
                    d.loan_cut = parseFloat($('#input_loan_deduction_amount').val()) || 0;
                    d.incentive = $('#toggle_incentive').is(':checked') ? (parseFloat($(
                        '#input_incentive_amount').val()) || 0) : 0;
                    d.payable = parseFloat($('#summary_net_payable').text());
                    d.status = 'checked'; // 🔥 Modal update hone par automatically checked
                    renderTempTable();
                    $('#wizardModal').modal('hide');
                    Swal.fire({
                        icon: 'success',
                        title: 'Row Updated',
                        text: 'Changes applied to temp register.',
                        timer: 1500,
                        showConfirmButton: false
                    });
                }
            };

            window.submitBulkData = function(actionType) {
                Swal.fire({
                    title: actionType === 'finalize' ? 'Finalize & Email?' : 'Save as Pending?',
                    text: actionType === 'finalize' ? 'This will lock the salaries permanently.' : 'You can edit these later.',
                    icon: 'warning', showCancelButton: true, confirmButtonColor: actionType === 'finalize' ? '#10b981' : '#f59e0b', confirmButtonText: 'Yes, proceed!'
                }).then((result) => {
                    if (result.isConfirmed) {
                        Swal.fire({ title: 'Processing...', text: 'Updating Database...', allowOutsideClick: false, didOpen: () => { Swal.showLoading(); }});
                        $.ajax({
                            url: '/api/v1/salaries/bulk-store', type: 'POST', headers: { 'Authorization': 'Bearer ' + adminToken },
                            data: { 
                                action: actionType, 
                                salaries: masterSalaryData, 
                                month: $('#filter_month').val(),
                                company_id: $('#filter_company').val(), // 🔥 FIX: Explicitly send Company ID
                                branch_id: $('#filter_branch').val()    // 🔥 FIX: Explicitly send Branch ID
                            },
                            success: function(res) { Swal.fire('Success', res.message, 'success'); $('#btnInitiateCalculation').click(); $('#salariesTable').DataTable().draw(); },
                            error: function(err) { Swal.fire('Error', err.responseJSON?.message || 'Something went wrong', 'error'); }
                        });
                    }
                });
            };

            // 🌟 DATATABLE WITH MOBILE CARDS 🌟
            let salariesTable = $('#salariesTable').DataTable({
                language: {
                    infoFiltered: ""
                },
                processing: true,
                serverSide: true,
                ajax: {
                    url: '/api/v1/salaries',
                    type: 'GET',
                    headers: {
                        'Authorization': 'Bearer ' + adminToken
                    },
                    data: function(d) {
                        d.company_id = $('#filter_company').val();
                        d.branch_id = $('#filter_branch').val();
                        d.department_id = $('#filter_department').val();
                        d.employee_id = $('#filter_employee').val();
                        d.month = $('#filter_month').val();
                    }
                },
              
            columns: [
                    { data: 'id', orderable: false, className: 'text-center', render: function(data) { return `<input type="checkbox" class="row-checkbox form-check-input border-dark" value="${data}">`; } },
                    { data: 'emp_code' }, 
                    { data: 'name', className: 'fw-bold text-primary text-truncate', render: function(data) { return `<div style="max-width: 140px; overflow: hidden; text-overflow: ellipsis;" title="${data}">${data}</div>`; } }, 
                    { data: 'payable_days', className: 'text-success fw-bold' }, 
                    { data: 'absent', className: 'text-danger fw-bold', render: function(data, type, row) { return formatAttLink(data, 'A', row.employee_id, row.month_raw, row.name); } },
                    { data: 'hd', className: 'text-warning fw-bold', render: function(data, type, row) { return formatAttLink(data, 'HD', row.employee_id, row.month_raw, row.name); } },
                    { data: 'l', className: 'text-secondary fw-bold', render: function(data, type, row) { return formatAttLink(data, 'L', row.employee_id, row.month_raw, row.name); } },
                    { data: 'sl', className: 'text-primary fw-bold', render: function(data, type, row) { return formatAttLink(data, 'SL', row.employee_id, row.month_raw, row.name); } },
                    { data: 'ed', className: 'text-dark fw-bold', render: function(data, type, row) { return formatAttLink(data, 'ED', row.employee_id, row.month_raw, row.name); } },
                    { data: 'actual', className: 'text-end' }, 
                   { data: 'sv_amount', className: 'text-end text-success fw-bold', render: function(data, type, row) { return formatFinLink(data, 'sv', row.employee_id, row.month_raw, row.name); } },
                    { data: 'loan', className: 'text-end text-danger fw-bold', render: function(data, type, row) { return formatFinLink(data, 'loan', row.employee_id, row.month_raw, row.name); } },
                    { data: 'loan_bal', className: 'text-end text-danger fw-bold' },
                    {
                        data: 'payable',
                        className: 'text-end text-primary fs-6 fw-bold'
                    },
                    { data: 'status', className: 'text-center', render: function(data) { 
                        let badge = 'secondary';
                        if (data === 'active' || data === 'paid') badge = 'success';
                        else if (data === 'pending') badge = 'warning text-dark';
                        else if (data === 'checked') badge = 'info text-dark';
                        return `<span class="badge bg-${badge}">${(data || 'Unknown').toUpperCase()}</span>`; 
                    } },
                   { data: 'id', orderable: false, className: 'text-center', render: function(data, type, row) { 
                        let printBtn = `<a href="/admin/salaries/${data}/print-slip" target="_blank" class="btn btn-sm btn-warning text-dark"><i class="fas fa-print"></i></a>`;
                        let editBtn = `<button type="button" class="btn btn-sm btn-outline-primary ms-1" onclick="editSavedSalary(${data})" title="Edit"><i class="fas fa-edit"></i></button>`;
                        
                        let toggleBtn = '';
                        if (row.status === 'checked') {
                            toggleBtn = `<button type="button" class="btn btn-sm btn-outline-warning text-dark ms-1" onclick="toggleDbRecordStatus(${data})" title="Revert to Draft"><i class="fas fa-undo"></i></button>`;
                        } else if (row.status === 'pending' || row.status === 'draft') {
                            toggleBtn = `<button type="button" class="btn btn-sm btn-outline-info ms-1" onclick="toggleDbRecordStatus(${data})" title="Mark as Checked"><i class="fas fa-check"></i></button>`;
                        }

                        return printBtn + editBtn + toggleBtn; 
                    }}
                ],
                drawCallback: function(settings) {
                    $('#selectAllDesktop').prop('checked', false);

                    // 🌟 NAYA: RENDER MOBILE CARDS FOR DB TABLE 🌟
                    let api = this.api();
                    let rows = api.rows({
                        page: 'current'
                    }).data();
                    let mobileHtml = '';

                    if (rows.length === 0) {
                        mobileHtml =
                            '<div class="col-12 text-center text-danger py-3">No saved records found.</div>';
                    } else {
                        rows.each(function(row) {
                            let badge = row.status === 'active' || row.status === 'paid' ? 'success' : 'warning text-dark';
                            let printBtn = `<a href="/admin/salaries/${row.id}/print-slip" target="_blank" class="btn btn-sm btn-warning text-dark"><i class="fas fa-print"></i></a>`;
                            let editBtn = `<button type="button" class="btn btn-sm btn-outline-primary ms-1" onclick="editSavedSalary(${row.id})" title="Edit"><i class="fas fa-edit"></i></button>`;
                            let checkBtn = (row.status === 'pending' || row.status === 'draft') ? `<button type="button" class="btn btn-sm btn-outline-info ms-1" onclick="markDbRecordAsChecked(${row.id})" title="Mark as Checked"><i class="fas fa-check"></i></button>` : '';

                            // Create links dynamically for Datatable mobile view
                            let aLink = formatAttLink(row.absent, 'A', row.employee_id, row.month_raw, row.name);
                            let hdLink = formatAttLink(row.hd, 'HD', row.employee_id, row.month_raw, row.name);
                            let lLink = formatAttLink(row.l, 'L', row.employee_id, row.month_raw, row.name);
                            let slLink = formatAttLink(row.sl, 'SL', row.employee_id, row.month_raw, row.name);
                            let edLink = formatAttLink(row.ed, 'ED', row.employee_id, row.month_raw, row.name);

                            mobileHtml += `
                            <div class="col-12">
                                <div class="card border-0 shadow-sm p-3 border-start border-4 border-${badge === 'warning text-dark' ? 'warning' : badge}">
                                    <div class="d-flex justify-content-between border-bottom pb-2 mb-2">
                                        <div><span class="fw-bold text-primary">${row.name}</span> <br><small class="text-muted">${row.emp_code}</small></div>
                                        <div class="text-end"><span class="badge bg-${badge}">${(row.status || 'Unknown').toUpperCase()}</span><br><h6 class="fw-bold mt-1 mb-0 text-dark">₹${row.payable}</h6></div>
                                    </div>
                                    <div class="row text-center mb-2" style="font-size:11px;">
                                        <div class="col-2" title="Payable Days"><strong>P:</strong> <span class="text-success">${row.payable_days}</span></div>
                                        <div class="col-2"><strong>A:</strong> <span class="text-danger">${aLink}</span></div>
                                        <div class="col-2"><strong>HD:</strong> <span class="text-warning">${hdLink}</span></div>
                                        <div class="col-2"><strong>L:</strong> <span class="text-secondary">${lLink}</span></div>
                                        <div class="col-2"><strong>SL:</strong> <span class="text-primary">${slLink}</span></div>
                                        <div class="col-2"><strong>ED:</strong> <span class="text-dark">${edLink}</span></div>
                                    </div>
                                    <div class="text-end">${printBtn} ${editBtn} ${checkBtn}</div>
                                </div>
                            </div>`;
                        });
                    }
                    $('#savedMobileCards').html(mobileHtml);
                }
            });
            $('#filter_month, #filter_company, #filter_branch').change(function() {
                salariesTable.draw();
            });

            // NAYA: PRINT & EXPORT BUTTONS FIX
            $('#btnPrintSalary').click(function() {
                window.open('/admin/salaries/print?' + $.param({
                    company_id: $('#filter_company').val() || '',
                    branch_id: $('#filter_branch').val() || '',
                    department_id: $('#filter_department').val() || '',
                    employee_id: $('#filter_employee').val() || '',
                    month: $('#filter_month').val() || '',
                    token: adminToken
                }), '_blank');
            });

            $('#btnExportExcel').click(function() {
                window.open('/admin/salaries/print?' + $.param({
                    company_id: $('#filter_company').val() || '',
                    branch_id: $('#filter_branch').val() || '',
                    department_id: $('#filter_department').val() || '',
                    employee_id: $('#filter_employee').val() || '',
                    month: $('#filter_month').val() || '',
                    export: 'excel',
                    token: adminToken
                }), '_blank');
            });

            // 🌟 NAYA: TEMP ROW KO CHECKED MARK KARNA (Bina DB Call ke, sirf Frontend Update)
            window.markRowAsChecked = function(index) {
                masterSalaryData[index].status = 'checked';
                renderTempTable();
                Swal.fire({ icon: 'success', title: 'Marked as Checked', timer: 1000, showConfirmButton: false });
            };

           // 🌟 NAYA: DB RECORD STATUS TOGGLE (API Call)
            window.toggleDbRecordStatus = function(id) {
                $.ajax({
                    url: '/api/v1/salaries/toggle-checked/' + id,
                    type: 'POST',
                    headers: { 'Authorization': 'Bearer ' + adminToken },
                    success: function(res) {
                        $('#btnInitiateCalculation').click(); // Refresh Temp list
                        if($.fn.DataTable.isDataTable('#salariesTable')) $('#salariesTable').DataTable().draw(false); // Refresh DB list without losing page
                        Swal.fire({ icon: 'success', title: res.message, timer: 1000, showConfirmButton: false });
                    }
                });
            };

            // 🌟 NAYA: WIZARD UPDATE HONE PAR AUTO CHECKED MARK KARNA (handleModalUpdate me change)
            // Aapne handleModalUpdate function me jahan update query call hoti hai, 
            // wahan success response ke baad status update karana zaroori nahi, kyonki API se khud ho jayega.
            // Temp wale me manually karna hoga:

            // ==============================================================
            // 🌟 STEP 5: NESTED VIEW LOGIC FOR SV & TA 🌟
            // ==============================================================

            // 1. SITE VISIT EXACT VIEW
            window.viewNestedVisit = function(id) {
                // API Call for Site Visit Detail
                $.get(`/api/v1/site-visits/${id}`, function(res) {
                    let d = res.data;
                    $('#sv_v_emp').text(d.employee ? d.employee.full_name : 'N/A');
                    $('#sv_v_phase').text(d.phase ? d.phase.phase_name : 'N/A');
                    $('#sv_v_datetime').text(`${d.visit_date} ${d.visit_time || ''}`);
                    $('#sv_v_contact').html((d.customer_name ? d.customer_name : 'N/A') + '<br><small>' + d.customer_contact_number + '</small>');
                    $('#sv_v_status').html(`<span class="badge bg-${d.status === 'active' ? 'success' : (d.status==='pending'?'warning':'danger')}">${d.status.toUpperCase()}</span>`);
                    $('#sv_v_desc').text(d.description || 'N/A');
                    $('#sv_v_remarks').text(d.remarks || 'No remarks provided.');

                    let imgHtml = '';
                    if (d.images && d.images.length > 0) {
                        d.images.forEach(i => {
                            let path = '/' + i.media_path;
                            let isPdf = path.includes('.pdf');
                            let src = isPdf ? 'https://upload.wikimedia.org/wikipedia/commons/8/87/PDF_file_icon.svg' : path;
                            imgHtml += `<a href="${path}" target="_blank"><img src="${src}" class="border rounded p-1 shadow-sm" style="width: 80px; height: 80px; object-fit: cover;"></a>`;
                        });
                    } else { 
                        imgHtml = '<small class="text-muted">No images attached.</small>'; 
                    }
                    $('#sv_v_images').html(imgHtml);
                    
                    $('#nestedSVModal').modal('show');
                });
            };

            // 2. TA EXACT VIEW
            window.viewNestedTA = function(id) {
                $('#nestedTABody').html('<div class="text-center py-5"><i class="fas fa-spinner fa-spin fa-2x text-primary"></i><p class="mt-2 text-muted">Loading TA Details...</p></div>');
                $('#nestedTAModal').modal('show');
                
                // API Call for TA Partial View
                $.get(`/api/v1/travel-allowances/${id}`, function(res) {
                    $('#nestedTABody').html(res.html);
                });
            };

           // 🌟 BOOTSTRAP BUG FIX: KEEP BACKGROUND MODAL SCROLLABLE 🌟
            $('#nestedSVModal, #nestedTAModal').on('hidden.bs.modal', function () {
                if ($('#financialDetailsModal').hasClass('show')) { $('body').addClass('modal-open'); }
            });
            $('#leaveReasonModal').on('hidden.bs.modal', function () {
                if ($('#attendanceDatesModal').hasClass('show')) { $('body').addClass('modal-open'); }
            });

            // 🌟 1. SELECT ALL LOGIC 🌟
            window.selectAllVisible = function() {
                let anyUnchecked = $('.row-checkbox:visible:not(:checked)').length > 0;
                $('.row-checkbox:visible').prop('checked', anyUnchecked);
                toggleFloatingBar();
            };

            // 🌟 2. TOGGLE FLOATING BAR 🌟
            function toggleFloatingBar() {
                let count = $('.row-checkbox:checked').length;
                if(count > 0) {
                    $('#floatingSelectedCount').text(count);
                    $('#bulkActionBtns').css('display', 'flex');
                } else {
                    $('#bulkActionBtns').hide();
                }
            }
            $(document).on('change', '.row-checkbox', toggleFloatingBar);

            // 🌟 3. EXECUTE BULK DELETE 🌟
            window.executeBulkDelete = function() {
                let ids = [];
                $('.row-checkbox:checked').each(function() {
                    let val = $(this).val();
                    if(val && val !== 'on') ids.push(val); // only take actual IDs
                });

                if(ids.length === 0) return;

                Swal.fire({
                    title: 'Delete Selected Salaries?',
                    text: 'This action cannot be undone!',
                    icon: 'warning', showCancelButton: true,
                    confirmButtonColor: '#dc3545', confirmButtonText: 'Yes, Delete!'
                }).then((result) => {
                    if (result.isConfirmed) {
                        Swal.fire({ title: 'Deleting...', allowOutsideClick: false, didOpen: () => { Swal.showLoading(); }});
                        $.ajax({
                            url: '/api/v1/salaries/bulk-delete',
                            type: 'POST',
                            headers: { 'Authorization': 'Bearer ' + adminToken },
                            data: { ids: ids },
                            success: function(res) {
                                $('#bulkActionBtns').hide();
                                Swal.fire('Deleted!', res.message, 'success');
                                // Refresh both tables
                                $('#btnInitiateCalculation').click(); // Reload temp if active
                                if($.fn.DataTable.isDataTable('#salariesTable')) $('#salariesTable').DataTable().draw();
                            }
                        });
                    }
                });
            };

            // 🌟 1. TOGGLE STATUS API CALL (Draft <-> Checked) 🌟
            window.toggleTempStatus = function(index, newStatus) {
                let row = masterSalaryData[index];
                
                Swal.fire({ title: 'Updating...', allowOutsideClick: false, didOpen: () => { Swal.showLoading(); }});
                
                $.ajax({
                    url: '/api/v1/salaries/toggle-single-status',
                    type: 'POST',
                    headers: { 'Authorization': 'Bearer ' + adminToken },
                    data: {
                        salary_data: row,
                        month: $('#filter_month').val(),
                        status: newStatus
                    },
                    success: function(res) {
                        // Frontend array update
                        masterSalaryData[index].status = newStatus;
                        masterSalaryData[index].is_saved = true;
                        masterSalaryData[index].db_id = res.db_id;
                        renderTempTable(); // UI Refresh
                        if($.fn.DataTable.isDataTable('#salariesTable')) $('#salariesTable').DataTable().draw(false);
                        Swal.fire({ icon: 'success', title: res.message, timer: 1000, showConfirmButton: false });
                    },
                    error: function(err) {
                        Swal.fire('Error', 'Failed to update status', 'error');
                    }
                });
            };

            // 🌟 2. FLOATING BAR: SELECT ALL & TOGGLE 🌟
            window.selectAllVisible = function() {
                let anyUnchecked = $('.row-checkbox:visible:not(:checked)').length > 0;
                $('.row-checkbox:visible').prop('checked', anyUnchecked);
                toggleFloatingBar();
            };

            function toggleFloatingBar() {
                let count = $('.row-checkbox:checked').length;
                if(count > 0) {
                    $('#selectedCount').text(count);
                    $('#bulkActionBtns').css('display', 'flex'); // Show floating bar
                } else {
                    $('#bulkActionBtns').hide(); // Hide floating bar
                }
            }
            $(document).on('change', '.row-checkbox', toggleFloatingBar);

            // 🌟 3. EXECUTE BULK DELETE 🌟
            window.executeBulkDelete = function() {
                let ids = [];
                $('.row-checkbox:checked').each(function() {
                    let val = $(this).val();
                    if(val && val !== 'on') ids.push(val);
                });

                if(ids.length === 0) return;

                Swal.fire({
                    title: 'Delete Selected Salaries?',
                    text: 'This will revert deductions. Cannot be undone!',
                    icon: 'warning', showCancelButton: true,
                    confirmButtonColor: '#dc3545', confirmButtonText: 'Yes, Delete!'
                }).then((result) => {
                    if (result.isConfirmed) {
                        Swal.fire({ title: 'Deleting...', allowOutsideClick: false, didOpen: () => { Swal.showLoading(); }});
                        $.ajax({
                            url: '/api/v1/salaries/bulk-delete',
                            type: 'POST',
                            headers: { 'Authorization': 'Bearer ' + adminToken },
                            data: { ids: ids },
                            success: function(res) {
                                $('#bulkActionBtns').hide();
                                Swal.fire('Deleted!', res.message, 'success');
                                $('#btnInitiateCalculation').click(); // Reload temp
                                if($.fn.DataTable.isDataTable('#salariesTable')) $('#salariesTable').DataTable().draw();
                            }
                        });
                    }
                });
            };

        });
    </script>
@endpush
