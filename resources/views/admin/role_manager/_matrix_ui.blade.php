<style>
    .perm-matrix-wrapper {
        background: #fff;
        border-radius: 14px;
        border: 1px solid #e2e8f0;
        box-shadow: 0 6px 18px rgba(26, 54, 93, 0.06);
        overflow: hidden;
    }

    .perm-toolbar {
        background: #f8fafc;
        border-bottom: 1px solid #e2e8f0;
        padding: 14px 18px;
    }

    /* Desktop / Laptop / Projector Sticky Matrix */
    .matrix-scroll-container {
        max-height: 68vh;
        overflow: auto;
        position: relative;
    }

    .matrix-table {
        width: 100%;
        border-collapse: separate;
        border-spacing: 0;
        font-size: clamp(12px, 0.85vw, 14px);
    }

    .matrix-table thead th {
        position: sticky;
        top: 0;
        z-index: 20;
        background: #1A365D;
        color: #ffffff;
        padding: 12px 14px;
        border-bottom: 2px solid #D69E2E;
        border-right: 1px solid rgba(255, 255, 255, 0.12);
        text-align: center;
        white-space: nowrap;
        font-weight: 600;
    }

    .matrix-table thead th.sticky-module-col {
        left: 0;
        z-index: 30;
        text-align: left;
        min-width: 220px;
        max-width: 280px;
        background: #132846;
        box-shadow: 3px 0 6px rgba(0, 0, 0, 0.12);
    }

    .matrix-table tbody td {
        padding: 10px 14px;
        border-bottom: 1px solid #edf2f7;
        border-right: 1px solid #f1f5f9;
        text-align: center;
        vertical-align: middle;
        background: #ffffff;
        transition: background-color 0.15s ease;
    }

    .matrix-table tbody tr:hover td {
        background: #f8fafc;
    }

    .matrix-table tbody td.sticky-module-col {
        position: sticky;
        left: 0;
        z-index: 10;
        text-align: left;
        background: #ffffff;
        font-weight: 600;
        color: #1e293b;
        box-shadow: 3px 0 6px rgba(0, 0, 0, 0.05);
    }

    .matrix-table tbody tr:hover td.sticky-module-col {
        background: #f1f5f9;
    }

    .perm-check-input {
        width: 18px;
        height: 18px;
        cursor: pointer;
        border: 2px solid #94a3b8;
        border-radius: 4px;
    }
    .perm-check-input:checked {
        background-color: #10b981;
        border-color: #10b981;
    }

    /* Source Badges: G = Grade, D = Designation, I = Individual */
    .src-badge-wrap {
        display: inline-flex;
        gap: 2px;
        margin-left: 5px;
        vertical-align: middle;
    }
    .src-badge {
        font-size: 9px;
        font-weight: 700;
        padding: 1px 4px;
        border-radius: 4px;
        line-height: 1.2;
    }
    .src-G { background: #dbeafe; color: #1d4ed8; }
    .src-D { background: #fef3c7; color: #b45309; }
    .src-I { background: #dcfce7; color: #15803d; }

    /* Mobile / Tablet Accordion Cards (< 992px) */
    .mobile-module-card {
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        margin-bottom: 10px;
        background: #fff;
        overflow: hidden;
    }
    .mobile-module-header {
        background: #f8fafc;
        padding: 12px 14px;
        display: flex;
        justify-content: space-between;
        align-items: center;
        cursor: pointer;
        font-weight: 700;
        color: #1A365D;
        font-size: 13px;
    }
    .mobile-module-body {
        padding: 10px 14px;
        border-top: 1px solid #edf2f7;
        display: none;
    }
    .mobile-module-body.open { display: block; }

    .mobile-action-row {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 7px 0;
        border-bottom: 1px dashed #f1f5f9;
        font-size: 13px;
    }
    .mobile-action-row:last-child { border-bottom: none; }

    .sticky-save-bar {
        background: #ffffff;
        border-top: 1px solid #e2e8f0;
        padding: 14px 18px;
        position: sticky;
        bottom: 0;
        z-index: 25;
    }
</style>

<div class="perm-matrix-wrapper" id="reusableMatrixRoot">
    <!-- Top Toolbar -->
    <div class="perm-toolbar d-flex flex-column flex-md-row justify-content-between align-items-stretch align-items-md-center gap-2">
        <div class="d-flex align-items-center gap-2 flex-grow-1" style="max-width: 360px;">
            <i class="fas fa-search text-muted"></i>
            <input type="text" class="form-control form-control-sm" id="matrixModuleSearch" placeholder="Filter modules (e.g. leads, bookings, salary)...">
        </div>

        <div class="d-flex flex-wrap align-items-center justify-content-between justify-content-md-end gap-2">
            <!-- Legend -->
            <div class="small text-muted d-none d-sm-flex align-items-center gap-2 me-2" id="matrixSourceLegend">
                <span><span class="src-badge src-G">G</span> Grade</span>
                <span><span class="src-badge src-D">D</span> Designation</span>
                <span><span class="src-badge src-I">I</span> Individual</span>
            </div>

            <button type="button" class="btn btn-sm btn-outline-success fw-bold" id="matrixSelectAllBtn">
                <i class="fas fa-check-double me-1"></i> Select All
            </button>
            <button type="button" class="btn btn-sm btn-outline-secondary fw-bold" id="matrixClearAllBtn">
                <i class="fas fa-times me-1"></i> Clear All
            </button>
        </div>
    </div>

    <!-- Bulk Mode Banner (Visible only when multiple targets are selected) -->
    <div id="bulkSaveModeBar" class="alert alert-warning border-0 rounded-0 mb-0 py-2 px-3 d-none d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-center gap-2">
        <div class="small">
            <i class="fas fa-users me-1"></i>
            <strong>Bulk Selection Active (<span id="bulkTargetCount">0</span> users):</strong>
            Choose how checked permissions apply:
        </div>
        <div class="d-flex gap-3 small">
            <div class="form-check mb-0">
                <input class="form-check-input" type="radio" name="bulk_save_mode" id="modeAppend" value="append" checked>
                <label class="form-check-label fw-bold text-success" for="modeAppend">Append (Keep Existing)</label>
            </div>
            <div class="form-check mb-0">
                <input class="form-check-input" type="radio" name="bulk_save_mode" id="modeReplace" value="replace">
                <label class="form-check-label fw-bold text-danger" for="modeReplace">Replace (Overwrite)</label>
            </div>
        </div>
    </div>

    <!-- Desktop / Projector Sticky Table (>= 992px) -->
    <div class="matrix-scroll-container d-none d-lg-block">
        <table class="matrix-table" id="desktopPermMatrixTable">
            <thead>
                <tr id="matrixTableHeadRow"></tr>
            </thead>
            <tbody id="matrixTableBody"></tbody>
        </table>
    </div>

    <!-- Mobile / Tablet Accordion Cards (< 992px) -->
    <div class="p-3 d-block d-lg-none" id="mobilePermAccordion"></div>

    <!-- Bottom Action Bar -->
    <div class="sticky-save-bar d-flex justify-content-between align-items-center gap-2">
        <div class="small text-muted">
            Selected: <strong class="text-dark" id="selectedPermCount">0</strong> permissions
        </div>
        <button type="button" class="btn btn-success px-4 fw-bold shadow-sm matrix-save-action-btn" id="matrixSaveBtn">
            <i class="fas fa-save me-1"></i> Save Permissions
        </button>
    </div>
</div>

<script>
window.renderPermissionMatrix = function(payload, options = {}) {
    const actions = payload.actions || [];
    const modules = payload.modules || [];
    const selectedSet = new Set(payload.selected_perms || []);
    const sources = payload.sources || {};
    const isBulk = !!payload.is_bulk;

    const $saveBtn = $('.matrix-save-action-btn');
    if (options.saveBtnId) $saveBtn.attr('id', options.saveBtnId);
    if (options.saveBtnText) $saveBtn.html('<i class="fas fa-save me-1"></i> ' + options.saveBtnText);

    if (isBulk) {
        $('#bulkSaveModeBar').removeClass('d-none');
        $('#bulkTargetCount').text(payload.target_count || '');
        $('#matrixSourceLegend').addClass('d-none');
    } else {
        $('#bulkSaveModeBar').addClass('d-none');
        $('#matrixSourceLegend').removeClass('d-none');
    }

    // 1. Desktop Header with Column Select-All
    let headHtml = '<th class="sticky-module-col">Module / Permission</th>';
    actions.forEach(act => {
        headHtml += `<th>
            <div class="d-flex flex-column align-items-center gap-1">
                <span>${act.action_name}</span>
                <input type="checkbox" class="form-check-input col-select-all" data-col="${act.action_slug}" title="Toggle ${act.action_name} for all modules">
            </div>
        </th>`;
    });
    $('#matrixTableHeadRow').html(headHtml);

    // 2. Desktop Rows & Mobile Accordion Cards
    let bodyHtml = '';
    let mobileHtml = '';

    modules.forEach((mod, idx) => {
        const modSlug = mod.slug;
        const modName = mod.name;
        const permsMap = mod.permissions || {};

        bodyHtml += `<tr class="perm-mod-row" data-search="${modName.toLowerCase()} ${modSlug.toLowerCase()}">
            <td class="sticky-module-col">
                <div class="d-flex justify-content-between align-items-center gap-2">
                    <span class="text-truncate">${modName}</span>
                    <input type="checkbox" class="form-check-input row-select-all" data-row-idx="${idx}" title="Toggle all actions for ${modName}">
                </div>
            </td>`;

        mobileHtml += `<div class="mobile-module-card perm-mod-card" data-search="${modName.toLowerCase()} ${modSlug.toLowerCase()}">
            <div class="mobile-module-header" onclick="$(this).next('.mobile-module-body').toggleClass('open')">
                <span><i class="fas fa-layer-group text-primary me-2"></i>${modName}</span>
                <i class="fas fa-chevron-down small text-muted"></i>
            </div>
            <div class="mobile-module-body">`;

        actions.forEach(act => {
            const permName = permsMap[act.action_slug];
            if (!permName) {
                bodyHtml += `<td><span class="text-muted">-</span></td>`;
                return;
            }

            const isChecked = selectedSet.has(permName) ? 'checked' : '';
            const srcTags = sources[permName] || [];
            let badgesHtml = '';
            if (srcTags.length > 0) {
                badgesHtml = '<span class="src-badge-wrap">' + srcTags.map(t => `<span class="src-badge src-${t}" title="${t === 'G' ? 'Grade' : (t === 'D' ? 'Designation' : 'Individual')}">${t}</span>`).join('') + '</span>';
            }

            bodyHtml += `<td>
                <div class="d-inline-flex align-items-center justify-content-center">
                    <input type="checkbox" name="permissions[]" value="${permName}"
                        class="perm-cb perm-check-input row-${idx}-cb col-${act.action_slug}-cb" ${isChecked}>
                    ${badgesHtml}
                </div>
            </td>`;

            mobileHtml += `<div class="mobile-action-row">
                <div>
                    <span class="fw-medium text-dark">${act.action_name}</span>
                    ${badgesHtml}
                </div>
                <input type="checkbox" name="permissions[]" value="${permName}"
                    class="perm-cb perm-check-input mobile-sync-cb" data-perm="${permName}" ${isChecked}>
            </div>`;
        });

        bodyHtml += `</tr>`;
        mobileHtml += `</div></div>`;
    });

    $('#matrixTableBody').html(bodyHtml || '<tr><td colspan="10" class="text-center p-4 text-muted">No permissions configured.</td></tr>');
    $('#mobilePermAccordion').html(mobileHtml || '<div class="text-center p-4 text-muted">No permissions configured.</div>');

    function updateSelectedCount() {
        const checkedVals = new Set();
        $('.perm-cb:checked').each(function() { checkedVals.add($(this).val()); });
        $('#selectedPermCount').text(checkedVals.size);
    }

    $(document).off('change.matrixSync').on('change.matrixSync', '.perm-cb', function() {
        const val = $(this).val();
        const checked = $(this).is(':checked');
        $(`.perm-cb[value="${val}"]`).prop('checked', checked);
        updateSelectedCount();
    });

    $(document).off('change.rowAll').on('change.rowAll', '.row-select-all', function() {
        const rIdx = $(this).data('row-idx');
        const checked = $(this).is(':checked');
        $(`.row-${rIdx}-cb`).each(function() { $(this).prop('checked', checked).trigger('change'); });
    });

    $(document).off('change.colAll').on('change.colAll', '.col-select-all', function() {
        const colSlug = $(this).data('col');
        const checked = $(this).is(':checked');
        $(`.perm-mod-row:visible .col-${colSlug}-cb`).each(function() { $(this).prop('checked', checked).trigger('change'); });
    });

    $('#matrixSelectAllBtn').off('click').on('click', function() {
        $('.perm-mod-row:visible .perm-cb, .perm-mod-card:visible .perm-cb').each(function() { $(this).prop('checked', true).trigger('change'); });
    });

    $('#matrixClearAllBtn').off('click').on('click', function() {
        $('.perm-mod-row:visible .perm-cb, .perm-mod-card:visible .perm-cb').each(function() { $(this).prop('checked', false).trigger('change'); });
    });

    $('#matrixModuleSearch').off('input').on('input', function() {
        const q = $(this).val().trim().toLowerCase();
        $('.perm-mod-row, .perm-mod-card').each(function() {
            const hay = $(this).data('search') || '';
            $(this).toggle(!q || hay.includes(q));
        });
    });

    updateSelectedCount();
};

window.getSelectedMatrixPermissions = function() {
    const vals = new Set();
    $('.perm-cb:checked').each(function() { vals.add($(this).val()); });
    return Array.from(vals);
};
</script>