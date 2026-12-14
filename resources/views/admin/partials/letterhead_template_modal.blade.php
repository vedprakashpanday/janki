<!-- MASTER LETTERHEAD TEMPLATES MODAL (SCHEMA-DRIVEN ENGINE) -->
<div class="modal fade" id="masterTemplateModal" tabindex="-1" data-bs-backdrop="static" data-bs-focus="false">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow-lg rounded-4">
            <div class="modal-header bg-dark text-white">
                <h5 class="modal-title fw-bold">
                    <i class="fas fa-layer-group text-warning me-2"></i> Master Letterhead Templates
                </h5>
                <button type="button" class="btn-close btn-close-white shadow-none" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-3 p-md-4">
                <div class="row g-4">
                    <!-- LEFT: CREATE / EDIT TEMPLATE FORM -->
                    <div class="col-12 col-lg-7 border-end-lg">
                        <h6 class="fw-bold text-primary mb-3" id="tplFormHeading">
                            <i class="fas fa-plus-circle me-1"></i> Create / Update Master Template
                        </h6>
                        <form id="masterTemplateForm" class="row g-3">
                            <input type="hidden" id="tpl_edit_id">

                            <div class="col-12 col-md-6">
                                <label class="form-label small fw-bold">Template Name <span
                                        class="text-danger">*</span></label>
                                <input type="text" id="tpl_name" class="form-control"
                                    placeholder="e.g. Offer Letter / Plot Allotment" required>
                            </div>

                            <div class="col-12 col-md-6">
                                <label class="form-label small fw-bold">Category (Entity Schema) <span
                                        class="text-danger">*</span></label>
                                <select id="tpl_category" class="form-select" required>
                                    <option value="employee">Employee</option>
                                    <option value="members">Members (Associate)</option>
                                    <option value="customers">Customers</option>
                                    <option value="super_admins">Super Admins (CEO)</option>
                                    <option value="directors">Directors</option>
                                    <option value="vendors">Vendors</option>
                                    <option value="landowners">Landowners</option>
                                    <option value="agents">Agents</option>
                                    <option value="company">Company</option>
                                    <option value="branches">Branches</option>
                                    <option value="others">Others (Manual / Custom)</option>
                                </select>
                            </div>

                            <div class="col-12">
                                <label class="form-label small fw-bold">Default Subject</label>
                                <input type="text" id="tpl_subject" class="form-control"
                                    placeholder="e.g. Allotment Letter for Plot">
                            </div>

                            <!-- DYNAMIC SCHEMA PLACEHOLDER CHIPS + SEARCH + CUSTOM TAG BUILDER -->
                            <div class="col-12">
                                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-1">
                                    <label class="form-label small fw-bold text-muted mb-0">
                                        Click Tag to Insert in Body (<code
                                            class="text-primary">@{{ table.column }}</code>):
                                    </label>
                                    <div class="d-flex align-items-center gap-1">
                                        <input type="text" id="tplChipSearch" class="form-control form-control-sm"
                                            style="width: 175px;" placeholder="Search column/table...">
                                        <button type="button"
                                            class="btn btn-sm btn-outline-dark fw-semibold text-nowrap"
                                            onclick="addCustomPlaceholderChip()">
                                            <i class="fas fa-plus me-1"></i> Add Custom Field
                                        </button>
                                    </div>
                                </div>

                                <div id="tplSchemaGroupsContainer" class="p-2 bg-light rounded border"
                                    style="max-height: 210px; overflow-y: auto;">
                                    <div class="text-muted small text-center py-2">Loading schema columns...</div>
                                </div>
                            </div>

                            <div class="col-12">
                                <label class="form-label small fw-bold">Template Body <span
                                        class="text-danger">*</span></label>
                                <textarea id="tpl_body_editor" class="form-control" rows="8"></textarea>
                            </div>

                            <div class="col-12 d-flex justify-content-end gap-2">
                                <button type="button" class="btn btn-light border"
                                    onclick="resetMasterTemplateForm()">Reset</button>
                                <button type="submit" class="btn btn-primary px-4 fw-bold" id="btnSaveMasterTemplate">
                                    <i class="fas fa-save me-1"></i> Save Template
                                </button>
                            </div>
                        </form>
                    </div>

                    <!-- RIGHT: SAVED TEMPLATES LIST -->
                    <div class="col-12 col-lg-5">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h6 class="fw-bold text-dark mb-0"><i class="fas fa-list me-1"></i> Saved Templates</h6>
                            <span class="badge bg-secondary" id="tplTotalCount">0</span>
                        </div>
                        <div id="savedTemplatesList" style="max-height: 560px; overflow-y: auto;">
                            <div class="text-center text-muted py-4">Loading templates...</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
    <script>
        $(document).ready(function() {
            let masterTemplatesCache = [];
            let activeTemplateId = null;
            let resolvedState = {
                template: null,
                single_values: {},
                multi_records: {},
                manual_fields: [],
                selected_multi: {},
                manual_inputs: {}
            };

            // Prevent Bootstrap 5 modal focus trap from blocking selects & TinyMCE popups
            document.addEventListener('focusin', (e) => {
                if (e.target.closest(
                        ".tox-tinymce, .tox-tinymce-aux, .moxman-window, .tam-assetmanager-root") !==
                    null) {
                    e.stopImmediatePropagation();
                }
            });

            // ============================================================
            // 1. LOAD RELATIONAL SCHEMA & CHIPS FOR SELECTED CATEGORY
            // ============================================================
            window.loadCategorySchema = function(category) {
                let cat = (category || 'employee').toLowerCase().trim();
                $('#tplSchemaGroupsContainer').html(
                    '<div class="text-muted small text-center py-2"><i class="fas fa-spinner fa-spin me-1"></i> Fetching schema...</div>'
                );

                $.get(`/api/v1/letterhead-templates/schema/${encodeURIComponent(cat)}`, function(res) {
                    // Sync category dropdown options dynamically from backend registry
                    if (Array.isArray(res.categories) && res.categories.length) {
                        let currentCat = $('#tpl_category').val() || cat;
                        let opts = res.categories.map(c =>
                            `<option value="${c.key}">${c.label}</option>`).join('');
                        $('#tpl_category').html(opts).val(currentCat);
                    }

                    let groups = res.groups || [];
                    let html = '';

                    groups.forEach(grp => {
                        let badgeClass = grp.type === 'main' ?
                            'bg-primary' :
                            (grp.type === 'single' ? 'bg-success' : 'bg-warning text-dark');

                        let chipsHtml = (grp.columns || []).map(col => {
                            let rawTag = `\{\{${col.tag}\}\}`;
                            return `<span class="badge ${badgeClass} tpl-chip me-1 mb-1" style="cursor:pointer; font-weight:500;" data-tag="${rawTag}" data-search="${col.tag.toLowerCase()}">${col.tag}</span>`;
                        }).join('');

                        html += `
                        <div class="mb-2 tpl-schema-group">
                            <div class="small fw-bold text-dark mb-1" style="font-size: 11px;">
                                <i class="fas fa-database me-1 text-secondary"></i> ${grp.label}
                            </div>
                            <div class="d-flex flex-wrap">${chipsHtml}</div>
                        </div>`;
                    });

                    // Custom field section always available
                    html += `
                    <div class="mt-2 pt-2 border-top tpl-schema-group" id="tplCustomChipsGroup">
                        <div class="small fw-bold text-dark mb-1" style="font-size: 11px;">
                            <i class="fas fa-pen-nib me-1 text-secondary"></i> Custom Manual Fields (User Input at Letter Creation)
                        </div>
                        <div class="d-flex flex-wrap" id="tplCustomChipsWrap">
                            <span class="badge bg-dark tpl-chip me-1 mb-1" style="cursor:pointer;" data-tag="\{\{custom.remarks\}\}" data-search="custom.remarks">custom.remarks</span>
                            <span class="badge bg-dark tpl-chip me-1 mb-1" style="cursor:pointer;" data-tag="\{\{custom.effective_date\}\}" data-search="custom.effective_date">custom.effective_date</span>
                        </div>
                    </div>`;

                    $('#tplSchemaGroupsContainer').html(html);
                    $('#tplChipSearch').trigger('input');
                }).fail(function(err) {
                    $('#tplSchemaGroupsContainer').html(
                        `<div class="text-danger small p-2">Schema load failed: ${err.responseJSON?.message || 'Server error'}</div>`
                    );
                });
            };

            $('#tpl_category').on('change', function() {
                loadCategorySchema($(this).val());
            });

            // Search filter for table.column chips
            $('#tplChipSearch').on('input', function() {
                let q = $(this).val().toLowerCase().trim();
                $('.tpl-chip').each(function() {
                    let text = $(this).data('search') || $(this).text().toLowerCase();
                    $(this).toggle(!q || text.includes(q));
                });
                $('.tpl-schema-group').each(function() {
                    let visibleChips = $(this).find('.tpl-chip:visible').length;
                    $(this).toggle(visibleChips > 0 || $(this).attr('id') ===
                        'tplCustomChipsGroup');
                });
            });

            // Add Custom Field (+ Add Custom Field button)
            window.addCustomPlaceholderChip = function() {
                Swal.fire({
                    title: 'Add Custom Placeholder',
                    input: 'text',
                    inputLabel: 'Field name (e.g. effective_date, reason, bonus_amount)',
                    inputPlaceholder: 'effective_date',
                    showCancelButton: true,
                    confirmButtonText: 'Add & Insert'
                }).then(result => {
                    if (!result.isConfirmed || !result.value) return;
                    let clean = result.value.trim().toLowerCase().replace(/[^a-z0-9_]/g, '_');
                    if (!clean) return;
                    let tag = `\{\{custom.${clean}\}\}`;
                    $('#tplCustomChipsWrap').append(
                        `<span class="badge bg-dark tpl-chip me-1 mb-1" style="cursor:pointer;" data-tag="${tag}" data-search="custom.${clean}">custom.${clean}</span>`
                    );
                    insertTagIntoTemplateEditor(tag);
                });
            };

            function insertTagIntoTemplateEditor(tag) {
                if (typeof tinymce !== 'undefined' && tinymce.get('tpl_body_editor')) {
                    tinymce.get('tpl_body_editor').execCommand('mceInsertContent', false, tag);
                } else {
                    let ta = $('#tpl_body_editor');
                    ta.val(ta.val() + ' ' + tag);
                }
            }

            $(document).on('click', '.tpl-chip', function() {
                insertTagIntoTemplateEditor($(this).data('tag'));
            });

            // Modal open initialization
            $('#masterTemplateModal').on('shown.bs.modal', function() {
                if (typeof tinymce !== 'undefined' && !tinymce.get('tpl_body_editor')) {
                    tinymce.init({
                        selector: '#tpl_body_editor',
                        height: 260,
                        menubar: false,
                        plugins: ['lists', 'link', 'table', 'code'],
                        toolbar: 'undo redo | bold italic underline | alignleft aligncenter alignright | bullist numlist | table code'
                    });
                }
                loadCategorySchema($('#tpl_category').val() || 'employee');
                loadMasterTemplates();
            });

            // ============================================================
            // 2. CRUD: LOAD, SAVE, EDIT, DELETE TEMPLATES
            // ============================================================
            window.loadMasterTemplates = function() {
                $.ajax({
                    url: '/api/v1/letterhead-templates',
                    type: 'GET',
                    success: function(res) {
                        masterTemplatesCache = res.data || [];
                        $('#tplTotalCount').text(masterTemplatesCache.length);

                        // Populate dropdown inside Create Letterhead modal
                        let dropdown = $('#select_master_template');
                        if (dropdown.length) {
                            let currentVal = dropdown.val();
                            dropdown.html(
                                '<option value="">-- Blank / Custom Letter (No Template) --</option>'
                            );
                            masterTemplatesCache.forEach(tpl => {
                                let label = tpl.template_name || tpl.name || 'Untitled';
                                let cat = (tpl.category || 'general').toUpperCase();
                                dropdown.append(
                                    `<option value="${tpl.id}">[${cat}] ${label}</option>`
                                );
                            });
                            if (currentVal) dropdown.val(currentVal);
                        }

                        // Render right-side saved list
                        let listHtml = '';
                        masterTemplatesCache.forEach(tpl => {
                            let title = tpl.template_name || tpl.name || 'Untitled';
                            let subj = tpl.default_subject || tpl.subject ||
                                'No default subject';
                            listHtml += `
                            <div class="card border mb-2 shadow-sm">
                                <div class="card-body p-3">
                                    <div class="d-flex justify-content-between align-items-start gap-2">
                                        <div>
                                            <span class="badge bg-primary-subtle text-primary text-uppercase mb-1">${tpl.category || 'general'}</span>
                                            <h6 class="fw-bold mb-1 text-dark">${title}</h6>
                                            <small class="text-muted d-block text-truncate" style="max-width: 240px;">${subj}</small>
                                        </div>
                                        <div class="d-flex gap-1">
                                            <button type="button" class="btn btn-sm btn-light text-primary border" onclick="editMasterTemplate(${tpl.id})" title="Edit">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            <button type="button" class="btn btn-sm btn-light text-danger border" onclick="deleteMasterTemplate(${tpl.id})" title="Delete">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>`;
                        });
                        $('#savedTemplatesList').html(listHtml ||
                            '<div class="text-center text-muted py-4">No templates saved yet.</div>'
                        );
                    },
                    error: function(err) {
                        $('#savedTemplatesList').html(
                            `<div class="alert alert-danger small m-2">${err.responseJSON?.message || 'Failed to load templates.'}</div>`
                        );
                    }
                });
            };

            setTimeout(() => loadMasterTemplates(), 250);

            window.resetMasterTemplateForm = function() {
                $('#masterTemplateForm')[0].reset();
                $('#tpl_edit_id').val('');
                $('#tplFormHeading').html(
                    '<i class="fas fa-plus-circle me-1"></i> Create / Update Master Template');
                if (typeof tinymce !== 'undefined' && tinymce.get('tpl_body_editor')) {
                    tinymce.get('tpl_body_editor').setContent('');
                }
                loadCategorySchema($('#tpl_category').val() || 'employee');
            };

            window.editMasterTemplate = function(id) {
                let tpl = masterTemplatesCache.find(t => t.id == id);
                if (!tpl) return;

                let title = tpl.template_name || tpl.name || '';
                let subj = tpl.default_subject || tpl.subject || '';
                let bodyHtml = tpl.content || tpl.body || '';

                $('#tpl_edit_id').val(tpl.id);
                $('#tpl_name').val(title);
                $('#tpl_category').val(tpl.category || 'employee');
                $('#tpl_subject').val(subj);

                loadCategorySchema(tpl.category || 'employee');

                if (typeof tinymce !== 'undefined' && tinymce.get('tpl_body_editor')) {
                    tinymce.get('tpl_body_editor').setContent(bodyHtml);
                } else {
                    $('#tpl_body_editor').val(bodyHtml);
                }
                $('#tplFormHeading').html(`<i class="fas fa-edit me-1 text-warning"></i> Editing: ${title}`);
            };

            window.deleteMasterTemplate = function(id) {
                Swal.fire({
                    title: 'Delete this Template?',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#d33',
                    confirmButtonText: 'Yes, Delete'
                }).then(r => {
                    if (r.isConfirmed) {
                        $.ajax({
                            url: `/api/v1/letterhead-templates/${id}`,
                            type: 'DELETE',
                            success: () => {
                                loadMasterTemplates();
                                resetMasterTemplateForm();
                            }
                        });
                    }
                });
            };

            $('#masterTemplateForm').on('submit', function(e) {
                e.preventDefault();
                if (typeof tinymce !== 'undefined' && tinymce.get('tpl_body_editor')) tinymce.triggerSave();

                let editId = $('#tpl_edit_id').val();
                let url = editId ? `/api/v1/letterhead-templates/${editId}` :
                    '/api/v1/letterhead-templates';
                let bodyContent = (typeof tinymce !== 'undefined' && tinymce.get('tpl_body_editor')) ?
                    tinymce.get('tpl_body_editor').getContent() :
                    $('#tpl_body_editor').val();

                let payload = {
                    template_name: $('#tpl_name').val(),
                    category: $('#tpl_category').val(),
                    default_subject: $('#tpl_subject').val(),
                    content: bodyContent
                };
                if (editId) payload._method = 'PUT';

                $.post(url, payload, function(res) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Saved!',
                        text: res.message,
                        timer: 1500,
                        showConfirmButton: false
                    });
                    resetMasterTemplateForm();
                    loadMasterTemplates();
                }).fail(err => Swal.fire('Error', err.responseJSON?.message ||
                    'Failed to save template.', 'error'));
            });

            // ============================================================
            // 3. LIVE TEMPLATE RESOLVER & MULTI-RECORD DROPDOWN ENGINE
            // ============================================================
            function triggerTemplateResolve() {
                if (!activeTemplateId) return;

                let entityCode = ($('#f_emp').val() || '').trim();

                $.post('/api/v1/letterhead-templates/resolve', {
                    template_id: activeTemplateId,
                    entity_code: entityCode
                }, function(res) {
                    resolvedState.template = res.template || null;
                    resolvedState.single_values = res.single_values || {};
                    resolvedState.multi_records = res.multi_records || {};
                    resolvedState.manual_fields = res.manual_fields || [];
                    resolvedState.selected_multi = {};

                    // Auto-select first record if a multi-record table has exactly 1 record
                    Object.keys(resolvedState.multi_records).forEach(tbl => {
                        let grp = resolvedState.multi_records[tbl];
                        if (Array.isArray(grp.records) && grp.records.length === 1) {
                            resolvedState.selected_multi[tbl] = 0;
                        }
                    });

                    renderDynamicControls();
                    applyResolvedContentToLetterhead();
                }).fail(err => {
                    console.error('Resolve template failed:', err);
                });
            }

            function renderDynamicControls() {
                let container = $('#dynamicPlaceholderFields');
                if (!container.length) return;
                container.empty();

                let hasAnyControls = false;

                // A. Multi-Record Dropdowns (1:Many tables like bookings, receipt_vouchers, employee_loans)
                Object.keys(resolvedState.multi_records).forEach(tbl => {
                    let grp = resolvedState.multi_records[tbl];
                    hasAnyControls = true;

                    let opts = `<option value="">-- ${grp.title} (${grp.records.length} found) --</option>`;
                    grp.records.forEach((rec, idx) => {
                        let sel = (resolvedState.selected_multi[tbl] === idx) ? 'selected' : '';
                        opts += `<option value="${idx}" ${sel}>${rec.label}</option>`;
                    });

                    container.append(`
                    <div class="col-12 col-md-6">
                        <label class="form-label small fw-bold mb-1 text-primary">
                            <i class="fas fa-list-ul me-1"></i> ${grp.title}
                        </label>
                        <select class="form-select form-select-sm border-primary dyn-multi-select" data-table="${tbl}">
                            ${opts}
                        </select>
                    </div>
                `);
                });

                // B. Manual / Custom Fields 
                (resolvedState.manual_fields || []).forEach(mf => {
                    hasAnyControls = true;
                    let existingVal = resolvedState.manual_inputs[mf.tag] || '';
                    container.append(`
                    <div class="col-6 col-md-3">
                        <label class="form-label small fw-bold mb-1">${mf.label}</label>
                        <input type="text" class="form-control form-control-sm dyn-manual-input"
                            data-tag="${mf.tag}" value="${String(existingVal).replace(/"/g, '&quot;')}"
                            placeholder="Enter ${mf.label}">
                    </div>
                `);
                });

                if (hasAnyControls) {
                    $('#dynamicPlaceholdersBox').show();
                } else {
                    $('#dynamicPlaceholdersBox').hide();
                }
            }

            function applyResolvedContentToLetterhead() {
                let tpl = resolvedState.template;
                if (!tpl) return;

                let rawSubject = tpl.default_subject || tpl.subject || '';
                let rawBody = tpl.content || tpl.body || '';

                // Merge Single Values + Selected Multi-Record Sibling Values + Manual Inputs
                let valueMap = Object.assign({}, resolvedState.single_values);

                Object.keys(resolvedState.multi_records).forEach(tbl => {
                    let grp = resolvedState.multi_records[tbl];
                    let selIdx = resolvedState.selected_multi[tbl];
                    if (selIdx !== undefined && selIdx !== '' && grp.records[selIdx]) {
                        Object.assign(valueMap, grp.records[selIdx].values || {});
                    }
                });

                Object.keys(resolvedState.manual_inputs).forEach(tag => {
                    if (resolvedState.manual_inputs[tag] !== '') {
                        valueMap[tag] = resolvedState.manual_inputs[tag];
                    }
                });

                // Replace all occurrences
                let replaceFn = function(str) {
                    return str.replace(/\{\{\s*([a-zA-Z0-9_.-]+)\s*\}\}/g, function(fullMatch, tagKey) {
                        if (Object.prototype.hasOwnProperty.call(valueMap, tagKey) && valueMap[
                                tagKey] !== '' && valueMap[tagKey] !== null) {
                            return valueMap[tagKey];
                        }
                        return fullMatch;
                    });
                };

                let finalSubject = replaceFn(rawSubject);
                let finalBody = replaceFn(rawBody);

                if (finalSubject) $('#f_sub').val(finalSubject);
                if (typeof tinymce !== 'undefined' && tinymce.get('message_editor')) {
                    tinymce.get('message_editor').setContent(finalBody);
                }
            }

            // Template Dropdown Change
            $('#select_master_template').on('change', function() {
                let val = $(this).val();
                resolvedState.manual_inputs = {};
                if (!val) {
                    activeTemplateId = null;
                    resolvedState.template = null;
                    $('#dynamicPlaceholdersBox').hide();
                    $('#dynamicPlaceholderFields').empty();
                    return;
                }
                activeTemplateId = val;
                triggerTemplateResolve();
            });

            // Entity Change (Assigned To)
            $('#f_emp').on('change blur', function() {
                if (activeTemplateId) {
                    triggerTemplateResolve();
                }
            });

            // Multi-Record Dropdown Change -> Auto-Fill all sibling columns live
            $(document).on('change', '.dyn-multi-select', function() {
                let tbl = $(this).data('table');
                let idx = $(this).val();
                if (idx === '') {
                    delete resolvedState.selected_multi[tbl];
                } else {
                    resolvedState.selected_multi[tbl] = parseInt(idx, 10);
                }
                applyResolvedContentToLetterhead();
            });

            // Manual / Custom Input Change -> Live update TinyMCE
            $(document).on('input', '.dyn-manual-input', function() {
                let tag = $(this).data('tag');
                resolvedState.manual_inputs[tag] = $(this).val();
                applyResolvedContentToLetterhead();
            });
        });
    </script>
@endpush
