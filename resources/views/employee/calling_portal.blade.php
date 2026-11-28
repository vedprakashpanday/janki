@extends('layout.app')

@section('content')
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <link rel="stylesheet"
        href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css" />
    <style>
        .select2-container--bootstrap-5 .select2-selection {
            min-height: 32px !important;
            font-size: 12px !important;
            border: 1px solid #ced4da !important;
        }

        .select2-container--bootstrap-5 .select2-selection--multiple .select2-selection__choice {
            background-color: #1A365D !important;
            color: #ffffff !important;
            border: none !important;
            border-radius: 50rem !important;
            padding: 1px 8px !important;
            font-size: 10px !important;
        }

        .filter-actions a {
            cursor: pointer;
            text-decoration: none;
            font-size: 10px;
            font-weight: 700;
            transition: 0.2s;
            user-select: none;
        }

        .filter-actions a:hover {
            opacity: 0.7;
        }

        .filter-bar {
            background: #f8f9fa;
            padding: 12px 15px;
            border-radius: 8px;
            border: 1px solid #e2e8f0;
            margin-bottom: 20px;
        }

        .bulk-action-bar {
            background: #fff;
            padding: 10px 15px;
            border: 1px solid #e2e8f0;
            border-radius: 6px;
            display: flex;
            align-items: center;
            margin-bottom: 15px;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.05);
        }

        .data-row {
            transition: all 0.2s;
        }

        .status-badge {
            font-size: 11px;
            padding: 5px 8px;
        }

        .phase-carousel-img {
            cursor: zoom-in;
            transition: transform 0.2s;
        }

        .phase-carousel-img:hover {
            transform: scale(1.02);
            opacity: 0.9;
        }

        /* Smooth Transition Class */
        .loading-opacity {
            opacity: 0.4;
            pointer-events: none;
            transition: opacity 0.2s ease-in-out;
        }

        /* Carousel control colors for better visibility on white images */
        .carousel-control-prev-icon,
        .carousel-control-next-icon {
            background-color: rgba(0, 0, 0, 0.5);
            border-radius: 50%;
            padding: 15px;
        }
    </style>

    <div class="container-fluid mt-3">
        <div
            class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center mb-3 gap-3">
            <div>
                <h4 class="mb-0 fw-bold text-primary"><i class="fas fa-headset me-2"></i>My Calling Portal</h4>
                <p class="text-muted small mb-0">Call customers, update feedback, and track goals.</p>
            </div>
            <div class="d-flex gap-2">
                <button class="btn btn-sm btn-info shadow-sm text-white secured-item" data-permission="tele_print" id="printReportBtn">
    <i class="fas fa-print"></i> <span class="d-none d-md-inline ms-1">Print Report</span>
</button>
                <button class="btn btn-sm btn-success shadow-sm secured-item" data-permission="tele_export"
                    id="exportExcelBtn">
                    <i class="fas fa-file-excel"></i> <span id="exportBtnText">Export Advanced Excel</span>
                </button>
            </div>
        </div>

        <div class="filter-bar shadow-sm">
            <div class="row g-2 mb-2 pb-2 border-bottom d-none" id="adminFiltersRow">
                <div class="col-md-2">
                    <div class="d-flex justify-content-between"><label class="small fw-bold text-dark mb-0">Company</label>
                        <div class="filter-actions"><a class="text-primary btn-all" data-target="companySelect">All</a>|<a
                                class="text-danger btn-clear" data-target="companySelect">Clr</a></div>
                    </div>
                    <select class="select2-multiple" id="companySelect" multiple
                        data-placeholder="Select Company..."></select>
                </div>
                <div class="col-md-2">
                    <div class="d-flex justify-content-between"><label
                            class="small fw-bold text-dark mb-0">Branch/HO</label>
                        <div class="filter-actions"><a class="text-primary btn-all" data-target="branchSelect">All</a>|<a
                                class="text-danger btn-clear" data-target="branchSelect">Clr</a></div>
                    </div>
                    <select class="select2-multiple" id="branchSelect" multiple
                        data-placeholder="Select Branch..."></select>
                </div>
                <div class="col-md-2">
                    <div class="d-flex justify-content-between"><label
                            class="small fw-bold text-dark mb-0">Department</label>
                        <div class="filter-actions"><a class="text-primary btn-all" data-target="deptSelect">All</a>|<a
                                class="text-danger btn-clear" data-target="deptSelect">Clr</a></div>
                    </div>
                    <select class="select2-multiple" id="deptSelect" multiple data-placeholder="Select Dept..."></select>
                </div>
                <div class="col-md-2">
                    <div class="d-flex justify-content-between"><label
                            class="small fw-bold text-dark mb-0">Designation</label>
                        <div class="filter-actions"><a class="text-primary btn-all" data-target="desigSelect">All</a>|<a
                                class="text-danger btn-clear" data-target="desigSelect">Clr</a></div>
                    </div>
                    <select class="select2-multiple" id="desigSelect" multiple data-placeholder="Select Desig..."></select>
                </div>
                <div class="col-md-4">
                    <div class="d-flex justify-content-between"><label class="small fw-bold text-danger mb-0">Telecaller /
                            Assignee</label>
                        <div class="filter-actions"><a class="text-primary btn-all" data-target="assigneeSelect">All</a>|<a
                                class="text-danger btn-clear" data-target="assigneeSelect">Clr</a></div>
                    </div>
                    <select class="select2-multiple" id="assigneeSelect" multiple
                        data-placeholder="Filter Telecaller..."></select>
                </div>
            </div>

            <div class="row g-2 align-items-end">
                <div class="col-md-2">
                    <label class="small fw-bold text-muted mb-1">Search Name/Mobile</label>
                    <input type="text" id="liveSearch" class="form-control form-control-sm shadow-none"
                        placeholder="Type here...">
                </div>
                <div class="col-md-2">
                    <label class="small fw-bold text-muted mb-1">Preferred Location</label>
                    <input type="text" id="locationFilter" class="form-control form-control-sm shadow-none"
                        placeholder="Search location...">
                </div>
              <div class="col-md-2">
                    <label class="small fw-bold text-muted mb-1">Date (Created/Mixed)</label>
                    <input type="date" id="dateFilter" class="form-control form-control-sm shadow-none">
                </div>
                
                <!-- 🔥 NAYA MONTH FILTER YAHAN ADD HUA HAI 🔥 -->
                <div class="col-md-2">
                    <label class="small fw-bold text-info mb-1">Filter by Month</label>
                    <input type="month" id="monthFilter" class="form-control form-control-sm shadow-none border-info">
                </div>

                <div class="col-md-2">
                    <label class="small fw-bold text-primary mb-1">Follow-up Date</label>
                    <input type="date" id="followUpDateFilter"
                        class="form-control form-control-sm shadow-none border-primary">
                </div>
                <div class="col-md-2">
                    <label class="small fw-bold text-muted mb-1">Call Status</label>
                    <select id="statusFilter" class="form-select form-select-sm shadow-none">
                        <option value="">21. All Status (History)</option>
                        <option value="pending" selected>22. Pending status</option>
                        <option value="Connected">1. Connected Call</option>
                        <option value="Interested">2. Interested Call</option>
                        <option value="Not Interested">3. Not Interested Call</option>
                        <option value="Not Answering Call">4. Not Answering Call</option>
                        <option value="Not Reachable">5. Not Reachable call</option>
                        <option value="Number Doesn't Exists call">6. Number Doesn't Exists call</option>
                        <option value="Site visit Scheduled">7. Site visit Scheduled Call</option>
                        <option value="Site Visit Done Call">8. Site Visit Done Call</option>
                        <option value="Booking Done">9. Booking Done</option>
                        <option value="Lost Lead">10. Lost Lead</option>
                        <option value="Booking Confirm">11. Booking Confirm</option>
                        <option value="Follow Up">12. FollowUp Required</option>
                        <option value="Registry Completed">13. Registry Completed</option>
                        <option value="On Hold">14. On Hold</option>
                        <option value="Highly Interested">15. Highly Interested</option>
                        <option value="Call Back Requested">16. Call Back Requested</option>
                        <option value="Busy">17. Busy</option>
                        <option value="Switched Off">18. Switched Off</option>
                        <option value="DND/Call Rejected">19. DND/Call Rejected</option>
                        <option value="Price Discussion">20. Price Discussion</option>
                        <option value="Incoming Call Not Available">23. Incoming Call Not Available</option>
                    </select>
                </div>
                <div class="col-md-3 text-end d-flex justify-content-end gap-2">
                    <!-- 🔥 NAYA: View Report Button (Sirf Approvers ke liye) 🔥 -->
                    <button class="btn btn-sm btn-info shadow-sm fw-bold text-white d-none" id="secureViewReportBtn">
                        <i class="fas fa-eye"></i> View Report
                    </button>
                    <button class="btn btn-sm btn-warning shadow-sm fw-bold text-dark" id="todayScheduledBtn">
                        <i class="fas fa-calendar-day"></i> Today's Scheduled
                    </button>
                    <button class="btn btn-sm btn-primary shadow-sm fw-bold w-100" id="applyFilterBtn">
                        <i class="fas fa-filter"></i> Apply
                    </button>
                </div>
            </div>
        </div>

        <div id="summaryCard" class="card shadow-sm border-0 mb-3 d-none bg-light"
            style="border-left: 4px solid var(--bs-primary) !important;">
            <div class="card-body p-3">
                <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2">
                    <div>
                        <h6 class="mb-0 fw-bold text-primary"><i class="fas fa-chart-pie me-2"></i>Filter Summary</h6>
                        <small class="text-muted" id="summaryFilterText">Showing results for applied filters.</small>
                    </div>
                    <div>
                        <span class="badge bg-primary fs-6 py-1 px-3 shadow-sm rounded-pill">
                            Total Leads: <span id="totalLeadsCount">0</span>
                        </span>
                    </div>
                </div>
                <div id="employeeSplitContainer" class="d-flex flex-wrap gap-2 mt-3 border-top pt-3">
                </div>
            </div>
        </div>

        <div class="card shadow-sm border-0 rounded-3 d-none d-md-block mb-2">
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0" id="callTable">
                        <thead class="bg-light text-secondary" style="font-size: 13px; text-transform: uppercase;">
                            <tr>
                                <th class="ps-4" style="width: 50px;"><input type="checkbox"
                                        class="form-check-input shadow-none" id="masterCheckbox"></th>
                                <th>Customer Name</th>
                                <th>Mobile / Alt</th>
                                <th>Phase & Task</th>
                                <th>Status & Follow-up</th>
                                <th class="text-end pe-4">Action</th>
                            </tr>
                        </thead>
                        <tbody id="callTableBody" style="font-size: 14px;"></tbody>
                    </table>
                </div>
            </div>
        </div>

        <div id="mobileCardsContainer" class="d-block d-md-none mb-2"></div>

        <!-- 🔥 SERVER-SIDE PAGINATION NEXT/PREV CONTROLS 🔥 -->
        <div id="sliderControlsContainer"
            class="d-none justify-content-between align-items-center bg-white p-3 rounded shadow-sm mb-3">
            <button type="button" class="btn btn-outline-primary px-4 fw-bold" id="prevLeadBtn">
                <i class="fa fa-arrow-left me-1"></i> Prev
            </button>
            <span class="fw-bold text-dark fs-5" id="leadCounter">0 / 0</span>
            <button type="button" class="btn btn-outline-primary px-4 fw-bold" id="nextLeadBtn" style="display: none;">
                Next <i class="fa fa-arrow-right ms-1"></i>
            </button>
        </div>

        <!-- 🔥 MAIN SCREEN SPACE: PHASE DETAILS (Multi-Image Slider Added) 🔥 -->
        <div class="card shadow-sm border-0 rounded-3 p-4 bg-white d-none" id="mainPhaseDetailsContainer">
            <h5 class="fw-bold text-primary mb-3"><i class="fas fa-info-circle me-2"></i>Phase Details & Information (Record 1)</h5>
            <div class="row align-items-center">
                
                <!-- Desktop: Carousel on Left (order-md-1), Mobile: Carousel at Bottom (order-2) -->
                <div class="col-12 col-md-5 order-2 order-md-1 text-center mt-3 mt-md-0" id="mainPhaseImgWrapper" style="display: none;">
                    <div class="bg-light p-2 rounded shadow-sm position-relative">
                        <span class="badge bg-dark position-absolute top-0 end-0 m-2 rounded-pill z-3"><i class="fas fa-search-plus"></i> Click to Zoom</span>
                        
                        <!-- Bootstrap Carousel for Phase Images -->
                        <div id="mainPhaseCarousel" class="carousel slide" data-bs-ride="carousel">
                            <div class="carousel-inner" id="mainPhaseCarouselInner">
                                <!-- Images dynamically appended here -->
                            </div>
                            
                            <button class="carousel-control-prev" type="button" data-bs-target="#mainPhaseCarousel" data-bs-slide="prev" id="mainPhasePrevBtn">
                                <span class="carousel-control-prev-icon shadow" aria-hidden="true"></span>
                                <span class="visually-hidden">Previous</span>
                            </button>
                            <button class="carousel-control-next" type="button" data-bs-target="#mainPhaseCarousel" data-bs-slide="next" id="mainPhaseNextBtn">
                                <span class="carousel-control-next-icon shadow" aria-hidden="true"></span>
                                <span class="visually-hidden">Next</span>
                            </button>
                        </div>

                    </div>
                </div>

                <!-- Desktop: Text on Right (order-md-2), Mobile: Description on Top (order-1) -->
                <div class="col-12 col-md-7 order-1 order-md-2 text-start">
                    <div class="p-3 bg-light rounded border h-100">
                        <h6 class="fw-bold text-dark mb-2" id="mainPhaseTitle">Phase Name</h6>
                        <div id="mainPhaseDescScroll" style="height: 250px; overflow-y: auto; padding-right: 5px;">
                            <p id="mainPhaseDesc" class="text-secondary mb-0 small"
                                style="white-space: pre-wrap; line-height: 1.6;"></p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

    </div>

    <!-- 🔥 MODAL: View Phase Details (With Multi-Image Carousel) 🔥 -->
    <div class="modal fade" id="phaseInfoModal" tabindex="-1">
        <div class="modal-dialog modal-xl modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg">
                <div class="modal-header bg-info text-white border-0">
                    <h5 class="modal-title fw-bold" id="phaseModalTitle"><i class="fas fa-building me-2"></i> Phase
                        Details</h5>
                    <button type="button" class="btn-close btn-close-white shadow-none"
                        data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4 text-center">
                    
                    <div class="bg-light p-2 mb-3 rounded shadow-sm d-inline-block position-relative w-100" id="phaseModalImgWrapper" style="display: none !important;">
                        <span class="badge bg-dark position-absolute top-0 end-0 m-2 rounded-pill z-3"><i class="fas fa-search-plus"></i> Zoom</span>
                        
                        <!-- Modal Carousel -->
                        <div id="modalPhaseCarousel" class="carousel slide" data-bs-ride="carousel">
                            <div class="carousel-inner" id="modalPhaseCarouselInner">
                                <!-- Images dynamically appended here -->
                            </div>
                            <button class="carousel-control-prev" type="button" data-bs-target="#modalPhaseCarousel" data-bs-slide="prev" id="modalPhasePrevBtn">
                                <span class="carousel-control-prev-icon shadow" aria-hidden="true"></span>
                                <span class="visually-hidden">Previous</span>
                            </button>
                            <button class="carousel-control-next" type="button" data-bs-target="#modalPhaseCarousel" data-bs-slide="next" id="modalPhaseNextBtn">
                                <span class="carousel-control-next-icon shadow" aria-hidden="true"></span>
                                <span class="visually-hidden">Next</span>
                            </button>
                        </div>
                    </div>

                    <div class="bg-light p-3 rounded border text-start">
                        <h6 class="fw-bold text-dark mb-2">Description / Details:</h6>
                        <p id="phaseModalDesc" class="small text-muted mb-0" style="white-space: pre-wrap;"></p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Zoom Image Modal -->
    <div class="modal fade" id="imageZoomModal" tabindex="-1">
        <div class="modal-dialog modal-xl modal-dialog-centered">
            <div class="modal-content bg-transparent border-0 shadow-none">
                <div class="modal-header border-0 pb-0">
                    <button type="button" class="btn-close btn-close-white ms-auto shadow-none bg-dark p-2"
                        data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body text-center p-0">
                    <img id="zoomedImage" src="" class="img-fluid rounded shadow-lg"
                        style="max-height: 90vh; border: 3px solid #fff;">
                </div>
            </div>
        </div>
    </div>

    <!-- 🔥 Feedback Modal (Native Time Picker) 🔥 -->
    <div class="modal fade" id="feedbackModal" tabindex="-1">
        <div class="modal-dialog modal-xl modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg">
                <div class="modal-header bg-primary text-white border-0">
                    <h5 class="modal-title fw-bold"><i class="fas fa-phone-volume me-2"></i> Update Feedback</h5>
                    <button type="button" class="btn-close btn-close-white shadow-none"
                        data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="alert alert-light border shadow-sm mb-4 d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="fw-bold text-dark mb-1" id="modalCustomerName">Customer Name</h6>
                            <span class="text-primary fw-bold" id="modalMobile"><i
                                    class="fas fa-phone-alt me-1"></i></span>
                        </div>
                    </div>

                    <form id="feedbackForm">
                        <input type="hidden" id="allocationId">
                        <div class="row g-3">
                            <div class="col-md-4">
                                <label class="form-label small fw-bold text-dark">Call Status *</label>
                                <select name="call_status" id="callStatus" class="form-select shadow-none border-primary"
                                    required>
                                    <option value="Pending">22. Pending status</option>
                                    <option value="Connected">1. Connected Call</option>
                                    <option value="Interested">2. Interested Call</option>
                                    <option value="Not Interested">3. Not Interested Call</option>
                                    <option value="Not Answering Call">4. Not Answering Call</option>
                                    <option value="Not Reachable">5. Not Reachable call</option>
                                    <option value="Number Doesn't Exists call">6. Number Doesn't Exists call</option>
                                    <option value="Site visit Scheduled">7. Site visit Scheduled Call</option>
                                    <option value="Site Visit Done Call">8. Site Visit Done Call</option>
                                    <option value="Booking Done">9. Booking Done</option>
                                    <option value="Lost Lead">10. Lost Lead</option>
                                    <option value="Booking Confirm">11. Booking Confirm</option>
                                    <option value="Follow Up">12. FollowUp Required</option>
                                    <option value="Registry Completed">13. Registry Completed</option>
                                    <option value="On Hold">14. On Hold</option>
                                    <option value="Highly Interested">15. Highly Interested</option>
                                    <option value="Call Back Requested">16. Call Back Requested</option>
                                    <option value="Busy">17. Busy</option>
                                    <option value="Switched Off">18. Switched Off</option>
                                    <option value="DND/Call Rejected">19. DND/Call Rejected</option>
                                    <option value="Price Discussion">20. Price Discussion</option>
                                    <option value="Incoming Call Not Available">23. Incoming Call Not Available</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-bold text-muted">Interested For(Optional)</label>
                                <select name="interested_for" id="interestedFor" class="form-select shadow-none">
                                    <option value="">-- Select --</option>
                                    <option value="Plot">Plot</option>
                                    <option value="Villa">Villa</option>
                                    <option value="Plot & Villa Both">Plot & Villa Both</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-bold text-muted">Estimated Budget(Optional)</label>
                                <input type="text" name="budget" id="budget" class="form-control shadow-none"
                                    placeholder="e.g. 25 Lakhs">
                            </div>

                            <div class="col-md-4">
                                <label class="form-label small fw-bold text-muted">Alternate Mobile No.(Optional)</label>
                                <input type="text" name="alternate_no" id="alternateNo"
                                    class="form-control shadow-none" placeholder="Optional">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-bold text-muted">Email ID(Optional)</label>
                                <input type="email" name="email" id="emailId" class="form-control shadow-none"
                                    placeholder="customer@domain.com">
                            </div>

                            <div class="col-md-4">
                                <label class="form-label small fw-bold text-muted">Date of Birth(Optional)</label>
                                <input type="date" name="dob" id="dob" class="form-control shadow-none">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-bold text-muted">Anniversary Date(Optional)</label>
                                <input type="date" name="anniversary_date" id="anniversaryDate"
                                    class="form-control shadow-none">
                            </div>
                            <div class="col-md-4">
                                <label class="small fw-bold text-dark mb-1">Next Follow-up Date *</label>
                                <input type="date" id="followupDate" name="followup_date"
                                    class="form-control shadow-none border-info">
                            </div>
                            <div class="col-md-4">
                                <label class="small fw-bold text-dark mb-1">Follow-up Time (Optional)</label>
                                <input type="time" id="followupTime" name="followup_time"
                                    class="form-control shadow-none border-info">
                            </div>

                       <!-- Feedback Form Changes Start -->
<div class="col-md-6">
    <label class="form-label small fw-bold text-muted">Customer Address (Optional)</label>
    <textarea name="address" id="address" class="form-control shadow-none" rows="2" placeholder="Full address..."></textarea>
</div>
<div class="col-md-6">
    <label class="form-label small fw-bold text-muted">Customer Choice Location </label>
    <input type="text" name="preferred_location" id="preferredLocation" class="form-control shadow-none" placeholder="e.g. South Delhi, Phase 1...">
</div>

<div class="col-md-4">
    <label class="form-label small fw-bold text-muted">State (Optional)</label>
    <input type="text" name="state" id="customerState" class="form-control shadow-none" placeholder="e.g. Maharashtra">
</div>
<div class="col-md-4">
    <label class="form-label small fw-bold text-danger">Calling Time *</label>
    <input type="time" name="calling_time" id="calling_time" class="form-control border-danger" required>
</div>
<div class="col-md-4">
    <label class="form-label small fw-bold text-danger">Call Duration *</label>
    <div class="d-flex gap-2">
        <input type="number" name="call_mins" id="callMins" class="form-control shadow-none border-danger" placeholder="Min" min="0" required>
        <input type="number" name="call_secs" id="callSecs" class="form-control shadow-none border-danger" placeholder="Sec" min="0" max="59" required>
    </div>
</div>
<!-- Feedback Form Changes End -->

                           <div class="col-md-4">
    <label class="form-label small fw-bold text-primary">Lead Probability (0-10)</label>
    <div class="input-group input-group-sm">
        <input type="number" name="probability" id="probability" class="form-control shadow-none border-primary" min="0" max="10" placeholder="0-10">
        <span class="input-group-text bg-primary text-white"><i class="fas fa-fire"></i></span>
    </div>
</div>
                            <div class="col-12 mt-1">
                                <small id="followup_error" class="text-danger fw-bold d-none">
                                    * Is status ke liye Follow-up Date select karna zaroori hai!
                                </small>
                            </div>



                            <div class="col-12 border-top pt-3 mt-3">
                                <label class="form-label small fw-bold text-muted">Call Remarks / Note</label>
                                <textarea name="remark" id="remark" class="form-control shadow-none" rows="10"></textarea>
                            </div>
                        </div>
                    </form>
                </div>
                <div class="modal-footer bg-light border-0">
                    <button type="button" class="btn btn-secondary shadow-none" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" form="feedbackForm" class="btn btn-primary shadow-sm px-4 secured-item"
                        data-permission="tele_edit" id="saveFeedbackBtn">
                        <i class="fas fa-save me-1"></i> Save
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Summary Details Modal -->
    <div class="modal fade" id="summaryDetailsModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-xl">
            <div class="modal-content border-0 shadow-lg">
                <div class="modal-header bg-dark text-white border-0">
                    <h5 class="modal-title fw-bold"><i class="fas fa-chart-pie me-2"></i> Performance & Hot Leads: <span
                            id="summaryEmpName" class="text-warning"></span></h5>
                   <!-- 🔥 Sirf Admin/Export Permission walo ko dikhega 🔥 -->
<button class="btn btn-sm btn-light ms-auto me-3 fw-bold no-print secured-item" data-permission="tele_print" id="printSummaryBtn">
    <i class="fas fa-print"></i> Print
</button>
                    <button type="button" class="btn-close btn-close-white shadow-none"
                        data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4">
                    <h6 class="fw-bold text-secondary mb-3"><i class="fas fa-list-ul me-1"></i> Call Status Breakdown</h6>
                    <div class="table-responsive mb-4">
                        <table class="table table-bordered table-sm text-center align-middle mb-0" id="modalSummaryTable">
                            <thead class="table-light">
                                <tr>
                                    <th class="text-start">Call Status (Assigned As)</th>
                                    <th class="text-primary">Assigned Total</th>
                                    <th class="text-success">Called (Fresh)</th>
                                    <th class="text-warning">Called (Backdate)</th>
                                    <th class="text-danger">Left (Pending)</th>
                                </tr>
                            </thead>
                            <tbody></tbody>
                        </table>
                    </div>

                    <h6 class="fw-bold mt-4 text-success mb-3"><i class="fas fa-star me-1"></i> Interested / Hot Leads
                        List</h6>
                    <div class="table-responsive">
                        <table class="table table-striped table-sm align-middle mb-0" id="modalInterestedTable">
                            <thead class="table-success">
                                <tr>
                                    <th>Customer Name</th>
                                    <th>Mobile Number</th>
                                    <th>Refer By</th>
                                    <th>Current Status</th>
                                </tr>
                            </thead>
                            <tbody></tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Site Visit Modal -->
    <div class="modal fade" id="siteVisitModal" tabindex="-1">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg">
                <div class="modal-header bg-success text-white border-0">
                    <h5 class="modal-title fw-bold"><i class="fas fa-map-marker-alt me-2"></i> Schedule Site Visit</h5>
                    <button type="button" class="btn-close btn-close-white shadow-none"
                        data-bs-dismiss="modal"></button>
                </div>
                <form id="svForm" enctype="multipart/form-data">
                    <div class="modal-body p-4 bg-light">
                        <div class="row g-3">
                            <h6 class="fw-bold text-primary border-bottom pb-2 mb-3">Telecaller / Assignee Details
                                (Auto-filled)</h6>
                            <div class="col-md-6"><label class="small fw-bold text-muted">Company</label><select
                                    name="company_id" id="sv_company_id" class="form-select pointer-none"
                                    style="background:#e9ecef;" readonly></select></div>
                            <div class="col-md-6"><label class="small fw-bold text-muted">Branch</label><select
                                    name="branch_id" id="sv_branch_id" class="form-select pointer-none"
                                    style="background:#e9ecef;" readonly></select></div>
                            <div class="col-md-6"><label class="small fw-bold text-muted">Department</label><select
                                    name="department_id" id="sv_department_id" class="form-select pointer-none"
                                    style="background:#e9ecef;" readonly></select></div>
                            <div class="col-md-6"><label class="small fw-bold text-muted">Designation</label><select
                                    name="designation_id" id="sv_designation_id" class="form-select pointer-none"
                                    style="background:#e9ecef;" readonly></select></div>
                            <div class="col-md-12"><label class="small fw-bold text-muted">Employee /
                                    Telecaller</label><select name="employee_id" id="sv_employee_id"
                                    class="form-select pointer-none" style="background:#e9ecef;" readonly></select></div>

                            <h6 class="fw-bold text-success border-bottom pb-2 mt-4 mb-3">Customer & Visit Details</h6>
                            <div class="col-md-6"><label class="small fw-bold">Customer Name *</label><input
                                    type="text" name="customer_name" id="sv_customer_name" class="form-control"
                                    required readonly></div>
                            <div class="col-md-6"><label class="small fw-bold">Customer Contact *</label><input
                                    type="text" name="customer_contact_number" id="sv_customer_contact"
                                    class="form-control" required readonly></div>

                            <div class="col-md-4"><label class="small fw-bold">Phase *</label><select name="phase_id"
                                    id="sv_phase_id" class="form-select pointer-none" style="background:#e9ecef;"
                                    required readonly></select></div>
                            <div class="col-md-4"><label class="small fw-bold">Visit Date *</label><input type="date"
                                    name="visit_date" id="sv_visit_date" class="form-control" required></div>
                            <div class="col-md-4"><label class="small fw-bold">Visit Time *</label><input type="time"
                                    name="visit_time" class="form-control" required></div>

                            <div class="col-md-12">
                                <label class="small fw-bold">Images / Proof (Optional)</label>
                                <input type="file" name="images[]" class="form-control" multiple
                                    accept="image/*,.pdf">
                            </div>
                            <div class="col-md-12"><label class="small fw-bold">Description / Note</label>
                                <textarea name="description" class="form-control" rows="2"></textarea>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer border-0">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-success px-4 fw-bold" id="svSubmitBtn"><i
                                class="fas fa-paper-plane me-2"></i> Save Site Visit</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    <script>
        $(document).ready(function() {
            let apiPrefix = '/api/v1';
            let currentOffset = 0;
            let totalRecordsCount = 0;
            let userContext = {};

            const urlParams = new URLSearchParams(window.location.search);
            if (urlParams.get('filter') === 'today') {
                setTimeout(function() {
                    $('#todayScheduledBtn').trigger('click');
                }, 500);
            }

            function initSelect2(element) {
                $(element).select2({
                    theme: 'bootstrap-5',
                    width: '100%',
                    closeOnSelect: false
                });
            }
            $('.select2-multiple').each(function() {
                initSelect2(this);
            });

            $(document).on('click', '.btn-all', function() {
                let target = $(this).data('target');
                $('#' + target + ' > option').prop('selected', true);
                $('#' + target).trigger('change').trigger('change.select2');
            });
            $(document).on('click', '.btn-clear', function() {
                let target = $(this).data('target');
                $('#' + target).val(null).trigger('change').trigger('change.select2');
            });

            function getSelected(id) {
                let v = $('#' + id).val();
                return (v && v.length) ? v.join(',') : '';
            }

      $.get(apiPrefix + '/context', function(res) {
                userContext = res;
                let hasAppr = userContext.permissions && userContext.permissions.includes('tele_appr');
                let isAdmin = userContext.is_god || userContext.is_director;

                // 🔥 1. Sabse pehle turant 3 records + phase image/text load karo (Admin ho ya Telecaller)
                loadAllocations(0, false, false);

                if (isAdmin || hasAppr) {
                    $('#adminFiltersRow').removeClass('d-none');
                    $('#secureViewReportBtn').removeClass('d-none');

                    // 🔥 2. Filter dropdowns background mein load karo taaki screen turant dikhe
                    setTimeout(function() {
                        loadCompanies();
                        fetchAssigneeInitial();
                    }, 100);
                }
            });

            // Is code block ko JS ke ekdum end mein (ya Print Report Btn function ke theek neeche) daalein:
            // SECURE VIEW REPORT BUTTON (Anti-Photography)
            $(document).on('click', '#secureViewReportBtn', function() {
                let btn = $(this);
                let originalHtml = btn.html();
                btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Loading...');

                let payload = {
                    is_filter: ($('#dateFilter').val() || $('#monthFilter').val() || $('#statusFilter').val() !== 'pending') ? 1 : 0,
                    company_ids: getSelected('companySelect'),
                    branch_ids: getSelected('branchSelect'),
                    department_ids: getSelected('deptSelect'),
                    designation_ids: getSelected('desigSelect'),
                    assignee_ids: $('#assigneeSelect').val() ? $('#assigneeSelect').val().join(',') : ($('#assigneeFilter').val() || ''),
                    call_status: $('#statusFilter').val(),
                    month: $('#monthFilter').val() || '',
                    date: $('#dateFilter').val() || '',
                    preferred_location: $('#locationFilter').val() || '',
                    followup_date_filter: $('#followUpDateFilter').val() || '',
                    called_at_filter: $('#calledAtFilter').val() || '',
                    search: $('#liveSearch').val() || '',
                    scheduled_today: $('#todayScheduledBtn').hasClass('active-scheduled') ? 1 : 0,
                    is_secure_view: 1 // 🔥 YEH FLAG BACKEND KO BATAEGA KI SECURE MODE CHALU KARNA HAI
                };

                $.ajax({
                    url: apiPrefix + '/telecalling/allocations/print',
                    type: 'GET',
                    data: payload,
                    success: function(htmlResponse) {
                        let printWindow = window.open('', '_blank');
                        printWindow.document.write(htmlResponse);
                        printWindow.document.close();
                    },
                    complete: function() {
                        btn.prop('disabled', false).html(originalHtml);
                    }
                });
            });

            function fetchAssigneeInitial() {
                // 🔥 BUG FIX: Fetch both Employees and Members initially
                let p1 = $.get(apiPrefix + '/task-dependencies/employees?length=-1');
                let p2 = $.get(apiPrefix + '/task-dependencies/members?length=-1');

                $.when(p1, p2).done(function(empRes, memRes) {
                    let select = $('#assigneeSelect');
                    
                    let emps = (empRes && empRes[0] && empRes[0].data) ? empRes[0].data : [];
                    let mems = (memRes && memRes[0] && memRes[0].data) ? memRes[0].data : [];
                    
                    let combined = [...emps, ...mems];

                    if (combined.length > 0) {
                        let html = '';
                        let seen = new Set(); // Duplicate IDs rokne ke liye
                        
                        combined.forEach(emp => {
                            if (!seen.has(emp.id)) {
                                seen.add(emp.id);
                                let empName = emp.full_name || emp.name || emp.member_name || 'Unknown';
                                let empCode = emp.member_id || 'N/A';
                                html += `<option value="${emp.id}">${empName} (${empCode})</option>`;
                            }
                        });
                        select.html(html).trigger('change');
                    }
                });
            }

            $('#applyFilterBtn').on('click', function() {
                $('#todayScheduledBtn').removeClass('active-scheduled btn-danger').addClass('btn-warning')
                    .html('<i class="fas fa-calendar-day"></i> Today\'s Scheduled');
                loadAllocations(0, true, false);
            });

            function loadCompanies() {
                $.get(apiPrefix + '/companies', function(res) {
                    let html = '';
                    res.data.forEach(c => {
                        html +=
                            `<option value="${c.id}" data-name="${c.company_name}">${c.company_name}</option>`;
                    });
                    $('#companySelect').html(html);

                    if (userContext.is_director) {
                        $('#companySelect').val([userContext.company_id]).trigger('change').prop('disabled',
                            true);
                    }
                });
            }

            $('#companySelect').on('change', function() {
                let compIds = getSelected('companySelect');
                if (!compIds) {
                    $('#branchSelect, #deptSelect, #desigSelect, #assigneeSelect').html('').trigger(
                        'change');
                    return;
                }

                let html = '';
                $('#companySelect option:selected').each(function() {
                    html +=
                        `<option value="HO_${$(this).val()}">Head Office (${$(this).data('name')})</option>`;
                });

                $.get(apiPrefix + `/branches?company_ids=${compIds}`, function(res) {
                    res.data.forEach(b => {
                        html += `<option value="${b.id}">${b.branch_name}</option>`;
                    });
                    $('#branchSelect').html(html);
                    loadAssignees();
                });
            });

            $('#branchSelect').on('change', function() {
                let branchIds = getSelected('branchSelect');
                if (!branchIds) {
                    $('#deptSelect').html('').trigger('change');
                    loadAssignees();
                    return;
                }

                $.get(apiPrefix + `/departments?branch_ids=${branchIds}`, function(res) {
                    let html = '';
                    res.data.forEach(d => {
                        let deptName = d.department_name.toLowerCase();
                        if (deptName.includes('telecaller') || deptName.includes(
                            'customer')) {
                            html += `<option value="${d.id}">${d.department_name}</option>`;
                        }
                    });
                    $('#deptSelect').html(html);
                    loadAssignees();
                });
            });

            $('#deptSelect').on('change', function() {
                let deptIds = getSelected('deptSelect');
                if (!deptIds) {
                    $('#desigSelect').html('').trigger('change');
                    loadAssignees();
                    return;
                }

                $.get(apiPrefix + `/designations?department_ids=${deptIds}`, function(res) {
                    let html = '';
                    res.data.forEach(d => {
                        html += `<option value="${d.id}">${d.designation_name}</option>`;
                    });
                    $('#desigSelect').html(html);
                    loadAssignees();
                });
            });

            $('#desigSelect').on('change', function() {
                loadAssignees();
            });

          function loadAssignees() {
                let rawBranch = getSelected('branchSelect');
                let validBranchIds = [];

                if (rawBranch) {
                    rawBranch.split(',').forEach(b => {
                        // 🔥 BUG FIX: Yahan se 'HO_' hatane wala logic hata diya gaya hai,
                        // taaki Head Office ki request theek se backend tak pahuche.
                        validBranchIds.push(b);
                    });
                }

                let params = {
                    length: -1,
                    company_ids: getSelected('companySelect'),
                    branch_ids: validBranchIds.join(','),
                    department_ids: getSelected('deptSelect'),
                    designation_ids: getSelected('desigSelect'),
                    status: 'active'
                };

                // 🔥 BUG FIX: Designation/Department select hone par dono APIs ko ek sath hit karo
                let p1 = $.get(apiPrefix + '/task-dependencies/employees', params);
                let p2 = $.get(apiPrefix + '/task-dependencies/members', params);

                $.when(p1, p2).done(function(empRes, memRes) {
                    let select = $('#assigneeSelect');
                    
                    let emps = (empRes && empRes[0] && empRes[0].data) ? empRes[0].data : [];
                    let mems = (memRes && memRes[0] && memRes[0].data) ? memRes[0].data : [];
                    
                    let combined = [...emps, ...mems];
                    let html = '';

                    if (combined.length > 0) {
                        let seen = new Set();
                        combined.forEach(emp => {
                            if (!seen.has(emp.id)) {
                                seen.add(emp.id);
                                let empName = emp.full_name || emp.name || emp.member_name || 'Unknown';
                                let empCode = emp.member_id || 'N/A';
                                html += `<option value="${emp.id}">${empName} (${empCode})</option>`;
                            }
                        });
                    }

                    select.html(html).trigger('change');
                });
            }

        // ✅ YE NAYA CODE LAGAYEIN
            let cachedAllocations = [];
            let fetchedServerOffset = 0;
            let serverHasMore = false;
            let isPrefetching = false;
            const PAGE_SIZE = 3;
            const PREFETCH_BATCH = 30; // Ek baar me 30 records (10 pages) cache honge

            function buildFilterPayload(offset, length, isFilterApplied) {
                return {
                    offset: offset,
                    length: length,
                    is_filter: isFilterApplied ? 1 : 0,
                    company_ids: getSelected('companySelect'),
                    branch_ids: getSelected('branchSelect'),
                    department_ids: getSelected('deptSelect'),
                    designation_ids: getSelected('desigSelect'),
                    assignee_ids: $('#assigneeSelect').val() ? $('#assigneeSelect').val().join(',') : $('#assigneeFilter').val(),
                    call_status: $('#statusFilter').val(),
                    month: $('#monthFilter').val(),
                    date: $('#dateFilter').val(),
                    preferred_location: $('#locationFilter').val(),
                    followup_date_filter: $('#followUpDateFilter').val(),
                    called_at_filter: $('#calledAtFilter').val(),
                    search: $('#liveSearch').val(),
                    scheduled_today: $('#todayScheduledBtn').hasClass('active-scheduled') ? 1 : 0
                };
            }

            function renderPageFromCache(offset) {
                currentOffset = offset;
                let displayData = cachedAllocations.slice(currentOffset, currentOffset + PAGE_SIZE);

                $('#callTableBody, #mobileCardsContainer').empty().removeClass('loading-opacity');

                displayData.forEach((item, index) => {
                    renderSingleRecord(item, index);
                });

                $('#sliderControlsContainer').removeClass('d-none').addClass('d-flex');
                let startRecord = currentOffset + 1;
                let endRecord = currentOffset + displayData.length;
                $('#leadCounter').text(startRecord + " - " + endRecord + " / " + totalRecordsCount);

                let isLastRecord = (currentOffset + displayData.length) >= totalRecordsCount;
                $('#prevLeadBtn').toggle(currentOffset > 0);
                $('#nextLeadBtn').toggle(!isLastRecord);

                // Cache khatam hone se pehle background me chupchap agla batch le aao
                if (serverHasMore && !isPrefetching && (cachedAllocations.length - (currentOffset + PAGE_SIZE)) <= 6) {
                    prefetchNextBatch();
                }
            }

            function prefetchNextBatch() {
                if (isPrefetching || !serverHasMore) return;
                isPrefetching = true;

                $.ajax({
                    url: apiPrefix + '/telecalling/allocations',
                    type: 'GET',
                    data: buildFilterPayload(fetchedServerOffset, PREFETCH_BATCH, true),
                    success: function(res) {
                        if (res.success && res.data.length > 0) {
                            cachedAllocations = cachedAllocations.concat(res.data);
                            fetchedServerOffset += res.data.length;
                            serverHasMore = !!res.has_more;
                        } else {
                            serverHasMore = false;
                        }
                    },
                    complete: function() {
                        isPrefetching = false;
                    }
                });
            }

            function loadAllocations(offset = 0, isFilterApplied = false, isPagination = false) {
                // Agar Next/Prev dabaya aur data cache me hai -> 0ms instant switch!
                if (isPagination && cachedAllocations.length > offset) {
                    renderPageFromCache(offset);
                    return;
                }

                currentOffset = offset;
                if (!isPagination) {
                    cachedAllocations = [];
                    fetchedServerOffset = 0;
                    serverHasMore = false;
                }

                $('#callTableBody, #mobileCardsContainer').addClass('loading-opacity');

                $.ajax({
                    url: apiPrefix + '/telecalling/allocations',
                    type: 'GET',
                    data: buildFilterPayload(offset, PREFETCH_BATCH, isFilterApplied),
                    success: function(res) {
                        $('#callTableBody, #mobileCardsContainer').empty().removeClass('loading-opacity');

                        let hasAppr = userContext.permissions && userContext.permissions.includes('tele_appr');
                        if (userContext.is_god || userContext.is_director || hasAppr) {
                            if ($('#telecallerTh').length === 0) {
                                $('#callTable thead tr').find('th:eq(1)').after('<th id="telecallerTh">Telecaller Name</th>');
                            }
                        }

                        if (res.success && res.data.length > 0) {
                            if (!isPagination && res.total_count !== null) {
                                totalRecordsCount = res.total_count || 0;
                                $('#totalLeadsCount').text(totalRecordsCount);
                                $('#totalLeadsCount').parent().removeClass('d-none');

                                if (res.employee_summary && res.employee_summary.length > 0) {
                                    let empHtml = '';
                                    res.employee_summary.forEach(emp => {
                                        empHtml += `
                                        <div class="bg-white border rounded shadow-sm px-3 py-2 d-flex align-items-center emp-summary-badge" 
                                             data-empid="${emp.id}" data-emptype="${emp.type}" data-empname="${emp.name}" 
                                             style="cursor: pointer; transition: 0.2s;" title="Click to view full summary">
                                            <i class="fas fa-user-circle text-info fs-5 me-2"></i>
                                            <div class="lh-1">
                                                <small class="text-muted d-block fw-bold" style="font-size: 10px;">TELECALLER</small>
                                                <span class="fw-bold text-dark fs-6">${emp.name}</span>
                                            </div>
                                        </div>`;
                                    });
                                    $('#employeeSplitContainer').html(empHtml);
                                } else {
                                    $('#employeeSplitContainer').html('<span class="text-muted small">No specific telecallers found.</span>');
                                }
                                $('#summaryCard').removeClass('d-none');
                            }

                            cachedAllocations = cachedAllocations.concat(res.data);
                            fetchedServerOffset = cachedAllocations.length;
                            serverHasMore = !!res.has_more;

                            renderPageFromCache(offset);
                        } else {
                            $('#callTableBody').html('<tr><td colspan="7" class="text-center py-4 text-muted">No calls found in this filter.</td></tr>');
                            $('#mobileCardsContainer').html('<div class="text-center py-4 text-muted bg-white rounded shadow-sm">No calls found.</div>');
                            if (!isPagination) $('#summaryCard').addClass('d-none');
                            $('#sliderControlsContainer').removeClass('d-flex').addClass('d-none');
                            $('#mainPhaseDetailsContainer').addClass('d-none');
                        }
                    },
                    error: function() {
                        $('#callTableBody, #mobileCardsContainer').removeClass('loading-opacity');
                    }
                });
            }

            $(document).off('click', '#prevLeadBtn').on('click', '#prevLeadBtn', function() {
                if (currentOffset > 0) {
                    renderPageFromCache(Math.max(0, currentOffset - PAGE_SIZE));
                }
            });

            $(document).off('click', '#nextLeadBtn').on('click', '#nextLeadBtn', function() {
                if ((currentOffset + PAGE_SIZE) < totalRecordsCount) {
                    loadAllocations(currentOffset + PAGE_SIZE, true, true);
                }
            });

            function checkMandatoryStatus() {
                let optionText = $('#callStatus option:selected').text().trim();
                let match = optionText.match(/^(\d+)\./);
                let point = match ? parseInt(match[1]) : 0;
                let mandatoryPoints = [2, 7, 8, 9, 11, 12, 13, 14, 15, 16, 20];

                if (mandatoryPoints.includes(point)) {
                    $('#followupDate').prop('required', true).addClass('border-danger shadow-sm');
                    $('#followup_error').removeClass('d-none');
                } else {
                    $('#followupDate').prop('required', false).removeClass('border-danger shadow-sm');
                    $('#followup_error').addClass('d-none');
                }
            }

            $('#callStatus').on('change', checkMandatoryStatus);

           function renderSingleRecord(item, index) {
                let isAdmin = userContext.is_god || userContext.is_director;
                let hasAppr = userContext.permissions && userContext.permissions.includes('tele_appr');
                let hasEdit = userContext.permissions && userContext.permissions.includes('tele_edit');

                // 🟢 NAYA FIX: Normal telecaller ko button dikhega. Approver ko tabhi dikhega jab uske paas tele_edit ho.
                let canEdit = true;
                if (hasAppr && !isAdmin && !hasEdit) {
                    canEdit = false; // Approver bina edit permission ke update nahi kar sakta
                }

                let cust = item.customer || {};
                let cName = cust.cust_name || 'Unknown';
                let emp = item.assignee || {};
                let cPhone = cust.mobile || 'N/A';

                let displayPhone = isAdmin ? cPhone : (cPhone.length >= 10 ? cPhone.substring(0, 6) + 'XXXX' : 'XXXXXXX');
                
                let phoneHtml = isAdmin 
                    ? `<a href="tel:${cPhone}" class="text-decoration-none fw-bold text-primary"><i class="fas fa-phone-square-alt me-1"></i>${cPhone}</a>`
                    : `<span class="fw-bold text-primary"><i class="fas fa-phone-square-alt me-1"></i>${displayPhone}</span>`;

                let cAltPhone = cust.alternate_no ?
                    `<br><small class="text-muted"><i class="fas fa-phone-alt" style="font-size:10px;"></i> ${isAdmin ? cust.alternate_no : 'XXXXXXX'}</small>` : '';

                let telecallerTd = '';
                let telecallerMobileInfo = '';

                if (isAdmin || hasAppr) {
                    let tName = emp.full_name || emp.member_name || 'Unknown';
                    let tId = emp.member_id || '';

                    telecallerTd = `<td>
                                        <span class="fw-bold text-dark" style="font-size: 12px;">${tName}</span><br>
                                        <span class="badge bg-secondary shadow-sm" style="font-size: 10px;">${tId}</span>
                                    </td>`;

                    telecallerMobileInfo =
                        `<div class="mb-2"><span class="badge bg-secondary shadow-sm" style="font-size: 10px;"><i class="fas fa-headset me-1"></i>${tName} (${tId})</span></div>`;
                }

                let phaseName = item.phase ? item.phase.phase_name : 'General Task';
                let phaseDesc = item.phase ? (item.phase.phase_details || 'No description available') : 'N/A';
                
                let rawPhaseImg = item.phase ? (item.phase.phase_image || '') : '';
                let phaseImagesArray = [];
                
                if (rawPhaseImg && rawPhaseImg !== 'null') {
                    try {
                        let parsed = JSON.parse(rawPhaseImg);
                        if (Array.isArray(parsed)) {
                            phaseImagesArray = parsed;
                        } else {
                            phaseImagesArray.push(parsed); 
                        }
                    } catch(e) {
                        phaseImagesArray = rawPhaseImg.split(',');
                    }
                }
                
                phaseImagesArray = phaseImagesArray.map(img => img.trim().replace(/^[\/]+/, '')).filter(img => img !== '');

                if (index === 0) {
                    if (item.phase) {
                        $('#mainPhaseTitle').text(phaseName);
                        $('#mainPhaseDesc').text(phaseDesc);
                        
                        if (phaseImagesArray.length > 0) {
                            let carouselHtml = '';
                            phaseImagesArray.forEach((img, idx) => {
                                let activeClass = idx === 0 ? 'active' : '';
                                carouselHtml += `
                                <div class="carousel-item ${activeClass}">
                                    <img src="/${img}" class="img-fluid rounded phase-carousel-img" style="height: 280px; width: 100%; object-fit: contain;" title="Click to zoom">
                                </div>`;
                            });
                            
                            $('#mainPhaseCarouselInner').html(carouselHtml);
                            
                            if(phaseImagesArray.length > 1) {
                                $('#mainPhasePrevBtn, #mainPhaseNextBtn').show();
                            } else {
                                $('#mainPhasePrevBtn, #mainPhaseNextBtn').hide();
                            }
                            
                            $('#mainPhaseImgWrapper').show();
                        } else {
                            $('#mainPhaseImgWrapper').hide();
                        }
                        $('#mainPhaseDetailsContainer').removeClass('d-none');
                    } else {
                        $('#mainPhaseDetailsContainer').addClass('d-none');
                    }
                }

                let safePhaseImages = encodeURIComponent(JSON.stringify(phaseImagesArray));

                let phaseBtn = item.phase ?
                    `<br><button class="btn btn-sm btn-outline-info mt-1 py-0 px-2 fw-bold show-phase-btn" data-name="${phaseName}" data-desc="${phaseDesc}" data-imgs="${safePhaseImages}"><i class="fas fa-info-circle"></i> View Details</button>` : '';

                let systemRemark = item.remark ?
                    `<br><small class="text-danger fw-bold" style="font-size: 11px; background: #fff5f5; padding: 2px 4px; border-radius: 4px; border: 1px solid #ffcccc;"><i class="fas fa-info-circle"></i> ${item.remark}</small>` : '';

                let bgClass = item.call_status === 'Pending' ? 'warning' : (item.call_status === 'Connected' ? 'success' : (item.call_status === 'Lost' ? 'danger' : 'info'));
                let statusBadge = `<span class="badge bg-${bgClass} status-badge shadow-sm" id="liveStatusBadge_${item.id}">${item.call_status}</span>`;
                
                let prob = parseInt(item.probability) || 0;
                if(prob > 10) prob = 10;
                let hue = (prob / 10) * 120;
                let probColor = `hsl(${hue}, 90%, 40%)`;
                let probBadge = `<br><span class="badge shadow-sm mt-1 border border-white" style="background-color: ${probColor}; color: white; font-size: 10px;"><i class="fas fa-fire me-1"></i> Prob: ${prob}/10</span>`;

                let followUp = item.followup_date ? `<br><small class="text-danger fw-bold"><i class="far fa-clock"></i> Follow: ${item.followup_date}</small>` : '';
                followUp += probBadge; 

                let safeName = cName.replace(/"/g, '&quot;');
                let safeAlt = cust.alternate_no || '';
                let safeEmail = cust.email || '';
                let safeState = cust.state || item.state || '';
                let safeAddress = cust.address ? cust.address.replace(/"/g, '&quot;') : '';
                let safeDob = cust.dob || item.dob || '';
                let safeAnniv = cust.anniversary_date || item.anniversary_date || '';

                let svButton = '';
                if (canEdit && (item.call_status === 'Site visit Scheduled' || item.call_status === 'Site visit Scheduled Call')) {
                    let safeEmpData = encodeURIComponent(JSON.stringify(emp));
                    let safePhaseData = encodeURIComponent(JSON.stringify(item.phase || {}));

                    svButton = `<button class="btn btn-outline-success shadow-sm add-sv-btn mt-1 w-100"
                                    data-name="${safeName}" data-phone="${cPhone}" 
                                    data-emp="${safeEmpData}" data-phase="${safePhaseData}">
                                    <i class="fas fa-map-marker-alt"></i> Add Visit
                                </button>`;
                }

              let updateBtnHtml = '';
                let mobileUpdateBtnHtml = '';

                // 🟢 FIX: data-phone mein real number (cPhone) pass kiya hai taaki modal me poora number dikhe
                if (canEdit) {
                    updateBtnHtml = `<button class="btn btn-outline-primary btn-sm shadow-sm update-btn" 
                                    data-id="${item.id}" data-name="${safeName}" data-phone="${cPhone}"
                                    data-status="${item.call_status}" data-prob="${prob}" data-int="${item.interested_for || ''}" 
                                    data-bud="${item.budget || ''}" data-fdate="${item.followup_date || ''}" data-rem="${item.remark || ''}"
                                    data-alt="${safeAlt}" data-email="${safeEmail}" data-addr="${safeAddress}" data-dob="${safeDob}" data-anniv="${safeAnniv}" data-prefloc="${cust.preferred_location || item.preferred_location || ''}" data-state="${safeState}">
                                    <i class="fas fa-pencil-alt"></i> Update
                                </button>`;
                                
                    mobileUpdateBtnHtml = `<button class="btn btn-outline-primary shadow-sm update-btn w-100 mb-1" 
                                        data-id="${item.id}" data-name="${safeName}" data-phone="${cPhone}" 
                                        data-status="${item.call_status}" data-prob="${prob}" data-int="${item.interested_for || ''}" 
                                        data-bud="${item.budget || ''}" data-fdate="${item.followup_date || ''}" data-rem="${item.remark || ''}"
                                        data-alt="${safeAlt}" data-email="${safeEmail}" data-addr="${safeAddress}" data-dob="${safeDob}" data-prefloc="${cust.preferred_location || item.preferred_location || ''}" data-anniv="${safeAnniv}" data-state="${safeState}"> 
                                        <i class="fas fa-pencil-alt"></i> Feedback
                                    </button>`;
                
                }

                $('#callTableBody').append(`
                <tr class="data-row">
                    <td class="ps-4"><input type="checkbox" class="form-check-input row-checkbox shadow-none" value="${item.id}"></td>
                    <td class="fw-bold text-dark">${cName} ${systemRemark}</td>
                    ${telecallerTd}
                   <td>
                        ${phoneHtml} 
                        ${cAltPhone}
                    </td>
                    <td class="small text-muted"><strong>${phaseName}</strong> ${phaseBtn}<br>${item.task ? item.task.title : ''}</td>
                    <td>${statusBadge} ${followUp}</td>
                    <td class="text-end pe-4">
                        ${updateBtnHtml}
                        ${svButton}
                    </td>
                </tr>
                `);

                $('#mobileCardsContainer').append(`
                <div class="card shadow-sm mb-3 data-row border-0" style="border-left: 4px solid var(--bs-${bgClass});">
                    <div class="card-body p-3">
                        <div class="d-flex justify-content-between align-items-start mb-2">
                            <h6 class="mb-0 fw-bold text-dark"><input type="checkbox" class="form-check-input row-checkbox shadow-none me-2" value="${item.id}">${cName}</h6>
                            ${statusBadge}
                        </div>
                        ${telecallerMobileInfo}
                        ${item.remark ? `<div class="mb-2">${systemRemark}</div>` : ''}
                       <div class="mb-2">
                            ${phoneHtml} 
                            ${cAltPhone}
                        </div>
                        <div class="small text-muted mb-2"><i class="fas fa-building me-1"></i> ${phaseName} ${phaseBtn}</div>
                        ${followUp ? `<div class="small mb-2">${followUp}</div>` : ''}
                        <div class="text-end border-top pt-2">
                            ${mobileUpdateBtnHtml}
                            ${svButton}
                        </div>
                    </div>
                </div>
                `);
            }
          

            $('#todayScheduledBtn').off('click').on('click', function() {
                $(this).toggleClass('active-scheduled');

                if ($(this).hasClass('active-scheduled')) {
                    $(this).removeClass('btn-warning').addClass('btn-danger').html(
                        '<i class="fas fa-calendar-check"></i> Showing Scheduled');
                    $('#dateFilter').val('');
                    $('#statusFilter').val('');
                    $('#monthFilter').val('');
                    $('#liveSearch').val('');
                } else {
                    $(this).removeClass('btn-danger').addClass('btn-warning').html(
                        '<i class="fas fa-calendar-day"></i> Today\'s Scheduled');
                }
                loadAllocations(0, true, false);
            });

            $('#applyFilterBtn').off('click').on('click', function() {
                $('#todayScheduledBtn').removeClass('active-scheduled btn-danger').addClass('btn-warning')
                    .html('<i class="fas fa-calendar-day"></i> Today\'s Scheduled');
                loadAllocations(0, true, false);
            });

            $(document).on('click', '.show-phase-btn', function() {
                $('#phaseModalTitle').text($(this).data('name'));
                $('#phaseModalDesc').text($(this).data('desc'));
                
                let imgsData = $(this).data('imgs');
                let images = [];
                
                if (imgsData) {
                    images = JSON.parse(decodeURIComponent(imgsData));
                }
                
                if (images.length > 0) {
                    let carouselHtml = '';
                    images.forEach((img, idx) => {
                        let activeClass = idx === 0 ? 'active' : '';
                        carouselHtml += `
                        <div class="carousel-item ${activeClass}">
                            <img src="/${img}" class="img-fluid rounded phase-carousel-img" style="max-height: 250px; width: 100%; object-fit: contain;" title="Click to zoom">
                        </div>`;
                    });
                    
                    $('#modalPhaseCarouselInner').html(carouselHtml);
                    
                    if(images.length > 1) {
                        $('#modalPhasePrevBtn, #modalPhaseNextBtn').show();
                    } else {
                        $('#modalPhasePrevBtn, #modalPhaseNextBtn').hide();
                    }
                    
                    $('#phaseModalImgWrapper').attr('style', 'display: inline-block !important;');
                } else {
                    $('#phaseModalImgWrapper').attr('style', 'display: none !important;');
                }
                
                $('#phaseInfoModal').modal('show');
            });

            $(document).on('click', '.phase-carousel-img', function() {
                $('#zoomedImage').attr('src', $(this).attr('src'));
                $('#phaseInfoModal').modal('hide');
                $('#imageZoomModal').modal('show');
            });

            $('#callStatus').on('change', function() {
                let status = $(this).val();
                let strictStatuses = ['Follow Up', 'FollowUp Required', 'Interested', 'Interested Call',
                    'Highly Interested'
                ];

                if (strictStatuses.includes(status)) {
                    $('#followupDate').prop('required', true).addClass('border-danger shadow-sm');
                    $('#followup_error').removeClass('d-none');
                } else {
                    $('#followupDate').prop('required', false).removeClass('border-danger shadow-sm');
                    $('#followup_error').addClass('d-none');
                }
            });

            $(document).on('click', '.update-btn', function() {
                let b = $(this);
                $('#allocationId').val(b.data('id'));
                $('#modalCustomerName').text(b.data('name'));
                $('#modalMobile').html(`<i class="fas fa-phone-alt me-1"></i> ${b.data('phone')}`);

                $('#callStatus').val(b.data('status'));
                $('#interestedFor').val(b.data('int'));
                $('#budget').val(b.data('bud'));
    $('#probability').val(b.data('prob')); // 🔥 YE ADD KIYA
    $('#followupDate').val(b.data('fdate'));
                $('#remark').val(b.data('rem'));
                $('#alternateNo').val(b.data('alt'));
                $('#emailId').val(b.data('email'));
                $('#address').val(b.data('addr'));
                $('#dob').val(b.data('dob'));
                $('#anniversaryDate').val(b.data('anniv'));
                $('#preferredLocation').val(b.data('prefloc'));
                $('#customerState').val(b.data('state') || '');

                $('#callMins').val('');
                $('#callSecs').val('');

                $('#callStatus').trigger('change');
                $('#feedbackModal').modal('show');
            });

            function submitFeedbackAjax() {
                let status = $('#callStatus').val();
                let optionText = $('#callStatus option:selected').text().trim();
                let match = optionText.match(/^(\d+)\./);
                let point = match ? parseInt(match[1]) : 0;
                let mandatoryPoints = [2, 7, 8, 9, 11, 12, 13, 14, 15, 16, 20];
                let fDate = $('#followupDate').val();

                if (mandatoryPoints.includes(point) && !fDate) {
                    Swal.fire({
                        icon: 'error',
                        title: 'Date Missing!',
                        text: 'Aapne jo status select kiya hai, uske liye Follow-up Date bharna zaroori hai!'
                    });
                    $('#followupDate').focus();
                    return;
                }

                let remarkText = $('#remark').val().trim();
                let selectedStatus = $('#callStatus').val();
                let skipStatuses = ["Number Doesn't Exists call", "Incoming Call Not Available", "Switched Off"];

                if (!skipStatuses.includes(selectedStatus) && remarkText.length < 30) {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Remarks Too Short!',
                        html: `Remarks mandatory hain aur kam se kam <b>30 characters</b> ke hone chahiye.<br><br><small class="text-danger">Current Length: ${remarkText.length} / 30</small>`
                    });
                    $('#remark').focus();
                    return;
                }

                let btn = $('#saveFeedbackBtn');
                btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Saving...');

                $.ajax({
                    url: apiPrefix + '/telecalling/allocations/' + $('#allocationId').val() + '/feedback',
                    type: 'POST',
                    data: $('#feedbackForm').serialize(),
                    success: function(res) {
                        Swal.fire({
                            icon: 'success',
                            title: 'Updated!',
                            text: res.message,
                            timer: 1500,
                            showConfirmButton: false
                        });
                        
                        $('#feedbackModal').modal('hide');
                        
                        // Status badge dynamic update for specific row id
                        let newStatus = $('#callStatus').val();
                        let bgClass = newStatus === 'Pending' ? 'warning' : (newStatus === 'Connected' ? 'success' : (newStatus === 'Lost Lead' ? 'danger' : 'info'));
                        let badgeId = '#liveStatusBadge_' + $('#allocationId').val();
                        $(badgeId).text(newStatus).removeClass('bg-warning bg-success bg-danger bg-info').addClass('bg-' + bgClass);
                        // ✅ Cache me bhi status update karo
                        let cachedItem = cachedAllocations.find(x => x.id == $('#allocationId').val());
                        if (cachedItem) { cachedItem.call_status = newStatus; }
                    },
                    complete: function() {
                        btn.prop('disabled', false).html('<i class="fas fa-save me-1"></i> Save');
                    }
                });
            }

            $('#feedbackForm').on('submit', function(e) {
                e.preventDefault();
                let callTime = $('#calling_time').val();
                if(!callTime) {
                    Swal.fire({
                        icon: 'error',
                        title: 'Time Missing!',
                        text: 'Calling Time daalna zaroori hai!'
                    });
                    return false;
                }
                submitFeedbackAjax();
            });

            $('#exportExcelBtn').on('click', function() {
                let btn = $('#exportBtnText');
                btn.text('Exporting...');
                $('#exportExcelBtn').prop('disabled', true);

                let payload = {
                    length: -1,
                    is_filter: ($('#dateFilter').val() || $('#monthFilter').val() || $('#statusFilter')
                        .val() !== 'pending') ? 1 : 0,
                    company_ids: getSelected('companySelect'),
                    branch_ids: getSelected('branchSelect'),
                    department_ids: getSelected('deptSelect'),
                    designation_ids: getSelected('desigSelect'),
                    assignee_ids: $('#assigneeSelect').val() ? $('#assigneeSelect').val().join(',') : $(
                        '#assigneeFilter').val(),
                    call_status: $('#statusFilter').val(),
                    month: $('#monthFilter').val(),
                    date: $('#dateFilter').val(),
                    preferred_location: $('#locationFilter').val(),
                    followup_date_filter: $('#followUpDateFilter').val(),
                    called_at_filter: $('#calledAtFilter').val(),
                    search: $('#liveSearch').val(),
                    scheduled_today: $('#todayScheduledBtn').hasClass('active-scheduled') ? 1 : 0
                };

                $.ajax({
                    url: apiPrefix + '/telecalling/allocations',
                    type: 'GET',
                    data: payload,
                    success: function(res) {
                        if (res.data && res.data.length > 0) {
                            let csv =
                                "Company,Branch,Department,Designation,Telecaller Name,Telecaller ID,Customer Name,Mobile,Alternate Mobile,Email,Address,DOB,Anniversary,Preferred Location,Phase,Task,Status,Interested For,Budget,Follow-up,Remarks,Called At\n";

                            res.data.forEach(item => {
                                let emp = item.assignee || {};
                                let cName = (emp.company ? emp.company.company_name :
                                    'N/A').replace(/,/g, " ");
                                let bName = (emp.branch ? emp.branch.branch_name :
                                    'HO/Global').replace(/,/g, " ");
                                let dName = (emp.department ? emp.department
                                    .department_name : 'N/A').replace(/,/g, " ");
                                let dgName = (emp.designation ? emp.designation
                                    .designation_name : 'N/A').replace(/,/g, " ");
                                let tName = (emp.full_name || emp.member_name ||
                                    'Unknown').replace(/,/g, " ");
                                let tId = (emp.member_id || '').replace(/,/g, " ");

                                let cust = item.customer || {};
                                let custName = (cust.cust_name || '').replace(/,/g,
                                " ");
                                let custMob = (cust.mobile || '');
                                let altMob = (cust.alternate_no || '');
                                let emailId = (cust.email || '').replace(/,/g, " ");
                                let address = (cust.address || '').replace(/\n/g, " ")
                                    .replace(/,/g, " ");
                                let dob = (cust.dob || item.dob || '');
                                let anniv = (cust.anniversary_date || item
                                    .anniversary_date || '');
                                let prefLoc = (cust.preferred_location || item
                                    .preferred_location || '').replace(/,/g, " ");

                                let phase = (item.phase ? item.phase.phase_name :
                                    'General Task').replace(/,/g, " ");
                                let task = (item.task ? item.task.title : '').replace(
                                    /,/g, " ");
                                let intFor = (item.interested_for || '').replace(/,/g,
                                    " ");
                                let bud = (item.budget || '').replace(/,/g, " ");
                                let rem = (item.remark || '').replace(/\n/g, " ")
                                    .replace(/,/g, " ");
                                let calledAt = (item.called_at || '');

                                csv +=
                                    `${cName},${bName},${dName},${dgName},${tName},${tId},${custName},${custMob},${altMob},${emailId},${address},${dob},${anniv},${prefLoc},${phase},${task},${item.call_status},${intFor},${bud},${item.followup_date || ''},${rem},${calledAt}\n`;
                            });

                            let link = document.createElement("a");
                            link.setAttribute("href", encodeURI("data:text/csv;charset=utf-8," +
                                csv));
                            link.setAttribute("download", "Detailed_Calling_Report.csv");
                            document.body.appendChild(link);
                            link.click();
                            document.body.removeChild(link);
                        } else {
                            Swal.fire('No Data',
                                'No records found for the applied filters to export.',
                                'info');
                        }
                    },
                    complete: function() {
                        btn.text('Export Advanced Excel');
                        $('#exportExcelBtn').prop('disabled', false);
                    }
                });
            });

        // TOP MAIN PRINT REPORT BUTTON (Through AJAX - No Auth/Redirect Issues)
$(document).on('click', '#printReportBtn', function() {
    let btn = $(this);
    let originalHtml = btn.html();
    btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Generating...');

    let payload = {
        is_filter: ($('#dateFilter').val() || $('#monthFilter').val() || $('#statusFilter').val() !== 'pending') ? 1 : 0,
        company_ids: getSelected('companySelect'),
        branch_ids: getSelected('branchSelect'),
        department_ids: getSelected('deptSelect'),
        designation_ids: getSelected('desigSelect'),
        assignee_ids: $('#assigneeSelect').val() ? $('#assigneeSelect').val().join(',') : ($('#assigneeFilter').val() || ''),
        call_status: $('#statusFilter').val(),
        month: $('#monthFilter').val() || '',
        date: $('#dateFilter').val() || '',
        preferred_location: $('#locationFilter').val() || '',
        followup_date_filter: $('#followUpDateFilter').val() || '',
        called_at_filter: $('#calledAtFilter').val() || '',
        search: $('#liveSearch').val() || '',
        scheduled_today: $('#todayScheduledBtn').hasClass('active-scheduled') ? 1 : 0
    };

    // AJAX se request jayegi toh browser auto-headers/cookies bhejega
    $.ajax({
        url: apiPrefix + '/telecalling/allocations/print',
        type: 'GET',
        data: payload,
        success: function(htmlResponse) {
            let printWindow = window.open('', '_blank');
            printWindow.document.write(htmlResponse);
            printWindow.document.close();
        },
        error: function(xhr) {
            Swal.fire('Error', 'Failed to generate print report. Please try again.', 'error');
        },
        complete: function() {
            btn.prop('disabled', false).html(originalHtml);
        }
    });
});

          // ✅ YE NAYA CODE LAGAYEIN
            $(document).off('click', '.emp-summary-badge').on('click', '.emp-summary-badge', function() {
                let btn = $(this);
                let empId = btn.data('empid');
                let empType = btn.data('emptype');
                let empName = btn.data('empname');

                $('#printSummaryBtn').data('empid', empId).data('emptype', empType);
                $('#summaryEmpName').text(empName);

                // Modal click karte hi turant khol do
                $('#modalSummaryTable tbody').html('<tr><td colspan="5" class="py-3 text-muted"><i class="fas fa-spinner fa-spin me-2"></i>Loading summary...</td></tr>');
                $('#modalInterestedTable tbody').html('<tr><td colspan="4" class="py-3 text-muted text-center">Loading hot leads...</td></tr>');
                $('#summaryDetailsModal').modal('show');

                $.ajax({
                    url: apiPrefix + '/telecalling/allocations/detailed-summary',
                    type: 'GET',
                    data: {
                        emp_id: empId,
                        emp_type: empType,
                        date: $('#dateFilter').val(),
                        month: $('#monthFilter').val(),
                        followup_date_filter: $('#followUpDateFilter').val(),
                        called_at_filter: $('#calledAtFilter').val(),
                        is_filter: 1
                    },
                    success: function(res) {
                        if (res.status === 'success') {
                            let summaryHtml = '';
                            let tAssigned = 0, tCalled = 0, tBackdate = 0, tLeft = 0;

                            Object.keys(res.summary).forEach(function(status) {
                                let counts = res.summary[status];
                                if (counts) {
                                    summaryHtml += `<tr>
                                        <td class="text-start fw-bold ps-3">${status}</td>
                                        <td class="text-primary fw-bold">${counts.assigned || 0}</td>
                                        <td class="text-success fw-bold">${counts.called || 0}</td>
                                        <td class="text-warning fw-bold">${counts.backdate_called || 0}</td>
                                        <td class="text-danger fw-bold">${counts.left || 0}</td>
                                    </tr>`;
                                    tAssigned += (counts.assigned || 0);
                                    tCalled += (counts.called || 0);
                                    tBackdate += (counts.backdate_called || 0);
                                    tLeft += (counts.left || 0);
                                }
                            });

                            summaryHtml += `<tr class="table-dark">
                                <td class="text-end fw-bold">TOTAL:</td>
                                <td class="fw-bold fs-6 text-primary">${tAssigned}</td>
                                <td class="fw-bold fs-6 text-success">${tCalled}</td>
                                <td class="fw-bold fs-6 text-warning">${tBackdate}</td>
                                <td class="fw-bold fs-6 text-danger">${tLeft}</td>
                            </tr>`;

                            $('#modalSummaryTable tbody').html(summaryHtml);

                            let intHtml = '';
                            if (res.fresh_interested_customers && res.fresh_interested_customers.length > 0) {
                                $.each(res.fresh_interested_customers, function(i, cust) {
                                    intHtml += `<tr>
                                        <td class="fw-bold text-dark">${cust.name} <span class="badge bg-danger shadow-sm ms-2" style="font-size: 10px; border-radius: 4px;">New Hot Lead 🔥</span></td>
                                        <td>${cust.mobile}</td>
                                        <td>${cust.refer_by || 'N/A'}</td>
                                        <td><span class="badge bg-success shadow-sm">${cust.status}</span></td>
                                    </tr>`;
                                });
                            }

                            if (res.old_interested_customers && res.old_interested_customers.length > 0) {
                                $.each(res.old_interested_customers, function(i, cust) {
                                    intHtml += `<tr>
                                        <td class="fw-bold text-dark">${cust.name} <span class="badge bg-secondary shadow-sm ms-2" style="font-size: 10px; border-radius: 4px;">Follow-up / Old 🗓️</span></td>
                                        <td>${cust.mobile}</td>
                                        <td>${cust.refer_by || 'N/A'}</td>
                                        <td><span class="badge bg-success shadow-sm">${cust.status}</span></td>
                                    </tr>`;
                                });
                            }

                            if (res.others_interested_customers && res.others_interested_customers.length > 0) {
                                $.each(res.others_interested_customers, function(i, cust) {
                                    intHtml += `<tr>
                                        <td class="fw-bold text-dark">${cust.name} <span class="badge bg-info text-dark shadow-sm ms-2" style="font-size: 10px; border-radius: 4px;">Transferred / Other's 🔄</span></td>
                                        <td>${cust.mobile}</td>
                                        <td>${cust.refer_by || 'N/A'}</td>
                                        <td><span class="badge bg-success shadow-sm">${cust.status}</span></td>
                                    </tr>`;
                                });
                            }

                            if (intHtml === '') {
                                intHtml = `<tr><td colspan="4" class="text-center text-muted py-3">No hot leads found in this filter.</td></tr>`;
                            }
                            $('#modalInterestedTable tbody').html(intHtml);
                        }
                    }
                });
            });

            $(document).on('click', '.add-sv-btn', function() {
                let name = $(this).data('name');
                let phone = $(this).data('phone');
                let emp = JSON.parse(decodeURIComponent($(this).data('emp')));
                let phase = JSON.parse(decodeURIComponent($(this).data('phase')));

                $('#svForm')[0].reset();
                $('#sv_customer_name').val(name);
                $('#sv_customer_contact').val(phone);
                $('#sv_visit_date').val(new Date().toLocaleDateString('en-CA'));

                $('#sv_company_id').empty().append(new Option(emp.company?.company_name || 'N/A', emp
                    .company_id, true, true));
                if (emp.branch_id) {
                    $('#sv_branch_id').empty().append(new Option(emp.branch?.branch_name, emp.branch_id,
                        true, true));
                } else {
                    $('#sv_branch_id').empty().append(new Option('Head Office', 'null', true, true));
                }

                $('#sv_department_id').empty().append(new Option(emp.department?.department_name || 'N/A',
                    emp.department_id, true, true));
                $('#sv_designation_id').empty().append(new Option(emp.designation?.designation_name ||
                    'N/A', emp.designation_id, true, true));
                $('#sv_employee_id').empty().append(new Option(emp.full_name || emp.member_name, emp.id,
                    true, true));
                $('#sv_phase_id').empty().append(new Option(phase.phase_name || 'N/A', phase.id || '', true,
                    true));

                $('#siteVisitModal').modal('show');
            });

            $('#svForm').on('submit', function(e) {
                e.preventDefault();
                let btn = $('#svSubmitBtn');
                btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Saving...');
                let formData = new FormData(this);

                $.ajax({
                    url: apiPrefix + '/site-visits',
                    type: 'POST',
                    data: formData,
                    processData: false,
                    contentType: false,
                    success: function(res) {
                        $('#siteVisitModal').modal('hide');
                        Swal.fire({
                            icon: 'success',
                            title: 'Success!',
                            text: res.message,
                            timer: 2000,
                            showConfirmButton: false
                        });
                    },
                    error: function(xhr) {
                        Swal.fire('Error', xhr.responseJSON?.message ||
                            'Failed to request site visit.', 'error');
                    },
                    complete: function() {
                        btn.prop('disabled', false).html(
                            '<i class="fas fa-paper-plane me-2"></i> Save Site Visit');
                    }
                });
            });
          // MODAL WALA PRINT SUMMARY BUTTON (AJAX Approach for Auth Fix)
            $(document).on('click', '#printSummaryBtn', function() {
                let btn = $(this);
                let empId = btn.data('empid');
                let empType = btn.data('emptype');
                
                let date = $('#dateFilter').val() || '';
                let month = $('#monthFilter').val() || '';
                
                if(!empId) {
                    Swal.fire('Error', 'Please click on a telecaller name first to load their summary.', 'error');
                    return;
                }

                let originalHtml = btn.html();
                btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Printing...');

                // AJAX se request bhejenge taaki Auth Headers automatically chale jayein
                $.ajax({
                    url: apiPrefix + '/telecalling/allocations/summary/print',
                    type: 'GET',
                    data: {
                        emp_id: empId,
                        emp_type: empType,
                        date: date,
                        month: month
                    },
                    success: function(htmlResponse) {
                        let printWindow = window.open('', '_blank');
                        printWindow.document.write(htmlResponse);
                        printWindow.document.close();
                    },
                    error: function(xhr) {
                        Swal.fire('Error', 'Failed to generate summary print. Please try again.', 'error');
                    },
                    complete: function() {
                        btn.prop('disabled', false).html(originalHtml);
                    }
                });
            }); 
        });
    </script>
@endpush