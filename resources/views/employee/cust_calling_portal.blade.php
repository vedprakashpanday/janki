@extends('layout.app')

@section('content')
    <style>
        /* ==========================================
           🚀 PREMIUM UI CSS ENGINE (SPACE MAXIMIZED)
           ========================================== */
        :root {
            --primary-brand: #1A365D;
            --accent-brand: #D69E2E;
            --surface-color: #ffffff;
            --bg-body: #f4f7fe;
            --border-soft: #e2e8f0;
            --text-main: #2d3748;
            --text-muted: #718096;
            --shadow-soft: 0 4px 10px rgba(0, 0, 0, 0.03);
            --radius-lg: 12px;
            --radius-md: 8px;
        }

        body {
            background-color: var(--bg-body) !important;
        }

        /* Maximum Space Cover */
        .premium-container {
            width: 100%;
            max-width: 100%;
            padding-left: 5px;
            padding-right: 5px;
            margin: 0;
        }

        .filter-card {
            background: var(--surface-color);
            border: 1px solid var(--border-soft);
            border-radius: var(--radius-lg);
            padding: 10px;
            box-shadow: var(--shadow-soft);
            margin-bottom: 10px;
        }

        .filter-label {
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: var(--text-muted);
            font-weight: 700;
            margin-bottom: 3px;
        }

        .premium-input {
            border-radius: var(--radius-md) !important;
            border: 1px solid #cbd5e1 !important;
            padding: 6px 10px !important;
            font-size: 13px !important;
            background-color: #f8fafc !important;
        }

        .premium-input:focus {
            background-color: #ffffff !important;
            border-color: var(--primary-brand) !important;
            box-shadow: 0 0 0 3px rgba(26, 54, 93, 0.1) !important;
        }

        /* Focus Card */
        .focus-card {
            background: var(--surface-color);
            border-radius: var(--radius-lg);
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.04);
            overflow: hidden;
            margin-bottom: 10px;
        }

        .dna-section {
            background: linear-gradient(145deg, #ffffff 0%, #f8fafc 100%);
            padding: 15px;
            border-bottom: 1px solid var(--border-soft);
            position: relative;
        }

        .dna-section::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 3px;
            background: linear-gradient(to right, var(--primary-brand), var(--accent-brand));
        }

        .customer-name {
            font-size: 20px;
            font-weight: 800;
            color: var(--primary-brand);
            margin-bottom: 2px;
        }

        .btn-dial {
            background: var(--primary-brand);
            color: white !important;
            border-radius: 50px;
            padding: 6px 16px;
            font-weight: 600;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            font-size: 13px;
        }

        .financial-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(120px, 1fr));
            gap: 10px;
            margin-top: 15px;
        }

        .fin-pill {
            background: #fff;
            padding: 10px;
            border-radius: 8px;
            border: 1px solid var(--border-soft);
            display: flex;
            flex-direction: column;
            justify-content: center;
        }

        .fin-pill.paid {
            border-left: 3px solid #10b981;
        }

        .fin-pill.due {
            border-left: 3px solid #f59e0b;
        }

        .fin-title {
            font-size: 10px;
            font-weight: 700;
            color: var(--text-muted);
            text-transform: uppercase;
            margin-bottom: 2px;
        }

        .fin-value {
            font-size: 16px;
            font-weight: 800;
            margin: 0;
        }

        .action-section {
            padding: 15px;
            background: #ffffff;
        }

        .queue-footer {
            background: #f8fafc;
            padding: 10px 15px;
            border-top: 1px solid var(--border-soft);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .btn-nav {
            border-radius: 6px;
            font-weight: 600;
            padding: 6px 15px;
            font-size: 12px;
            color: var(--text-main);
            background: #fff;
            border: 1px solid #cbd5e1;
            transition: 0.2s;
        }

        .empty-glass {
            background: rgba(255, 255, 255, 0.7);
            backdrop-filter: blur(10px);
            border-radius: var(--radius-lg);
            padding: 30px 10px;
            border: 1px dashed #cbd5e1;
        }

        /* Summary Tabs */
        .summary-tab {
            background: #fff;
            border: 1px solid var(--primary-brand);
            color: var(--primary-brand);
            font-weight: 700;
            border-radius: 50px;
            padding: 4px 10px;
            font-size: 11px;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            margin-bottom: 5px;
            transition: all 0.2s;
        }

        .summary-tab:hover {
            background: var(--primary-brand);
            color: #fff;
        }

        .summary-badge {
            background: var(--primary-brand);
            color: #fff;
            border-radius: 20px;
            padding: 2px 6px;
            font-size: 10px;
        }

        .summary-tab:hover .summary-badge {
            background: #fff;
            color: var(--primary-brand);
        }

        /* File Previews */
        .file-preview-box {
            position: relative;
            display: inline-block;
            width: 60px;
            height: 60px;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            background: #fff;
            text-align: center;
            line-height: 60px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.05);
        }

        .file-preview-box img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            border-radius: 8px;
        }

        .file-preview-box .remove-btn {
            position: absolute;
            top: -5px;
            right: -5px;
            background: #dc3545;
            color: white;
            border-radius: 50%;
            width: 18px;
            height: 18px;
            line-height: 18px;
            text-align: center;
            font-size: 10px;
            cursor: pointer;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.2);
        }
    </style>

    <div class="container-fluid py-1 premium-container">

        <div class="d-flex justify-content-between align-items-center mb-2 px-1">
            <div>
                <h5 class="mb-0 fw-bold" style="color: var(--primary-brand);">
                    <i class="fas fa-headset me-1 text-primary"></i>Customer Calling
                </h5>
            </div>
            <div class="d-flex gap-1">
                <button class="btn btn-sm btn-danger fw-bold shadow-sm d-none admin-only" id="btnGenerateReport"
                    type="button">
                    <i class="fas fa-file-pdf me-1"></i> Report
                </button>
                <button class="btn btn-sm btn-light shadow-sm d-md-none fw-bold text-primary border" type="button"
                    data-bs-toggle="collapse" data-bs-target="#filterCollapse">
                    <i class="fas fa-sliders-h"></i>
                </button>
            </div>
        </div>

        <!-- 🎛️ FILTERS PANEL -->
        <div class="collapse d-md-block" id="filterCollapse">
            <form id="filterForm" class="filter-card">
                <div class="row g-2">
                    <div class="col-6 col-md-2">
                        <div class="filter-label">Company</div>
                        <select id="fltCompany" name="company_id" class="form-select premium-input">
                            <option value="">All Companies</option>
                        </select>
                    </div>
                    <div class="col-6 col-md-2">
                        <div class="filter-label">Branch</div>
                        <select id="fltBranch" name="branch_id" class="form-select premium-input">
                            <option value="">All Branches</option>
                        </select>
                    </div>
                    <div class="col-6 col-md-2">
                        <div class="filter-label">Project</div>
                        <select id="fltProject" name="project_id" class="form-select premium-input">
                            <option value="">All Projects</option>
                        </select>
                    </div>
                    <div class="col-6 col-md-2">
                        <div class="filter-label">Phase</div>
                        <select id="fltPhase" name="phase_id" class="form-select premium-input">
                            <option value="">All Phases</option>
                        </select>
                    </div>
                    <div class="col-6 col-md-2">
                        <div class="filter-label">Assigned Date</div>
                        <input type="date" id="fltCreatedAt" name="created_at" class="form-control premium-input">
                    </div>
                    <div class="col-6 col-md-2">
                        <div class="filter-label">Called Date</div>
                        <input type="date" id="fltCalledAt" name="called_at" class="form-control premium-input">
                    </div>
                    <div class="col-6 col-md-2">
                        <div class="filter-label">Follow-Up Date</div>
                        <input type="date" id="fltFollowup" name="follow_up_date" class="form-control premium-input">
                    </div>
                    <div class="col-6 col-md-2">
                        <div class="filter-label">Call Status</div>
                        <select id="fltStatus" name="call_status" class="form-select premium-input">
                            <option value="All">Any Status (All History)</option>
                            <option value="Pending" selected>Pending / Queue</option>
                            <option value="Follow Up">Follow Up</option>
                            <option value="Connected">Connected</option>
                        </select>
                    </div>

                    <div class="col-6 col-md-2 d-none admin-only">
                        <div class="filter-label">Telecaller</div>
                        <select id="fltTelecaller" name="telecaller_id" class="form-select premium-input">
                            <option value="">All Telecallers</option>
                        </select>
                    </div>

                    <div class="col-12 col-md-2 d-flex align-items-end">
                        <button class="btn btn-sm w-100 fw-bold py-1 shadow-sm" type="button" id="btnApplyFilters"
                            style="background: var(--primary-brand); color: #fff; border-radius: var(--radius-md);">
                            <i class="fas fa-search me-1"></i>Load
                        </button>
                    </div>
                </div>
            </form>
        </div>

        <!-- 🔥 Chhote Tabs: Filter Summary Zone -->
        <div id="filterSummaryZone" class="mb-2 p-2 bg-white border shadow-sm d-none"
            style="border-radius: var(--radius-md);">
            <div class="filter-label mb-1"><i class="fas fa-users text-primary me-1"></i> Active Telecallers in current
                filter</div>
            <div id="employeePills" class="d-flex flex-wrap gap-1"></div>
        </div>

        <div id="emptyState" class="text-center empty-glass shadow-sm mt-2">
            <div class="bg-white rounded-circle d-inline-flex align-items-center justify-content-center shadow-sm mb-2"
                style="width: 60px; height: 60px;">
                <i class="fas fa-check-double fa-2x text-success"></i>
            </div>
            <h5 class="fw-bold text-dark mb-1">You're all caught up!</h5>
            <p class="text-muted mb-0 small">No active calls found. Adjust filters or relax.</p>
        </div>

        <div id="focusCard" class="focus-card d-none">

            <div class="dna-section">
                <div class="row align-items-center">
                    <div class="col-7 col-md-8">
                        <div class="d-flex flex-wrap gap-1 mb-1">
                            <span class="badge bg-light text-dark border shadow-sm" id="dispId"></span>
                            <span class="badge shadow-sm" id="dispLastStatus"></span>
                        </div>
                        <!-- 🔥 Name + B.ID + PB.NO Dynamic Buttons 🔥 -->
                        <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                            <h4 class="customer-name mb-0" id="dispName" style="margin-bottom: 0 !important;"></h4>
                            <!-- Buttons will be injected here dynamically -->
                            <div id="bookingButtonsContainer" class="d-flex gap-1 flex-wrap"></div>
                        </div>
                    </div>
                    <div class="col-5 col-md-4 text-end">
                        <a href="#" class="btn-dial" id="callLinkBtn"><i class="fas fa-phone-volume"></i> <span
                                id="dispMobile"></span></a>
                    </div>
                </div>

                <!-- 🔥 ADVANCED FINANCIAL DASHBOARD 🔥 -->
                <div class="row g-2 mt-1">
                    <!-- Amount Stats (4 Columns) -->
                    <div class="col-6 col-md-3">
                        <div class="border rounded p-2 bg-white shadow-sm text-center"
                            style="border-bottom: 3px solid #10b981 !important;">
                            <div class="text-muted fw-bold text-uppercase" style="font-size: 9px;">Total Paid</div>
                            <div class="fw-bold text-success" style="font-size: 15px;">₹<span id="dispTotalPaid">0</span>
                            </div>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="border rounded p-2 bg-white shadow-sm text-center"
                            style="border-bottom: 3px solid #dc3545 !important;">
                            <div class="text-muted fw-bold text-uppercase" style="font-size: 9px;">Total Left</div>
                            <div class="fw-bold text-danger" style="font-size: 15px;">₹<span id="dispTotalLeft">0</span>
                            </div>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="border rounded p-2 bg-white shadow-sm text-center"
                            style="border-bottom: 3px solid #0d6efd !important;">
                            <div class="text-muted fw-bold text-uppercase" style="font-size: 9px;">EMI This Month</div>
                            <div class="fw-bold text-primary" style="font-size: 15px;">₹<span
                                    id="dispEmiThisMonth">0</span></div>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="border rounded p-2 bg-white shadow-sm text-center"
                            style="border-bottom: 3px solid #8b5cf6 !important;">
                            <div class="text-muted fw-bold text-uppercase" style="font-size: 9px;">Next M. EMI</div>
                            <div class="fw-bold" style="color: #8b5cf6; font-size: 15px;">₹<span
                                    id="dispEmiNextMonth">0</span></div>
                        </div>
                    </div>

                    <!-- Counting Stats (4 Columns) -->
                    <div class="col-3 col-md-3">
                        <div class="border rounded p-1 bg-light text-center">
                            <div class="text-muted fw-bold text-uppercase" style="font-size: 8px;">Month EMI Left</div>
                            <div class="fw-bold text-warning" style="font-size: 13px;">₹<span
                                    id="dispEmiLeftThisMonth">0</span></div>
                        </div>
                    </div>
                    <div class="col-3 col-md-3">
                        <div class="border rounded p-1 bg-light text-center">
                            <div class="text-muted fw-bold text-uppercase" style="font-size: 8px;">Total EMIs</div>
                            <div class="fw-bold text-dark" style="font-size: 13px;" id="dispTotalEmis">0</div>
                        </div>
                    </div>
                    <div class="col-3 col-md-3">
                        <div class="border rounded p-1 bg-light text-center">
                            <div class="text-muted fw-bold text-uppercase" style="font-size: 8px;">Paid EMIs</div>
                            <div class="fw-bold text-success" style="font-size: 13px;" id="dispPaidEmis">0</div>
                        </div>
                    </div>
                    <div class="col-3 col-md-3">
                        <div class="border rounded p-1 bg-light text-center">
                            <div class="text-muted fw-bold text-uppercase" style="font-size: 8px;">Left EMIs</div>
                            <div class="fw-bold text-danger" style="font-size: 13px;" id="dispLeftEmis">0</div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="action-section">
                <h6 class="fw-bold text-dark mb-2"><i class="fas fa-pen-square text-primary me-1"></i>Log Interaction</h6>
                <form id="callLogForm">
                    <input type="hidden" id="activeCustomerId" name="customer_id">
                    <div class="row g-2">
                    <div class="col-6 col-md-2 form-group-custom">
                        <div class="filter-label text-dark">Call Time <span class="text-danger">*</span></div>
                        <input type="time" name="call_time" id="inpCallTime" class="form-control premium-input" required>
                    </div>
                    <div class="col-6 col-md-2 form-group-custom">
                        <div class="filter-label text-dark">Duration (MM:SS) <span class="text-danger">*</span></div>
                        <input type="text" name="call_duration" class="form-control premium-input" placeholder="02:45" required>
                    </div>

                    <!-- 🔥 1. PRIMARY CALL STATUS 🔥 -->
                    <div class="col-12 col-md-4 form-group-custom">
                        <div class="filter-label text-dark">Call Status <span class="text-danger">*</span></div>
                        <select class="form-select premium-input fw-bold border-primary" name="call_status" id="primaryCallStatus" required>
                            <option value="">-- Choose Call Status --</option>
                            <option value="Connected Call">1. Connected Call</option>
                            <option value="No Answer">2. No Answer</option>
                            <option value="Switched Off">3. Switched Off</option>
                            <option value="Not Reachable">4. Not Reachable</option>
                            <option value="Busy">5. Busy</option>
                            <option value="Call Rejected">6. Call Rejected</option>
                            <option value="Incoming Not Available">7. Incoming Not Available</option>
                            <option value="Callback Requested">8. Callback Requested</option>
                            <option value="Follow-up Required">9. Follow-up Required</option>
                        </select>
                    </div>

                    <!-- 🔥 2. SECONDARY FOLLOW-UP STATUS (Hidden by default) 🔥 -->
                    <div class="col-12 col-md-4 form-group-custom d-none" id="followupStatusDiv">
                        <div class="filter-label text-success">Customer Follow-up Status <span class="text-danger">*</span></div>
                        <select class="form-select premium-input border-success" name="followup_status" id="secondaryFollowupStatus">
                            <option value="">-- Select Response --</option>
                            <option value="Payment Reminder Given">10. Payment Reminder Given</option>
                            <option value="Payment Commitment Received">11. Payment Commitment Received</option>
                            <option value="Payment Due / Pending">12. Payment Due / Pending</option>
                            <option value="Partial Payment Committed">13. Partial Payment Committed</option>
                            <option value="Payment Dispute">14. Payment Dispute</option>
                            <option value="Customer Requested Extension">15. Customer Requested Extension</option>
                            <option value="Allotment Letter Pending">16. Allotment Letter Pending</option>
                            <option value="Allotment Letter Issued">17. Allotment Letter Issued</option>
                            <option value="Agreement for Sale Pending">18. Agreement for Sale Pending</option>
                            <option value="Agreement for Sale Executed">19. Agreement for Sale Executed</option>
                            <option value="Documents Pending">20. Documents Pending</option>
                            <option value="Registry Requested">21. Registry Requested</option>
                            <option value="Registry Scheduled">22. Registry Scheduled</option>
                            <!-- 23 (Registry Completed) Removed for Security -->
                            <option value="Plot Change Requested">24. Plot Change Requested</option>
                            <option value="Plot Hold / On Hold">25. Plot Hold / On Hold</option>
                            <option value="Customer Complaint">26. Customer Complaint</option>
                            <option value="Complaint Resolved">27. Complaint Resolved</option>
                            <option value="Cancellation Requested">28. Cancellation Requested</option>
                            <option value="Refund Under Process">29. Refund Under Process</option>
                            <!-- 30 (Refund Completed) Removed for Security -->
                            <option value="Customer Not Cooperating">31. Customer Not Cooperating</option>
                            <option value="Legal Notice Issued">32. Legal Notice Issued</option>
                            <option value="Case Under Legal Review">33. Case Under Legal Review</option>
                            <option value="Customer Service Request">34. Customer Service Request</option>
                            <option value="No Further Follow-up Required">35. No Further Follow-up Required</option>
                        </select>
                    </div>

                    <div class="col-6 col-md-3 form-group-custom">
                        <div class="filter-label text-dark">Next Follow-up Date <span class="text-danger">*</span></div>
                        <input type="datetime-local" class="form-control premium-input" name="next_followup_date" id="nextFollowupDateInput" required>
                    </div>

                    <!-- 🔥 3. PAYMENT COMMITMENT DATE (Hidden by default) 🔥 -->
                    <div class="col-6 col-md-3 form-group-custom d-none" id="commitmentDateDiv">
                        <div class="filter-label text-warning" style="color: #d97706 !important;">Payment Commitment Date <span class="text-danger">*</span></div>
                        <input type="date" class="form-control premium-input border-warning" name="payment_commitment_date" id="commitmentDateInput">
                    </div>

                    <div class="col-12 form-group-custom">
                        <div class="filter-label text-dark">Remarks & Next Action <span class="text-danger">*</span></div>
                        <textarea class="form-control premium-input custom-textarea" name="remarks" rows="2" required></textarea>
                    </div>
                    
                    <div class="col-12 form-group-custom mb-0">
                        <div class="filter-label text-dark">Upload Call Recording / Supporting Proofs</div>
                        <input type="file" class="form-control premium-input" id="proofFileInput" accept=".mp3,.m4a,.amr,.jpg,.png,.jpeg,.pdf,.doc,.docx" multiple>
                        <div id="filePreviewZone" class="d-flex flex-wrap gap-2 mt-2"></div>
                    </div>
                </div>
                    <div class="text-end mt-3 pt-2 border-top">
                        <button type="submit" class="btn btn-sm btn-success fw-bold px-4 shadow-sm"><i
                                class="fas fa-check-circle me-1"></i> Save & Next</button>
                    </div>
                </form>
            </div>

            <div class="queue-footer">
                <button class="btn btn-nav btn-sm" id="btnPrev"><i class="fas fa-arrow-left me-1"></i> Prev</button>
                <div class="badge bg-secondary px-3 py-2 shadow-sm" id="queueCountDisplay">0 / 0</div>
                <button class="btn btn-nav btn-sm" id="btnSkip">Skip <i class="fas fa-arrow-right ms-1"></i></button>
            </div>
        </div>
    </div>

    <!-- 🔥 Status Breakdown Modal 🔥 -->
    <div class="modal fade" id="summaryModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg" style="border-radius: var(--radius-lg);">
                <div class="modal-header bg-light border-bottom py-2">
                    <h6 class="modal-title fw-bold text-dark"><i class="fas fa-list-ul text-primary me-2"></i> Breakdown
                    </h6>
                    <button type="button" class="btn-close shadow-none" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-0">
                    <div class="p-2 bg-white border-bottom">
                        <h6 class="fw-bold text-primary mb-0 text-uppercase" id="modalEmpName" style="font-size: 12px;">
                            Telecaller Name</h6>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-bordered table-hover mb-0 text-center align-middle"
                            style="font-size: 12px;">
                            <thead class="table-light">
                                <tr>
                                    <th class="text-start py-2">Call Status</th>
                                    <th class="text-primary py-2">Total Count</th>
                                </tr>
                            </thead>
                            <tbody id="summaryTableBody">
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- 🔥 Booking History Modal (Dynamic Header) 🔥 -->
    <div class="modal fade" id="bookingHistoryModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg" style="border-radius: var(--radius-lg);">
                <div class="modal-header bg-light border-bottom py-2">
                    <h6 class="modal-title fw-bold text-dark" id="bookingModalTitle"><i
                            class="fas fa-book text-primary me-2"></i> Bookings</h6>
                    <button type="button" class="btn-close shadow-none" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-0">
                    <div class="table-responsive">
                        <table class="table table-bordered table-hover mb-0 text-center align-middle"
                            style="font-size: 12px;">
                            <thead class="table-light">
                                <tr>
                                    <th class="py-2">Date</th>
                                    <th class="py-2">ID / Passbook</th>
                                    <th class="py-2">Project</th>
                                    <th class="py-2">Phase</th>
                                    <th class="py-2">Status</th>
                                    <th class="py-2 text-primary">EMIs</th>
                                </tr>
                            </thead>
                            <tbody id="bookingHistoryTableBody">
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- 🔥 EMI Details Modal (Nested Modal) 🔥 -->
    <div class="modal fade" id="emiDetailsModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg" style="border-radius: var(--radius-lg);">
                <div class="modal-header bg-light border-bottom py-2">
                    <h6 class="modal-title fw-bold text-dark"><i class="fas fa-money-check-alt text-primary me-2"></i> EMI
                        Breakup Details</h6>
                    <button type="button" class="btn-close shadow-none" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-0">
                    <div class="table-responsive" style="max-height: 350px; overflow-y: auto;">
                        <table class="table table-bordered table-hover mb-0 text-center align-middle"
                            style="font-size: 12px;">
                            <thead class="table-light sticky-top">
                                <tr>
                                    <th class="py-2">Date</th>
                                    <th class="py-2 text-success">Paid Amount</th>
                                    <th class="py-2 text-danger">Left Amount</th>
                                    <th class="py-2">Status</th>
                                </tr>
                            </thead>
                            <tbody id="emiDetailsTableBody">
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @push('scripts')
        <script>
            $(document).ready(function() {
                const apiPrefix = '/api/v1/calling-portal';
                let queue = [];
                let currentIndex = 0;
                let globalEmployeeSummary = {};
                window.currentCustomerBookings = [];

                // Arrays for multiple file management
                let newFilesArray = [];
                let existingFilesArray = [];

                function setCurrentTime() {
                    let now = new Date();
                    $('#inpCallTime').val(now.getHours().toString().padStart(2, '0') + ':' + now.getMinutes().toString()
                        .padStart(2, '0'));
                }

                // 1. Initial Load
                $.get(apiPrefix + '/filter-dependencies', function(res) {
                    if (res.status === 'success') {
                        let compHtml = '<option value="">All Companies</option>';
                        res.companies.forEach(c => compHtml +=
                            `<option value="${c.id}">${c.company_name}</option>`);
                        $('#fltCompany').html(compHtml);

                        let branchHtml = '<option value="">All Branches</option>';
                        if (!res.is_locked) branchHtml += '<option value="HO_ALL">Head Office (Main)</option>';
                        res.branches.forEach(b => branchHtml +=
                            `<option value="${b.id}">${b.branch_name}</option>`);
                        $('#fltBranch').html(branchHtml);

                        if (res.is_admin) $('.admin-only').removeClass('d-none');

                        if (res.is_locked) {
                            $('#fltCompany').val(res.locked_company_id).prop('disabled', true);
                            $('#fltBranch').val(res.locked_branch_id === null ? 'HO_ALL' : res.locked_branch_id)
                                .prop('disabled', true);
                            $('#fltBranch').trigger('change');
                        }
                    }
                });

                // Cascading Dropdowns
                $('#fltBranch').on('change', function() {
                    let bId = $(this).val();
                    let cId = $('#fltCompany').val();
                    let param = (bId === 'HO_ALL' || (bId && bId.startsWith('HO_'))) ? 'null' : (bId || 'null');
                    $.get('/api/v1/projects/get-by-branch/' + param, {
                        company_id: cId
                    }, function(res) {
                        let html = '<option value="">All Projects</option>';
                        if ((res.success || res.status === 'success') && res.data) res.data.forEach(
                        p => {
                            html += `<option value="${p.id}">${p.project_name}</option>`;
                        });
                        $('#fltProject').html(html);
                    });
                });

                $('#fltProject').on('change', function() {
                    let pId = $(this).val();
                    if (!pId) return $('#fltPhase').html('<option value="">All Phases</option>');
                    $.get('/api/v1/phases/get-by-project/' + pId, function(res) {
                        let html = '<option value="">All Phases</option>';
                        if ((res.success || res.status === 'success') && res.data) res.data.forEach(
                        p => {
                            html += `<option value="${p.id}">${p.phase_name}</option>`;
                        });
                        $('#fltPhase').html(html);
                    });
                });

                // 🔥 File Input Handles
                $('#proofFileInput').on('change', function(e) {
                    let files = e.target.files;
                    for (let i = 0; i < files.length; i++) {
                        newFilesArray.push(files[i]);
                    }
                    $(this).val('');
                    renderFilePreviews();
                });

                window.removeExistingFile = function(index) {
                    existingFilesArray.splice(index, 1);
                    renderFilePreviews();
                };

                window.removeNewFile = function(index) {
                    newFilesArray.splice(index, 1);
                    renderFilePreviews();
                };

                function renderFilePreviews() {
                    let html = '';
                    existingFilesArray.forEach((path, index) => {
                        let ext = path.split('.').pop().toLowerCase();
                        html +=
                            `<div class="file-preview-box">${getIconHtml('/' + path, ext, true)}<span class="remove-btn" onclick="removeExistingFile(${index})"><i class="fas fa-times"></i></span></div>`;
                    });

                    newFilesArray.forEach((file, index) => {
                        let ext = file.name.split('.').pop().toLowerCase();
                        let url = URL.createObjectURL(file);
                        html +=
                            `<div class="file-preview-box" style="border: 2px dashed var(--primary-brand);">${getIconHtml(url, ext, false)}<span class="remove-btn" onclick="removeNewFile(${index})"><i class="fas fa-times"></i></span></div>`;
                    });
                    $('#filePreviewZone').html(html);
                }

                function getIconHtml(url, ext, isExisting) {
                    let inner = '';
                    if (['jpg', 'jpeg', 'png', 'webp'].includes(ext)) inner = `<img src="${url}">`;
                    else if (['mp3', 'wav', 'm4a', 'amr'].includes(ext)) inner =
                        `<i class="fas fa-music text-info"></i>`;
                    else if (ext === 'pdf') inner = `<i class="fas fa-file-pdf text-danger"></i>`;
                    else inner = `<i class="fas fa-file-alt text-secondary"></i>`;

                    return isExisting ? `<a href="${url}" target="_blank" title="View file">${inner}</a>` : inner;
                }

                // 2. Load Queue
                function loadQueue() {
                    let payload = $('#filterForm').serialize();
                    $('#btnApplyFilters').html('<i class="fas fa-spinner fa-spin"></i>').prop('disabled', true);

                    $.get(apiPrefix + '/assigned-queue', payload, function(res) {
                        if (res.status === 'success') {
                            queue = res.data;
                            currentIndex = 0;
                            renderCurrentCard();

                            globalEmployeeSummary = res.employee_summary || {};
                            if (Object.keys(globalEmployeeSummary).length > 0) {
                                $('#filterSummaryZone').removeClass('d-none');
                                let pills = '';
                                for (let emp in globalEmployeeSummary) {
                                    let total = globalEmployeeSummary[emp].total;
                                    pills +=
                                        `<button type="button" class="btn summary-tab emp-pill-btn" data-emp="${emp}"><i class="fas fa-user-circle"></i> ${emp} <span class="summary-badge">${total}</span></button>`;
                                }
                                $('#employeePills').html(pills);
                            } else {
                                $('#filterSummaryZone').addClass('d-none');
                            }
                        }
                    }).always(function() {
                        $('#btnApplyFilters').html('<i class="fas fa-search me-1"></i>Load').prop('disabled',
                            false);
                    });
                }

                $('#btnApplyFilters').click(loadQueue);

                // Summary Modal
                $(document).on('click', '.emp-pill-btn', function() {
                    let empName = $(this).data('emp');
                    $('#modalEmpName').text(empName);
                    let breakdown = globalEmployeeSummary[empName].breakdown;
                    let tbody = '';
                    let grandTotal = 0;

                    for (let status in breakdown) {
                        let count = breakdown[status];
                        grandTotal += count;
                        let textClass = 'text-secondary';
                        if (status === 'Pending' || status === 'Follow Up') textClass = 'text-danger';
                        if (status === 'Connected') textClass = 'text-success';

                        tbody +=
                            `<tr><td class="text-start fw-bold text-dark">${status}</td><td class="fw-bold ${textClass}">${count}</td></tr>`;
                    }
                    tbody +=
                        `<tr class="table-light"><td class="text-start fw-bold text-dark text-uppercase">Grand Total</td><td class="fw-bold text-primary">${grandTotal}</td></tr>`;
                    $('#summaryTableBody').html(tbody);
                    new bootstrap.Modal(document.getElementById('summaryModal')).show();
                });

                // 3. Render Card Data
                function renderCurrentCard() {
                    if (queue.length === 0 || currentIndex >= queue.length) {
                        $('#focusCard').addClass('d-none');
                        $('#emptyState').removeClass('d-none');
                        return;
                    }

                    $('#primaryCallStatus').trigger('change');

                    $('#emptyState').addClass('d-none');
                    $('#focusCard').removeClass('d-none');

                    let cust = queue[currentIndex];
                    $('#activeCustomerId').val(cust.id);
                    $('#dispName').text(cust.customer_name);
                    $('#dispId').text(cust.customer_id);
                    $('#dispMobile').text(cust.customer_mobile);
                    $('#callLinkBtn').attr('href', 'tel:' + cust.customer_mobile);

                    let ls = cust.latest_call ? cust.latest_call.call_status : 'Pending';
                    let badgeClass = 'bg-secondary text-white';
                    if (ls === 'Connected') badgeClass = 'bg-success text-white';
                    else if (ls === 'Follow Up') badgeClass = 'bg-warning text-dark';
                    else if (ls === 'Pending') badgeClass = 'bg-info text-dark';
                    $('#dispLastStatus').text(ls).removeClass().addClass('badge ' + badgeClass);
                    $('#queueCountDisplay').text((currentIndex + 1) + ' / ' + queue.length);

                    // Reset Buttons Container
                    $('#bookingButtonsContainer').html('');

                    // Financials Fill
                    let fin = cust.financials;
                    if (fin) {
                        $('#dispTotalPaid').text(fin.total_paid.toLocaleString('en-IN'));
                        $('#dispTotalLeft').text(fin.total_left.toLocaleString('en-IN'));
                        $('#dispEmiThisMonth').text(fin.emi_this_month.toLocaleString('en-IN'));
                        $('#dispEmiNextMonth').text(fin.emi_next_month.toLocaleString('en-IN'));
                        $('#dispEmiLeftThisMonth').text(fin.emi_left_this_month.toLocaleString('en-IN'));
                        $('#dispTotalEmis').text(fin.total_emis);
                        $('#dispPaidEmis').text(fin.paid_emis);
                        $('#dispLeftEmis').text(fin.left_emis);

                        // 🔥 Booking & Passbook Dynamic Buttons Setup (B.ID and PB.NO Fixed) 🔥
                        if (fin.all_bookings && fin.all_bookings.length > 0) {
                            // Map over to preserve original index for EMI modal
                            window.currentCustomerBookings = fin.all_bookings.map((b, idx) => {
                                b.original_index = idx;
                                return b;
                            });

                            let btnHtml = '';
                            let hasBidOnly = false;
                            let hasPassbook = false;

                            // Check condition for Buttons
                            window.currentCustomerBookings.forEach(b => {
                                if (!b.passbook_no) {
                                    hasBidOnly = true;
                                } else {
                                    hasPassbook = true;
                                }
                            });

                            // Generate B.ID Button (Only if there are bookings without PB)
                            if (hasBidOnly) {
                                btnHtml +=
                                    `<button type="button" class="btn btn-sm btn-outline-primary fw-bold shadow-sm open-booking-modal" data-type="bid" style="font-size: 11px; padding: 2px 8px;"><i class="fas fa-file-invoice me-1"></i> B.ID</button>`;
                            }

                            // Generate PB.NO Button (If ANY passbook is allotted)
                            if (hasPassbook) {
                                btnHtml +=
                                    `<button type="button" class="btn btn-sm btn-outline-success fw-bold shadow-sm open-booking-modal" data-type="pb" style="font-size: 11px; padding: 2px 8px;"><i class="fas fa-book-open me-1"></i> PB.NO</button>`;
                            }

                            $('#bookingButtonsContainer').html(btnHtml);
                        } else {
                            window.currentCustomerBookings = [];
                            $('#bookingButtonsContainer').html('');
                        }
                    }

                    // Reset Inputs
                    $('#callLogForm')[0].reset();
                    newFilesArray = [];
                    existingFilesArray = [];
                    renderFilePreviews();
                    setCurrentTime();

                    if (cust.latest_call && cust.latest_call.call_status !== 'Pending') {
                        $('select[name="call_status"]').val(cust.latest_call.call_status);
                        $('input[name="call_duration"]').val(cust.latest_call.call_duration);
                        $('textarea[name="remarks"]').val(cust.latest_call.remarks);

                        if (cust.latest_call.call_time) {
                            let parts = cust.latest_call.call_time.split(':');
                            if (parts.length >= 2) $('#inpCallTime').val(parts[0] + ':' + parts[1]);
                        }
                        if (cust.latest_call.next_followup_date) {
                            let dVal = cust.latest_call.next_followup_date.replace(' ', 'T').substring(0, 16);
                            $('input[name="next_followup_date"]').val(dVal);
                        }

                        // Load Existing Proofs
                        if (cust.latest_call.proof_file_path) {
                            let pathData = cust.latest_call.proof_file_path;
                            try {
                                existingFilesArray = JSON.parse(pathData);
                                if (!Array.isArray(existingFilesArray)) existingFilesArray = [pathData];
                            } catch (e) {
                                existingFilesArray = [pathData];
                            }
                            renderFilePreviews();
                        }
                    }
                }

                $('#btnSkip').click(function(e) {
                    e.preventDefault();
                    if (currentIndex < queue.length - 1) {
                        currentIndex++;
                        renderCurrentCard();
                    }
                });
                $('#btnPrev').click(function(e) {
                    e.preventDefault();
                    if (currentIndex > 0) {
                        currentIndex--;
                        renderCurrentCard();
                    }
                });

                // 🔥 Dynamic Booking/Passbook Modal Trigger (Updated for Single PB.NO Button) 🔥
                $(document).on('click', '.open-booking-modal', function() {
                    let type = $(this).data('type');
                    let bHtml = '';
                    let filteredBookings = [];

                    if (type === 'bid') {
                        // Sirf wo bookings jinka passbook nahi hai
                        filteredBookings = window.currentCustomerBookings.filter(b => !b.passbook_no);
                        $('#bookingModalTitle').html(
                            '<i class="fas fa-file-invoice text-primary me-2"></i> Bookings (Pending Passbooks)'
                            );
                    } else if (type === 'pb') {
                        // Saari wo bookings jinki passbook aa gayi hai
                        filteredBookings = window.currentCustomerBookings.filter(b => b.passbook_no);
                        $('#bookingModalTitle').html(
                            `<i class="fas fa-book-open text-success me-2"></i> Allotted Passbooks`);
                    }

                    if (filteredBookings.length > 0) {
                        filteredBookings.forEach((b) => {
                            let idDisp = b.passbook_no ?
                                `<span class="badge bg-success">PB: ${b.passbook_no}</span>` :
                                `<span class="badge bg-primary">ID: ${b.booking_id}</span>`;
                            let statusBadge = 'bg-secondary';
                            let statusStr = b.status.toLowerCase();
                            if (['confirm', 'confirmed'].includes(statusStr)) statusBadge =
                            'bg-success';
                            else if (statusStr === 'cancelled') statusBadge = 'bg-danger';
                            else if (statusStr === 'pending') statusBadge = 'bg-warning text-dark';

                            let emiBtn = b.emi_count > 0 ?
                                `<button class="btn btn-sm btn-outline-primary rounded-pill py-0 px-2 view-emi-btn" data-index="${b.original_index}" style="font-size:10px; font-weight:bold;">${b.emi_count} <i class="fas fa-eye"></i></button>` :
                                `<span class="text-muted" style="font-size:10px;">0</span>`;

                            bHtml += `<tr>
                    <td>${b.date}</td>
                    <td class="fw-bold">${idDisp}</td>
                    <td>${b.project}</td>
                    <td>${b.phase}</td>
                    <td><span class="badge ${statusBadge}">${b.status}</span></td>
                    <td>${emiBtn}</td>
                </tr>`;
                        });
                    } else {
                        bHtml =
                            `<tr><td colspan="6" class="text-muted py-3">No matching bookings found.</td></tr>`;
                    }

                    $('#bookingHistoryTableBody').html(bHtml);
                    new bootstrap.Modal(document.getElementById('bookingHistoryModal')).show();
                });

                // Nested EMI View Trigger
                $(document).on('click', '.view-emi-btn', function() {
                    let index = $(this).data('index');
                    let emis = window.currentCustomerBookings[index].emi_list;
                    let html = '';

                    if (emis && emis.length > 0) {
                        emis.forEach(e => {
                            let stBadge = 'bg-secondary';
                            let stLower = e.status.toLowerCase();
                            if (stLower === 'paid' || stLower === 'success') stBadge = 'bg-success';
                            else if (stLower === 'pending') stBadge = 'bg-warning text-dark';

                            html += `<tr>
                    <td class="fw-bold">${e.date}</td>
                    <td class="text-success fw-bold">₹${parseFloat(e.amount_paid).toLocaleString('en-IN')}</td>
                    <td class="text-danger fw-bold">₹${parseFloat(e.amount_left).toLocaleString('en-IN')}</td>
                    <td><span class="badge ${stBadge}">${e.status}</span></td>
                </tr>`;
                        });
                    } else {
                        html = `<tr><td colspan="4" class="text-muted py-3">No EMIs generated yet.</td></tr>`;
                    }
                    $('#emiDetailsTableBody').html(html);
                    new bootstrap.Modal(document.getElementById('emiDetailsModal')).show();
                });

                        // 🔥 Smart Dropdown Logic (Client Automation Rules) 🔥
    $('#primaryCallStatus').on('change', function() {
        let status = $(this).val();
        let followupDiv = $('#followupStatusDiv');
        let followupSelect = $('#secondaryFollowupStatus');
        
        // Agar call connect hui hai, tabhi Follow-up Status puchega
        if (status === 'Connected Call') {
            followupDiv.removeClass('d-none');
            followupSelect.prop('required', true);
        } else {
            followupDiv.addClass('d-none');
            followupSelect.prop('required', false).val(''); // Reset
            $('#commitmentDateDiv').addClass('d-none');
            $('#commitmentDateInput').prop('required', false).val('');
        }
    });

    $('#secondaryFollowupStatus').on('change', function() {
        let followUp = $(this).val();
        let dateDiv = $('#commitmentDateDiv');
        let dateInput = $('#commitmentDateInput');

        // Agar client payment dene ka bol raha hai, toh Mandatory Date Calendar khulega
        if (followUp === 'Payment Commitment Received' || followUp === 'Partial Payment Committed') {
            dateDiv.removeClass('d-none');
            dateInput.prop('required', true);
        } else {
            dateDiv.addClass('d-none');
            dateInput.prop('required', false).val('');
        }
    });



                // Form Submit Update
                $('#callLogForm').on('submit', function(e) {
                    e.preventDefault();

                    let formData = new FormData(this);
                    formData.delete('proof_files[]');

                    formData.append('retained_proofs', JSON.stringify(existingFilesArray));
                    newFilesArray.forEach((file) => {
                        formData.append('proof_files[]', file);
                    });

                    let btn = $(this).find('button[type="submit"]');
                    btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i>');

                    $.ajax({
                        url: apiPrefix + '/submit-log',
                        type: 'POST',
                        data: formData,
                        contentType: false,
                        processData: false,
                        success: function(res) {
                            if (res.status === 'success') {
                                queue[currentIndex].latest_call = {
                                    call_status: formData.get('call_status'),
                                    remarks: formData.get('remarks'),
                                    call_duration: formData.get('call_duration'),
                                    call_time: formData.get('call_time'),
                                    next_followup_date: formData.get('next_followup_date'),
                                    proof_file_path: res.proof_path || null
                                };
                                if (currentIndex < queue.length - 1) {
                                    currentIndex++;
                                    renderCurrentCard();
                                } else {
                                    currentIndex++;
                                    renderCurrentCard();
                                    Swal.fire('Complete!', 'You processed all assigned calls.',
                                        'success');
                                }
                            }
                        },
                        complete: function() {
                            btn.prop('disabled', false).html(
                                '<i class="fas fa-check-circle me-1"></i> Save & Next');
                        }
                    });
                });

                $('#btnGenerateReport').click(function() {
                    let params = $('#filterForm').serialize();
                    window.open('/print-customer-calling-report?' + params, '_blank');
                });

                setCurrentTime();
                setTimeout(() => {
                    loadQueue();
                }, 500);
            });
        </script>
    @endpush
@endsection
