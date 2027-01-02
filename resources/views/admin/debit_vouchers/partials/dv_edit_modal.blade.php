<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<style>
    #voucherModal .col-12,
    #voucherModal .col-md-6 {
        position: relative;
    }

    #voucherModal .select2.select2-container {
        width: 100% !important;
        max-width: 100% !important;
    }

    #voucherModal .select2.select2-container .select2-selection--single {
        height: 38px !important;
        border: 1px solid #ced4da;
        border-radius: 0.375rem;
        display: flex;
        align-items: center;
    }

    #voucherModal .select2-container--default .select2-selection--single .select2-selection__rendered {
        line-height: 36px;
        font-size: 13.5px;
    }

    #voucherModal .select2-container--default .select2-selection--single .select2-selection__arrow {
        height: 36px;
    }

    #voucherModal .select2-container.select2-container--open {
        z-index: 1095 !important;
    }

    #voucherModal .select2-container--open .select2-dropdown {
        z-index: 1095 !important;
        margin-top: 2px;
    }

    /* Strict Summary Guard: Normal employees aur non-DV privileged staff ke liye saari summaries hide */
    #voucherModal.dv-no-summary .dv-summary-restricted {
        display: none !important;
    }

    #voucherModal .tds-member-row .select2-container .select2-selection--single {
        height: 31px !important;
    }

    #voucherModal .tds-member-row .select2-container--default .select2-selection--single .select2-selection__rendered {
        line-height: 29px !important;
        font-size: 12.5px !important;
    }

    #voucherModal .tds-member-row .select2-container--default .select2-selection--single .select2-selection__arrow {
        height: 29px !important;
    }
</style>

{{-- Exact Debit Voucher Edit Modal --}}
<div class="modal fade dv-no-summary" id="voucherModal" tabindex="-1" aria-hidden="true" data-bs-backdrop="static"
    style="z-index: 1075;">
    <div class="modal-dialog modal-lg modal-dialog-scrollable modal-fullscreen-sm-down">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header bg-light border-bottom py-3">
                <h5 class="modal-title fw-bold text-primary mb-0" id="dvFullModalTitle">
                    <i class="fas fa-edit me-2"></i>Edit Debit Voucher
                </h5>
                <button type="button" class="btn-close shadow-none" data-bs-dismiss="modal"
                    aria-label="Close"></button>
            </div>
            <form id="dvFullEditForm" enctype="multipart/form-data" class="d-flex flex-column overflow-hidden">
                @csrf
                <div class="modal-body p-3 p-md-4" style="overflow-y: auto; position: relative;">
                    <div id="dvFullModalLoader" class="text-center py-4 d-none">
                        <div class="spinner-border text-primary" role="status"></div>
                        <div class="mt-2 small text-muted">Loading Debit Voucher details...</div>
                    </div>
                    <div id="dvFullModalError" class="alert alert-danger d-none py-2 px-3 small"></div>

                    <input type="hidden" id="v_id" name="id">
                    <div class="row g-3" id="dvFullModalFields">

                        <div class="col-12 col-md-6">
                            <label class="small fw-bold text-secondary mb-1">Select Company *</label>
                            <select class="form-select select2-dv-company" id="m_company_id" name="company_id" required>
                                <option value="">Select Company...</option>
                            </select>
                            <input type="hidden" id="hidden_company_id">
                        </div>

                        <div class="col-12 col-md-6">
                            <label class="small fw-bold text-secondary mb-1">Select Branch *</label>
                            <select class="form-select" id="m_branch_id" name="branch_id" required>
                                <option value="">Select Branch...</option>
                            </select>
                            <input type="hidden" id="hidden_branch_id">
                        </div>

                        <div class="col-6 col-md-3">
                            <label class="small fw-bold text-secondary mb-1">DV No *</label>
                            <input type="text" class="form-control fw-bold text-primary" id="m_dv_no"
                                name="dv_no" required>
                            <small id="dv_no_error" class="text-danger fw-bold mt-1" style="display:none;"><i
                                    class="fas fa-times-circle"></i> Already Taken</small>
                            <small id="dv_no_success" class="text-success fw-bold mt-1" style="display:none;"><i
                                    class="fas fa-check-circle"></i> Available</small>
                        </div>

                        <div class="col-6 col-md-3">
                            <label class="small fw-bold text-secondary mb-1">Date *</label>
                            <input type="date" class="form-control" id="m_voucher_date" name="voucher_date" required>
                        </div>

                        <div class="col-12 col-md-6">
                            <label class="small fw-bold text-secondary mb-1">Head of Account *</label>
                            <select class="form-select select2-dv-hoa" id="m_head_of_account" name="head_of_account"
                                required>
                                <option value="">Select Head of Account...</option>
                            </select>
                        </div>

                        <div class="col-12 col-md-6" id="childLedgerSection" style="display: none;">
                            <label class="small fw-bold text-info mb-1">Select Specific Ledger *</label>
                            <select class="form-select select2-dv-child" id="m_tbl_ledger_id" name="tbl_ledger_id">
                                <option value="">Select Ledger...</option>
                            </select>
                        </div>

                        <div class="col-12 col-md-6">
                            <label class="small fw-bold text-secondary mb-1">Paid To *</label>
                            <input list="paidToList" class="form-control" id="m_paid_to" name="paid_to"
                                placeholder="Search Name..." autocomplete="off" required>
                            <datalist id="paidToList"></datalist>
                        </div>

                        {{-- Treated As --}}
                        <div id="treatedAsSection" class="col-12 mt-1" style="display: none;">
                            <div class="p-2 px-3 bg-light border rounded-3">
                                <label class="small fw-bold text-secondary d-block mb-2">
                                    <i class="fas fa-user-tag text-primary me-1"></i> This person should be treated as:
                                </label>
                                <div class="d-flex flex-wrap gap-1">
                                    @foreach (['employee' => 'Employee', 'member' => 'Member', 'vendor' => 'Vendor', 'landowner' => 'Landowner', 'agent' => 'Agent', 'customer' => 'Customer', 'ceo' => 'CEO', 'director' => 'Director'] as $rKey => $rLabel)
                                        <input type="radio" class="btn-check treated-as-radio" name="treated_as"
                                            id="treat_{{ $rKey }}" value="{{ $rKey }}"
                                            autocomplete="off">
                                        <label
                                            class="btn btn-sm btn-outline-primary rounded-pill px-3 py-1 fw-semibold"
                                            for="treat_{{ $rKey }}"
                                            style="font-size: 12px;">{{ $rLabel }}</label>
                                    @endforeach
                                </div>
                            </div>
                        </div>

                        {{-- Member Commission / Advance / Site Visit / TDS Section --}}
                        <div id="memberPaymentSection"
                            class="col-12 mb-1 bg-light p-3 rounded-3 border border-success" style="display: none;">
                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                                <h6 class="fw-bold text-success mb-0"><i class="fas fa-users me-1"></i> Associate
                                    Member Payment</h6>
                                <div class="btn-group btn-group-sm" role="group" id="memberCommAdvToggle">
                                    <input type="radio" class="btn-check member-mode-radio"
                                        name="member_payment_mode_ui" id="mm_commission" value="commission"
                                        autocomplete="off">
                                    <label class="btn btn-outline-success fw-bold"
                                        for="mm_commission">Commission</label>
                                    <input type="radio" class="btn-check member-mode-radio"
                                        name="member_payment_mode_ui" id="mm_advance" value="advance"
                                        autocomplete="off">
                                    <label class="btn btn-outline-danger fw-bold" for="mm_advance">Advance</label>
                                </div>
                                <span class="badge bg-info text-dark fw-bold" id="memberSvBadge"
                                    style="display: none;">Site Visit (No TDS)</span>
                                <span class="badge bg-warning text-dark fw-bold" id="memberTdsBadge"
                                    style="display: none;">TDS Payment</span>
                            </div>

                            <input type="hidden" id="m_member_payment_mode" name="member_payment_mode"
                                value="">

                            <div class="row text-center bg-white rounded-3 shadow-sm p-2 border mx-0 mb-2 dv-summary-restricted"
                                id="memberCommSummaryBox">
                                <div class="col-4"><small class="text-muted fw-bold d-block">Total Comm.</small><span
                                        class="fw-bold text-dark small" id="disp_mem_comm_earned">₹0.00</span></div>
                                <div class="col-4 border-start border-end"><small
                                        class="text-muted fw-bold d-block">Paid</small><span
                                        class="fw-bold text-success small" id="disp_mem_comm_paid">₹0.00</span></div>
                                <div class="col-4"><small class="text-muted fw-bold d-block">Remaining</small><span
                                        class="fw-bold text-primary small" id="disp_mem_comm_rem">₹0.00</span></div>
                            </div>

                            <div class="row text-center bg-white rounded-3 shadow-sm p-2 border mx-0 mb-2 dv-summary-restricted"
                                id="memberAdvSummaryBox">
                                <div class="col-4"><small class="text-muted fw-bold d-block">Advance</small><span
                                        class="fw-bold text-dark small" id="disp_mem_adv_total">₹0.00</span></div>
                                <div class="col-4 border-start border-end"><small
                                        class="text-muted fw-bold d-block">Repaid</small><span
                                        class="fw-bold text-success small" id="disp_mem_adv_paid">₹0.00</span></div>
                                <div class="col-4"><small class="text-muted fw-bold d-block">Remaining</small><span
                                        class="fw-bold text-danger small" id="disp_mem_adv_rem">₹0.00</span></div>
                            </div>

                            <div id="memberCommissionInputs" class="row g-2 align-items-end mt-1"
                                style="display: none;">
                                <div class="col-12 col-md-5">
                                    <label class="small fw-bold text-danger">Advance Cut (₹) <span
                                            class="text-muted fw-normal">(No TDS)</span></label>
                                    <input type="number" step="0.01" min="0"
                                        class="form-control form-control-sm border-danger text-danger fw-bold"
                                        id="m_member_advance_cut" name="member_advance_cut" placeholder="0.00">
                                </div>
                                <div class="col-12 col-md-7">
                                    <div
                                        class="bg-white border rounded-2 px-2 py-1 small d-flex flex-wrap justify-content-between gap-2">
                                        <span>Settled: <strong class="text-primary"
                                                id="disp_mem_settled">₹0.00</strong></span>
                                        <span>TDS (<span id="disp_mem_tds_pct">0</span>%): <strong
                                                class="text-warning-emphasis"
                                                id="disp_mem_tds_amt">₹0.00</strong></span>
                                        <span>Gross: <strong class="text-dark"
                                                id="disp_mem_gross">₹0.00</strong></span>
                                    </div>
                                </div>
                            </div>

                            <div id="memberTdsBox"
                                class="row text-center bg-white rounded-3 shadow-sm p-2 border border-warning mx-0 dv-summary-restricted"
                                style="display: none;">
                                <div class="col-4"><small class="text-muted fw-bold d-block">Total TDS</small><span
                                        class="fw-bold text-dark small" id="disp_mem_tds_total">₹0.00</span></div>
                                <div class="col-4 border-start border-end"><small
                                        class="text-muted fw-bold d-block">Paid TDS</small><span
                                        class="fw-bold text-success small" id="disp_mem_tds_paid">₹0.00</span></div>
                                <div class="col-4"><small class="text-muted fw-bold d-block">Remaining
                                        TDS</small><span class="fw-bold text-danger small"
                                        id="disp_mem_tds_rem">₹0.00</span></div>
                            </div>
                        </div>

                        {{-- Vendor / Non-Member TDS Multi-Member Distribution Section --}}
                        <input type="hidden" id="paid_tds_member_submitted" name="paid_tds_member_submitted"
                            value="0" disabled>
                        <div id="tdsMemberSplitSection"
                            class="col-12 mb-1 bg-light p-3 rounded-3 border border-warning" style="display: none;">
                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                                <h6 class="fw-bold text-warning-emphasis mb-0">
                                    <i class="fas fa-percentage me-1"></i> Member-wise TDS Paid Split
                                </h6>
                                <div class="d-flex align-items-center gap-2 small">
                                    <span class="badge bg-dark text-warning" id="tdsSplitTotalBadge">Split Total:
                                        ₹0.00</span>
                                    <span class="badge bg-secondary-subtle text-dark border" id="tdsSplitMatchBadge"
                                        style="display: none;"></span>
                                </div>
                            </div>
                            <div id="tdsMemberRowsContainer"></div>
                            <small class="text-muted d-block mt-1" style="font-size: 11px;">
                                <i class="fas fa-info-circle text-warning me-1"></i>
                                Ek baar select kiya hua member agli row mein dobara nahi dikhega.
                            </small>
                        </div>

                        {{-- Customer Payment Refund Penalty / Fine Section --}}
                        <input type="hidden" name="refund_penalty_submitted" value="1">
                        <div id="customerRefundPenaltySection"
                            class="col-12 mb-1 bg-light p-3 rounded-3 border border-danger" style="display: none;">
                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                                <h6 class="fw-bold text-danger mb-0">
                                    <i class="fas fa-exclamation-triangle me-1"></i> Customer Refund Penalty / Fine
                                </h6>
                                <div class="form-check form-switch mb-0">
                                    <input class="form-check-input" type="checkbox" id="toggle_refund_penalty"
                                        name="has_refund_penalty" value="1">
                                    <label class="form-check-label small fw-bold text-dark"
                                        for="toggle_refund_penalty">Any Penalty / Fine?</label>
                                </div>
                            </div>
                            <div id="refundPenaltyFields" class="row g-2 mt-2" style="display: none;">
                                <div class="col-6">
                                    <label class="small fw-bold text-secondary mb-1">Penalty (%)</label>
                                    <input type="number" step="0.01" min="0" max="100"
                                        class="form-control form-control-sm border-danger" id="m_penalty_percent"
                                        name="penalty_percent" placeholder="Enter Penalty %">
                                </div>
                                <div class="col-6">
                                    <label class="small fw-bold text-secondary mb-1">Penalty Amount (₹)</label>
                                    <input type="number" step="0.01" min="0"
                                        class="form-control form-control-sm border-danger fw-bold text-danger"
                                        id="m_penalty_amount" name="penalty_amount"
                                        placeholder="Enter Penalty Amount">
                                </div>
                            </div>
                        </div>

                        <div class="col-12 col-md-4">
                            <label class="small fw-bold text-secondary mb-1">Amount *</label>
                            <input type="number" step="0.01" class="form-control fw-bold" id="m_amount"
                                name="amount" required>
                        </div>
                        <div class="col-12 col-md-8">
                            <label class="small fw-bold text-secondary mb-1">Amount in Words</label>
                            <input type="text" class="form-control bg-light" id="m_amount_words"
                                name="amount_words" readonly>
                        </div>

                        <div class="col-12">
                            <label class="small fw-bold text-secondary mb-1">Payment Mode</label>
                            <select class="form-select border-primary fw-bold" id="m_payment_mode"
                                name="payment_mode">
                                <option value="Cash">Cash</option>
                                <option value="Bank Transfer">Bank Transfer</option>
                            </select>
                        </div>

                        <div id="bankTransferSection" style="display: none;"
                            class="col-12 mt-2 bg-info-subtle p-3 rounded-3 border border-info">
                            <h6 class="fw-bold text-primary mb-2"><i class="fas fa-university me-1"></i> Receiver's
                                Bank Details</h6>
                            <div class="row g-2">
                                <div class="col-12 col-md-6">
                                    <label class="small fw-bold">Bank Name</label>
                                    <input type="text" class="form-control form-control-sm bg-white"
                                        id="bt_bank_name" name="bank_name">
                                </div>
                                <div class="col-12 col-md-6">
                                    <label class="small fw-bold">Account No.</label>
                                    <input type="text" class="form-control form-control-sm bg-white"
                                        id="bt_account_no" name="account_no">
                                </div>
                                <div class="col-6 col-md-4">
                                    <label class="small fw-bold">IFSC Code</label>
                                    <input type="text" class="form-control form-control-sm bg-white"
                                        id="bt_ifsc_code" name="ifsc_code">
                                </div>
                                <div class="col-6 col-md-4">
                                    <label class="small fw-bold">Branch</label>
                                    <input type="text" class="form-control form-control-sm bg-white"
                                        id="bt_branch" name="bank_branch">
                                </div>
                                <div class="col-12 col-md-4">
                                    <label class="small fw-bold">A/c Type</label>
                                    <input type="text" class="form-control form-control-sm bg-white"
                                        id="bt_account_type" name="account_type">
                                </div>
                            </div>
                            <hr class="my-2 border-info">
                            <h6 class="fw-bold text-primary mb-2 mt-0"><i class="fas fa-exchange-alt me-1"></i>
                                Transaction Details</h6>
                            <div class="row g-2">
                                <div class="col-12 col-md-6">
                                    <label class="small fw-bold">Sender's Bank (Company Bank)</label>
                                    <input list="senderBankList" class="form-control form-control-sm"
                                        id="bt_sender_bank" name="sender_bank" autocomplete="off">
                                    <datalist id="senderBankList"></datalist>
                                </div>
                                <div class="col-12 col-md-6">
                                    <label class="small fw-bold">Tr. Type</label>
                                    <select class="form-select form-select-sm" id="bt_type" name="type">
                                        <option value="NEFT/RTGS">NEFT/RTGS</option>
                                        <option value="IMPS/UPI">IMPS/UPI</option>
                                        <option value="DEMAND DRAFT(DD)">DEMAND DRAFT(DD)</option>
                                        <option value="CHEQUE">CHEQUE</option>
                                    </select>
                                </div>
                                <div class="col-6">
                                    <label class="small fw-bold" id="lbl_bt_tr_id">Tr. ID / UTR No.</label>
                                    <input type="text" class="form-control form-control-sm" id="bt_utr"
                                        name="transaction_id">
                                </div>
                                <div class="col-6">
                                    <label class="small fw-bold" id="lbl_bt_tr_date">Tr. Date</label>
                                    <input type="date" class="form-control form-control-sm" id="bt_date"
                                        name="bank_date">
                                </div>
                            </div>
                        </div>

                        <div class="col-12 mt-2">
                            <label class="form-label small fw-bold text-secondary mb-1">Narration / Detailed
                                Description *</label>
                            <textarea class="form-control" id="m_narration" name="narration" rows="3" required></textarea>
                            <div class="d-flex justify-content-end mt-1">
                                <small class="fw-bold text-muted" style="font-size: 11px;">Characters: <span
                                        id="char_count" class="text-primary">0</span></small>
                            </div>
                        </div>

                        <div class="col-12 col-md-6">
                            <label class="small fw-bold text-secondary mb-1">Approved By</label>
                            <select class="form-select" id="m_approved_by" name="approved_by">
                                <option value="">Select Approver...</option>
                            </select>
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="small fw-bold text-secondary mb-1">Authorized Signatory</label>
                            <select class="form-select" id="m_authorized_signatory" name="authorized_signatory">
                                <option value="">Select Signatory...</option>
                            </select>
                        </div>

                        <div class="col-12 mt-2">
                            <label class="small fw-bold text-secondary mb-1 d-block">
                                <i class="fas fa-paperclip me-1"></i> Attach Additional Proof (Optional)
                            </label>
                            <input type="file" class="form-control form-control-sm" id="m_proofs"
                                name="proofs[]" multiple accept="image/*,.pdf,.doc,.docx,.xls,.xlsx,.csv">
                        </div>

                    </div>
                </div>
                <div class="modal-footer bg-light border-top py-2 px-3">
                    <button type="button" class="btn btn-secondary btn-sm px-3 fw-semibold"
                        data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary btn-sm px-4 fw-semibold" id="dvFullSaveBtn">Update
                        Voucher</button>
                </div>
            </form>
        </div>
    </div>
</div>

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    <script>
        (function($) {
            'use strict';

            let dvEditCallback = null;
            let dvEditPreselect = null;
            let dvModalInitialized = false;

            function getDvToken() {
                return localStorage.getItem('admin_token') ||
                    localStorage.getItem('emp_token') ||
                    localStorage.getItem('token') ||
                    sessionStorage.getItem('token') ||
                    '';
            }

            function dvAuthHeaders() {
                const t = getDvToken();
                return t ? {
                    'Authorization': 'Bearer ' + t,
                    'Accept': 'application/json'
                } : {
                    'Accept': 'application/json'
                };
            }

            function setDvFullSummaryVisibility(canView) {
                $('#voucherModal').toggleClass('dv-no-summary', !Boolean(canView));
            }

            function dvConvertToWords(amount) {
                if (!amount || amount == 0) {
                    $('#m_amount_words').val('');
                    return;
                }
                const a = ['', 'One ', 'Two ', 'Three ', 'Four ', 'Five ', 'Six ', 'Seven ', 'Eight ', 'Nine ', 'Ten ',
                    'Eleven ', 'Twelve ', 'Thirteen ', 'Fourteen ', 'Fifteen ', 'Sixteen ', 'Seventeen ',
                    'Eighteen ', 'Nineteen '
                ];
                const b = ['', '', 'Twenty', 'Thirty', 'Forty', 'Fifty', 'Sixty', 'Seventy', 'Eighty', 'Ninety'];
                let num = Math.floor(amount).toString();
                if (num.length > 9) return;
                let n = ('000000000' + num).substr(-9).match(/^(\d{2})(\d{2})(\d{2})(\d{1})(\d{2})$/);
                if (!n) return;
                let str = '';
                str += (n[1] != 0) ? (a[Number(n[1])] || b[n[1][0]] + ' ' + a[n[1][1]]) + 'Crore ' : '';
                str += (n[2] != 0) ? (a[Number(n[2])] || b[n[2][0]] + ' ' + a[n[2][1]]) + 'Lakh ' : '';
                str += (n[3] != 0) ? (a[Number(n[3])] || b[n[3][0]] + ' ' + a[n[3][1]]) + 'Thousand ' : '';
                str += (n[4] != 0) ? (a[Number(n[4])] || b[n[4][0]] + ' ' + a[n[4][1]]) + 'Hundred ' : '';
                str += (n[5] != 0) ? ((str != '') ? 'and ' : '') + (a[Number(n[5])] || b[n[5][0]] + ' ' + a[n[5][1]]) :
                    '';
                $('#m_amount_words').val(str + 'Rupees Only');
            }

            function toggleDvBankFields() {
                const isBank = $('#m_payment_mode').val() === 'Bank Transfer';
                $('#bankTransferSection').toggle(isBank);
                $('#bankTransferSection input, #bankTransferSection select').prop('disabled', !isBank);
                if (isBank) {
                    const companyId = $('#hidden_company_id').val() || $('#m_company_id').val() || '';
                    const branchId = $('#hidden_branch_id').val() || $('#m_branch_id').val() || 'HO';
                    if (!companyId) {
                        $('#senderBankList').html('');
                        return;
                    }
                    $.ajax({
                        url: '/api/v1/get-sender-bank',
                        headers: dvAuthHeaders(),
                        data: {
                            company_id: companyId,
                            branch_id: branchId
                        },
                        success: function(res) {
                            if (res && res.status === 'success' && Array.isArray(res.data)) {
                                let opts = '';
                                res.data.forEach(i => opts += `<option value="${i.display_name}">`);
                                $('#senderBankList').html(opts);
                            } else {
                                $('#senderBankList').html('');
                            }
                        },
                        error: function() {
                            $('#senderBankList').html('');
                        }
                    });
                }
            }

            // ============================================================
            // VENDOR / NON-MEMBER TDS MULTI-MEMBER SELECT2 ENGINE
            // ============================================================
            function updateTdsSplitTotal() {
                let sum = 0;
                $('#tdsMemberRowsContainer .tds-member-amount').each(function() {
                    let v = parseFloat($(this).val()) || 0;
                    if (v > 0) sum += v;
                });
                $('#tdsSplitTotalBadge').text('Split Total: ₹' + sum.toFixed(2));

                let dvAmt = parseFloat($('#m_amount').val()) || 0;
                let $match = $('#tdsSplitMatchBadge');
                if (dvAmt > 0 && sum > 0) {
                    let diff = dvAmt - sum;
                    if (Math.abs(diff) <= 0.01) {
                        $match.attr('class', 'badge bg-success-subtle text-success border border-success')
                            .text('Matches DV Amt').show();
                    } else {
                        $match.attr('class', 'badge bg-danger-subtle text-danger border border-danger')
                            .text('Diff: ₹' + diff.toFixed(2)).show();
                    }
                } else {
                    $match.hide();
                }
            }

            function refreshTdsMemberButtons() {
                let $rows = $('#tdsMemberRowsContainer .tds-member-row');
                $rows.each(function(idx) {
                    let $btnWrap = $(this).find('.tds-row-actions');
                    if (idx === 0) {
                        $btnWrap.html(
                            '<button type="button" class="btn btn-sm btn-success btn-add-tds-member px-2" title="Add Member Row">' +
                            '<i class="fas fa-plus"></i></button>'
                        );
                    } else {
                        $btnWrap.html(
                            '<button type="button" class="btn btn-sm btn-success btn-add-tds-member px-2" title="Add Member Row">' +
                            '<i class="fas fa-plus"></i></button>' +
                            '<button type="button" class="btn btn-sm btn-danger btn-remove-tds-member px-2" title="Remove Row">' +
                            '<i class="fas fa-minus"></i></button>'
                        );
                    }
                });
            }

            function clearTdsMemberRows() {
                $('#tdsMemberRowsContainer .tds-member-select').each(function() {
                    if ($(this).hasClass('select2-hidden-accessible')) {
                        $(this).select2('destroy');
                    }
                });
                $('#tdsMemberRowsContainer').empty();
                updateTdsSplitTotal();
            }

            function addTdsMemberRow(memberId = '', memberText = '', tdsAmount = '') {
                let safeAmt = (tdsAmount !== '' && tdsAmount !== null && tdsAmount !== undefined && Number(tdsAmount) >
                        0) ?
                    Number(tdsAmount) :
                    '';

                let $row = $(`
                    <div class="row g-2 align-items-center mb-2 tds-member-row">
                        <div class="col-12 col-md-6">
                            <select class="form-select form-select-sm tds-member-select" name="tds_member_ids[]" style="width: 100%;">
                                <option value=""></option>
                            </select>
                        </div>
                        <div class="col-8 col-md-4">
                            <input type="number" step="0.01" min="0"
                                class="form-control form-control-sm tds-member-amount"
                                name="tds_member_amounts[]"
                                placeholder="Enter TDS Amount"
                                value="${safeAmt}">
                        </div>
                        <div class="col-4 col-md-2 d-flex justify-content-end gap-1 tds-row-actions"></div>
                    </div>
                `);

                $('#tdsMemberRowsContainer').append($row);
                refreshTdsMemberButtons();

                let $select = $row.find('.tds-member-select');
                $select.select2({
                    dropdownParent: $select.parent().css('position', 'relative'),
                    placeholder: 'Search Member (Name / ID)...',
                    allowClear: true,
                    width: '100%',
                    ajax: {
                        url: '/api/v1/debit_vouchers/search-tds-members',
                        dataType: 'json',
                        delay: 250,
                        headers: dvAuthHeaders(),
                        cache: false,
                        data: function(params) {
                            let excludeIds = [];
                            $('#tdsMemberRowsContainer .tds-member-select').each(function() {
                                if (this !== $select[0]) {
                                    let v = $(this).val();
                                    if (v) excludeIds.push(String(v).trim());
                                }
                            });
                            return {
                                q: (params.term || '').trim(),
                                company_id: $('#hidden_company_id').val() || '',
                                exclude_ids: excludeIds.join(',')
                            };
                        },
                        processResults: function(res) {
                            return {
                                results: (res && Array.isArray(res.results)) ? res.results : []
                            };
                        }
                    }
                });

                if (memberId) {
                    let opt = new Option(memberText || memberId, memberId, true, true);
                    $select.append(opt).trigger('change');
                }

                $select.on('select2:select', function(e) {
                    let picked = String((e.params && e.params.data && e.params.data.id) || '').trim();
                    if (!picked) return;
                    let duplicateFound = false;
                    $('#tdsMemberRowsContainer .tds-member-select').each(function() {
                        if (this !== $select[0] && String($(this).val() || '').trim() === picked) {
                            duplicateFound = true;
                        }
                    });
                    if (duplicateFound) {
                        $select.val(null).trigger('change');
                        if (typeof Swal !== 'undefined') {
                            Swal.fire('Duplicate Member', 'Ye member pehle hi select ho chuka hai.', 'warning');
                        }
                    }
                });

                updateTdsSplitTotal();
            }

            function syncTdsMemberSplitSection() {
                let parentLedger = $('#m_head_of_account').val() || '';
                let childLedger = $('#m_tbl_ledger_id option:selected').text() || '';
                if (childLedger === 'Select Ledger...') childLedger = '';
                let paidTo = ($('#m_paid_to').val() || '').trim();
                let combinedLedger = (parentLedger + ' ' + childLedger).toLowerCase();

                let tagMatch = paidTo.match(/\[(.*?)\]/);
                let defaultTag = tagMatch ? tagMatch[1].toLowerCase().trim() : '';
                let treatedAs = ($('input[name="treated_as"]:checked').val() || defaultTag || '').toLowerCase();

                let isTdsLedger = combinedLedger.includes('tds') || combinedLedger.includes('t.d.s');
                let hadSavedTdsRows = Boolean(
                    dvEditPreselect &&
                    Array.isArray(dvEditPreselect.paid_tds_member_rows) &&
                    dvEditPreselect.paid_tds_member_rows.length > 0
                );

                let showSplit = Boolean(paidTo && isTdsLedger && treatedAs !== 'member');

                if (showSplit) {
                    $('#paid_tds_member_submitted').val('1').prop('disabled', false);
                    if (!$('#tdsMemberSplitSection').is(':visible')) {
                        $('#tdsMemberSplitSection').fadeIn(150);
                    }
                    if ($('#tdsMemberRowsContainer .tds-member-row').length === 0) {
                        let preRows = hadSavedTdsRows ? dvEditPreselect.paid_tds_member_rows : [];
                        if (preRows.length > 0) {
                            preRows.forEach(r => addTdsMemberRow(r.member_id, r.member_text, r.tds_amount));
                        } else {
                            addTdsMemberRow();
                        }
                    }
                    updateTdsSplitTotal();
                } else {
                    $('#tdsMemberSplitSection').hide();
                    if ((treatedAs === 'member' && isTdsLedger) || hadSavedTdsRows) {
                        $('#paid_tds_member_submitted').val('1').prop('disabled', false);
                    } else {
                        $('#paid_tds_member_submitted').val('0').prop('disabled', true);
                    }
                    clearTdsMemberRows();
                }
            }

            function syncCustomerRefundPenaltySection() {
                let parentLedger = $('#m_head_of_account').val() || '';
                let childLedger = $('#m_tbl_ledger_id option:selected').text() || '';
                if (childLedger === 'Select Ledger...') childLedger = '';
                let paidTo = ($('#m_paid_to').val() || '').trim();
                let combinedLedger = (parentLedger + ' ' + childLedger).toLowerCase();

                let tagMatch = paidTo.match(/\[(.*?)\]/);
                let defaultTag = tagMatch ? tagMatch[1].toLowerCase().trim() : '';
                let treatedAs = ($('input[name="treated_as"]:checked').val() || defaultTag || '').toLowerCase();

                let isRefundLedger = combinedLedger.includes('refund');
                let hasSavedPenalty = Boolean(
                    dvEditPreselect &&
                    ((dvEditPreselect.penalty_percent !== null && dvEditPreselect.penalty_percent !== '') ||
                        (dvEditPreselect.penalty_amount !== null && dvEditPreselect.penalty_amount !== ''))
                );

                if ((isRefundLedger && (!paidTo || treatedAs === 'customer')) ||
                    (hasSavedPenalty && (!paidTo || treatedAs === 'customer'))) {
                    $('#customerRefundPenaltySection').fadeIn(150);
                } else {
                    $('#customerRefundPenaltySection').hide();
                    $('#toggle_refund_penalty').prop('checked', false);
                    $('#refundPenaltyFields').hide();
                    $('#m_penalty_percent, #m_penalty_amount').val('');
                }
            }

            function updateDvMemberMath() {
                if (!$('#memberPaymentSection').is(':visible')) return;
                let s = $('#memberPaymentSection').data('stats') || {};
                let mode = $('#m_member_payment_mode').val() || '';
                let amount = parseFloat($('#m_amount').val()) || 0;
                let advCut = parseFloat($('#m_member_advance_cut').val()) || 0;
                let tdsPct = parseFloat(s.tds_percent) || 0;

                if (mode === 'tds') {
                    let tdsTotal = parseFloat(s.tds_total) || 0;
                    let basePaid = parseFloat(s.tds_paid) || 0;
                    if (dvEditPreselect && dvEditPreselect.member_payment_mode === 'tds') {
                        basePaid = Math.max(0, basePaid - (dvEditPreselect.amount || 0));
                    }
                    let newPaid = basePaid + amount;
                    $('#disp_mem_tds_total').text('₹' + tdsTotal.toFixed(2));
                    $('#disp_mem_tds_paid').text('₹' + newPaid.toFixed(2));
                    $('#disp_mem_tds_rem').text('₹' + (tdsTotal - newPaid).toFixed(2));
                    return;
                }

                let baseCommEarned = parseFloat(s.commission_earned) || 0;
                let baseCommPaid = parseFloat(s.commission_paid) || 0;
                let baseCommRem = parseFloat(s.commission_remaining) || 0;
                let baseAdvTotal = parseFloat(s.advance_total) || 0;
                let baseAdvPaid = parseFloat(s.advance_repaid) || 0;
                let baseAdvRem = parseFloat(s.advance_remaining) || 0;

                if (dvEditPreselect && dvEditPreselect.member_payment_mode === 'commission') {
                    let oldSettled = (dvEditPreselect.amount || 0);
                    baseCommPaid = Math.max(0, baseCommPaid - oldSettled);
                    baseCommRem += oldSettled;
                }

                let gross = (tdsPct > 0 && tdsPct < 100 && amount > 0) ? (amount * 100) / (100 - tdsPct) : amount;
                let tdsAmt = gross - amount;
                let settled = amount + advCut;

                $('#disp_mem_settled').text('₹' + settled.toFixed(2));
                $('#disp_mem_tds_pct').text(tdsPct);
                $('#disp_mem_tds_amt').text('₹' + tdsAmt.toFixed(2));
                $('#disp_mem_gross').text('₹' + gross.toFixed(2));
                $('#disp_mem_comm_earned').text('₹' + baseCommEarned.toFixed(2));
                $('#disp_mem_comm_paid').text('₹' + (baseCommPaid + settled).toFixed(2));
                $('#disp_mem_comm_rem').text('₹' + (baseCommRem - settled).toFixed(2));
                $('#disp_mem_adv_total').text('₹' + baseAdvTotal.toFixed(2));
                $('#disp_mem_adv_paid').text('₹' + (baseAdvPaid + advCut).toFixed(2));
                $('#disp_mem_adv_rem').text('₹' + (baseAdvRem - advCut).toFixed(2));
            }

            function initDvFullModalOnce() {
                if (dvModalInitialized) return;
                dvModalInitialized = true;

                function pinModalSelect2Below($sel) {
                    let inst = $sel.data('select2');
                    if (!inst || !inst.$container) return;

                    let $box = inst.$container;
                    let $ddCont = (inst.dropdown && inst.dropdown.$dropdownContainer) ?
                        inst.dropdown.$dropdownContainer :
                        $sel.parent().children('.select2-container--open').not($box).first();
                    let $dd = (inst.dropdown && inst.dropdown.$dropdown) ?
                        inst.dropdown.$dropdown :
                        $ddCont.find('.select2-dropdown').first();

                    if (!$ddCont.length || !$dd.length) return;

                    let pos = $box.position();
                    let boxW = Math.round($box.outerWidth());
                    let boxH = Math.round($box.outerHeight());

                    $ddCont.css({
                        position: 'absolute',
                        top: Math.round(pos.top + boxH) + 'px',
                        left: Math.round(pos.left) + 'px',
                        width: boxW + 'px',
                        zIndex: 1095
                    });

                    $dd.removeClass('select2-dropdown--above')
                        .addClass('select2-dropdown--below')
                        .css({
                            width: boxW + 'px',
                            minWidth: boxW + 'px'
                        });
                }

                $('#voucherModal').on('select2:open', 'select', function() {
                    let $sel = $(this);
                    let inst = $sel.data('select2');
                    $sel.parent().css('z-index', 1090);

                    if (inst && inst.dropdown && typeof inst.dropdown._positionDropdown === 'function' && !inst
                        ._dvPinPatched) {
                        inst._dvPinPatched = true;
                        let origPos = inst.dropdown._positionDropdown.bind(inst.dropdown);
                        inst.dropdown._positionDropdown = function() {
                            origPos();
                            pinModalSelect2Below($sel);
                        };
                    }

                    pinModalSelect2Below($sel);
                    setTimeout(() => pinModalSelect2Below($sel), 0);
                }).on('select2:close', 'select', function() {
                    $(this).parent().css('z-index', '');
                });

                $('.select2-dv-company').select2({
                    dropdownParent: $('.select2-dv-company').parent().css('position', 'relative'),
                    width: '100%'
                });
                $('.select2-dv-child').select2({
                    dropdownParent: $('.select2-dv-child').parent().css('position', 'relative'),
                    width: '100%',
                    allowClear: true
                });
                $('.select2-dv-hoa').select2({
                    dropdownParent: $('.select2-dv-hoa').parent().css('position', 'relative'),
                    width: '100%',
                    allowClear: true,
                    ajax: {
                        url: '/api/v1/debit_vouchers/search-ledgers',
                        dataType: 'json',
                        delay: 200,
                        headers: dvAuthHeaders(),
                        data: p => ({
                            q: (p.term || '').trim(),
                            company_id: $('#hidden_company_id').val(),
                            branch_id: $('#hidden_branch_id').val()
                        }),
                        processResults: res => ({
                            results: (res.data || []).map(l => ({
                                id: `${l.ledger_name} (${l.ledger_code})`,
                                text: `${l.ledger_name} (${l.ledger_code})`
                            }))
                        })
                    }
                });

                $('#m_head_of_account').on('change select2:select', function() {
                    let hoaVal = $(this).val() || '';
                    let match = hoaVal.match(/\(([^()]+)\)$/);
                    let parentCode = match ? match[1].trim() : hoaVal.trim();
                    if (!parentCode) {
                        $('#childLedgerSection').hide();
                        $('#m_tbl_ledger_id').html('<option value="">Select Ledger...</option>').val('')
                            .trigger('change.select2');
                        syncTdsMemberSplitSection();
                        return;
                    }
                    $.ajax({
                        url: '/api/v1/debit_vouchers/get-child-ledgers',
                        type: 'GET',
                        headers: dvAuthHeaders(),
                        data: {
                            parent_code: parentCode
                        },
                        success: function(res) {
                            let opts = '<option value="">Select Ledger...</option>';
                            if (res && res.status === 'success' && Array.isArray(res.data) && res
                                .data
                                .length > 0) {
                                res.data.forEach(c => opts +=
                                    `<option value="${c.id}">${c.ledger_name} (${c.ledger_code})</option>`
                                );
                                $('#childLedgerSection').show();
                                $('#m_tbl_ledger_id').html(opts).val('').trigger('change.select2');
                            } else {
                                $('#childLedgerSection').hide();
                                $('#m_tbl_ledger_id').html(opts).val('').trigger('change.select2');
                            }
                            syncTdsMemberSplitSection();
                        }
                    });
                });

                $('#m_tbl_ledger_id').on('change select2:select', function() {
                    syncTdsMemberSplitSection();
                    syncCustomerRefundPenaltySection();
                });
                $('#m_paid_to').on('input change', function() {
                    syncTdsMemberSplitSection();
                    syncCustomerRefundPenaltySection();
                });
                $('.treated-as-radio').on('change', function() {
                    let isMem = $(this).val() === 'member';
                    if (!isMem) $('#memberPaymentSection').hide();
                    syncTdsMemberSplitSection();
                    syncCustomerRefundPenaltySection();
                });
                $('#toggle_refund_penalty').on('change', function() {
                    if ($(this).is(':checked')) {
                        $('#refundPenaltyFields').slideDown(150);
                    } else {
                        $('#refundPenaltyFields').slideUp(150);
                        $('#m_penalty_percent, #m_penalty_amount').val('');
                    }
                });

                $(document).on('click', '#tdsMemberRowsContainer .btn-add-tds-member', function() {
                    addTdsMemberRow();
                });
                $(document).on('click', '#tdsMemberRowsContainer .btn-remove-tds-member', function() {
                    let $row = $(this).closest('.tds-member-row');
                    let $sel = $row.find('.tds-member-select');
                    if ($sel.hasClass('select2-hidden-accessible')) $sel.select2('destroy');
                    $row.remove();
                    refreshTdsMemberButtons();
                    updateTdsSplitTotal();
                });
                $(document).on('input', '#tdsMemberRowsContainer .tds-member-amount', updateTdsSplitTotal);

                $('#m_branch_id').on('change', function() {
                    $('#hidden_branch_id').val($(this).val() || 'HO');
                    $('#senderBankList').html('');
                    if ($('#m_payment_mode').val() === 'Bank Transfer') {
                        toggleDvBankFields();
                    }
                });

                $('#m_payment_mode').on('change', toggleDvBankFields);
                $('#m_amount, #m_member_advance_cut').on('input', function() {
                    dvConvertToWords($('#m_amount').val());
                    updateDvMemberMath();
                    updateTdsSplitTotal();
                });
                $('#m_narration').on('input', function() {
                    $('#char_count').text($(this).val().length);
                });
                $('#bt_type').on('change', function() {
                    const isChq = ($(this).val() || '').toUpperCase() === 'CHEQUE';
                    $('#lbl_bt_tr_id').text(isChq ? 'Cheque No.' : 'Tr. ID / UTR No.');
                    $('#lbl_bt_tr_date').text(isChq ? 'Cheque Date' : 'Tr. Date');
                });
                $('.member-mode-radio').on('change', function() {
                    const m = $(this).val();
                    $('#m_member_payment_mode').val(m);
                    $('#memberCommissionInputs').toggle(m === 'commission');
                    updateDvMemberMath();
                });

                $('#dvFullEditForm').on('submit', function(e) {
                    e.preventDefault();
                    const id = $('#v_id').val();
                    const $btn = $('#dvFullSaveBtn');
                    $('#dvFullModalError').addClass('d-none').text('');

                    let fd = new FormData(this);
                    fd.set('company_id', $('#hidden_company_id').val());
                    fd.set('branch_id', $('#hidden_branch_id').val());
                    fd.append('_method', 'PUT');

                    $btn.prop('disabled', true).html(
                        '<span class="spinner-border spinner-border-sm me-1"></span>Updating...');
                    $.ajax({
                        url: `/api/v1/debit_vouchers/${id}`,
                        type: 'POST',
                        headers: dvAuthHeaders(),
                        data: fd,
                        processData: false,
                        contentType: false,
                        success: function(res) {
                            if (res && res.status === 'success') {
                                bootstrap.Modal.getOrCreateInstance(document.getElementById(
                                    'voucherModal')).hide();
                                if (typeof Swal !== 'undefined') Swal.fire('Updated!', res
                                    .message || 'Voucher updated.', 'success');
                                if (typeof dvEditCallback === 'function') dvEditCallback();
                            } else {
                                $('#dvFullModalError').text((res && res.message) ||
                                    'Update failed.').removeClass('d-none');
                            }
                        },
                        error: function(xhr) {
                            $('#dvFullModalError').text((xhr.responseJSON && xhr.responseJSON
                                .message) || 'Update failed.').removeClass('d-none');
                        },
                        complete: function() {
                            $btn.prop('disabled', false).html('Update Voucher');
                        }
                    });
                });
            }

            window.openFullDvEditModal = function(dvId, onSaved) {
                initDvFullModalOnce();
                dvEditCallback = onSaved || null;
                dvEditPreselect = null;
                setDvFullSummaryVisibility(false);

                $('#dvFullEditForm')[0].reset();
                $('#dvFullModalError').addClass('d-none').text('');
                $('#dvFullModalFields').addClass('d-none');
                $('#dvFullModalLoader').removeClass('d-none');
                $('#memberPaymentSection, #treatedAsSection, #childLedgerSection, #bankTransferSection, #tdsMemberSplitSection')
                    .hide();
                 $('#customerRefundPenaltySection, #refundPenaltyFields').hide();
                $('#toggle_refund_penalty').prop('checked', false);
                $('#m_penalty_percent, #m_penalty_amount').val('');   
                $('#paid_tds_member_submitted').val('0').prop('disabled', true);
                clearTdsMemberRows();

                bootstrap.Modal.getOrCreateInstance(document.getElementById('voucherModal')).show();

                $.ajax({
                    url: `/api/v1/debit_vouchers/${dvId}`,
                    method: 'GET',
                    headers: dvAuthHeaders(),
                    success: function(res) {
                        $('#dvFullModalLoader').addClass('d-none');
                        if (!res || res.status !== 'success' || !res.data) {
                            $('#dvFullModalError').text('Failed to load Debit Voucher details.')
                                .removeClass('d-none');
                            return;
                        }
                        const d = res.data;
                        setDvFullSummaryVisibility(Boolean(d.can_view_summary));

                        $('#dvFullModalFields').removeClass('d-none');
                        $('#v_id').val(d.id);
                        $('#m_dv_no').val(d.dv_no || '');
                        $('#m_voucher_date').val(d.voucher_date ? String(d.voucher_date).substring(0,
                            10) : '');
                        $('#hidden_company_id').val(d.company_id || '');
                        $('#hidden_branch_id').val(d.branch_id || 'HO');

                        // Company & Branch
                        const compName = d.company ? d.company.company_name : ('Company #' + d
                            .company_id);
                        $('#m_company_id').html(
                                `<option value="${d.company_id}" selected>${compName}</option>`)
                            .trigger('change.select2');
                        $.ajax({
                            url: `/api/v1/debit_vouchers/search-branches?q=&company_id=${d.company_id}`,
                            headers: dvAuthHeaders(),
                            success: function(bRes) {
                                let opts =
                                    `<option value="HO">Head Office (${compName})</option>`;
                                (bRes.data || []).forEach(b => opts +=
                                    `<option value="${b.id}">${b.branch_name}</option>`);
                                $('#m_branch_id').html(opts).val(d.branch_id || 'HO');
                            }
                        });

                        // Head of Account & Child Ledger
                        const hoaVal = d.head_of_account_label || d.head_of_account || '';
                        if (hoaVal) {
                            $('#m_head_of_account').empty().append(new Option(hoaVal, hoaVal, true,
                                true)).trigger('change.select2');
                        }
                        const childList = Array.isArray(d.child_ledgers) ? d.child_ledgers : [];
                        if (childList.length > 0) {
                            let cOpts = '<option value="">Select Ledger...</option>';
                            childList.forEach(c => cOpts +=
                                `<option value="${c.id}">${c.ledger_name} (${c.ledger_code})</option>`
                            );
                            $('#childLedgerSection').show();
                            $('#m_tbl_ledger_id').html(cOpts).val(d.tbl_ledger_id ? String(d
                                .tbl_ledger_id) : '').trigger('change.select2');
                        }

                        // Paid To & Treated As
                        const paidToVal = d.paid_to_formatted || d.paid_to || '';
                        $('#m_paid_to').val(paidToVal);
                        if (d.treated_as) {
                            $('#treatedAsSection').show();
                            $(`input[name="treated_as"][value="${String(d.treated_as).toLowerCase()}"]`)
                                .prop('checked', true);
                        }

                        // Amount, Words & Payment Mode
                        $('#m_amount').val(d.amount || 0);
                        dvConvertToWords(d.amount || 0);
                        $('#m_payment_mode').val(d.payment_mode || 'Cash');
                        toggleDvBankFields();

                        $('#bt_bank_name').val(d.bank_name || '');
                        $('#bt_account_no').val(d.account_no || '');
                        $('#bt_ifsc_code').val(d.ifsc_code || '');
                        $('#bt_branch').val(d.bank_branch || '');
                        $('#bt_account_type').val(d.account_type || '');
                        $('#bt_sender_bank').val(d.sender_bank || '');
                        $('#bt_type').val(d.type || 'NEFT/RTGS').trigger('change');
                        $('#bt_utr').val(d.transaction_id || '');
                        $('#bt_date').val(d.bank_date ? String(d.bank_date).substring(0, 10) : '');

                        // Narration & Signatories
                        $('#m_narration').val(d.narration || '').trigger('input');
                        if (d.approved_by) $('#m_approved_by').html(
                            `<option value="${d.approved_by}" selected>${d.approved_by}</option>`);
                        if (d.authorized_signatory) $('#m_authorized_signatory').html(
                            `<option value="${d.authorized_signatory}" selected>${d.authorized_signatory}</option>`
                        );

                        // Member Payment Stats (Commission / TDS / Advance) + Saved Vendor TDS Split Rows
                        dvEditPreselect = {
                            amount: parseFloat(d.amount) || 0,
                            member_payment_mode: d.member_payment_mode || '',
                            paid_tds_member_rows: Array.isArray(d.paid_tds_member_rows) ? d
                                .paid_tds_member_rows : []
                        };

                        if (String(d.treated_as || '').toLowerCase() === 'member' && d
                            .member_payment_mode) {
                            $('#memberPaymentSection').show();
                            $('#m_member_payment_mode').val(d.member_payment_mode);
                            const isTds = d.member_payment_mode === 'tds';
                            $('#memberCommAdvToggle, #memberCommSummaryBox, #memberAdvSummaryBox, #memberCommissionInputs')
                                .toggle(!isTds);
                            $('#memberTdsBadge, #memberTdsBox').toggle(isTds);
                            if (!isTds) {
                                $(`input[name="member_payment_mode_ui"][value="${d.member_payment_mode}"]`)
                                    .prop('checked', true);
                                $('#memberCommissionInputs').toggle(d.member_payment_mode ===
                                    'commission');
                            }
                            $.ajax({
                                url: '/api/v1/debit_vouchers/get-member-stats',
                                headers: dvAuthHeaders(),
                                data: {
                                    q: paidToVal,
                                    voucher_date: $('#m_voucher_date').val()
                                },
                                success: function(sRes) {
                                    if (sRes && sRes.status === 'success' && sRes.data) {
                                        $('#memberPaymentSection').data('stats', sRes.data);
                                        updateDvMemberMath();
                                    }
                                }
                            });
                        }

                        // Sync Vendor / Non-Member TDS Multi-Member Split Section
                        syncTdsMemberSplitSection();
                        dvEditPreselect.penalty_percent = d.penalty_percent ?? '';
                        dvEditPreselect.penalty_amount = d.penalty_amount ?? '';
                        syncCustomerRefundPenaltySection();

                        if ((d.penalty_percent !== null && d.penalty_percent !== undefined && d.penalty_percent !== '') ||
                            (d.penalty_amount !== null && d.penalty_amount !== undefined && d.penalty_amount !== '')) {
                            $('#customerRefundPenaltySection').show();
                            $('#toggle_refund_penalty').prop('checked', true);
                            $('#refundPenaltyFields').show();
                            $('#m_penalty_percent').val(d.penalty_percent ?? '');
                            $('#m_penalty_amount').val(d.penalty_amount ?? '');
                        }
                    },
                    error: function(xhr) {
                        $('#dvFullModalLoader').addClass('d-none');
                        $('#dvFullModalError').text((xhr.responseJSON && xhr.responseJSON.message) ||
                            'Error loading DV.').removeClass('d-none');
                    }
                });
            };
        })(jQuery);
    </script>
@endpush
