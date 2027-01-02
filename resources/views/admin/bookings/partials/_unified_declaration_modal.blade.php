{{-- ========================================================================== --}}
{{-- SHARED UNIFIED DECLARATION & CADRE SACRIFICE MODAL                         --}}
{{-- Used by: bookings/index, bookings/create (Quick Customer + Booking), edit  --}}
{{-- ========================================================================== --}}
<style>
    .udm-row-item {
        background: #ffffff;
        border: 1px solid #dbe3ef;
        border-left: 4px solid #0d6efd;
        border-radius: 10px;
        padding: 12px 14px;
        margin-bottom: 10px;
        box-shadow: 0 2px 6px rgba(15, 23, 42, 0.04);
    }

    .udm-row-item.is-split-row {
        border-left-color: #0dcaf0;
        background: #f8fdff;
    }

    .udm-row-item.has-sacrifice {
        border-left-color: #f59e0b;
        box-shadow: 0 3px 10px rgba(245, 158, 11, 0.12);
    }

    .udm-row-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 8px;
        margin-bottom: 8px;
        padding-bottom: 6px;
        border-bottom: 1px dashed #e2e8f0;
    }

    .udm-field-label {
        display: block;
        font-size: 11px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.3px;
        color: #475569;
        margin-bottom: 4px;
    }

    .udm-switch-box {
        background: #f8fafc;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        padding: 5px 10px;
        min-height: 31px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
    }

    .udm-switch-box.active {
        background: #fef3c7;
        border-color: #f59e0b;
    }

    .udm-sac-panel {
        background: #fffbeb;
        border: 1px solid #fde68a;
        border-radius: 8px;
        padding: 10px 12px;
        margin-top: 10px;
    }
</style>

<div class="modal fade" id="unifiedDeclarationModal" tabindex="-1" style="z-index: 1070;" data-bs-backdrop="static">
    <div class="modal-dialog modal-xl modal-fullscreen-md-down modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header bg-warning text-dark py-3">
                <h5 class="modal-title fw-bold" id="udmModalTitle">
                    <i class="fas fa-sitemap me-2"></i> Unified Commission Declaration &amp; Cadre Sacrifice
                </h5>
                <button type="button" class="btn-close shadow-none" data-bs-dismiss="modal"></button>
            </div>

            <div class="modal-body bg-light p-3 p-lg-4">
                <!-- Team Head Selection Bar (Always Pos >= 12) -->
                <div class="row g-3 mb-3 bg-white p-3 rounded-3 shadow-sm border border-warning align-items-end">
                    <div class="col-12 col-md-6">
                        <label class="form-label small fw-bold mb-1">
                            <i class="fas fa-crown text-warning me-1"></i> Select Team Head <span
                                class="text-danger">*</span>
                        </label>
                        <select id="udm_team_head" class="form-select">
                            <option value="">Select Team Head</option>
                        </select>
                        <small id="udm_th_hint" class="text-muted d-block mt-1" style="font-size: 11px;">
                            Only Position 12 &amp; above members in chain.
                        </small>
                    </div>
                    <div class="col-12 col-md-6 text-md-end">
                        <div id="udm_booking_badge_wrap" style="display: none;" class="mb-2"></div>
                        <span id="udm_total_cadre_badge"
                            class="badge bg-warning-subtle text-dark border border-warning px-3 py-2 fw-bold"
                            style="font-size: 12px; display: none;">
                            <i class="fas fa-tags text-warning me-1"></i> Total Cadre Disc:
                            <span id="udm_total_pct_text" class="text-danger">0%</span>
                            <span class="mx-1 text-muted">|</span>
                            <span id="udm_total_amt_text">₹0.00</span>
                        </span>
                    </div>
                </div>

                <!-- Hierarchy Container Card -->
                <div class="bg-white p-3 rounded-3 shadow-sm border">
                    <div
                        class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3 pb-2 border-bottom">
                        <div>
                            <h6 class="fw-bold text-primary mb-0">
                                <i class="fas fa-users me-1"></i> Commission Hierarchy &amp; Cadre Sacrifice
                            </h6>
                            <small class="text-muted" style="font-size: 11.5px;">
                                Same chain members with Position &ge; selected &ldquo;From&rdquo; position will appear.
                                Amount (₹) is optional.
                            </small>
                        </div>
                        <div class="d-flex align-items-center gap-2 flex-wrap">
                            <button type="button" class="btn btn-sm btn-warning text-dark fw-bold"
                                id="udmBtnAddUpperRow" style="display: none;">
                                <i class="fas fa-level-up-alt me-1"></i> Add Upper Row
                            </button>
                            <button type="button" class="btn btn-sm btn-outline-primary fw-bold" id="udmBtnAddRow">
                                <i class="fas fa-plus me-1"></i> Add Row
                            </button>
                        </div>
                    </div>

                    <div id="udmEmptyHint" class="alert alert-light border text-center text-muted py-4 mb-0">
                        Pehle upar <strong>Team Head</strong> select karein, fir <strong>Add Row</strong> par click
                        karein.
                    </div>

                    <div id="udmRowsBody"></div>

                    <!-- Live Booking & Ascending FIFO Adjustment Preview -->
                    <div id="udmLiveAdjCard" class="mt-3 p-3 rounded-3 border border-warning bg-warning-subtle"
                        style="display: none;">
                        <div
                            class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2 pb-2 border-bottom border-warning">
                            <h6 class="fw-bold text-dark mb-0" style="font-size: 12.5px;">
                                <i class="fas fa-calculator text-warning me-1"></i>
                                Live Booking &amp; Commission Adjustment Preview (Ascending FIFO)
                            </h6>
                            <span id="udmLiveAdjBadge" class="badge bg-dark text-white" style="font-size: 11px;"></span>
                        </div>
                        <div id="udmLiveAdjBody"></div>
                    </div>
                </div>
            </div>

            <div class="modal-footer bg-white d-flex justify-content-between flex-wrap gap-2">
                <small class="text-muted d-none d-sm-block">
                    <i class="fas fa-info-circle text-primary me-1"></i> Amount blank chhodne par Cadre % off lagega;
                    Amount dalne par sirf utna ₹ off lagega.
                </small>
                <div class="d-flex gap-2 ms-auto">
                    <button type="button" class="btn btn-secondary rounded-pill px-4"
                        data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-success rounded-pill px-4 px-sm-5 fw-bold" id="udmBtnSave">
                        <i class="fas fa-save me-1"></i> Save Declaration Form
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
    (function($) {
        'use strict';

        const state = {
            ctx: null,
            designations: [],
            chainMembers: [],
            chainMap: {},
            childrenBySponsor: {},
            activeBooking: null,
            opts: {},
            rowCounter: 0,
            isSyncing: false,
            isLoading: false
        };

        function esc(str) {
            return String(str ?? '')
                .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;').replace(/'/g, '&#39;');
        }

        function fmtINR(val) {
            let n = parseFloat(val) || 0;
            return '₹' + n.toLocaleString('en-IN', {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2
            });
        }

        function fmtPct(plotPct, constPct) {
            let parts = [];
            if (plotPct > 0) parts.push(`Plot: ${plotPct.toFixed(2).replace(/\.00$/, '')}%`);
            if (constPct > 0) parts.push(`Const: ${constPct.toFixed(2).replace(/\.00$/, '')}%`);
            return parts.length ? parts.join(' | ') : '0%';
        }

        function getCeiling() {
            if (state.ctx && state.ctx.is_member && !state.ctx.is_god) {
                return Math.min(12, parseInt(state.ctx.logged_in_position) || 12);
            }
            return 12;
        }

        function buildChainIndexes(members) {
            state.chainMembers = members || [];
            state.chainMap = {};
            state.childrenBySponsor = {};
            state.chainMembers.forEach(m => {
                let mid = String(m.member_id || '');
                if (!mid) return;
                m.position = parseInt(m.position) || 0;
                state.chainMap[mid] = m;
                let sp = String(m.sponsor_id || '');
                if (sp && sp !== mid) {
                    if (!state.childrenBySponsor[sp]) state.childrenBySponsor[sp] = [];
                    state.childrenBySponsor[sp].push(mid);
                }
            });
        }

        function getDownlineSet(ancestorId) {
            let visited = new Set();
            let queue = [String(ancestorId)];
            while (queue.length) {
                let curr = queue.shift();
                (state.childrenBySponsor[curr] || []).forEach(k => {
                    if (!visited.has(k) && k !== String(ancestorId)) {
                        visited.add(k);
                        queue.push(k);
                    }
                });
            }
            return visited;
        }

        function getRangeDesigsAsc(fromId, toId) {
            let fObj = state.designations.find(d => String(d.id) === String(fromId));
            let tObj = state.designations.find(d => String(d.id) === String(toId));
            if (!fObj || !tObj) return [];
            if (String(fObj.id) === String(tObj.id)) return [fObj];
            let minP = Math.min(parseInt(fObj.position), parseInt(tObj.position));
            let maxP = Math.max(parseInt(fObj.position), parseInt(tObj.position));
            let seen = new Set();
            return state.designations
                .filter(d => {
                    let p = parseInt(d.position);
                    if (p >= minP && p <= maxP && !seen.has(p)) {
                        seen.add(p);
                        return true;
                    }
                    return false;
                })
                .sort((a, b) => parseInt(a.position) - parseInt(b.position));
        }

        function calcRangePct(fromId, toId, commType) {
            let asc = getRangeDesigsAsc(fromId, toId);
            let t = String(commType || 'both').toLowerCase();
            let pSum = 0,
                cSum = 0;
            asc.forEach(d => {
                if (t === 'plot' || t === 'both') pSum += parseFloat(d.plot_commission) || 0;
                if (t === 'construction' || t === 'both') cSum += parseFloat(d.construction_commission) || 0;
            });
            return {
                plot: Math.round(pSum * 100) / 100,
                construction: Math.round(cSum * 100) / 100
            };
        }

        function ensureDependencies(done) {
            let p1 = state.ctx ? $.Deferred().resolve().promise() :
                $.get('/api/v1/declaration-forms/init-context').done(res => {
                    state.ctx = res || {};
                });
            let p2 = state.designations.length ? $.Deferred().resolve().promise() :
                $.get('/api/v1/declarations/get-all-designations').done(res => {
                    if (res && res.status === 'success') {
                        state.designations = (res.data || [])
                            .filter(d => d.position !== null && parseInt(d.position) >= 1 && parseInt(d.position) <= 12)
                            .sort((a, b) => parseInt(b.position) - parseInt(a.position));
                    }
                });
            $.when(p1, p2).always(done);
        }

        function loadTeamHeads(companyId, preId, preName, lockTH, cb) {
            let url = '/api/v1/declaration-forms/team-heads' + (companyId ? `?company_id=${companyId}` : '');
            $.get(url, function(res) {
                let list = (res && res.data) ? res.data : [];
                let opts = '<option value="">Select Team Head</option>';
                let found = false;
                list.forEach(m => {
                    if (String(m.member_id) === String(preId)) found = true;
                    opts += `<option value="${esc(m.member_id)}">${esc(m.member_name)} (${esc(m.member_id)})</option>`;
                });
                if (preId && !found) {
                    let lbl = preName ? `${preName} (${preId})` : preId;
                    opts += `<option value="${esc(preId)}">${esc(lbl)}</option>`;
                }

                let $sel = $('#udm_team_head');
                $sel.html(opts);
                if ($.fn.select2) {
                    $sel.select2({
                        width: '100%',
                        dropdownParent: $('#unifiedDeclarationModal')
                    });
                }

                let targetId = preId || '';
                if (!targetId && state.ctx && state.ctx.is_member && state.ctx.default_team_head) {
                    targetId = String(state.ctx.default_team_head.member_id || '');
                }

                let shouldLock = !!lockTH || !!(state.ctx && state.ctx.lock_team_head && targetId);
                $sel.val(targetId).prop('disabled', shouldLock).trigger('change.select2');
                $('#udm_th_hint').html(shouldLock ?
                    '<i class="fas fa-lock text-warning me-1"></i> Auto-selected from Customer / Chain (Read-only).' :
                    'Only Position 12 &amp; above members in chain.');

                if (cb) cb(targetId);
            });
        }

        function loadChain(thId, cb) {
            if (!thId) {
                buildChainIndexes([]);
                if (cb) cb();
                return;
            }
            $.get(`/api/v1/declaration-forms/chain-members?team_head_id=${encodeURIComponent(thId)}`, function(res) {
                buildChainIndexes((res && res.data) ? res.data : []);
                if (cb) cb();
            }).fail(() => {
                buildChainIndexes([]);
                if (cb) cb();
            });
        }

        function getMaxPosForRow($row, commType, isRoot) {
            const CEIL = getCeiling();
            if (isRoot) return CEIL;
            let minPlot = null,
                minConst = null;
            let currMem = String($row.find('.udm-member-select').val() || '');
            let isSplit = $row.attr('data-is-split') === 'true';

            $row.prevAll('.udm-row-item').each(function() {
                let $r = $(this);
                let rMem = String($r.find('.udm-member-select').val() || '');
                if (isSplit && currMem && rMem && currMem === rMem) return true;
                let rType = $r.find('.udm-com-type').val() || 'both';
                let toPosAttr = $r.find('.udm-desig-to option:selected').data('pos');
                if (toPosAttr !== undefined && toPosAttr !== '') {
                    let p = parseInt(toPosAttr);
                    if (rType === 'plot' || rType === 'both') {
                        if (minPlot === null || p < minPlot) minPlot = p;
                    }
                    if (rType === 'construction' || rType === 'both') {
                        if (minConst === null || p < minConst) minConst = p;
                    }
                }
            });

            if (commType === 'plot') return minPlot !== null ? Math.min(minPlot - 1, CEIL) : CEIL;
            if (commType === 'construction') return minConst !== null ? Math.min(minConst - 1, CEIL) : CEIL;
            let pLim = minPlot !== null ? minPlot - 1 : CEIL;
            let cLim = minConst !== null ? minConst - 1 : CEIL;
            return Math.min(pLim, cLim, CEIL);
        }

        function getPrevAnchor($row) {
            let currMem = String($row.find('.udm-member-select').val() || '');
            let isSplit = $row.attr('data-is-split') === 'true';
            let anchor = '';
            $row.prevAll('.udm-row-item').each(function() {
                let mVal = String($(this).find('.udm-member-select').val() || '');
                if (!mVal || mVal === 'DIRECT') return true;
                if (isSplit && currMem && mVal === currMem) return true;
                anchor = mVal;
                return false;
            });
            return anchor;
        }

        function getUsedMembers($currentRow) {
            let used = new Set();
            let currId = $currentRow.attr('id');
            let currMem = String($currentRow.find('.udm-member-select').val() || '');
            let currSplit = $currentRow.attr('data-is-split') === 'true';
            $('#udmRowsBody .udm-row-item').each(function() {
                let $r = $(this);
                if ($r.attr('id') === currId) return true;
                let m = String($r.find('.udm-member-select').val() || '');
                if (!m || m === 'DIRECT') return true;
                if (currMem && m === currMem && (currSplit || $r.attr('data-is-split') === 'true')) return true;
                used.add(m);
            });
            return used;
        }

        function refreshSacrifice($row) {
            let fromVal = String($row.find('.udm-desig-from').val() || '');
            let toVal = String($row.find('.udm-desig-to').val() || '');
            let fPos = $row.find('.udm-desig-from option:selected').data('pos');
            let tPos = $row.find('.udm-desig-to option:selected').data('pos');
            let hasRange = (fPos !== undefined && fPos !== '' && tPos !== undefined && tPos !== '');
            let isDirect = (String($row.find('.udm-member-select').val() || '').toUpperCase() === 'DIRECT');

            let $toggle = $row.find('.udm-sac-toggle');
            let $swBox = $row.find('.udm-switch-box');
            let $panel = $row.find('.udm-sac-panel');
            let $sacFrom = $row.find('.udm-sac-from');
            let $sacTo = $row.find('.udm-sac-to');
            let $sacAmt = $row.find('.udm-sac-amount');

            if (!hasRange) {
                $toggle.prop('checked', false).prop('disabled', true);
                $swBox.removeClass('active');
                $row.removeClass('has-sacrifice');
                $panel.hide();
                $sacFrom.html('<option value="">-- Sacrifice From --</option>').prop('disabled', true);
                $sacTo.html('<option value="">-- Sacrifice To --</option>').prop('disabled', true);
                return;
            }

            if (isDirect) {
                $toggle.prop('checked', true).prop('disabled', true);
            } else {
                $toggle.prop('disabled', false);
            }

            let isOn = $toggle.is(':checked');
            $swBox.toggleClass('active', isOn);
            $row.toggleClass('has-sacrifice', isOn);
            if (!isOn) {
                $panel.hide();
                return;
            }
            $panel.show();

            let minP = Math.min(parseInt(fPos), parseInt(tPos));
            let maxP = Math.max(parseInt(fPos), parseInt(tPos));
            let assigned = state.designations.filter(d => parseInt(d.position) >= minP && parseInt(d.position) <= maxP);

            let initF = $row.attr('data-init-sac-from') || '';
            let initT = $row.attr('data-init-sac-to') || '';
            let wantedF = initF || String($sacFrom.val() || '') || (isDirect ? fromVal : '');
            let wantedT = initT || String($sacTo.val() || '') || (isDirect ? toVal : '');

            let fOpts = '<option value="">-- Sacrifice From --</option>';
            let fValid = false;
            assigned.forEach(d => {
                let sel = String(d.id) === String(wantedF);
                if (sel) fValid = true;
                fOpts += `<option value="${d.id}" data-pos="${d.position}" ${sel ? 'selected' : ''}>${esc(d.designation_name)} (Pos: ${d.position})</option>`;
            });
            $sacFrom.html(fOpts).prop('disabled', false);
            if (!fValid) $sacFrom.val(isDirect ? fromVal : '');

            let chosenF = String($sacFrom.val() || '');
            let chosenFPos = $sacFrom.find('option:selected').data('pos');
            let tOpts = '<option value="">-- Sacrifice To --</option>';
            let tValid = false;

            if (chosenF && chosenFPos !== undefined && chosenFPos !== '') {
                let pool = assigned.filter(d => parseInt(d.position) <= parseInt(chosenFPos));
                let fallbackTo = (isDirect && pool.some(d => String(d.id) === String(toVal))) ? toVal : chosenF;
                pool.forEach(d => {
                    let sel = String(d.id) === String(wantedT) || (!wantedT && String(d.id) === String(fallbackTo));
                    if (sel) tValid = true;
                    tOpts += `<option value="${d.id}" data-pos="${d.position}" ${sel ? 'selected' : ''}>${esc(d.designation_name)} (Pos: ${d.position})</option>`;
                });
                $sacTo.html(tOpts).prop('disabled', false);
                if (!tValid) $sacTo.val(fallbackTo);
            } else {
                $sacTo.html(tOpts).prop('disabled', true);
            }

            $row.removeAttr('data-init-sac-from').removeAttr('data-init-sac-to');
            $sacAmt.prop('disabled', false);
        }

        function updateTotalsAndPreview() {
            let preNet = (state.activeBooking && parseFloat(state.activeBooking.pre_cadre_net) > 0) ?
                parseFloat(state.activeBooking.pre_cadre_net) : 0;
            let paidPrincipal = (state.activeBooking && parseFloat(state.activeBooking.total_paid_principal) > 0) ?
                parseFloat(state.activeBooking.total_paid_principal) : 0;

            let sacRows = [];
            let totalFlat = 0,
                totPlotPct = 0,
                totConstPct = 0,
                totRupeeOff = 0;

            $('#udmRowsBody .udm-row-item').each(function(idx) {
                let $r = $(this);
                if (!$r.find('.udm-sac-toggle').is(':checked')) {
                    $r.find('.udm-row-sac-pct').text('0%');
                    return true;
                }

                let memVal = String($r.find('.udm-member-select').val() || '');
                let memText = memVal === 'DIRECT' ? 'Direct Cadre Sacrifice (No Member)' :
                    ($r.find('.udm-member-select option:selected').text() || memVal || `Row #${idx + 1}`);
                let sFrom = $r.find('.udm-sac-from').val();
                let sTo = $r.find('.udm-sac-to').val();
                let cType = String($r.find('.udm-com-type').val() || 'both').toLowerCase();
                let flatAmt = parseFloat($r.find('.udm-sac-amount').val()) || 0;
                let mode = flatAmt > 0 ? 'amount' : 'percent';
                let pct = calcRangePct(sFrom, sTo, cType);
                let maxTotPct = Math.round((pct.plot + pct.construction) * 100) / 100;

                let rowRs = 0;
                if (mode === 'amount') {
                    totalFlat += flatAmt;
                    rowRs = flatAmt;
                } else {
                    totPlotPct += pct.plot;
                    totConstPct += pct.construction;
                    rowRs = preNet > 0 ? Math.round(((preNet * maxTotPct) / 100) * 100) / 100 : 0;
                }
                totRupeeOff += rowRs;

                sacRows.push({
                    $row: $r,
                    rowNum: idx + 1,
                    memText,
                    sFrom,
                    sTo,
                    cType,
                    mode,
                    flatAmt,
                    pct,
                    maxTotPct,
                    rowRs
                });
            });

            totRupeeOff = Math.round(Math.min(preNet, totRupeeOff) * 100) / 100;
            let newNet = Math.round(Math.max(0, preNet - totRupeeOff) * 100) / 100;

            let previewHtml = '';
            let overflowAlerts = [];

            sacRows.forEach(item => {
                if (item.mode === 'amount') {
                    let b = `Flat ${fmtINR(item.flatAmt)}`;
                    if (newNet > 0) {
                        let reqP = Math.round(((item.flatAmt / newNet) * 100) * 100) / 100;
                        b += ` (${reqP.toFixed(2).replace(/\.00$/, '')}% of Net)`;
                    }
                    item.$row.find('.udm-row-sac-pct').text(b);
                } else {
                    let pLbl = fmtPct(item.pct.plot, item.pct.construction);
                    if (preNet > 0 && item.rowRs > 0) pLbl += ` = ${fmtINR(item.rowRs)}`;
                    item.$row.find('.udm-row-sac-pct').text(pLbl);
                }

                if (preNet > 0 && item.sFrom && item.sTo) {
                    let asc = getRangeDesigsAsc(item.sFrom, item.sTo);
                    let chips = [];
                    if (item.mode === 'amount') {
                        let reqP = newNet > 0 ? (item.flatAmt / newNet) * 100 : 0;
                        let remP = reqP;
                        asc.forEach(d => {
                            let avail = 0;
                            if (item.cType === 'plot' || item.cType === 'both') avail += parseFloat(d.plot_commission) || 0;
                            if (item.cType === 'construction' || item.cType === 'both') avail += parseFloat(d.construction_commission) || 0;
                            if (avail <= 0) return;
                            let cut = Math.min(avail, remP);
                            let left = Math.max(0, avail - cut);
                            remP = Math.max(0, remP - cut);
                            let cutRs = Math.round(((newNet * cut) / 100) * 100) / 100;
                            let code = d.designation_code || d.designation_name;
                            if (cut > 0.001) {
                                let cls = left <= 0.001 ? 'bg-danger-subtle text-danger border-danger-subtle' : 'bg-warning-subtle text-dark border-warning';
                                chips.push(`<span class="badge border ${cls}" style="font-size:10.5px;">${esc(code)} (P${d.position}): ${avail.toFixed(2).replace(/\.00$/, '')}% &rarr; ${left.toFixed(2).replace(/\.00$/, '')}% (-${fmtINR(cutRs)})</span>`);
                            } else {
                                chips.push(`<span class="badge bg-success-subtle text-success border border-success-subtle" style="font-size:10.5px;">${esc(code)} (P${d.position}): ${avail.toFixed(2).replace(/\.00$/, '')}% safe</span>`);
                            }
                        });
                        if (remP > 0.01) {
                            let shortRs = Math.round(((newNet * remP) / 100) * 100) / 100;
                            overflowAlerts.push(`<strong>Row #${item.rowNum}:</strong> ${fmtINR(item.flatAmt)} (${reqP.toFixed(2)}%) selected cadres (${item.maxTotPct.toFixed(2)}%) se <strong>${remP.toFixed(2)}% (~${fmtINR(shortRs)}) zyada</strong> hai.`);
                        }
                        previewHtml += `<div class="bg-white rounded p-2 mb-2 border"><div class="d-flex justify-content-between flex-wrap gap-1 mb-1"><span class="small fw-bold">${esc(item.memText)}</span><span class="badge bg-warning text-dark">Flat Off: ${fmtINR(item.flatAmt)} (${reqP.toFixed(2)}%)</span></div><div class="d-flex flex-wrap gap-1">${chips.join('')}</div></div>`;
                    } else {
                        asc.forEach(d => {
                            let avail = 0;
                            if (item.cType === 'plot' || item.cType === 'both') avail += parseFloat(d.plot_commission) || 0;
                            if (item.cType === 'construction' || item.cType === 'both') avail += parseFloat(d.construction_commission) || 0;
                            if (avail <= 0) return;
                            let cutRs = Math.round(((preNet * avail) / 100) * 100) / 100;
                            let code = d.designation_code || d.designation_name;
                            chips.push(`<span class="badge bg-danger-subtle text-danger border border-danger-subtle" style="font-size:10.5px;">${esc(code)} (P${d.position}): ${avail.toFixed(2).replace(/\.00$/, '')}% &rarr; 0% (-${fmtINR(cutRs)})</span>`);
                        });
                        previewHtml += `<div class="bg-white rounded p-2 mb-2 border"><div class="d-flex justify-content-between flex-wrap gap-1 mb-1"><span class="small fw-bold">${esc(item.memText)}</span><span class="badge bg-danger-subtle text-danger border border-danger-subtle">Cadre % Off: ${item.maxTotPct.toFixed(2).replace(/\.00$/, '')}% = ${fmtINR(item.rowRs)}</span></div><div class="d-flex flex-wrap gap-1">${chips.join('')}</div></div>`;
                    }
                }
            });

            if (sacRows.length > 0) {
                $('#udm_total_pct_text').text((totPlotPct > 0 || totConstPct > 0) ? fmtPct(totPlotPct, totConstPct) : 'Flat ₹ Mode');
                $('#udm_total_amt_text').text(preNet > 0 ? fmtINR(totRupeeOff) : fmtINR(totalFlat));
                $('#udm_total_cadre_badge').show();
            } else {
                $('#udm_total_cadre_badge').hide();
            }

            if (preNet > 0 && sacRows.length > 0) {
                let overpaid = (paidPrincipal > 0 && newNet < paidPrincipal) ?
                    `<div class="alert alert-danger py-2 px-3 small mb-2 fw-semibold"><i class="fas fa-ban me-1"></i> Naya Net Payable (${fmtINR(newNet)}) already jama principal (${fmtINR(paidPrincipal)}) se kam hai.</div>` : '';
                let ovf = overflowAlerts.length ?
                    `<div class="alert alert-danger py-2 px-3 small mb-2"><i class="fas fa-exclamation-triangle me-1"></i> ${overflowAlerts.join('<br>')}</div>` : '';

                $('#udmLiveAdjBadge').text(`Booking: ${state.activeBooking.booking_number || ''}`);
                $('#udmLiveAdjBody').html(`
                    <div class="row g-2 mb-2 text-center">
                        <div class="col-4"><div class="bg-white rounded p-2 border"><div class="text-muted" style="font-size:10.5px;">Pre-Cadre Net</div><div class="fw-bold small">${fmtINR(preNet)}</div></div></div>
                        <div class="col-4"><div class="bg-white rounded p-2 border border-danger-subtle"><div class="text-muted" style="font-size:10.5px;">Total Cadre Off</div><div class="fw-bold text-danger small">-${fmtINR(totRupeeOff)}</div></div></div>
                        <div class="col-4"><div class="bg-white rounded p-2 border border-success-subtle"><div class="text-muted" style="font-size:10.5px;">New Net Payable</div><div class="fw-bold text-success small">${fmtINR(newNet)}</div></div></div>
                    </div>
                    ${overpaid}${ovf}${previewHtml}
                `);
                $('#udmLiveAdjCard').show();
            } else {
                $('#udmLiveAdjCard').hide();
            }
        }

        function syncAllRows() {
            if (state.isSyncing) return;
            state.isSyncing = true;
            try {
                let $rows = $('#udmRowsBody .udm-row-item');
                $('#udmEmptyHint').toggle($rows.length === 0);

                $rows.each(function(idx) {
                    let $row = $(this);
                    let isRoot = (idx === 0);
                    $row.attr('data-is-root', isRoot ? 'true' : 'false');
                    let isSplit = $row.attr('data-is-split') === 'true';

                    $row.find('.udm-row-num').text(`Row #${idx + 1}`);
                    $row.find('.udm-split-badge').toggle(isSplit);

                    let cType = $row.find('.udm-com-type').val() || 'plot';
                    let maxPos = getMaxPosForRow($row, cType, isRoot);

                    let $fromSel = $row.find('.udm-desig-from');
                    let $toSel = $row.find('.udm-desig-to');
                    let $memSel = $row.find('.udm-member-select');

                    let prevIncomplete = false;
                    if (!isRoot && !isSplit) {
                        let $prev = $row.prev('.udm-row-item');
                        if ($prev.length) {
                            let pMem = String($prev.find('.udm-member-select').val() || '');
                            let pTo = String($prev.find('.udm-desig-to').val() || '');
                            let hasExisting = !!($row.attr('data-init-member') || $memSel.val()) && !!($row.attr('data-init-from') || $fromSel.val());
                            if ((!pMem || !pTo) && !($prev.attr('data-upper-insert') === 'true' && hasExisting)) {
                                prevIncomplete = true;
                            }
                        }
                    }

                    let availFrom = state.designations.filter(d => parseInt(d.position) <= maxPos);
                    if (prevIncomplete || availFrom.length === 0) {
                        let msg = prevIncomplete ? '-- Complete Previous Row First --' : '-- No Designation Left --';
                        $fromSel.html(`<option value="">${msg}</option>`).prop('disabled', true);
                        $toSel.html('<option value="">-- To --</option>').prop('disabled', true);
                        $memSel.html(`<option value="">${msg}</option>`).prop('disabled', true);
                        $row.removeAttr('data-init-from').removeAttr('data-init-to').removeAttr('data-auto-default-from')
                            .removeAttr('data-init-member').removeAttr('data-init-member-name');
                        refreshSacrifice($row);
                        $row.find('.udm-split-btn').hide();
                        $row.find('.udm-add-btn').toggle(idx === $rows.length - 1).prop('disabled', true);
                        return true;
                    }

                    $fromSel.prop('disabled', false);
                    $memSel.prop('disabled', false);

                    // 1. Designation From
                    let initF = $row.attr('data-init-from');
                    let autoDef = $row.attr('data-auto-default-from') === 'true';
                    let wantedF = (initF !== undefined && initF !== '') ? initF : ($fromSel.val() || '');
                    if (autoDef && !wantedF && availFrom.length) wantedF = String(availFrom[0].id);

                    let fOpts = '<option value="">-- From --</option>';
                    let matchedF = false;
                    availFrom.forEach(d => {
                        let sel = String(d.id) === String(wantedF);
                        if (sel) matchedF = true;
                        fOpts += `<option value="${d.id}" data-pos="${d.position}" ${sel ? 'selected' : ''}>${esc(d.designation_name)} (Pos: ${d.position})</option>`;
                    });
                    $fromSel.html(fOpts);
                    if (!matchedF) $fromSel.val('');
                    $row.removeAttr('data-init-from').removeAttr('data-auto-default-from');

                    let fPosAttr = $fromSel.find('option:selected').data('pos');
                    let fPos = (fPosAttr !== undefined && fPosAttr !== '') ? parseInt(fPosAttr) : null;

                    // 2. Designation To
                    let initT = $row.attr('data-init-to');
                    let wantedT = (initT !== undefined && initT !== '') ? initT : ($toSel.val() || '');
                    let tOpts = '<option value="">-- To --</option>';
                    let matchedT = false;
                    if (fPos !== null) {
                        state.designations.forEach(d => {
                            if (parseInt(d.position) <= fPos) {
                                let sel = String(d.id) === String(wantedT);
                                if (sel) matchedT = true;
                                tOpts += `<option value="${d.id}" data-pos="${d.position}" ${sel ? 'selected' : ''}>${esc(d.designation_name)} (Pos: ${d.position})</option>`;
                            }
                        });
                        $toSel.html(tOpts).prop('disabled', false);
                        if (!matchedT) $toSel.val('');
                    } else {
                        $toSel.html(tOpts).prop('disabled', true);
                    }
                    $row.removeAttr('data-init-to');

                    // 3. Member Select (Same Chain + Pos >= From + Direct Sacrifice)
                    let initM = $row.attr('data-init-member');
                    let initMName = $row.attr('data-init-member-name') || '';
                    let wantedM = (initM !== undefined && initM !== '') ? initM : ($memSel.val() || '');

                    if (isSplit) {
                        let prevM = String($row.prev('.udm-row-item').find('.udm-member-select').val() || wantedM);
                        let pObj = state.chainMap[prevM];
                        let lbl = pObj ? `${pObj.member_name} (${pObj.member_id}) [Pos ${pObj.position}]` : (initMName ? `${initMName} (${prevM})` : prevM);
                        $memSel.html(`<option value="${esc(prevM)}" selected>${esc(lbl)}</option>`).css('pointer-events', 'none').addClass('bg-light');
                    } else {
                        let used = getUsedMembers($row);
                        let anchor = isRoot ? '' : getPrevAnchor($row);
                        let allowedSet = anchor ? getDownlineSet(anchor) : null;
                        let reqPos = (fPos !== null) ? fPos : maxPos;
                        let isMemUser = !!(state.ctx && state.ctx.is_member && !state.ctx.is_god);

                        let eligible = state.chainMembers.filter(m => {
                            let mid = String(m.member_id);
                            if (isMemUser && m.is_self_or_downline === false) return false;
                            if (used.has(mid)) return false;
                            if (allowedSet && !allowedSet.has(mid)) return false;
                            return (parseInt(m.position) || 0) >= reqPos;
                        });

                        if (isMemUser && isRoot && !wantedM && eligible.length === 1) {
                            wantedM = String(eligible[0].member_id);
                        }

                        let isDirectWanted = (String(wantedM).toUpperCase() === 'DIRECT');
                        let mOpts = `<option value="">-- Select Member (Pos ${reqPos}+) --</option>`;
                        mOpts += `<option value="DIRECT" ${isDirectWanted ? 'selected' : ''}>-- No Member (Direct Cadre Sacrifice) --</option>`;

                        let matchedM = isDirectWanted;
                        eligible.forEach(m => {
                            let mid = String(m.member_id);
                            let sel = mid === String(wantedM);
                            if (sel) matchedM = true;
                            let dName = m.designation_name ? ` - ${m.designation_name}` : '';
                            mOpts += `<option value="${esc(mid)}" data-pos="${m.position}" ${sel ? 'selected' : ''}>${esc(m.member_name)} (${esc(mid)})${esc(dName)} [Pos ${m.position}]</option>`;
                        });

                        if (initM && String(initM).toUpperCase() !== 'DIRECT' && !matchedM) {
                            let fb = state.chainMap[String(initM)];
                            let lbl = fb ? `${fb.member_name} (${fb.member_id}) [Pos ${fb.position}]` : (initMName ? `${initMName} (${initM})` : initM);
                            mOpts += `<option value="${esc(initM)}" selected>${esc(lbl)}</option>`;
                            matchedM = true;
                        }

                        $memSel.html(mOpts).css('pointer-events', '').removeClass('bg-light');
                        if (!matchedM) $memSel.val('');
                    }
                    $row.removeAttr('data-init-member').removeAttr('data-init-member-name');

                    refreshSacrifice($row);

                    let isLast = (idx === $rows.length - 1);
                    let hasMem = !!$memSel.val();
                    let hasFrom = !!$fromSel.val();
                    let hasTo = !!$toSel.val();
                    let toPosVal = parseInt($toSel.find('option:selected').data('pos')) || 0;
                    let isDirectNow = (String($memSel.val() || '').toUpperCase() === 'DIRECT');
                    $row.find('.udm-direct-badge').toggle(isDirectNow);

                    let $next = $row.next('.udm-row-item');
                    let nextSplit = ($next.attr('data-is-split') === 'true');
                    let nextFromPos = (!isLast && !nextSplit) ? (parseInt($next.find('.udm-desig-from option:selected').data('pos')) || 0) : 0;
                    let hasGap = !isLast && !nextSplit && hasMem && hasTo && nextFromPos > 0 && (toPosVal - 1 > nextFromPos);

                    let canAdd = hasMem && hasFrom && hasTo && (hasGap || (isLast && (cType !== 'both' || toPosVal > 1)));
                    let showSplit = !state.opts.isPlotOnly && (cType !== 'both') && !isSplit && !isDirectNow && !nextSplit && hasMem && isLast;

                    $row.find('.udm-split-btn').toggle(showSplit);
                    $row.find('.udm-add-btn').toggle(isLast || hasGap).prop('disabled', !canAdd);
                });

                let ceil = getCeiling();
                let $first = $('#udmRowsBody .udm-row-item:first');
                let firstPos = parseInt($first.find('.udm-desig-from option:selected').data('pos')) || 0;
                if ($first.length > 0 && firstPos > 0 && firstPos < ceil) {
                    $('#udmBtnAddUpperRow').html(`<i class="fas fa-level-up-alt me-1"></i> Add Upper Row (Pos ${ceil}-${firstPos + 1})`).show();
                } else {
                    $('#udmBtnAddUpperRow').hide();
                }

                updateTotalsAndPreview();
            } finally {
                state.isSyncing = false;
            }
        }

        function addRow(cfg = {}) {
            state.rowCounter++;
            let rowId = 'udm_row_' + state.rowCounter;
            let isRoot = !!cfg.isRoot;
            let isSplit = !!cfg.isSplit;
            let preType = cfg.commType || 'plot';
            let isSacOn = !!cfg.cadreSacrifice;
            let sacAmt = (cfg.cadreDiscountAmount !== undefined && cfg.cadreDiscountAmount !== '' && parseFloat(cfg.cadreDiscountAmount) > 0) ? cfg.cadreDiscountAmount : '';
            let plotLocked = !!state.opts.isPlotOnly && !isSplit && preType === 'plot';

            let typeOpts = plotLocked ?
                `<option value="plot" selected>Plot Only</option>` :
                `<option value="plot" ${preType === 'plot' ? 'selected' : ''}>Plot Only</option>
                 <option value="construction" ${preType === 'construction' ? 'selected' : ''}>Const. Only</option>
                 <option value="both" ${preType === 'both' ? 'selected' : ''}>Both (Plot+Const)</option>`;

            let html = `
            <div id="${rowId}"
                 class="udm-row-item ${isSplit ? 'is-split-row' : ''} ${isSacOn ? 'has-sacrifice' : ''}"
                 data-is-root="${isRoot ? 'true' : 'false'}"
                 data-is-split="${isSplit ? 'true' : 'false'}"
                 data-upper-insert="${cfg.isUpperInsert ? 'true' : 'false'}"
                 data-init-member="${esc(cfg.memberId || '')}"
                 data-init-member-name="${esc(cfg.memberName || '')}"
                 data-init-from="${esc(cfg.desigFrom || '')}"
                 data-init-to="${esc(cfg.desigTo || '')}"
                 data-auto-default-from="${cfg.autoDefaultFrom ? 'true' : 'false'}"
                 data-init-sac-from="${esc(cfg.sacrificeFrom || '')}"
                 data-init-sac-to="${esc(cfg.sacrificeTo || '')}">

                <div class="udm-row-header">
                    <div class="d-flex align-items-center gap-2">
                        <span class="badge bg-primary udm-row-num">Row</span>
                        <span class="badge bg-info text-dark udm-split-badge" style="display:none;"><i class="fas fa-code-branch me-1"></i> Split</span>
                        <span class="badge bg-warning text-dark udm-direct-badge" style="display:none;"><i class="fas fa-hand-holding-usd me-1"></i> Direct Cadre Sacrifice</span>
                    </div>
                    <div class="d-flex align-items-center gap-1">
                        <button type="button" class="btn btn-sm btn-outline-info fw-semibold udm-split-btn" style="display:none;" title="Split Plot / Construction"><i class="fas fa-code-branch"></i></button>
                        <button type="button" class="btn btn-sm btn-primary fw-semibold udm-add-btn" disabled title="Add Downline"><i class="fas fa-plus"></i></button>
                        <button type="button" class="btn btn-sm btn-outline-danger udm-remove-btn" title="Remove"><i class="fas fa-trash"></i></button>
                    </div>
                </div>

                <div class="row g-2 align-items-end">
                    <div class="col-12 col-md-6 col-lg-3">
                        <label class="udm-field-label">Select Member <span class="text-danger">*</span></label>
                        <select class="form-select form-select-sm border-primary fw-bold udm-member-select"></select>
                    </div>
                    <div class="col-6 col-md-6 col-lg-2">
                        <label class="udm-field-label">Designation From <span class="text-danger">*</span></label>
                        <select class="form-select form-select-sm udm-desig-from"></select>
                    </div>
                    <div class="col-6 col-md-6 col-lg-2">
                        <label class="udm-field-label">Designation To <span class="text-danger">*</span></label>
                        <select class="form-select form-select-sm udm-desig-to" disabled></select>
                    </div>
                    <div class="col-6 col-md-6 col-lg-2">
                        <label class="udm-field-label">Commission Type</label>
                        <select class="form-select form-select-sm border-info fw-bold udm-com-type" ${plotLocked ? 'disabled' : ''}>${typeOpts}</select>
                    </div>
                    <div class="col-6 col-md-12 col-lg-3">
                        <label class="udm-field-label">Cadre Sacrifice</label>
                        <div class="udm-switch-box ${isSacOn ? 'active' : ''}">
                            <label class="small fw-bold mb-0 text-dark" for="${rowId}_sac" style="cursor:pointer;"><i class="fas fa-hand-holding-usd text-warning me-1"></i> Sacrifice</label>
                            <div class="form-check form-switch m-0">
                                <input class="form-check-input udm-sac-toggle" type="checkbox" role="switch" id="${rowId}_sac" ${isSacOn ? 'checked' : ''} style="cursor:pointer;">
                            </div>
                        </div>
                    </div>
                </div>

                <div class="udm-sac-panel" style="${isSacOn ? '' : 'display:none;'}">
                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-1 mb-2">
                        <span class="small fw-bold text-warning-emphasis"><i class="fas fa-tags me-1"></i> Cadre Sacrifice Details</span>
                        <span class="badge bg-warning text-dark udm-row-sac-pct" style="font-size:11px;">0%</span>
                    </div>
                    <div class="row g-2 align-items-end">
                        <div class="col-12 col-sm-6 col-lg-4">
                            <label class="udm-field-label">Sacrifice Designation From <span class="text-danger">*</span></label>
                            <select class="form-select form-select-sm border-warning udm-sac-from"></select>
                        </div>
                        <div class="col-12 col-sm-6 col-lg-4">
                            <label class="udm-field-label">Sacrifice Designation To <span class="text-danger">*</span></label>
                            <select class="form-select form-select-sm border-warning udm-sac-to" disabled></select>
                        </div>
                        <div class="col-12 col-sm-12 col-lg-4">
                            <label class="udm-field-label">Cadre Discount Amount (₹) <span class="text-muted fw-normal text-lowercase">(optional)</span></label>
                            <div class="input-group input-group-sm">
                                <span class="input-group-text bg-warning-subtle border-warning fw-bold">₹</span>
                                <input type="number" step="0.01" min="0" class="form-control border-warning fw-bold udm-sac-amount" value="${esc(sacAmt)}" placeholder="Blank = Full Cadre % Off">
                            </div>
                        </div>
                    </div>
                </div>
            </div>`;

            if (cfg.prependToTop) $('#udmRowsBody').prepend(html);
            else if (cfg.insertAfterRow && cfg.insertAfterRow.length) cfg.insertAfterRow.after(html);
            else $('#udmRowsBody').append(html);

            if (!cfg.skipSync) syncAllRows();
        }

        function resetFollowing($row, autoDefNext) {
            if ($row.attr('data-upper-insert') === 'true') {
                let $n = $row.next('.udm-row-item');
                if ($n.length) {
                    let cMem = String($row.find('.udm-member-select').val() || '');
                    let cToP = parseInt($row.find('.udm-desig-to option:selected').data('pos')) || 0;
                    let nMem = String($n.find('.udm-member-select').val() || '');
                    let nFromP = parseInt($n.find('.udm-desig-from option:selected').data('pos')) || 0;
                    if (nMem && nFromP > 0) {
                        let posOk = (!cToP) || (cToP > nFromP);
                        let chOk = (!cMem || cMem === 'DIRECT' || nMem === 'DIRECT') || getDownlineSet(cMem).has(nMem);
                        if (posOk && chOk) return;
                    }
                }
            }

            $row.nextAll('.udm-row-item').each(function(i) {
                let $n = $(this);
                if ($n.attr('data-is-split') !== 'true') $n.find('.udm-member-select').val('');
                $n.find('.udm-desig-from, .udm-desig-to, .udm-sac-from, .udm-sac-to, .udm-sac-amount').val('');
                $n.find('.udm-sac-toggle').prop('checked', false);
                $n.removeClass('has-sacrifice');
                $n.find('.udm-switch-box').removeClass('active');
                $n.find('.udm-sac-panel').hide();
                if (i === 0 && autoDefNext) $n.attr('data-auto-default-from', 'true');
                else $n.removeAttr('data-auto-default-from');
            });
        }

        // Events
        $(document).on('change', '#udm_team_head', function() {
            if (state.isLoading) return;
            let thId = $(this).val();
            $('#udmRowsBody').empty();
            state.rowCounter = 0;
            loadChain(thId, function() {
                if (thId) addRow({
                    isRoot: true,
                    commType: 'plot',
                    autoDefaultFrom: true
                });
                else syncAllRows();
            });
        });

        $(document).on('click', '#udmBtnAddRow', function() {
            if (!$('#udm_team_head').val()) return Swal.fire('Team Head Required', 'Pehle upar Team Head select karein.', 'warning');
            let count = $('#udmRowsBody .udm-row-item').length;
            if (count === 0) {
                addRow({
                    isRoot: true,
                    commType: 'plot',
                    autoDefaultFrom: true
                });
            } else {
                let $last = $('#udmRowsBody .udm-row-item:last');
                if (!$last.find('.udm-member-select').val() || !$last.find('.udm-desig-to').val()) {
                    return Swal.fire('Wait!', 'Pehle pichli row complete karein.', 'warning');
                }
                addRow({
                    isRoot: false,
                    commType: 'plot',
                    autoDefaultFrom: true
                });
            }
        });

        $(document).on('click', '#udmBtnAddUpperRow', function() {
            addRow({
                isRoot: true,
                commType: 'plot',
                autoDefaultFrom: true,
                prependToTop: true,
                isUpperInsert: true
            });
        });

        $(document).on('change', '.udm-member-select', function() {
            let $r = $(this).closest('.udm-row-item');
            $r.find('.udm-sac-from, .udm-sac-to').val('');
            if (String($(this).val() || '').toUpperCase() !== 'DIRECT') {
                $r.find('.udm-sac-toggle').prop('checked', false);
                $r.find('.udm-sac-amount').val('');
            }
            resetFollowing($r, !!$(this).val() && !!$r.find('.udm-desig-to').val());
            syncAllRows();
        });

        $(document).on('change', '.udm-com-type', function() {
            let $r = $(this).closest('.udm-row-item');
            if ($(this).val() === 'both' && $r.next('.udm-row-item').attr('data-is-split') === 'true') {
                $r.next('.udm-row-item').remove();
            }
            $r.find('.udm-desig-to, .udm-sac-from, .udm-sac-to, .udm-sac-amount').val('');
            $r.find('.udm-sac-toggle').prop('checked', false);
            resetFollowing($r, false);
            syncAllRows();
        });

        $(document).on('change', '.udm-desig-from', function() {
            let $r = $(this).closest('.udm-row-item');
            $r.find('.udm-desig-to, .udm-sac-from, .udm-sac-to, .udm-sac-amount').val('');
            $r.find('.udm-sac-toggle').prop('checked', false);
            resetFollowing($r, false);
            syncAllRows();
        });

        $(document).on('change', '.udm-desig-to', function() {
            let $r = $(this).closest('.udm-row-item');
            $r.find('.udm-sac-from, .udm-sac-to').val('');
            if (!$(this).val()) {
                $r.find('.udm-sac-toggle').prop('checked', false);
                $r.find('.udm-sac-amount').val('');
            }
            resetFollowing($r, !!$r.find('.udm-member-select').val() && !!$(this).val());
            syncAllRows();
        });

        $(document).on('change', '.udm-sac-toggle', function() {
            let $r = $(this).closest('.udm-row-item');
            if (!$(this).is(':checked')) {
                $r.find('.udm-sac-from, .udm-sac-to, .udm-sac-amount').val('');
            }
            refreshSacrifice($r);
            updateTotalsAndPreview();
        });

        $(document).on('change', '.udm-sac-from', function() {
            let $r = $(this).closest('.udm-row-item');
            $r.find('.udm-sac-to').val('');
            refreshSacrifice($r);
            updateTotalsAndPreview();
        });

        $(document).on('change', '.udm-sac-to', updateTotalsAndPreview);
        $(document).on('input', '.udm-sac-amount', updateTotalsAndPreview);

        $(document).on('click', '.udm-split-btn', function() {
            let $r = $(this).closest('.udm-row-item');
            let m = $r.find('.udm-member-select').val();
            let t = $r.find('.udm-com-type').val();
            if (!m || t === 'both') return;
            addRow({
                memberId: m,
                commType: t === 'plot' ? 'construction' : 'plot',
                isSplit: true,
                autoDefaultFrom: true
            });
        });

        $(document).on('click', '.udm-add-btn', function() {
            let $r = $(this).closest('.udm-row-item');
            if (!$r.find('.udm-member-select').val() || !$r.find('.udm-desig-to').val()) return;
            let hasAfter = $r.next('.udm-row-item').length > 0;
            addRow({
                commType: 'plot',
                autoDefaultFrom: true,
                insertAfterRow: hasAfter ? $r : null,
                isUpperInsert: hasAfter
            });
        });

        $(document).on('click', '.udm-remove-btn', function() {
            let $r = $(this).closest('.udm-row-item');
            if ($r.next('.udm-row-item').attr('data-is-split') === 'true') $r.next('.udm-row-item').remove();
            $r.remove();
            syncAllRows();
        });

        $(document).on('click', '#udmBtnSave', function() {
            let thId = $('#udm_team_head').val();
            if (!thId) return Swal.fire('Team Head Required', 'Please select Team Head.', 'warning');

            let rows = [];
            let errMsg = '';
            $('#udmRowsBody .udm-row-item').each(function(idx) {
                let $r = $(this);
                let rn = idx + 1;
                let memVal = String($r.find('.udm-member-select').val() || '');
                let dFrom = $r.find('.udm-desig-from').val();
                let dTo = $r.find('.udm-desig-to').val();
                let cType = $r.find('.udm-com-type').val() || 'plot';
                let isDirect = (memVal.toUpperCase() === 'DIRECT');
                let isSacOn = isDirect || $r.find('.udm-sac-toggle').is(':checked');
                let sacFrom = isSacOn ? ($r.find('.udm-sac-from').val() || dFrom) : '';
                let sacTo = isSacOn ? ($r.find('.udm-sac-to').val() || dTo) : '';
                let sacAmtRaw = isSacOn ? ($r.find('.udm-sac-amount').val() || '') : '';
                let sacAmt = isSacOn ? (parseFloat(sacAmtRaw) || 0) : 0;

                if (!memVal || !dFrom || !dTo || !cType) {
                    errMsg = `Row #${rn}: Member aur Designation From/To complete karein.`;
                    return false;
                }
                if (isSacOn && (!sacFrom || !sacTo)) {
                    errMsg = `Row #${rn}: Cadre Sacrifice From & To select karein.`;
                    return false;
                }
                if (sacAmtRaw !== '' && sacAmt < 0) {
                    errMsg = `Row #${rn}: Cadre Discount Amount negative nahi ho sakta.`;
                    return false;
                }

                rows.push({
                    member_id: isDirect ? '' : memVal,
                    is_direct_sacrifice: isDirect ? 1 : 0,
                    designation_from: dFrom,
                    designation_to: dTo,
                    discount_type: cType,
                    cadre_sacrifice: isSacOn ? 1 : 0,
                    sacrifice_from: isSacOn ? sacFrom : null,
                    sacrifice_to: isSacOn ? sacTo : null,
                    cadre_discount_amount: isSacOn ? sacAmt : 0
                });
            });

            if (errMsg) return Swal.fire('Incomplete Row', errMsg, 'warning');
            if (!rows.length) return Swal.fire('Error', 'At least one row is required.', 'error');

            let $btn = $(this);
            $btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin me-1"></i> Saving...');

            $.post('/api/v1/declarations/save-declaration', {
                booking_id: state.opts.bookingId || '',
                declaration_id: state.opts.declarationId || '',
                token_no: state.opts.tokenNo || '',
                company_id: state.opts.companyId || '',
                branch_id: state.opts.branchId || '',
                customer_ids: state.opts.customerIds || '0',
                team_head_id: thId,
                pb_no: state.opts.pbNo || '',
                sync_existing_booking: state.opts.syncExistingBooking === false ? 0 : 1,
                rows: rows,
                _token: $('meta[name="csrf-token"]').attr('content')
            }, function(res) {
                if (res && res.status === 'success') {
                    $('#unifiedDeclarationModal').modal('hide');
                    if (typeof state.opts.onSaved === 'function') {
                        state.opts.onSaved(res);
                    }
                } else {
                    Swal.fire('Error', (res && res.message) || 'Save failed', 'error');
                }
            }).fail(err => {
                Swal.fire('Error', err.responseJSON?.message || 'Server error', 'error');
            }).always(() => {
                $btn.prop('disabled', false).html('<i class="fas fa-save me-1"></i> Save Declaration Form');
            });
        });

        window.UnifiedDeclModal = {
            open: function(opts = {}) {
                state.opts = opts || {};
                state.activeBooking = opts.activeBooking || null;
                state.rowCounter = 0;
                state.isLoading = true;

                $('#udmRowsBody').empty();
                $('#udmLiveAdjCard').hide();
                $('#udm_total_cadre_badge').hide();
                $('#udmBtnAddUpperRow').hide();
                $('#udmModalTitle').html(opts.title || '<i class="fas fa-sitemap me-2"></i> Unified Commission Declaration &amp; Cadre Sacrifice');

                if (state.activeBooking && parseFloat(state.activeBooking.pre_cadre_net) > 0) {
                    $('#udm_booking_badge_wrap').html(
                        `<span class="badge bg-info-subtle text-dark border border-info-subtle">` +
                        `<i class="fas fa-file-contract text-primary me-1"></i> Booking: <strong>${esc(state.activeBooking.booking_number)}</strong> | Pre-Cadre Net: <strong>${fmtINR(state.activeBooking.pre_cadre_net)}</strong>` +
                        `</span>`
                    ).show();
                } else {
                    $('#udm_booking_badge_wrap').hide();
                }

                ensureDependencies(function() {
                    let primaryCust = String(opts.customerIds || '').split(',')[0];
                    let exclQs = opts.declarationId ? `?exclude_form_id=${encodeURIComponent(opts.declarationId)}` : '';
                    let loadBkgPromise = (!state.activeBooking && primaryCust && primaryCust !== '0') ?
                        $.get(`/api/v1/declaration-forms/customer-passbook/${primaryCust}${exclQs}`).done(r => {
                            if (r && r.active_booking) {
                                state.activeBooking = r.active_booking;
                                $('#udm_booking_badge_wrap').html(
                                    `<span class="badge bg-info-subtle text-dark border border-info-subtle">` +
                                    `<i class="fas fa-file-contract text-primary me-1"></i> Booking: <strong>${esc(state.activeBooking.booking_number)}</strong> | Pre-Cadre Net: <strong>${fmtINR(state.activeBooking.pre_cadre_net)}</strong>` +
                                    `</span>`
                                ).show();
                            }
                        }) : $.Deferred().resolve().promise();

                    loadBkgPromise.always(function() {
                        loadTeamHeads(opts.companyId || '', opts.teamHeadId || '', opts.teamHeadName || '', !!opts.lockTeamHead, function(resolvedTh) {
                            loadChain(resolvedTh, function() {
                                let existing = Array.isArray(opts.existingRows) ? opts.existingRows : [];
                                if (existing.length > 0) {
                                    existing.forEach((r, idx) => {
                                        let isDirect = !!r.is_direct_sacrifice || !r.member_id || String(r.member_id).toUpperCase() === 'DIRECT';
                                        let prevDirect = idx > 0 && (!!existing[idx - 1].is_direct_sacrifice || !existing[idx - 1].member_id || String(existing[idx - 1].member_id).toUpperCase() === 'DIRECT');
                                        let isSplit = (!isDirect && !prevDirect && idx > 0 && String(r.member_id) === String(existing[idx - 1].member_id));
                                        addRow({
                                            memberId: isDirect ? 'DIRECT' : (r.member_id || ''),
                                            memberName: r.member_name || '',
                                            desigFrom: r.designation_from || '',
                                            desigTo: r.designation_to || '',
                                            commType: r.discount_type || 'plot',
                                            isRoot: idx === 0,
                                            isSplit: isSplit,
                                            cadreSacrifice: isDirect || !!r.cadre_sacrifice,
                                            sacrificeFrom: r.sacrifice_from || '',
                                            sacrificeTo: r.sacrifice_to || '',
                                            cadreDiscountAmount: r.cadre_discount_amount || '',
                                            skipSync: true
                                        });
                                    });
                                    syncAllRows();
                                } else if (resolvedTh) {
                                    addRow({
                                        isRoot: true,
                                        commType: 'plot',
                                        autoDefaultFrom: true
                                    });
                                } else {
                                    syncAllRows();
                                }
                                state.isLoading = false;
                            });
                        });
                    });

                    $('#unifiedDeclarationModal').modal('show');
                });
            }
        };
    })(jQuery);
</script>
@endpush