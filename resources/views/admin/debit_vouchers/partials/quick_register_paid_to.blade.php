<style>
    .qr-entity-card {
        border: 1.5px solid #e2e8f0;
        border-radius: 12px;
        padding: 14px 10px;
        text-align: center;
        cursor: pointer;
        transition: all 0.18s ease;
        background: #fff;
        height: 100%;
    }

    .qr-entity-card:hover {
        border-color: var(--brand-primary, #2563eb);
        background: #f0f7ff;
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(37, 99, 235, 0.12);
    }

    .qr-entity-icon {
        width: 44px;
        height: 44px;
        border-radius: 12px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 18px;
        margin-bottom: 8px;
    }

    #quickRegisterFormModal .nav-tabs {
        flex-wrap: nowrap;
        overflow-x: auto;
        overflow-y: hidden;
        scrollbar-width: none;
    }

    #quickRegisterFormModal .nav-tabs::-webkit-scrollbar {
        display: none;
    }

    #quickRegisterFormModal .nav-tabs .nav-link {
        white-space: nowrap;
        font-weight: 600;
        font-size: 13px;
    }
</style>

<!-- MODAL 1: SELECT WHOM YOU WANT TO REGISTER -->
<div class="modal fade" id="quickRegisterTypeModal" tabindex="-1" aria-hidden="true" style="z-index: 1065;">
    <div class="modal-dialog modal-dialog-centered modal-lg modal-fullscreen-sm-down">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header bg-light border-bottom">
                <div>
                    <h5 class="modal-title fw-bold text-primary mb-0">
                        <i class="fas fa-user-plus me-2"></i>Select Whom You Want to Register
                    </h5>
                    <small class="text-muted">Choose category to quickly register &amp; auto-select in Paid To</small>
                </div>
                <button type="button" class="btn-close shadow-none" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-3 p-md-4 bg-light">
                <div class="row g-2 g-md-3">
                    @php
                        $qrEntities = [
                            [
                                'key' => 'employee',
                                'label' => 'Employee',
                                'icon' => 'fa-user-tie',
                                'bg' => '#dbeafe',
                                'color' => '#1d4ed8',
                            ],
                            [
                                'key' => 'member',
                                'label' => 'Associate Member',
                                'icon' => 'fa-users',
                                'bg' => '#dcfce7',
                                'color' => '#15803d',
                            ],
                            [
                                'key' => 'vendor',
                                'label' => 'Vendor',
                                'icon' => 'fa-store',
                                'bg' => '#fef3c7',
                                'color' => '#b45309',
                            ],
                            [
                                'key' => 'landowner',
                                'label' => 'Landowner',
                                'icon' => 'fa-map-marked-alt',
                                'bg' => '#fce7f3',
                                'color' => '#be185d',
                            ],
                            [
                                'key' => 'agent',
                                'label' => 'Agent',
                                'icon' => 'fa-handshake',
                                'bg' => '#e0e7ff',
                                'color' => '#4338ca',
                            ],
                            [
                                'key' => 'customer',
                                'label' => 'Customer',
                                'icon' => 'fa-user-check',
                                'bg' => '#cffafe',
                                'color' => '#0e7490',
                            ],
                            [
                                'key' => 'ceo',
                                'label' => 'CEO',
                                'icon' => 'fa-crown',
                                'bg' => '#fef9c3',
                                'color' => '#a16207',
                            ],
                            [
                                'key' => 'director',
                                'label' => 'Director',
                                'icon' => 'fa-user-shield',
                                'bg' => '#f3e8ff',
                                'color' => '#7e22ce',
                            ],
                            [
                                'key' => 'company',
                                'label' => 'Company',
                                'icon' => 'fa-building',
                                'bg' => '#e2e8f0',
                                'color' => '#334155',
                            ],
                            [
                                'key' => 'branch',
                                'label' => 'Branch',
                                'icon' => 'fa-code-branch',
                                'bg' => '#ffedd5',
                                'color' => '#c2410c',
                            ],
                        ];
                    @endphp
                    @foreach ($qrEntities as $ent)
                        <div class="col-6 col-sm-4 col-md-3">
                            <div class="qr-entity-card" onclick="openQuickEntityForm('{{ $ent['key'] }}')">
                                <div class="qr-entity-icon"
                                    style="background: {{ $ent['bg'] }}; color: {{ $ent['color'] }};">
                                    <i class="fas {{ $ent['icon'] }}"></i>
                                </div>
                                <div class="fw-bold text-dark small">{{ $ent['label'] }}</div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</div>

<!-- MODAL 2: DYNAMIC ENTITY REGISTRATION FORM -->
<div class="modal fade" id="quickRegisterFormModal" data-bs-backdrop="static" tabindex="-1" aria-hidden="true"
    style="z-index: 1070;">
    <div class="modal-dialog modal-xl modal-fullscreen-sm-down modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header bg-light border-bottom py-3">
                <div class="d-flex align-items-center gap-2">
                    <button type="button" class="btn btn-sm btn-outline-secondary" onclick="backToQuickTypeModal()"
                        title="Back">
                        <i class="fas fa-arrow-left"></i>
                    </button>
                    <h5 class="modal-title fw-bold text-primary mb-0" id="qrFormTitle">Quick Register</h5>
                </div>
                <button type="button" class="btn-close shadow-none" data-bs-dismiss="modal"></button>
            </div>
            <form id="quickRegisterEntityForm" enctype="multipart/form-data" novalidate
                style="display: flex; flex-direction: column; overflow: hidden; max-height: calc(100vh - 110px);">
                @csrf
                <input type="hidden" id="qr_entity_type">
                <div class="modal-body p-3 p-md-4" id="qrFormBody" style="overflow-y: auto; flex: 1 1 auto;"></div>
                <div class="modal-footer bg-light border-top d-flex justify-content-between">
                    <button type="button" class="btn btn-secondary btn-sm px-3 fw-bold"
                        data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary btn-sm px-4 fw-bold shadow-sm" id="qrSaveBtn">
                        <i class="fas fa-check-circle me-1"></i> Save &amp; Select in Paid To
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

@push('scripts')
    <script>
        (function() {
            const QR_CONFIG = {
                employee: {
                    title: 'Register Employee',
                    url: '/api/v1/employees',
                    typeTag: 'employee',
                    idKey: 'member_id',
                    nameKey: 'full_name'
                },
                member: {
                    title: 'Register Associate Member',
                    url: '/api/v1/members',
                    typeTag: 'member',
                    idKey: 'member_id',
                    nameKey: 'member_name'
                },
                vendor: {
                    title: 'Register Vendor',
                    url: '/api/v1/vendors',
                    typeTag: 'vendor',
                    idKey: 'vendor_id',
                    nameKey: 'full_name'
                },
                landowner: {
                    title: 'Register Landowner',
                    url: '/api/v1/landowners',
                    typeTag: 'landowner',
                    idKey: 'land_owner_id',
                    nameKey: 'land_owner_name'
                },
                agent: {
                    title: 'Register Agent',
                    url: '/api/v1/agents',
                    typeTag: 'agent',
                    idKey: 'agent_id',
                    nameKey: 'full_name'
                },
                customer: {
                    title: 'Register Customer',
                    url: '/api/v1/customers',
                    typeTag: 'customer',
                    idKey: 'customer_id',
                    nameKey: 'customer_name'
                },
                ceo: {
                    title: 'Register CEO',
                    url: '/api/v1/super-admins',
                    typeTag: 'ceo',
                    idKey: 'ceo_id',
                    nameKey: 'full_name'
                },
                director: {
                    title: 'Register Director',
                    url: '/api/v1/directors',
                    typeTag: 'director',
                    idKey: 'director_id',
                    nameKey: 'full_name'
                },
                company: {
                    title: 'Register Company',
                    url: '/api/v1/companies',
                    typeTag: 'company',
                    idKey: 'company_code',
                    nameKey: 'company_name'
                },
                branch: {
                    title: 'Register Branch',
                    url: '/api/v1/branches',
                    typeTag: 'branch',
                    idKey: 'branch_id',
                    nameKey: 'branch_name'
                }
            };

            let qrVdIdTimer = null;
            let qrVdLastChecked = '';

            function getQrToken() {
                return localStorage.getItem('admin_token') || localStorage.getItem('emp_token') ||
                    localStorage.getItem('token') || sessionStorage.getItem('token') || '';
            }

            function qrHeaders() {
                let h = {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') || ''
                };
                let t = getQrToken();
                if (t) h['Authorization'] = 'Bearer ' + t;
                return h;
            }

            $('#quickRegisterFormModal').on('shown.bs.modal', function() {
                $('body').addClass('modal-open');
            });

            window.openQuickRegisterModal = function() {
                $('#quickRegisterTypeModal').modal('show');
            };

            window.backToQuickTypeModal = function() {
                $('#quickRegisterFormModal').modal('hide');
                $('#quickRegisterTypeModal').modal('show');
            };

            // Reusable Address Block (Comm + Corr with Same As checkbox)
            function addressHtml(required = true, prefix = '', sameId = 'qrSameAsComm') {
                let req = required ? 'required' : '';
                let star = required ? '<span class="text-danger">*</span>' : '';
                let commCls = prefix ? 'qr-nom-comm' : 'qr-comm';
                let corrCls = prefix ? 'qr-nom-corr' : 'qr-corr';
                let titlePrefix = prefix ? 'Nominee ' : '';

                const fields = [
                    ['ward_no', 'Ward / House No.'],
                    ['mohalla', 'Mohalla / Village'],
                    ['panchayat', 'Panchayat'],
                    ['po', 'Post Office'],
                    ['ps', 'Police Station'],
                    ['block', 'Block / Circle'],
                    ['district', 'District'],
                    ['state', 'State'],
                    ['pincode', 'Pincode'],
                    ['landmark', 'Landmark']
                ];
                let comm = fields.map(([k, l]) => `
                    <div class="col-6 col-md-3">
                        <label class="form-label small fw-bold">${l} ${star}</label>
                        <input type="text" name="${prefix}comm_${k}" class="form-control form-control-sm ${commCls}" ${k === 'pincode' ? 'maxlength="6" inputmode="numeric"' : ''} ${req}>
                    </div>`).join('');
                let corr = fields.map(([k, l]) => `
                    <div class="col-6 col-md-3">
                        <label class="form-label small fw-bold">${l} ${star}</label>
                        <input type="text" name="${prefix}corr_${k}" class="form-control form-control-sm ${corrCls}" ${k === 'pincode' ? 'maxlength="6" inputmode="numeric"' : ''} ${req}>
                    </div>`).join('');

                return `
                    <div class="col-12 mt-3"><h6 class="fw-bold text-primary border-bottom pb-1 small mb-2">${titlePrefix}Communication Address ${star}</h6></div>
                    ${comm}
                    <div class="col-12 mt-3 d-flex justify-content-between align-items-center border-bottom pb-1">
                        <h6 class="fw-bold text-info small mb-0">${titlePrefix}Correspondence Address ${star}</h6>
                        <div class="form-check mb-0">
                            <input class="form-check-input" type="checkbox" id="${sameId}">
                            <label class="form-check-label small fw-bold text-primary" for="${sameId}">Same as Communication</label>
                        </div>
                    </div>
                    ${corr}`;
            }

            // Multiple Bank Row Builder (for Vendor)
            function createQrVendorBankRow(idx, data = {}, isFirst = false) {
                let accType = (data.account_type || '').toLowerCase();
                return `
                <div class="qr-bank-row border rounded p-3 mb-2 bg-light position-relative">
                    ${!isFirst ? `<button type="button" class="btn btn-sm btn-danger position-absolute top-0 end-0 m-2 qr-remove-bank-row"><i class="fas fa-times"></i></button>` : ''}
                    <div class="row g-2">
                        <div class="col-12 col-sm-6 col-md-4"><label class="form-label small fw-bold">Account Holder Name <span class="text-danger">*</span></label><input type="text" name="banks[${idx}][account_name]" class="form-control form-control-sm" value="${data.account_name || ''}" required></div>
                        <div class="col-12 col-sm-6 col-md-4"><label class="form-label small fw-bold">Bank A/c No. <span class="text-danger">*</span></label><input type="text" name="banks[${idx}][account_no]" class="form-control form-control-sm" value="${data.account_no || ''}" required></div>
                        <div class="col-12 col-sm-6 col-md-4"><label class="form-label small fw-bold">Account Type <span class="text-danger">*</span></label>
                            <select name="banks[${idx}][account_type]" class="form-select form-select-sm" required>
                                <option value="">-- Select --</option>
                                <option value="saving" ${accType === 'saving' ? 'selected' : ''}>Saving</option>
                                <option value="current" ${accType === 'current' ? 'selected' : ''}>Current</option>
                                <option value="cc" ${accType === 'cc' ? 'selected' : ''}>CC</option>
                                <option value="od" ${accType === 'od' ? 'selected' : ''}>OD</option>
                            </select>
                        </div>
                        <div class="col-12 col-sm-6 col-md-4"><label class="form-label small fw-bold">Bank Name <span class="text-danger">*</span></label><input type="text" name="banks[${idx}][bank_name]" class="form-control form-control-sm" value="${data.bank_name || ''}" required></div>
                        <div class="col-12 col-sm-6 col-md-4"><label class="form-label small fw-bold">Branch Name <span class="text-danger">*</span></label><input type="text" name="banks[${idx}][branch]" class="form-control form-control-sm" value="${data.branch || data.bank_branch || ''}" required></div>
                        <div class="col-12 col-sm-6 col-md-4"><label class="form-label small fw-bold">IFSC Code <span class="text-danger">*</span></label><input type="text" name="banks[${idx}][ifsc_code]" class="form-control form-control-sm text-uppercase" value="${data.ifsc_code || ''}" required></div>
                    </div>
                </div>`;
            }


            // Reusable Bank Tab for other entities
            function bankTabHtml(format = 'brackets', required = true) {
                let req = required ? 'required' : '';
                let star = required ? '<span class="text-danger">*</span>' : '';

                if (format === 'single') {
                    return `
                    <div class="row g-3">
                        <div class="col-md-4"><label class="form-label small fw-bold">Account Holder Name</label><input type="text" name="account_holder_name" class="form-control form-control-sm"></div>
                        <div class="col-md-4"><label class="form-label small fw-bold">Bank A/c No.</label><input type="text" name="account_no" class="form-control form-control-sm"></div>
                        <div class="col-md-4"><label class="form-label small fw-bold">Account Type</label>
                            <select name="account_type" class="form-select form-select-sm"><option value="">-- Select --</option><option value="Saving">Saving</option><option value="Current">Current</option></select>
                        </div>
                        <div class="col-md-4"><label class="form-label small fw-bold">Bank Name</label><input type="text" name="bank_name" class="form-control form-control-sm"></div>
                        <div class="col-md-4"><label class="form-label small fw-bold">IFSC Code</label><input type="text" name="ifsc_code" class="form-control form-control-sm text-uppercase"></div>
                    </div>`;
                }
                let n = format === 'flatArray' ? {
                    holder: 'account_name[]',
                    no: 'account_no[]',
                    type: 'account_type[]',
                    bank: 'bank_name[]',
                    branch: 'bank_branch[]',
                    ifsc: 'ifsc_code[]'
                } : {
                    holder: 'banks[0][account_name]',
                    no: 'banks[0][account_no]',
                    type: 'banks[0][account_type]',
                    bank: 'banks[0][bank_name]',
                    branch: 'banks[0][branch]',
                    ifsc: 'banks[0][ifsc_code]'
                };

                return `
                <div class="row g-3 bg-light p-3 rounded border">
                    <div class="col-12 col-sm-6 col-md-4"><label class="form-label small fw-bold">Account Holder Name ${star}</label><input type="text" name="${n.holder}" class="form-control form-control-sm" ${req}></div>
                    <div class="col-12 col-sm-6 col-md-4"><label class="form-label small fw-bold">Bank A/c No. ${star}</label><input type="text" name="${n.no}" class="form-control form-control-sm" ${req}></div>
                    <div class="col-12 col-sm-6 col-md-4"><label class="form-label small fw-bold">Account Type ${star}</label>
                        <select name="${n.type}" class="form-select form-select-sm" ${req}>
                            <option value="">-- Select --</option><option value="saving">Saving</option><option value="current">Current</option>
                        </select>
                    </div>
                    <div class="col-12 col-sm-6 col-md-4"><label class="form-label small fw-bold">Bank Name ${star}</label><input type="text" name="${n.bank}" class="form-control form-control-sm" ${req}></div>
                    <div class="col-12 col-sm-6 col-md-4"><label class="form-label small fw-bold">Branch Name ${star}</label><input type="text" name="${n.branch}" class="form-control form-control-sm" ${req}></div>
                    <div class="col-12 col-sm-6 col-md-4"><label class="form-label small fw-bold">IFSC Code ${star}</label><input type="text" name="${n.ifsc}" class="form-control form-control-sm text-uppercase" ${req}></div>
                </div>`;
            }

            function nomineeOptionalHtml() {
                return `
                <div class="alert alert-light border small py-2 mb-3"><i class="fas fa-info-circle text-info me-1"></i> Nominee &amp; Documents are optional in Quick Register.</div>
                <div class="row g-3">
                    <div class="col-md-4"><label class="form-label small fw-bold">Nominee Name</label><input type="text" name="nominee_name" class="form-control form-control-sm"></div>
                    <div class="col-md-4"><label class="form-label small fw-bold">Relation</label><input type="text" name="nominee_relation" class="form-control form-control-sm"></div>
                    <div class="col-md-4"><label class="form-label small fw-bold">Nominee Mobile</label><input type="text" name="nominee_mobile" class="form-control form-control-sm" maxlength="10"></div>
                </div>`;
            }

            function wrapTabs(personalHtml, bankHtml, extraTab = null) {
                return `
                <ul class="nav nav-tabs mb-3" role="tablist">
                    <li class="nav-item"><button class="nav-link active" data-bs-toggle="tab" data-bs-target="#qr-tab-1" type="button"><i class="fas fa-user me-1"></i> 1. Basic &amp; Address</button></li>
                    ${bankHtml ? `<li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#qr-tab-2" type="button"><i class="fas fa-university me-1"></i> 2. Bank Details</button></li>` : ''}
                    ${extraTab ? `<li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#qr-tab-3" type="button"><i class="fas fa-layer-group me-1"></i> 3. ${extraTab.title}</button></li>` : ''}
                    <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#qr-tab-nom" type="button"><i class="fas fa-user-shield me-1"></i> Nominee (Optional)</button></li>
                </ul>
                <div class="tab-content">
                    <div class="tab-pane fade show active" id="qr-tab-1"><div class="row g-2 g-md-3">${personalHtml}</div></div>
                    ${bankHtml ? `<div class="tab-pane fade" id="qr-tab-2">${bankHtml}</div>` : ''}
                    ${extraTab ? `<div class="tab-pane fade" id="qr-tab-3"><div class="row g-2 g-md-3">${extraTab.html}</div></div>` : ''}
                    <div class="tab-pane fade" id="qr-tab-nom">${nomineeOptionalHtml()}</div>
                </div>`;
            }

            // 🔥 NEW 4-TAB VENDOR FORM (DOB, Marital Status, Comm & Corr Address Optional)
            function buildVendorFullFormHtml() {
                return `
                <ul class="nav nav-tabs mb-3" role="tablist">
                    <li class="nav-item"><button class="nav-link active" data-bs-toggle="tab" data-bs-target="#qr-vd-tab-1" type="button"><i class="fas fa-user me-1"></i> 1. Personal Info</button></li>
                    <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#qr-vd-tab-2" type="button"><i class="fas fa-university me-1"></i> 2. Bank Details</button></li>
                    <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#qr-vd-tab-3" type="button"><i class="fas fa-user-shield me-1"></i> 3. Nominee Info</button></li>
                    <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#qr-vd-tab-4" type="button"><i class="fas fa-file-upload me-1"></i> 4. Documents</button></li>
                </ul>
                <div class="tab-content">
                    <!-- TAB 1: PERSONAL INFO -->
                    <div class="tab-pane fade show active" id="qr-vd-tab-1">
                        <input type="hidden" name="nationality" value="Indian">

                        <!-- Smart Auto-Detect: 10-Digit Mobile OR 12-Digit Aadhar -->
                        <div class="row mb-3 p-2 p-md-3 bg-white border border-primary rounded-3 shadow-sm align-items-center mx-0">
                            <div class="col-12 col-md-7">
                                <label class="form-label text-primary fw-bold small mb-1">
                                    <i class="fas fa-id-card me-1"></i> Mobile No. (10 Digits) OR Aadhar No. (12 Digits) <span class="text-danger">*</span>
                                </label>
                                <input type="text" id="qr_vd_smart_id" class="form-control form-control-sm fw-bold" maxlength="12" inputmode="numeric"
                                    placeholder="Enter 10-digit Mobile or 12-digit Aadhar (Auto-checks)">
                            </div>
                            <div class="col-12 col-md-5 mt-2 mt-md-3" id="qrVdCheckMsg"></div>
                        </div>

                        <div class="row g-2 g-md-3">
                            <div class="col-12 col-sm-6 col-md-3"><label class="form-label small fw-bold">Company <span class="text-danger">*</span></label><select name="company_id" id="qr_company_id" class="form-select form-select-sm" required></select></div>
                            <div class="col-12 col-sm-6 col-md-3"><label class="form-label small fw-bold">Branch</label><select name="branch_id" id="qr_branch_id" class="form-select form-select-sm"><option value="">Head Office</option></select></div>
                            <div class="col-6 col-md-3"><label class="form-label small fw-bold">Vendor ID</label><input type="text" name="vendor_id" id="qr_auto_id" class="form-control form-control-sm fw-bold text-primary bg-light" placeholder="Auto Generated" readonly></div>
                            <div class="col-6 col-md-3"><label class="form-label small fw-bold">Password <span class="text-info">(Auto)</span></label><input type="text" name="password" id="qr_pass" class="form-control form-control-sm fw-bold text-danger bg-light" placeholder="Auto Generated" readonly></div>

                            <div class="col-12 col-sm-6"><label class="form-label small fw-bold">Vendor Type <span class="text-danger">*</span></label><input type="text" name="vendor_type" class="form-control form-control-sm" placeholder="e.g. Supplier" required></div>
                            <div class="col-12 col-sm-6"><label class="form-label small fw-bold">Vendor GSTIN</label><input type="text" name="vendor_gstin" class="form-control form-control-sm text-uppercase"></div>

                            <div class="col-12 col-sm-6 col-md-4"><label class="form-label small fw-bold">Name in Full <span class="text-danger">*</span></label><input type="text" name="full_name" id="qr_name" class="form-control form-control-sm" required></div>
                            <div class="col-12 col-sm-6 col-md-4"><label class="form-label small fw-bold">Father's Name <span class="text-danger">*</span></label><input type="text" name="father_name" class="form-control form-control-sm" required></div>
                            <div class="col-12 col-sm-6 col-md-4"><label class="form-label small fw-bold">Mother's Name</label><input type="text" name="mother_name" class="form-control form-control-sm"></div>

                            <div class="col-6 col-md-3"><label class="form-label small fw-bold">Blood Group</label>
                                <select name="blood_group" class="form-select form-select-sm">
                                    <option value="">-- Select --</option>
                                    <option value="A+">A+</option><option value="A-">A-</option>
                                    <option value="B+">B+</option><option value="B-">B-</option>
                                    <option value="O+">O+</option><option value="O-">O-</option>
                                    <option value="AB+">AB+</option><option value="AB-">AB-</option>
                                </select>
                            </div>
                            <div class="col-6 col-md-3"><label class="form-label small fw-bold">Gender <span class="text-danger">*</span></label>
                                <select name="gender" class="form-select form-select-sm" required>
                                    <option value="Male">Male</option><option value="Female">Female</option>
                                </select>
                            </div>
                            <div class="col-6 col-md-3"><label class="form-label small fw-bold">Marital Status</label>
                                <select name="marital_status" id="qr_vd_marital" class="form-select form-select-sm">
                                    <option value="">-- Select --</option>
                                    <option value="Unmarried">Unmarried</option>
                                    <option value="Married">Married</option>
                                    <option value="Other">Other</option>
                                </select>
                            </div>
                            <div class="col-6 col-md-3"><label class="form-label small fw-bold">Date of Birth</label><input type="date" name="dob" class="form-control form-control-sm"></div>

                            <div class="col-6 col-md-4 d-none" id="qr_vd_spouse_div"><label class="form-label small fw-bold">Spouse's Name</label><input type="text" name="spouse_name" class="form-control form-control-sm"></div>
                            <div class="col-6 col-md-4 d-none" id="qr_vd_anniv_div"><label class="form-label small fw-bold">Anniversary Date</label><input type="date" name="anniversary_date" class="form-control form-control-sm"></div>

                            <div class="col-6 col-md-4"><label class="form-label small fw-bold">Contact No. <span class="text-info">(Mobile or Aadhar req.)</span></label><input type="text" name="contact_no" id="qr_vd_mob" class="form-control form-control-sm" maxlength="10" inputmode="numeric" placeholder="10-digit Mobile"></div>
                            <div class="col-6 col-md-4"><label class="form-label small fw-bold">Aadhar Card No. <span class="text-info">(Optional if Mobile)</span></label><input type="text" name="aadhar_no" id="qr_aadhar" class="form-control form-control-sm" maxlength="12" inputmode="numeric" placeholder="12-digit Aadhar"></div>
                            <div class="col-6 col-md-4"><label class="form-label small fw-bold">Alternate No.</label><input type="text" name="alternate_no" class="form-control form-control-sm" maxlength="10" inputmode="numeric"></div>
                            <div class="col-6 col-md-6"><label class="form-label small fw-bold">Email ID</label><input type="email" name="email" class="form-control form-control-sm"></div>
                            <div class="col-6 col-md-6"><label class="form-label small fw-bold">PAN No.</label><input type="text" name="pan_no" class="form-control form-control-sm text-uppercase" maxlength="10"></div>

                            ${addressHtml(false)}
                        </div>
                    </div>

                    <!-- TAB 2: MULTIPLE BANK DETAILS -->
                    <div class="tab-pane fade" id="qr-vd-tab-2">
                        <div class="d-flex justify-content-between align-items-center border-bottom pb-2 mb-3">
                            <h6 class="text-primary fw-bold mb-0 small"><i class="fas fa-university me-1"></i> Bank Account Details <span class="text-danger">*</span></h6>
                            <button type="button" class="btn btn-sm btn-outline-primary fw-bold" id="qrAddBankRowBtn">
                                <i class="fas fa-plus me-1"></i> Add Bank
                            </button>
                        </div>
                        <div id="qrBankRowsContainer">${createQrVendorBankRow(0, {}, true)}</div>
                    </div>

                    <!-- TAB 3: NOMINEE INFO (Optional) -->
                    <div class="tab-pane fade" id="qr-vd-tab-3">
                        <div class="row g-2 g-md-3">
                            <div class="col-12 col-sm-6 col-md-3"><label class="form-label small fw-bold">Nominee Name</label><input type="text" name="nominee_name" class="form-control form-control-sm"></div>
                            <div class="col-12 col-sm-6 col-md-3"><label class="form-label small fw-bold">Relation</label><input type="text" name="nominee_relation" class="form-control form-control-sm"></div>
                            <div class="col-12 col-sm-6 col-md-3"><label class="form-label small fw-bold">Father's Name</label><input type="text" name="nominee_father_name" class="form-control form-control-sm"></div>
                            <div class="col-12 col-sm-6 col-md-3"><label class="form-label small fw-bold">Date of Birth</label><input type="date" name="nominee_dob" class="form-control form-control-sm"></div>
                            <div class="col-6 col-md-4"><label class="form-label small fw-bold">Mobile No</label><input type="text" name="nominee_mobile" class="form-control form-control-sm" maxlength="10" inputmode="numeric"></div>
                            <div class="col-6 col-md-4"><label class="form-label small fw-bold">Alt. Mobile No</label><input type="text" name="nominee_alternate_mobile" class="form-control form-control-sm" maxlength="10" inputmode="numeric"></div>
                            <div class="col-12 col-md-4"><label class="form-label small fw-bold">Email Id</label><input type="email" name="nominee_email" class="form-control form-control-sm"></div>
                            <div class="col-6"><label class="form-label small fw-bold">Aadhar</label><input type="text" name="nominee_aadhar" class="form-control form-control-sm" maxlength="12" inputmode="numeric"></div>
                            <div class="col-6"><label class="form-label small fw-bold">PAN</label><input type="text" name="nominee_pan" class="form-control form-control-sm text-uppercase" maxlength="10"></div>
                            ${addressHtml(false, 'nom_', 'qrNomSameAsComm')}
                        </div>
                    </div>

                    <!-- TAB 4: DOCUMENTS (Optional) -->
                    <div class="tab-pane fade" id="qr-vd-tab-4">
                        <h6 class="text-primary fw-bold border-bottom pb-1 mb-2 small">Vendor Documents (Optional)</h6>
                        <div class="row g-2 mb-3">
                            <div class="col-12 col-sm-6 col-md-4"><label class="form-label small">Aadhar Card (.pdf)</label><input type="file" name="aadhar_pdf" class="form-control form-control-sm" accept=".pdf"></div>
                            <div class="col-12 col-sm-6 col-md-4"><label class="form-label small">PAN Card (.pdf)</label><input type="file" name="pan_pdf" class="form-control form-control-sm" accept=".pdf"></div>
                            <div class="col-12 col-sm-6 col-md-4"><label class="form-label small">Bank Passbook (.pdf)</label><input type="file" name="bank_passbook_pdf" class="form-control form-control-sm" accept=".pdf"></div>
                            <div class="col-12 col-sm-6 col-md-4"><label class="form-label small">Driving License (.pdf)</label><input type="file" name="driving_license_pdf" class="form-control form-control-sm" accept=".pdf"></div>
                            <div class="col-12 col-sm-6 col-md-4"><label class="form-label small">Passport (.pdf)</label><input type="file" name="passport_pdf" class="form-control form-control-sm" accept=".pdf"></div>
                            <div class="col-12 col-sm-6 col-md-4"><label class="form-label small">Passport Photo (Img)</label><input type="file" name="passport_photo" class="form-control form-control-sm" accept="image/*"></div>
                            <div class="col-12 col-sm-6 col-md-4"><label class="form-label small">Other Docs (.pdf)</label><input type="file" name="other_pdf" class="form-control form-control-sm" accept=".pdf"></div>
                        </div>
                        <h6 class="text-primary fw-bold border-bottom pb-1 mb-2 small">Nominee Documents (Optional)</h6>
                        <div class="row g-2">
                            <div class="col-12 col-sm-6 col-md-4"><label class="form-label small">Nominee Aadhar (.pdf)</label><input type="file" name="nom_aadhar_pdf" class="form-control form-control-sm" accept=".pdf"></div>
                            <div class="col-12 col-sm-6 col-md-4"><label class="form-label small">Nominee PAN (.pdf)</label><input type="file" name="nom_pan_pdf" class="form-control form-control-sm" accept=".pdf"></div>
                            <div class="col-12 col-sm-6 col-md-4"><label class="form-label small">Nominee Passbook (.pdf)</label><input type="file" name="nom_bank_passbook_pdf" class="form-control form-control-sm" accept=".pdf"></div>
                            <div class="col-12 col-sm-6 col-md-4"><label class="form-label small">Nominee Photo (Img)</label><input type="file" name="nom_passport_photo" class="form-control form-control-sm" accept="image/*"></div>
                        </div>
                    </div>
                </div>`;
            }

            window.openQuickEntityForm = function(entityKey) {
                let cfg = QR_CONFIG[entityKey];
                if (!cfg) return;

                $('#quickRegisterTypeModal').modal('hide');
                $('#qr_entity_type').val(entityKey);
                $('#qrFormTitle').text(cfg.title);
                qrVdLastChecked = '';

                let today = new Date().toISOString().split('T')[0];
                let dvCompId = $('#hidden_company_id').val() || '';
                let dvBranchId = $('#hidden_branch_id').val() || '';
                let html = '';

                // 1. EMPLOYEE
                if (entityKey === 'employee') {
                    let pHtml = `
                    <input type="hidden" name="quick_add" value="1">
                    <input type="hidden" name="nationality" value="Indian">
                    <input type="hidden" name="emp_status" value="active">
                    <div class="col-md-3"><label class="form-label small fw-bold">Company *</label><select name="company_id" id="qr_company_id" class="form-select form-select-sm" required></select></div>
                    <div class="col-md-3"><label class="form-label small fw-bold">Branch</label><select name="branch_id" id="qr_branch_id" class="form-select form-select-sm"><option value="">Head Office</option></select></div>
                    <div class="col-md-3"><label class="form-label small fw-bold">Department *</label><select name="department_id" id="qr_dept_id" class="form-select form-select-sm" required><option value="">Select Dept...</option></select></div>
                    <div class="col-md-3"><label class="form-label small fw-bold">Designation *</label><select name="designation_id" id="qr_desig_id" class="form-select form-select-sm" required><option value="">Select Desig...</option></select></div>
                    <div class="col-md-3"><label class="form-label small fw-bold">Employee ID *</label><input type="text" name="member_id" id="qr_auto_id" class="form-control form-control-sm fw-bold text-primary bg-light" required></div>
                    <div class="col-md-3"><label class="form-label small fw-bold">Role *</label><select name="role" class="form-select form-select-sm" required><option value="employee">Employee</option><option value="manager">Manager</option></select></div>
                    <div class="col-md-3"><label class="form-label small fw-bold">Grade *</label><select name="grade" class="form-select form-select-sm" required><option value="Grade C">Grade C</option><option value="Grade A">Grade A</option><option value="Grade B">Grade B</option><option value="Grade D">Grade D</option></select></div>
                    <div class="col-md-3"><label class="form-label small fw-bold">Aadhar (12 Digits) *</label><input type="text" name="aadhar_no" id="qr_aadhar" class="form-control form-control-sm" maxlength="12" required></div>
                    <div class="col-md-4"><label class="form-label small fw-bold">Full Name *</label><input type="text" name="full_name" id="qr_name" class="form-control form-control-sm" required></div>
                    <div class="col-md-4"><label class="form-label small fw-bold">Father's Name *</label><input type="text" name="father_name" class="form-control form-control-sm" required></div>
                    <div class="col-md-4"><label class="form-label small fw-bold">Gender *</label><select name="gender" class="form-select form-select-sm" required><option value="Male">Male</option><option value="Female">Female</option><option value="Others">Others</option></select></div>
                    <div class="col-md-3"><label class="form-label small fw-bold">Marital Status *</label><select name="marital_status" class="form-select form-select-sm" required><option value="Unmarried">Unmarried</option><option value="Married">Married</option><option value="Other">Other</option></select></div>
                    <div class="col-md-3"><label class="form-label small fw-bold">DOB *</label><input type="date" name="dob" class="form-control form-control-sm" required></div>
                    <div class="col-md-3"><label class="form-label small fw-bold">DOJ *</label><input type="date" name="doj" class="form-control form-control-sm" value="${today}" required></div>
                    <div class="col-md-3"><label class="form-label small fw-bold">Contact No *</label><input type="text" name="contact_no" class="form-control form-control-sm" maxlength="10" required></div>
                    <div class="col-md-4"><label class="form-label small fw-bold">Alternate No *</label><input type="text" name="alternate_no" class="form-control form-control-sm" maxlength="10" required></div>
                    <div class="col-md-4"><label class="form-label small fw-bold">PAN No</label><input type="text" name="pan_no" class="form-control form-control-sm text-uppercase" maxlength="10"></div>
                    <div class="col-md-4"><label class="form-label small fw-bold">Auto Password</label><input type="text" name="password" id="qr_pass" class="form-control form-control-sm bg-light" readonly></div>
                    ${addressHtml(true)}`;
                    html = wrapTabs(pHtml, bankTabHtml('flatArray'));
                }
                // 2. ASSOCIATE MEMBER
                else if (entityKey === 'member') {
                    let pHtml = `
                    <input type="hidden" name="quick_add" value="1">
                    <input type="hidden" name="is_draft" value="0">
                    <input type="hidden" name="nationality" value="Indian">
                    <div class="col-md-4"><label class="form-label small fw-bold">Company *</label><select name="company_id" id="qr_company_id" class="form-select form-select-sm" required></select></div>
                    <div class="col-md-4"><label class="form-label small fw-bold">Branch *</label><select name="branch_id" id="qr_branch_id" class="form-select form-select-sm" required></select></div>
                    <div class="col-md-4"><label class="form-label small fw-bold">Department *</label><select name="department_id" id="qr_dept_id" class="form-select form-select-sm" required></select></div>
                    <div class="col-md-4"><label class="form-label small fw-bold">Member ID</label><input type="text" name="member_id" id="qr_auto_id" class="form-control form-control-sm fw-bold text-primary bg-light"></div>
                    <div class="col-md-4"><label class="form-label small fw-bold">Designation *</label><select name="designation" id="qr_mem_desig" class="form-select form-select-sm" required><option value="">Select...</option></select></div>
                    <div class="col-md-4"><label class="form-label small fw-bold">Grade *</label><select name="grade" class="form-select form-select-sm" required><option value="Member Grade C">Member Grade C</option><option value="Member Grade A">Member Grade A</option><option value="Member Grade B">Member Grade B</option><option value="Member Grade D">Member Grade D</option></select></div>
                    <div class="col-md-4"><label class="form-label small fw-bold">Aadhar (12 Digits) *</label><input type="text" name="aadhar_number" id="qr_aadhar" class="form-control form-control-sm" maxlength="12" required></div>
                    <div class="col-md-4"><label class="form-label small fw-bold">Full Name *</label><input type="text" name="member_name" id="qr_name" class="form-control form-control-sm" required></div>
                    <div class="col-md-4"><label class="form-label small fw-bold">Father's Name *</label><input type="text" name="father_name" class="form-control form-control-sm" required></div>
                    <div class="col-md-3"><label class="form-label small fw-bold">Gender *</label><select name="gender" class="form-select form-select-sm" required><option value="Male">Male</option><option value="Female">Female</option></select></div>
                    <div class="col-md-3"><label class="form-label small fw-bold">Marital Status *</label><select name="marital_status" class="form-select form-select-sm" required><option value="Unmarried">Unmarried</option><option value="Married">Married</option></select></div>
                    <div class="col-md-3"><label class="form-label small fw-bold">DOB *</label><input type="date" name="dob" class="form-control form-control-sm" required></div>
                    <div class="col-md-3"><label class="form-label small fw-bold">DOJ *</label><input type="date" name="doj" class="form-control form-control-sm" value="${today}" required></div>
                    <div class="col-md-4"><label class="form-label small fw-bold">Mobile *</label><input type="text" name="mobile" class="form-control form-control-sm" maxlength="10" required></div>
                    <div class="col-md-4"><label class="form-label small fw-bold">Alternate Mobile *</label><input type="text" name="alternate_mobile" class="form-control form-control-sm" maxlength="10" required></div>
                    <div class="col-md-4"><label class="form-label small fw-bold">Auto Password *</label><input type="text" name="password" id="qr_pass" class="form-control form-control-sm bg-light" required></div>
                    ${addressHtml(true)}`;
                    html = wrapTabs(pHtml, bankTabHtml('brackets'));
                }
                // 3. VENDOR (NEW 4-TAB DESIGN - DOB, Marital Status, Comm & Corr Address Optional)
                else if (entityKey === 'vendor') {
                    html = buildVendorFullFormHtml();
                }
                // 4. LANDOWNER
                else if (entityKey === 'landowner') {
                    let pHtml = `
                    <input type="hidden" name="quick_add" value="1">
                    <div class="col-md-4"><label class="form-label small fw-bold">Company *</label><select name="company_id" id="qr_company_id" class="form-select form-select-sm" required></select></div>
                    <div class="col-md-4"><label class="form-label small fw-bold">Branch</label><select name="branch_id" id="qr_branch_id" class="form-select form-select-sm"><option value="">Head Office</option></select></div>
                    <div class="col-md-4"><label class="form-label small fw-bold">Phase *</label><select name="phase_id" id="qr_phase_id" class="form-select form-select-sm" required><option value="">Select Phase...</option></select></div>
                    <div class="col-md-4"><label class="form-label small fw-bold">Aadhar (12 Digits) </label><input type="text" name="lo_aadhar" id="qr_aadhar" class="form-control form-control-sm" maxlength="12"></div>
                    <div class="col-md-4"><label class="form-label small fw-bold">Landowner Name *</label><input type="text" name="land_owner_name" id="qr_name" class="form-control form-control-sm" required></div>
                    <div class="col-md-4"><label class="form-label small fw-bold">Father's Name *</label><input type="text" name="father_name" class="form-control form-control-sm" required></div>
                    <div class="col-md-3"><label class="form-label small fw-bold">DOB *</label><input type="date" name="lo_dob" class="form-control form-control-sm" required></div>
                    <div class="col-md-3"><label class="form-label small fw-bold">Gender *</label><select name="gender" class="form-select form-select-sm" required><option value="Male">Male</option><option value="Female">Female</option></select></div>
                    <div class="col-md-3"><label class="form-label small fw-bold">Marital Status *</label><select name="marital_status" class="form-select form-select-sm" required><option value="Married">Married</option><option value="Unmarried">Unmarried</option></select></div>
                    <div class="col-md-3"><label class="form-label small fw-bold">PAN No </label><input type="text" name="lo_pan" class="form-control form-control-sm text-uppercase" maxlength="10" ></div>
                    <div class="col-md-6"><label class="form-label small fw-bold">Mobile 1 *</label><input type="text" name="mobile1" class="form-control form-control-sm" maxlength="10" required></div>
                    <div class="col-md-6"><label class="form-label small fw-bold">Mobile 2 </label><input type="text" name="mobile2" class="form-control form-control-sm" maxlength="10" ></div>
                    ${addressHtml(true)}`;
                    let landTab = {
                        title: 'Land Info (Optional)',
                        html: `
                        <div class="col-md-4"><label class="form-label small fw-bold">Mauza Name</label><input type="text" name="mauze_name" class="form-control form-control-sm"></div>
                        <div class="col-md-4"><label class="form-label small fw-bold">New Khesra No</label><input type="text" name="khesra_no[new_khesra_no]" class="form-control form-control-sm"></div>
                        <div class="col-md-4"><label class="form-label small fw-bold">Old Khesra No</label><input type="text" name="khesra_no[old_khesra_no]" class="form-control form-control-sm"></div>
                        <div class="col-md-4"><label class="form-label small fw-bold">New Khata</label><input type="text" name="khata[new_khata]" class="form-control form-control-sm"></div>
                        <div class="col-md-4"><label class="form-label small fw-bold">Rate / Katha</label><input type="number" step="0.01" name="rate_per_katha" class="form-control form-control-sm"></div>
                        <div class="col-md-4"><label class="form-label small fw-bold">Total Land Value</label><input type="number" step="0.01" name="total_land_value" class="form-control form-control-sm"></div>`
                    };
                    html = wrapTabs(pHtml, bankTabHtml('brackets'), landTab);
                }
                // 5. AGENT
                else if (entityKey === 'agent') {
                    let pHtml = `
                    <input type="hidden" name="quick_add" value="1">
                    <input type="hidden" name="nationality" value="Indian">
                    <div class="col-md-4"><label class="form-label small fw-bold">Company *</label><select name="company_id" id="qr_company_id" class="form-select form-select-sm" required></select></div>
                    <div class="col-md-4"><label class="form-label small fw-bold">Branch *</label><select name="branch_id" id="qr_branch_id" class="form-select form-select-sm" required></select></div>
                    <div class="col-md-4"><label class="form-label small fw-bold">Agent ID</label><input type="text" name="agent_id" id="qr_auto_id" class="form-control form-control-sm fw-bold text-primary bg-light" readonly></div>
                    <div class="col-md-4"><label class="form-label small fw-bold">Aadhar (12 Digits) *</label><input type="text" name="aadhar_no" id="qr_aadhar" class="form-control form-control-sm" maxlength="12" required></div>
                    <div class="col-md-4"><label class="form-label small fw-bold">Full Name *</label><input type="text" name="full_name" id="qr_name" class="form-control form-control-sm" required></div>
                    <div class="col-md-4"><label class="form-label small fw-bold">Father's Name *</label><input type="text" name="father_name" class="form-control form-control-sm" required></div>
                    <div class="col-md-3"><label class="form-label small fw-bold">Joining Date *</label><input type="date" name="joining_date" class="form-control form-control-sm" value="${today}" required></div>
                    <div class="col-md-3"><label class="form-label small fw-bold">DOB *</label><input type="date" name="dob" class="form-control form-control-sm" required></div>
                    <div class="col-md-3"><label class="form-label small fw-bold">Gender *</label><select name="gender" class="form-select form-select-sm" required><option value="Male">Male</option><option value="Female">Female</option></select></div>
                    <div class="col-md-3"><label class="form-label small fw-bold">Marital Status *</label><select name="marital_status" class="form-select form-select-sm" required><option value="Unmarried">Unmarried</option><option value="Married">Married</option></select></div>
                    <div class="col-md-4"><label class="form-label small fw-bold">Contact No *</label><input type="text" name="contact_no" class="form-control form-control-sm" maxlength="10" required></div>
                    <div class="col-md-4"><label class="form-label small fw-bold">Alternate No </label><input type="text" name="alternate_no" class="form-control form-control-sm" maxlength="10" ></div>
                    <div class="col-md-4"><label class="form-label small fw-bold">PAN No</label><input type="text" name="pan_no" class="form-control form-control-sm text-uppercase" maxlength="10"></div>
                    ${addressHtml(true)}`;
                    html = wrapTabs(pHtml, bankTabHtml('brackets'));
                }
                // 6. CUSTOMER
                else if (entityKey === 'customer') {
                    let pHtml = `
                    <input type="hidden" name="quick_add" value="1">
                    <input type="hidden" name="nationality" value="Indian">
                    <div class="col-md-3"><label class="form-label small fw-bold">Company *</label><select name="company_id" id="qr_company_id" class="form-select form-select-sm" required></select></div>
                    <div class="col-md-3"><label class="form-label small fw-bold">Branch</label><select name="branch_id" id="qr_branch_id" class="form-select form-select-sm"><option value="">Head Office</option></select></div>
                    <div class="col-md-3"><label class="form-label small fw-bold">Customer ID *</label><input type="text" name="customer_id" id="qr_auto_id" class="form-control form-control-sm fw-bold text-primary bg-light" required></div>
                    <div class="col-md-3"><label class="form-label small fw-bold">Customer Code *</label><input type="text" name="customer_code" id="qr_cust_code" class="form-control form-control-sm fw-bold text-success bg-light" required></div>
                    <div class="col-md-4"><label class="form-label small fw-bold">Team Head *</label><select name="team_head" id="qr_team_head" class="form-select form-select-sm" required><option value="">Select Team Head...</option></select></div>
                    <div class="col-md-4"><label class="form-label small fw-bold">Aadhar (12 Digits) *</label><input type="text" name="aadhar_number" id="qr_aadhar" class="form-control form-control-sm" maxlength="12" required></div>
                    <div class="col-md-4"><label class="form-label small fw-bold">Registration Date *</label><input type="date" name="registration_date" class="form-control form-control-sm" value="${today}" required></div>
                    <div class="col-md-4"><label class="form-label small fw-bold">Full Name *</label><input type="text" name="customer_name" id="qr_name" class="form-control form-control-sm" required></div>
                    <div class="col-md-4"><label class="form-label small fw-bold">Father's Name *</label><input type="text" name="father_name" class="form-control form-control-sm" required></div>
                    <div class="col-md-4"><label class="form-label small fw-bold">DOB *</label><input type="date" name="dob" class="form-control form-control-sm" required></div>
                    <div class="col-md-3"><label class="form-label small fw-bold">Gender *</label><select name="gender" class="form-select form-select-sm" required><option value="Male">Male</option><option value="Female">Female</option></select></div>
                    <div class="col-md-3"><label class="form-label small fw-bold">Marital Status *</label><select name="marital_status" class="form-select form-select-sm" required><option value="Unmarried">Unmarried</option><option value="Married">Married</option></select></div>
                    <div class="col-md-3"><label class="form-label small fw-bold">Mobile *</label><input type="text" name="customer_mobile" class="form-control form-control-sm" maxlength="10" required></div>
                    <div class="col-md-3"><label class="form-label small fw-bold">PAN No</label><input type="text" name="pan_number" class="form-control form-control-sm text-uppercase" maxlength="10" ></div>
                    <div class="col-md-4"><label class="form-label small fw-bold">Auto Password *</label><input type="text" name="password" id="qr_pass" class="form-control form-control-sm bg-light" required></div>
                    ${addressHtml(true)}`;
                    html = wrapTabs(pHtml, bankTabHtml('brackets', false));
                }
                // 7 & 8. CEO / DIRECTOR
                else if (entityKey === 'ceo' || entityKey === 'director') {
                    let isCeo = entityKey === 'ceo';
                    let pHtml =
                        `
                    <input type="hidden" name="status" value="active">
                    ${isCeo ? `<div class="col-md-4"><label class="form-label small fw-bold">CEO ID</label><input type="text" name="ceo_id" id="qr_auto_id" class="form-control form-control-sm fw-bold text-primary bg-light" readonly></div>` : ''}
                    <div class="col-md-4"><label class="form-label small fw-bold">Full Name *</label><input type="text" name="full_name" id="qr_name" class="form-control form-control-sm" required></div>
                    <div class="col-md-4"><label class="form-label small fw-bold">Designation *</label><input type="text" name="designation" class="form-control form-control-sm bg-light" value="${isCeo ? 'CEO' : 'Director'}" readonly required></div>
                    <div class="col-md-4"><label class="form-label small fw-bold">Contact No *</label><input type="text" name="contact_no" class="form-control form-control-sm" maxlength="15" required></div>
                    <div class="col-md-4"><label class="form-label small fw-bold">Aadhar Card No *</label><input type="text" name="aadhar_no" id="qr_aadhar" class="form-control form-control-sm" maxlength="12" required></div>
                    <div class="col-md-4"><label class="form-label small fw-bold">Email ID</label><input type="email" name="email" class="form-control form-control-sm"></div>
                    <div class="col-md-4"><label class="form-label small fw-bold">PAN No</label><input type="text" name="pan_no" class="form-control form-control-sm text-uppercase" maxlength="10"></div>
                    <div class="col-md-4"><label class="form-label small fw-bold">Marital Status</label><select name="marital_status" class="form-select form-select-sm"><option value="Unmarried">Unmarried</option><option value="Married">Married</option></select></div>
                    <div class="col-md-4"><label class="form-label small fw-bold">Auto Password</label><input type="text" name="password" id="qr_pass" class="form-control form-control-sm bg-light" readonly></div>
                    <div class="col-12"><label class="form-label small fw-bold">Address</label><textarea name="communication_address" class="form-control form-control-sm" rows="2"></textarea></div>`;
                    html = wrapTabs(pHtml, bankTabHtml('single'));
                }
                // 9. COMPANY
                else if (entityKey === 'company') {
                    html = `
                    <input type="hidden" name="status" value="active">
                    <input type="hidden" name="board_assignments" value="[]">
                    <div class="row g-3">
                        <div class="col-md-6"><label class="form-label small fw-bold">Company Name *</label><input type="text" name="company_name" id="qr_name" class="form-control form-control-sm" required></div>
                        <div class="col-md-3"><label class="form-label small fw-bold">Prefix Code *</label><input type="text" name="company_code" id="qr_auto_id" class="form-control form-control-sm text-uppercase" maxlength="10" required></div>
                        <div class="col-md-3"><label class="form-label small fw-bold">CIN Number *</label><input type="text" name="cin_no" class="form-control form-control-sm text-uppercase" required></div>
                        <div class="col-md-4"><label class="form-label small fw-bold">Phone</label><input type="text" name="phone" class="form-control form-control-sm"></div>
                        <div class="col-md-4"><label class="form-label small fw-bold">Email</label><input type="email" name="email" class="form-control form-control-sm"></div>
                        <div class="col-md-4"><label class="form-label small fw-bold">GST No</label><input type="text" name="gst_no" class="form-control form-control-sm text-uppercase"></div>
                        <div class="col-md-4"><label class="form-label small fw-bold">State</label><input type="text" name="state" class="form-control form-control-sm"></div>
                        <div class="col-md-4"><label class="form-label small fw-bold">District</label><input type="text" name="district" class="form-control form-control-sm"></div>
                        <div class="col-md-4"><label class="form-label small fw-bold">Address</label><input type="text" name="address" class="form-control form-control-sm"></div>
                    </div>`;
                }
                // 10. BRANCH
                else if (entityKey === 'branch') {
                    html = `
                    <div class="row g-3">
                        <div class="col-md-6"><label class="form-label small fw-bold">Assign Company *</label><select name="company_id" id="qr_company_id" class="form-select form-select-sm" required></select></div>
                        <div class="col-md-6"><label class="form-label small fw-bold">Branch Name *</label><input type="text" name="branch_name" id="qr_name" class="form-control form-control-sm" required></div>
                        <div class="col-md-4"><label class="form-label small fw-bold">Branch Code</label><input type="text" name="branch_code" class="form-control form-control-sm"></div>
                        <div class="col-md-4"><label class="form-label small fw-bold">State *</label><input type="text" name="branch_state" class="form-control form-control-sm" required></div>
                        <div class="col-md-4"><label class="form-label small fw-bold">District *</label><input type="text" name="branch_district" class="form-control form-control-sm" required></div>
                        <div class="col-md-4"><label class="form-label small fw-bold">Opening Date *</label><input type="date" name="opening_date" class="form-control form-control-sm" value="${today}" required></div>
                        <div class="col-md-8"><label class="form-label small fw-bold">Full Address</label><input type="text" name="branch_location" class="form-control form-control-sm"></div>
                    </div>`;
                }

                $('#qrFormBody').html(html);
                $('#quickRegisterFormModal').modal('show');
                initQuickFormDependencies(entityKey, dvCompId, dvBranchId);
            };

            function initQuickFormDependencies(entityKey, defaultCompId, defaultBranchId) {
                if ($('#qr_company_id').length) {
                    $.ajax({
                        url: '/api/v1/get-active-companies',
                        headers: qrHeaders(),
                        success: function(res) {
                            let opts = '<option value="">-- Select Company --</option>';
                            (res.data || []).forEach(c => {
                                let sel = String(c.id) === String(defaultCompId) ? 'selected' : '';
                                opts += `<option value="${c.id}" ${sel}>${c.company_name}</option>`;
                            });
                            $('#qr_company_id').html(opts).trigger('change');
                        }
                    });
                }

                if (entityKey === 'ceo') {
                    $.ajax({
                        url: '/api/v1/super-admins/next-id',
                        headers: qrHeaders(),
                        success: res => {
                            if (res.next_id) $('#qr_auto_id').val(res.next_id);
                        }
                    });
                }
            }

            // Cascading Company Change
            $(document).on('change', '#qr_company_id', function() {
                let compId = $(this).val();
                let entityKey = $('#qr_entity_type').val();
                if (!compId) return;

                if ($('#qr_branch_id').length) {
                    $.ajax({
                        url: `/api/v1/debit_vouchers/search-branches?q=&company_id=${compId}`,
                        headers: qrHeaders(),
                        success: function(res) {
                            let hoVal = (entityKey === 'member' || entityKey === 'agent') ?
                                `HO_${compId}` : '';
                            let opts = `<option value="${hoVal}">Head Office</option>`;
                            (res.data || []).forEach(b => opts +=
                                `<option value="${b.id}">${b.branch_name}</option>`);
                            $('#qr_branch_id').html(opts).trigger('change');
                        }
                    });
                }

                if ($('#qr_dept_id').length) {
                    let brVal = $('#qr_branch_id').val() || 'HO';
                    let deptUrl = entityKey === 'employee' ?
                        `/api/v1/departments/search-dynamic?q=&company_id=${compId}&branch_id=${brVal}&type=employee` :
                        `/api/v1/members/search-departments?q=&company_id=${compId}&branch_id=${brVal}`;
                    $.ajax({
                        url: deptUrl,
                        headers: qrHeaders(),
                        success: function(res) {
                            let opts = '<option value="">-- Select Dept --</option>';
                            (res.data || []).forEach(d => opts +=
                                `<option value="${d.id}">${d.department_name}</option>`);
                            $('#qr_dept_id').html(opts);
                        }
                    });
                }

                if ($('#qr_phase_id').length) {
                    $.ajax({
                        url: `/api/v1/landowners/dropdown/phases?company_id=${compId}`,
                        headers: qrHeaders(),
                        success: function(res) {
                            let opts = '<option value="">-- Select Phase --</option>';
                            (res.data || []).forEach(p => opts +=
                                `<option value="${p.id}">${p.phase_name}</option>`);
                            $('#qr_phase_id').html(opts);
                        }
                    });
                }

                if ($('#qr_team_head').length) {
                    $.ajax({
                        url: `/api/v1/declarations/search-team-heads?q=&company_id=${compId}`,
                        headers: qrHeaders(),
                        success: function(res) {
                            let opts = '<option value="">-- Select Team Head --</option>';
                            (res.data || []).forEach(m => opts +=
                                `<option value="${m.member_id}">${m.member_name} (${m.member_id})</option>`
                            );
                            $('#qr_team_head').html(opts);
                        }
                    });
                }

                if (entityKey === 'employee') {
                    $.ajax({
                        url: '/api/v1/employees/next-id',
                        type: 'POST',
                        headers: qrHeaders(),
                        data: {
                            company_id: compId
                        },
                        success: res => {
                            if (res.next_id) $('#qr_auto_id').val(res.next_id);
                        }
                    });
                } else if (entityKey === 'member') {
                    $.ajax({
                        url: `/api/v1/members/next-id?company_id=${compId}`,
                        headers: qrHeaders(),
                        success: res => {
                            if (res.next_id) $('#qr_auto_id').val(res.next_id);
                        }
                    });
                } else if (entityKey === 'vendor') {
                    $.ajax({
                        url: `/api/v1/vendors/next-id?company_id=${compId}&branch_id=${$('#qr_branch_id').val() || ''}`,
                        headers: qrHeaders(),
                        success: res => {
                            if (res.next_id) $('#qr_auto_id').val(res.next_id);
                        }
                    });
                } else if (entityKey === 'agent') {
                    $.ajax({
                        url: `/api/v1/agents/next-id?company_id=${compId}`,
                        headers: qrHeaders(),
                        success: res => {
                            if (res.next_id) $('#qr_auto_id').val(res.next_id);
                        }
                    });
                } else if (entityKey === 'customer') {
                    $.ajax({
                        url: `/api/v1/customers/generate-credentials?company_id=${compId}`,
                        headers: qrHeaders(),
                        success: res => {
                            if (res.customer_id) $('#qr_auto_id').val(res.customer_id);
                            if (res.customer_code) $('#qr_cust_code').val(res.customer_code);
                        }
                    });
                }
            });

            // Vendor Branch Change -> Update Next Vendor ID
            $(document).on('change', '#qr_branch_id', function() {
                if ($('#qr_entity_type').val() === 'vendor') {
                    let compId = $('#qr_company_id').val();
                    if (compId) {
                        $.ajax({
                            url: `/api/v1/vendors/next-id?company_id=${compId}&branch_id=${$(this).val() || ''}`,
                            headers: qrHeaders(),
                            success: res => {
                                if (res.next_id) $('#qr_auto_id').val(res.next_id);
                            }
                        });
                    }
                }
            });

            // Department -> Designation Cascade
            $(document).on('change', '#qr_dept_id', function() {
                let deptId = $(this).val();
                let entityKey = $('#qr_entity_type').val();
                if (!deptId) return;

                if (entityKey === 'employee' && $('#qr_desig_id').length) {
                    $.ajax({
                        url: `/api/v1/designations/search-dynamic?q=&department_id=${deptId}`,
                        headers: qrHeaders(),
                        success: function(res) {
                            let opts = '<option value="">-- Select Designation --</option>';
                            (res.data || []).forEach(d => opts +=
                                `<option value="${d.id}">${d.designation_name}</option>`);
                            $('#qr_desig_id').html(opts);
                        }
                    });
                } else if (entityKey === 'member' && $('#qr_mem_desig').length) {
                    $.ajax({
                        url: `/api/v1/members/available-designations?department_id=${deptId}`,
                        headers: qrHeaders(),
                        success: function(res) {
                            let opts = '<option value="">-- Select Designation --</option>';
                            (res.data || []).forEach(d => opts +=
                                `<option value="${d.designation_name}">${d.designation_name}</option>`
                            );
                            $('#qr_mem_desig').html(opts);
                        }
                    });
                }
            });

            // Vendor Marital Status Toggle
            $(document).on('change', '#qr_vd_marital', function() {
                let val = $(this).val();
                if (val === 'Married') {
                    $('#qr_vd_spouse_div, #qr_vd_anniv_div').removeClass('d-none');
                } else if (val === 'Other') {
                    $('#qr_vd_spouse_div').removeClass('d-none');
                    $('#qr_vd_anniv_div').addClass('d-none').find('input').val('');
                } else {
                    $('#qr_vd_spouse_div, #qr_vd_anniv_div').addClass('d-none').find('input').val('');
                }
            });

            // Vendor Multiple Bank Rows
            $(document).on('click', '#qrAddBankRowBtn', function() {
                let idx = $('#qrBankRowsContainer .qr-bank-row').length;
                $('#qrBankRowsContainer').append(createQrVendorBankRow(idx, {}, false));
            });

            $(document).on('click', '.qr-remove-bank-row', function() {
                $(this).closest('.qr-bank-row').remove();
                $('#qrBankRowsContainer .qr-bank-row').each(function(i) {
                    $(this).find('input, select').each(function() {
                        let n = $(this).attr('name');
                        if (n) $(this).attr('name', n.replace(/banks\[\d+\]/, `banks[${i}]`));
                    });
                });
            });

            // Vendor Smart Mobile (10) / Aadhar (12) Auto-Detect & Autofill
            function checkQrVendorIdentifier() {
                let val = ($('#qr_vd_smart_id').val() || '').replace(/\D/g, '').trim();
                $('#qr_vd_smart_id').val(val);
                let msgBox = $('#qrVdCheckMsg');

                if (val.length !== 10 && val.length !== 12) {
                    qrVdLastChecked = '';
                    msgBox.empty();
                    return;
                }

                if (val.length === 10) $('#qr_vd_mob').val(val).trigger('input');
                else if (val.length === 12) $('#qr_aadhar').val(val).trigger('input');

                if (val === qrVdLastChecked) return;
                qrVdLastChecked = val;

                let label = val.length === 12 ? 'Aadhar' : 'Mobile';
                msgBox.html(
                    `<span class="text-info small"><i class="fas fa-spinner fa-spin me-1"></i>Checking ${label}...</span>`
                );

                $.ajax({
                    url: '/api/v1/vendors/check-aadhar',
                    type: 'POST',
                    headers: qrHeaders(),
                    data: {
                        identifier: val,
                        aadhar: val
                    },
                    success: function(res) {
                        if (res.status === 'success' && res.data) {
                            let d = res.data;
                            msgBox.html(
                                `<span class="text-success small fw-bold"><i class="fas fa-check-circle me-1"></i>Matched by ${label}!</span>`
                            );
                            Swal.fire({
                                title: 'Existing Vendor Found',
                                text: `Autofill details for ${d.full_name || 'Vendor'} (${d.vendor_id || ''})?`,
                                icon: 'question',
                                showCancelButton: true,
                                confirmButtonText: 'Yes, Autofill'
                            }).then(r => {
                                if (!r.isConfirmed) return;
                                Object.keys(d).forEach(k => {
                                    if (['id', 'vendor_id', 'password', 'company_id',
                                            'branch_id', 'communication_address',
                                            'correspondence_address',
                                            'nominee_address_json', 'vendor_status'
                                        ].includes(k)) return;
                                    let inp = $(`#quickRegisterEntityForm [name="${k}"]`);
                                    if (inp.length && inp.attr('type') !== 'file' &&
                                        typeof d[k] !== 'object' && d[k] !== null) {
                                        inp.val(d[k]);
                                    }
                                });
                                $('#qr_vd_marital').trigger('change');
                                if (Array.isArray(d.banks) && d.banks.length > 0) {
                                    $('#qrBankRowsContainer').empty();
                                    d.banks.forEach((b, i) => $('#qrBankRowsContainer').append(
                                        createQrVendorBankRow(i, b, i === 0)));
                                }
                                $('#qr_name').trigger('input');
                            });
                        } else {
                            msgBox.html(
                                `<span class="text-muted small">Mapped to ${label === 'Aadhar' ? 'Aadhar No.' : 'Contact No.'}</span>`
                            );
                        }
                    },
                    error: () => msgBox.empty()
                });
            }

            $(document).on('input', '#qr_vd_smart_id', function() {
                clearTimeout(qrVdIdTimer);
                let v = $(this).val().replace(/\D/g, '');
                $(this).val(v);
                if (v.length === 10 || v.length === 12) qrVdIdTimer = setTimeout(checkQrVendorIdentifier, 500);
                else {
                    qrVdLastChecked = '';
                    $('#qrVdCheckMsg').empty();
                }
            });

            // Auto Password (Aadhar OR Mobile fallback)
            $(document).on('input', '#qr_name, #qr_aadhar, #qr_vd_mob', function() {
                let n = ($('#qr_name').val() || '').trim();
                let a = ($('#qr_aadhar').val() || '').replace(/\D/g, '');
                let m = ($('#qr_vd_mob').val() || '').replace(/\D/g, '');
                let src = a.length >= 4 ? a : m;
                if (n.length >= 1 && src.length >= 4 && $('#qr_pass').length) {
                    let p = n.split(' ')[0].substring(0, 3).toLowerCase();
                    $('#qr_pass').val(p.charAt(0).toUpperCase() + p.slice(1) + '@' + src.slice(-4));
                }
            });

            // Address Sync (Main & Nominee)
            $(document).on('change', '#qrSameAsComm', function() {
                let checked = $(this).is(':checked');
                $('#quickRegisterEntityForm .qr-comm').each(function() {
                    let target = $(this).attr('name').replace('comm_', 'corr_');
                    $(`#quickRegisterEntityForm [name="${target}"]`).val(checked ? $(this).val() : '')
                        .prop('readonly', checked);
                });
            });

            $(document).on('change', '#qrNomSameAsComm', function() {
                let checked = $(this).is(':checked');
                $('#quickRegisterEntityForm .qr-nom-comm').each(function() {
                    let target = $(this).attr('name').replace('nom_comm_', 'nom_corr_');
                    $(`#quickRegisterEntityForm [name="${target}"]`).val(checked ? $(this).val() : '')
                        .prop('readonly', checked);
                });
            });

            // Submit Quick Register Form & Auto-Select in Paid To
            $('#quickRegisterEntityForm').on('submit', function(e) {
                e.preventDefault();
                let entityKey = $('#qr_entity_type').val();
                let cfg = QR_CONFIG[entityKey];
                if (!cfg) return;

                // Hidden tabs ke required fields check karein aur missing hone par us tab par switch karein
                let firstMissing = null;
                $(this).find('[required]').each(function() {
                    let $el = $(this);
                    if ($el.prop('disabled')) return;
                    let val = ($el.val() || '').toString().trim();
                    if (val === '') {
                        firstMissing = $el;
                        return false;
                    }
                });

                if (firstMissing) {
                    let $pane = firstMissing.closest('.tab-pane');
                    if ($pane.length && !$pane.hasClass('active')) {
                        $(`#quickRegisterFormModal button[data-bs-target="#${$pane.attr('id')}"]`).tab('show');
                    }
                    firstMissing.addClass('is-invalid');
                    setTimeout(() => firstMissing.focus(), 200);
                    let lbl = firstMissing.closest('[class*="col-"]').find('label').first().text().replace('*',
                        '').trim() || 'Required field';
                    Swal.fire('Missing Field', `Please fill "${lbl}" before saving.`, 'warning');
                    return;
                }
                $(this).find('.is-invalid').removeClass('is-invalid');

                let fd = new FormData(this);
                let btn = $('#qrSaveBtn');
                let origHtml = btn.html();
                btn.prop('disabled', true).html(
                    '<span class="spinner-border spinner-border-sm me-1"></span> Saving...');

                let enteredName = ($('#qr_name').val() || '').trim();
                let enteredId = ($('#qr_auto_id').val() || '').trim();

                $.ajax({
                    url: cfg.url,
                    type: 'POST',
                    headers: qrHeaders(),
                    data: fd,
                    processData: false,
                    contentType: false,
                    success: function(res) {
                        let d = res.data || res;
                        let finalName = (d && d[cfg.nameKey]) ? d[cfg.nameKey] : enteredName;
                        let finalId = (d && d[cfg.idKey]) ? d[cfg.idKey] : enteredId;

                        $('#quickRegisterFormModal').modal('hide');
                        $('#quickRegisterTypeModal').modal('hide');

                        if (finalName && finalId) {
                            let formatted = `${finalName} - ${finalId} [${cfg.typeTag}]`;
                            $('#paidToList').append(`<option value="${formatted}">`);
                            $('#m_paid_to').val(formatted).trigger('input').trigger('change');
                        } else if (finalName) {
                            $('#m_paid_to').val(finalName).trigger('keyup');
                        }

                        Swal.fire({
                            icon: 'success',
                            title: 'Registered!',
                            text: `${finalName} added & selected in Paid To.`,
                            timer: 1600,
                            showConfirmButton: false
                        });
                    },
                    error: function(err) {
                        let msg = err.responseJSON?.message ||
                            'Please check required fields in all tabs.';
                        if (err.responseJSON?.errors) {
                            let firstKey = Object.keys(err.responseJSON.errors)[0];
                            msg = err.responseJSON.errors[firstKey][0];
                        }
                        Swal.fire('Validation Error', msg, 'error');
                    },
                    complete: function() {
                        btn.prop('disabled', false).html(origHtml);
                    }
                });
            });
        })();
    </script>
@endpush
