@extends('layout.app')

@section('title', 'SEO Manager')

@section('content')
    <style>
        .seo-chip-wrap {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            padding: 10px;
            background: #F8FAFC;
            border: 1px solid #E2E8F0;
            border-radius: 8px;
            min-height: 52px;
        }

        .seo-chip {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 5px 10px;
            background: #1A365D;
            color: #fff;
            border-radius: 999px;
            font-size: 12.5px;
            font-weight: 500;
        }

        .seo-chip.area-chip {
            background: #2B6CB0;
        }

        .seo-chip.auto-chip {
            background: #EDF2F7;
            color: #1A365D;
            border: 1px solid #CBD5E0;
        }

        .seo-chip button {
            background: transparent;
            border: none;
            color: rgba(255, 255, 255, 0.85);
            padding: 0;
            line-height: 1;
            cursor: pointer;
            font-size: 13px;
        }

        .seo-chip button:hover {
            color: #FEB2B2;
        }

        .seo-stat-card {
            background: #fff;
            border: 1px solid #E2E8F0;
            border-radius: 12px;
            padding: 16px 18px;
            height: 100%;
        }

        .seo-phase-toggle {
            border: 1px solid #E2E8F0;
            border-radius: 10px;
            padding: 10px 12px;
            background: #fff;
            transition: border-color 0.2s, background 0.2s;
        }

        .seo-phase-toggle.is-coming-soon {
            border-color: #D69E2E;
            background: #FFFFF0;
        }
    </style>

    <div class="container-fluid px-0">
        <!-- Header & Quick Actions -->
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
            <div>
                <h4 class="fw-bold mb-1" style="color: #1A365D;">
                    <i class="fas fa-globe text-warning me-2"></i> Dynamic SEO &amp; Location Manager
                </h4>
                <p class="text-muted small mb-0">
                    Keywords, auto-synced cities, coming-soon phases aur <code>/plots-in-*</code> landing pages yahin se
                    control karein — bina code edit kiye.
                </p>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <button type="button" class="btn btn-outline-primary btn-sm fw-semibold" id="btnAutoSyncLocations">
                    <i class="fas fa-sync-alt me-1"></i> Auto-Sync Cities from DB
                </button>
                <button type="button" class="btn btn-outline-secondary btn-sm fw-semibold" id="btnClearSeoCache">
                    <i class="fas fa-broom me-1"></i> Refresh SEO Cache
                </button>
                <a href="{{ url('/sitemap.xml') }}" target="_blank" class="btn btn-dark btn-sm fw-semibold" data-no-pjax>
                    <i class="fas fa-sitemap me-1 text-warning"></i> View Sitemap
                </a>
            </div>
        </div>

        <!-- Summary KPI Cards -->
        <div class="row g-3 mb-4">
            <div class="col-6 col-lg-3">
                <div class="seo-stat-card shadow-sm">
                    <div class="small text-muted fw-medium">Published Location Pages</div>
                    <div class="fs-3 fw-bold text-success mt-1" id="statPublishedPages">0</div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="seo-stat-card shadow-sm">
                    <div class="small text-muted fw-medium">Draft Location Pages</div>
                    <div class="fs-3 fw-bold text-warning mt-1" id="statDraftPages">0</div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="seo-stat-card shadow-sm">
                    <div class="small text-muted fw-medium">Active Search Keywords</div>
                    <div class="fs-3 fw-bold text-primary mt-1" id="statKeywordsCount">0</div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="seo-stat-card shadow-sm">
                    <div class="small text-muted fw-medium">Auto-Discovered DB Locations</div>
                    <div class="fs-3 fw-bold text-dark mt-1" id="statDbLocations">0</div>
                </div>
            </div>
        </div>

        <!-- Tabs -->
        <ul class="nav nav-tabs mb-3" id="seoManagerTabs" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active fw-semibold" data-bs-toggle="tab" data-bs-target="#tabGlobalSeo"
                    type="button">
                    <i class="fas fa-sliders-h me-1"></i> Global SEO, Keywords &amp; Sitemap
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link fw-semibold" data-bs-toggle="tab" data-bs-target="#tabLocationPages" type="button">
                    <i class="fas fa-map-marked-alt me-1"></i> Location Landing Pages (<code>/plots-in-*</code>)
                </button>
            </li>
        </ul>

        <div class="tab-content">
            <!-- TAB 1: GLOBAL SEO SETTINGS -->
            <div class="tab-pane fade show active" id="tabGlobalSeo">
                <form id="globalSeoForm" class="card border-0 shadow-sm">
                    <div class="card-body p-3 p-md-4">
                        <div class="row g-3">
                            <div class="col-md-4">
                                <label class="form-label fw-semibold small">Brand Name</label>
                                <input type="text" class="form-control" id="seoBrandName" required>
                            </div>
                            <div class="col-md-8">
                                <label class="form-label fw-semibold small d-flex justify-content-between">
                                    <span>Homepage Title Tag</span>
                                    <span class="text-muted fw-normal" id="homeTitleCharCount">0 chars</span>
                                </label>
                                <input type="text" class="form-control" id="seoHomeTitle" required>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label fw-semibold small">Homepage Meta Description</label>
                                <textarea class="form-control" id="seoHomeMetaDesc" rows="2"></textarea>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold small">Default Fallback Meta Description</label>
                                <textarea class="form-control" id="seoDefaultMetaDesc" rows="2"></textarea>
                            </div>

                            <!-- NAP Consistency -->
                            <div class="col-12">
                                <hr class="my-1">
                                <div class="small fw-bold text-uppercase text-muted mt-2 mb-1">NAP (Name, Address, Phone)
                                    Schema Defaults</div>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label fw-semibold small">Primary Phone</label>
                                <input type="text" class="form-control" id="seoPrimaryPhone"
                                    placeholder="+91-9472467007">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label fw-semibold small">WhatsApp Number</label>
                                <input type="text" class="form-control" id="seoWhatsappNumber" placeholder="9472467007">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label fw-semibold small">Primary Email</label>
                                <input type="email" class="form-control" id="seoPrimaryEmail">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label fw-semibold small">Postal Code</label>
                                <input type="text" class="form-control" id="seoPostalCode" placeholder="846007">
                            </div>

                            <!-- Target Keywords -->
                            <div class="col-12 mt-3">
                                <label class="form-label fw-semibold small">
                                    Target Search Keywords <span class="text-muted fw-normal">(Schema
                                        <code>knowsAbout</code> + Footer Popular Searches me use honge)</span>
                                </label>
                                <div class="input-group mb-2">
                                    <input type="text" class="form-control" id="inputNewKeyword"
                                        placeholder="Type keyword (e.g. Plots in Sitamarhi, EMI Plots in Bhagalpur) aur Enter dabayein...">
                                    <button type="button" class="btn btn-primary fw-semibold" id="btnAddKeyword">
                                        <i class="fas fa-plus me-1"></i> Add
                                    </button>
                                </div>
                                <div class="seo-chip-wrap" id="keywordsChipContainer"></div>
                            </div>

                            <!-- Custom Service Areas + Auto-Discovered DB Locations -->
                            <div class="col-lg-6 mt-3">
                                <label class="form-label fw-semibold small">
                                    Custom Landmarks &amp; Service Areas <span class="text-muted fw-normal">(e.g. Darbhanga
                                        Airport, Amas Expressway, Sitamarhi)</span>
                                </label>
                                <div class="input-group mb-2">
                                    <input type="text" class="form-control" id="inputNewArea"
                                        placeholder="Add landmark or city...">
                                    <button type="button" class="btn btn-outline-primary fw-semibold" id="btnAddArea">
                                        <i class="fas fa-plus me-1"></i> Add
                                    </button>
                                </div>
                                <div class="seo-chip-wrap" id="areasChipContainer"></div>
                            </div>

                            <div class="col-lg-6 mt-3">
                                <label class="form-label fw-semibold small">
                                    Auto-Discovered Locations (Live from Companies, Branches, Projects &amp; Phases)
                                </label>
                                <div class="seo-chip-wrap" id="dbAutoLocationsContainer">
                                    <span class="text-muted small">Loading...</span>
                                </div>
                                <div class="form-check form-switch mt-2">
                                    <input class="form-check-input" type="checkbox" id="seoAutoSyncDb" checked>
                                    <label class="form-check-label small" for="seoAutoSyncDb">
                                        Nayi city/phase add hote hi Schema <code>areaServed</code> me automatically include
                                        karo
                                    </label>
                                </div>
                            </div>

                            <!-- Sitemap & Coming Soon Phase Controls -->
                            <div class="col-12 mt-3">
                                <hr class="my-1">
                                <div class="small fw-bold text-uppercase text-muted mt-2 mb-2">Sitemap &amp; Visibility
                                    Controls</div>
                            </div>

                            <div class="col-md-4">
                                <label class="form-label fw-semibold small">Thin Blog Post Word Limit
                                    (<code>noindex</code>)</label>
                                <input type="number" class="form-control" id="seoThinMinWords" min="0"
                                    max="2000" value="150">
                                <div class="form-text">Isse kam words wale short greeting posts ko Google
                                    <code>noindex</code> karega aur sitemap se hatayega (0 = off).
                                </div>
                            </div>

                            <div class="col-md-8">
                                <label class="form-label fw-semibold small d-block">
                                    Temporary "Coming Soon" Phases <span class="text-muted fw-normal">(Tick kiye hue phases
                                        Coming Soon dikhayenge aur sitemap se exclude rahenge)</span>
                                </label>
                                <div class="row g-2" id="comingSoonPhasesContainer"></div>
                            </div>

                            <div class="col-12">
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" id="seoShowPopularStrip" checked>
                                    <label class="form-check-label small" for="seoShowPopularStrip">
                                        Website footer me "Popular Searches" strip dikhao
                                    </label>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="card-footer bg-white d-flex justify-content-end py-3">
                        <button type="submit" class="btn btn-primary px-4 fw-semibold" id="btnSaveGlobalSeo">
                            <i class="fas fa-save me-1"></i> Save Global SEO Settings
                        </button>
                    </div>
                </form>
            </div>

            <!-- TAB 2: LOCATION LANDING PAGES -->
            <div class="tab-pane fade" id="tabLocationPages">
                <div class="card border-0 shadow-sm">
                    <div
                        class="card-header bg-white py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <div class="d-flex align-items-center gap-2 flex-grow-1" style="max-width: 340px;">
                            <input type="text" class="form-control form-control-sm" id="locPageSearch"
                                placeholder="Search location or slug...">
                        </div>
                        <button type="button" class="btn btn-primary btn-sm fw-semibold" id="btnNewLocationPage">
                            <i class="fas fa-plus me-1"></i> Add New Location Page
                        </button>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="table-light small text-uppercase">
                                    <tr>
                                        <th>Location</th>
                                        <th>Public URL</th>
                                        <th>Keywords</th>
                                        <th>Footer</th>
                                        <th>Status</th>
                                        <th class="text-end">Actions</th>
                                    </tr>
                                </thead>
                                <tbody id="locationPagesTbody">
                                    <tr>
                                        <td colspan="6" class="text-center py-4 text-muted">Loading location pages...
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- ADD / EDIT LOCATION PAGE MODAL -->
    <div class="modal fade" id="locationPageModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-scrollable">
            <form id="locationPageForm" class="modal-content">
                <div class="modal-header bg-light">
                    <h5 class="modal-title fw-bold" id="locationModalTitle" style="color: #1A365D;">Add Location SEO Page
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" id="lpId">

                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label fw-semibold small">Location Display Name *</label>
                            <input type="text" class="form-control" id="lpLocationName"
                                placeholder="e.g. Kharthua, Darbhanga or Sitamarhi" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold small">City / District</label>
                            <input type="text" class="form-control" id="lpCityName"
                                placeholder="e.g. Darbhanga, Saharsa, Sitamarhi">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold small">URL Slug *</label>
                            <div class="input-group">
                                <span class="input-group-text small">/plots-in-</span>
                                <input type="text" class="form-control" id="lpSlug"
                                    placeholder="kharthua-darbhanga" required>
                            </div>
                        </div>

                        <div class="col-md-3">
                            <label class="form-label fw-semibold small">Status</label>
                            <select class="form-select" id="lpStatus">
                                <option value="published">Published (Live + Sitemap)</option>
                                <option value="draft">Draft (Hidden)</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-semibold small">Starting Price Badge (Optional)</label>
                            <input type="text" class="form-control" id="lpStartingPrice"
                                placeholder="e.g. ₹12L onwards">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-semibold small">Sort Order</label>
                            <input type="number" class="form-control" id="lpSortOrder" value="0" min="0">
                        </div>
                        <div class="col-md-3 d-flex align-items-end">
                            <div class="form-check form-switch mb-2">
                                <input class="form-check-input" type="checkbox" id="lpShowInFooter" checked>
                                <label class="form-check-label small fw-semibold" for="lpShowInFooter">Show in Website
                                    Footer</label>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-semibold small">SEO Meta Title</label>
                            <input type="text" class="form-control" id="lpMetaTitle"
                                placeholder="Plots & Villas in Sitamarhi — Janki Villa | Easy EMI">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small">Page H1 Heading</label>
                            <input type="text" class="form-control" id="lpH1Heading"
                                placeholder="Residential Plots & Villas in Sitamarhi">
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-semibold small">Meta Description (Google snippet)</label>
                            <textarea class="form-control" id="lpMetaDesc" rows="2"></textarea>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small">Hero Subtitle</label>
                            <textarea class="form-control" id="lpHeroSubtitle" rows="2"></textarea>
                        </div>

                        <div class="col-12">
                            <label class="form-label fw-semibold small">Main Page Content / Location Guide</label>
                            <textarea class="form-control" id="lpIntroContent" rows="4"
                                placeholder="Is location ke baare me detail likhein — connectivity, airport/highway distance, EMI facility, clear title, etc."></textarea>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-semibold small">Key Highlights <span
                                    class="text-muted fw-normal">(Har line me ek highlight)</span></label>
                            <textarea class="form-control" id="lpHighlights" rows="4"
                                placeholder="100% Clear Title & Registry&#10;Easy Monthly EMI Plans&#10;Wide Concrete Roads"></textarea>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small">Location Keywords <span
                                    class="text-muted fw-normal">(Comma ya nayi line se separate karein)</span></label>
                            <textarea class="form-control" id="lpKeywords" rows="4"
                                placeholder="Plots in Sitamarhi, EMI plots in Sitamarhi, Janki Villa Sitamarhi"></textarea>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-semibold small">Link Specific Projects (Optional — blank rakhein
                                auto-match ke liye)</label>
                            <select class="form-select" id="lpLinkedProjects" multiple></select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small">Link Specific Phases (Optional — blank rakhein
                                auto-match ke liye)</label>
                            <select class="form-select" id="lpLinkedPhases" multiple></select>
                        </div>

                        <!-- Dynamic FAQs -->
                        <div class="col-12 mt-2">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <label class="form-label fw-semibold small mb-0">Location FAQs (Google FAQ Schema me
                                    auto-add honge)</label>
                                <button type="button" class="btn btn-outline-primary btn-sm" id="btnAddFaqRow">
                                    <i class="fas fa-plus me-1"></i> Add FAQ
                                </button>
                            </div>
                            <div id="lpFaqsContainer" class="d-flex flex-column gap-2"></div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary btn-sm px-4 fw-semibold" id="btnSaveLocationPage">
                        <i class="fas fa-save me-1"></i> Save Location Page
                    </button>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        $(document).ready(function() {
            const state = {
                keywords: [],
                areas: [],
                comingSoonIds: [],
                projects: [],
                phases: [],
                pages: [],
                slugManuallyEdited: false
            };

            const esc = (str) => String(str ?? '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;');

            const slugify = (str) => String(str || '')
                .toLowerCase()
                .trim()
                .replace(/^plots-in-/, '')
                .replace(/[^a-z0-9]+/g, '-')
                .replace(/^-+|-+$/g, '');

            function renderChips() {
                const kwHtml = state.keywords.length ?
                    state.keywords.map((k, idx) =>
                        `<span class="seo-chip">${esc(k)} <button type="button" class="btn-rm-kw" data-idx="${idx}">&times;</button></span>`
                    ).join('') :
                    '<span class="text-muted small">Abhi koi keyword added nahi hai.</span>';
                $('#keywordsChipContainer').html(kwHtml);

                const areaHtml = state.areas.length ?
                    state.areas.map((a, idx) =>
                        `<span class="seo-chip area-chip">${esc(a)} <button type="button" class="btn-rm-area" data-idx="${idx}">&times;</button></span>`
                    ).join('') :
                    '<span class="text-muted small">Abhi koi custom area added nahi hai.</span>';
                $('#areasChipContainer').html(areaHtml);

                $('#statKeywordsCount').text(state.keywords.length);
            }

            function renderComingSoonPhases() {
                if (!state.phases.length) {
                    $('#comingSoonPhasesContainer').html(
                        '<div class="col-12 text-muted small">No active phases found.</div>');
                    return;
                }
                const html = state.phases.map(ph => {
                    const checked = state.comingSoonIds.includes(Number(ph.id));
                    return `
                        <div class="col-sm-6 col-lg-4">
                            <label class="seo-phase-toggle d-flex align-items-start gap-2 w-100 ${checked ? 'is-coming-soon' : ''}" style="cursor:pointer;">
                                <input type="checkbox" class="form-check-input mt-1 chk-coming-soon" value="${ph.id}" ${checked ? 'checked' : ''}>
                                <div class="small lh-sm">
                                    <div class="fw-semibold text-dark">${esc(ph.project_name)} — ${esc(ph.phase_name)}</div>
                                    <div class="text-muted" style="font-size:11px;">
                                        ${esc(ph.phase_location || 'No location')} • ${ph.has_map ? 'Map Drawn' : 'No Map'}
                                    </div>
                                </div>
                            </label>
                        </div>
                    `;
                }).join('');
                $('#comingSoonPhasesContainer').html(html);
            }

            function renderLocationPagesTable() {
                const q = ($('#locPageSearch').val() || '').toLowerCase().trim();
                const filtered = state.pages.filter(p => {
                    if (!q) return true;
                    return (p.location_name || '').toLowerCase().includes(q) ||
                        (p.city_name || '').toLowerCase().includes(q) ||
                        (p.slug || '').toLowerCase().includes(q);
                });

                const pubCount = state.pages.filter(p => p.status === 'published').length;
                $('#statPublishedPages').text(pubCount);
                $('#statDraftPages').text(state.pages.length - pubCount);

                if (!filtered.length) {
                    $('#locationPagesTbody').html(`
                        <tr>
                            <td colspan="6" class="text-center py-4 text-muted">
                                Koi location page nahi mila. Upar <strong>Auto-Sync Cities from DB</strong> ya <strong>Add New Location Page</strong> click karein.
                            </td>
                        </tr>
                    `);
                    return;
                }

                const rows = filtered.map(p => {
                    const isPub = p.status === 'published';
                    const kwCount = Array.isArray(p.keywords) ? p.keywords.length : 0;
                    return `
                        <tr>
                            <td>
                                <div class="fw-semibold text-dark">${esc(p.location_name)}</div>
                                <div class="small text-muted">${esc(p.city_name || '')} ${p.is_auto_generated ? '<span class="badge bg-light text-secondary border ms-1">Auto</span>' : ''}</div>
                            </td>
                            <td>
                                <code class="small">/plots-in-${esc(p.slug)}</code>
                                ${isPub ? `<a href="${esc(p.public_url)}" target="_blank" class="ms-1 text-primary" title="Open Live Page" data-no-pjax><i class="fas fa-external-link-alt small"></i></a>` : ''}
                            </td>
                            <td><span class="badge bg-light text-dark border">${kwCount} keywords</span></td>
                            <td>${p.show_in_footer ? '<span class="badge bg-info-subtle text-info">Yes</span>' : '<span class="badge bg-light text-muted">No</span>'}</td>
                            <td>
                                <button type="button" class="btn btn-sm ${isPub ? 'btn-success' : 'btn-outline-warning'} btn-toggle-page-status" data-id="${p.id}">
                                    ${isPub ? '<i class="fas fa-check-circle me-1"></i>Published' : '<i class="fas fa-clock me-1"></i>Draft'}
                                </button>
                            </td>
                            <td class="text-end text-nowrap">
                                <button type="button" class="btn btn-sm btn-outline-primary btn-edit-loc-page" data-id="${p.id}">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <button type="button" class="btn btn-sm btn-outline-danger btn-del-loc-page" data-id="${p.id}">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </td>
                        </tr>
                    `;
                }).join('');

                $('#locationPagesTbody').html(rows);
            }

            function populateLinkDropdowns() {
                const projOpts = state.projects.map(p => `<option value="${p.id}">${esc(p.project_name)}</option>`)
                    .join('');
                const phaseOpts = state.phases.map(ph =>
                    `<option value="${ph.id}">${esc(ph.project_name)} — ${esc(ph.phase_name)}</option>`).join(
                    '');

                $('#lpLinkedProjects').html(projOpts);
                $('#lpLinkedPhases').html(phaseOpts);

                if ($.fn.select2) {
                    ['#lpLinkedProjects', '#lpLinkedPhases'].forEach(sel => {
                        if ($(sel).hasClass('select2-hidden-accessible')) $(sel).select2('destroy');
                        $(sel).select2({
                            dropdownParent: $('#locationPageModal'),
                            width: '100%',
                            placeholder: 'Auto-match by location name'
                        });
                    });
                }
            }

            function appendFaqRow(q = '', a = '') {
                $('#lpFaqsContainer').append(`
                    <div class="border rounded p-2 bg-light faq-row-item">
                        <div class="row g-2 align-items-center">
                            <div class="col-md-5">
                                <input type="text" class="form-control form-control-sm faq-q" placeholder="Question (e.g. Are EMI plans available?)" value="${esc(q)}">
                            </div>
                            <div class="col-md-6">
                                <input type="text" class="form-control form-control-sm faq-a" placeholder="Answer..." value="${esc(a)}">
                            </div>
                            <div class="col-md-1 text-end">
                                <button type="button" class="btn btn-sm btn-outline-danger btn-rm-faq">&times;</button>
                            </div>
                        </div>
                    </div>
                `);
            }

            function loadSeoManager() {
                $.get('/api/v1/seo-manager/init', function(res) {
                    if (res.status !== 'success') return;
                    const d = res.data;
                    const s = d.settings || {};

                    $('#seoBrandName').val(s.brand_name || 'Janki Villa');
                    $('#seoHomeTitle').val(s.home_title || '').trigger('input');
                    $('#seoHomeMetaDesc').val(s.home_meta_description || '');
                    $('#seoDefaultMetaDesc').val(s.default_meta_description || '');
                    $('#seoPrimaryPhone').val(s.primary_phone || '');
                    $('#seoWhatsappNumber').val(s.whatsapp_number || '');
                    $('#seoPrimaryEmail').val(s.primary_email || '');
                    $('#seoPostalCode').val(s.postal_code || '846007');
                    $('#seoThinMinWords').val(s.thin_post_min_words ?? 150);
                    $('#seoAutoSyncDb').prop('checked', Boolean(s.auto_sync_db_locations));
                    $('#seoShowPopularStrip').prop('checked', Boolean(s.show_popular_searches_strip));

                    state.keywords = Array.isArray(s.target_keywords) ? [...s.target_keywords] : [];
                    state.areas = Array.isArray(s.custom_areas) ? [...s.custom_areas] : [];
                    state.comingSoonIds = Array.isArray(s.coming_soon_phase_ids) ? s.coming_soon_phase_ids
                        .map(Number) : [];
                    state.projects = d.projects || [];
                    state.phases = d.phases || [];
                    state.pages = d.location_pages || [];

                    const dbLocs = d.db_locations || [];
                    $('#statDbLocations').text(dbLocs.length);
                    $('#dbAutoLocationsContainer').html(
                        dbLocs.length ?
                        dbLocs.map(l =>
                            `<span class="seo-chip auto-chip"><i class="fas fa-database text-primary"></i> ${esc(l.name)} <small class="opacity-75">(${esc(l.source)})</small></span>`
                        ).join('') :
                        '<span class="text-muted small">No DB locations discovered yet.</span>'
                    );

                    renderChips();
                    renderComingSoonPhases();
                    renderLocationPagesTable();
                    populateLinkDropdowns();
                }).fail(function(xhr) {
                    Swal.fire('Error', xhr.responseJSON?.message ||
                        'SEO Manager load karne me dikkat aayi.', 'error');
                });
            }

            // Live title length indicator
            $(document).on('input', '#seoHomeTitle', function() {
                $('#homeTitleCharCount').text(($(this).val() || '').length + ' chars (ideal: 50–65)');
            });

            // Add / Remove Keywords
            function addKeywordFromInput() {
                const raw = ($('#inputNewKeyword').val() || '').trim();
                if (!raw) return;
                raw.split(',').map(v => v.trim()).filter(Boolean).forEach(k => {
                    if (!state.keywords.some(x => x.toLowerCase() === k.toLowerCase())) {
                        state.keywords.push(k);
                    }
                });
                $('#inputNewKeyword').val('');
                renderChips();
            }

            $(document).on('click', '#btnAddKeyword', addKeywordFromInput);
            $(document).on('keydown', '#inputNewKeyword', function(e) {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    addKeywordFromInput();
                }
            });
            $(document).on('click', '.btn-rm-kw', function() {
                state.keywords.splice(Number($(this).data('idx')), 1);
                renderChips();
            });

            // Add / Remove Custom Areas
            function addAreaFromInput() {
                const raw = ($('#inputNewArea').val() || '').trim();
                if (!raw) return;
                if (!state.areas.some(x => x.toLowerCase() === raw.toLowerCase())) {
                    state.areas.push(raw);
                }
                $('#inputNewArea').val('');
                renderChips();
            }

            $(document).on('click', '#btnAddArea', addAreaFromInput);
            $(document).on('keydown', '#inputNewArea', function(e) {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    addAreaFromInput();
                }
            });
            $(document).on('click', '.btn-rm-area', function() {
                state.areas.splice(Number($(this).data('idx')), 1);
                renderChips();
            });

            // Coming Soon Phase Checkboxes
            $(document).on('change', '.chk-coming-soon', function() {
                const id = Number($(this).val());
                if ($(this).is(':checked')) {
                    if (!state.comingSoonIds.includes(id)) state.comingSoonIds.push(id);
                    $(this).closest('.seo-phase-toggle').addClass('is-coming-soon');
                } else {
                    state.comingSoonIds = state.comingSoonIds.filter(x => x !== id);
                    $(this).closest('.seo-phase-toggle').removeClass('is-coming-soon');
                }
            });

            // Save Global SEO Settings
            $(document).on('submit', '#globalSeoForm', function(e) {
                e.preventDefault();
                const $btn = $('#btnSaveGlobalSeo').prop('disabled', true).html(
                    '<i class="fas fa-spinner fa-spin me-1"></i> Saving...');

                $.ajax({
                    url: '/api/v1/seo-manager/settings',
                    type: 'POST',
                    contentType: 'application/json',
                    data: JSON.stringify({
                        brand_name: $('#seoBrandName').val(),
                        home_title: $('#seoHomeTitle').val(),
                        home_meta_description: $('#seoHomeMetaDesc').val(),
                        default_meta_description: $('#seoDefaultMetaDesc').val(),
                        primary_phone: $('#seoPrimaryPhone').val(),
                        whatsapp_number: $('#seoWhatsappNumber').val(),
                        primary_email: $('#seoPrimaryEmail').val(),
                        postal_code: $('#seoPostalCode').val(),
                        target_keywords: state.keywords,
                        custom_areas: state.areas,
                        coming_soon_phase_ids: state.comingSoonIds,
                        thin_post_min_words: Number($('#seoThinMinWords').val() || 0),
                        auto_sync_db_locations: $('#seoAutoSyncDb').is(':checked'),
                        show_popular_searches_strip: $('#seoShowPopularStrip').is(
                            ':checked'),
                    }),
                    success: function(res) {
                        Swal.fire('Saved!', res.message, 'success');
                        loadSeoManager();
                    },
                    error: function(xhr) {
                        Swal.fire('Error', xhr.responseJSON?.message || 'Save failed.',
                            'error');
                    },
                    complete: function() {
                        $btn.prop('disabled', false).html(
                            '<i class="fas fa-save me-1"></i> Save Global SEO Settings');
                    }
                });
            });

            // Auto-Sync Cities from DB
            $(document).on('click', '#btnAutoSyncLocations', function() {
                const $btn = $(this).prop('disabled', true);
                $.post('/api/v1/seo-manager/sync-locations', function(res) {
                    Swal.fire('Synced!', res.message, 'success');
                    loadSeoManager();
                }).fail(function(xhr) {
                    Swal.fire('Error', xhr.responseJSON?.message || 'Sync failed.', 'error');
                }).always(() => $btn.prop('disabled', false));
            });

            // Clear Cache
            $(document).on('click', '#btnClearSeoCache', function() {
                $.post('/api/v1/seo-manager/clear-cache', function(res) {
                    Swal.fire('Refreshed!', res.message, 'success');
                });
            });

            // Search Location Pages
            $(document).on('input', '#locPageSearch', renderLocationPagesTable);

            // Auto-slug from Location Name
            $(document).on('input', '#lpLocationName', function() {
                if (!state.slugManuallyEdited) {
                    $('#lpSlug').val(slugify($(this).val()));
                }
            });
            $(document).on('input', '#lpSlug', function() {
                state.slugManuallyEdited = true;
            });

            // Open New Location Page Modal
            $(document).on('click', '#btnNewLocationPage', function() {
                state.slugManuallyEdited = false;
                $('#locationPageForm')[0].reset();
                $('#lpId').val('');
                $('#locationModalTitle').text('Add New Location SEO Page');
                $('#lpStatus').val('published');
                $('#lpShowInFooter').prop('checked', true);
                $('#lpLinkedProjects, #lpLinkedPhases').val(null).trigger('change');
                $('#lpFaqsContainer').empty();
                appendFaqRow();
                new bootstrap.Modal(document.getElementById('locationPageModal')).show();
            });

            // Open Edit Location Page Modal
            $(document).on('click', '.btn-edit-loc-page', function() {
                const id = Number($(this).data('id'));
                const p = state.pages.find(x => Number(x.id) === id);
                if (!p) return;

                state.slugManuallyEdited = true;
                $('#lpId').val(p.id);
                $('#locationModalTitle').text('Edit Location Page — ' + p.location_name);
                $('#lpLocationName').val(p.location_name || '');
                $('#lpCityName').val(p.city_name || '');
                $('#lpSlug').val(p.slug || '');
                $('#lpStatus').val(p.status || 'draft');
                $('#lpStartingPrice').val(p.starting_price_override || '');
                $('#lpSortOrder').val(p.sort_order ?? 0);
                $('#lpShowInFooter').prop('checked', Boolean(p.show_in_footer));
                $('#lpMetaTitle').val(p.meta_title || '');
                $('#lpH1Heading').val(p.h1_heading || '');
                $('#lpMetaDesc').val(p.meta_description || '');
                $('#lpHeroSubtitle').val(p.hero_subtitle || '');
                $('#lpIntroContent').val(p.intro_content || '');
                $('#lpHighlights').val(Array.isArray(p.highlights) ? p.highlights.join('\n') : '');
                $('#lpKeywords').val(Array.isArray(p.keywords) ? p.keywords.join(', ') : '');
                $('#lpLinkedProjects').val((p.linked_project_ids || []).map(String)).trigger('change');
                $('#lpLinkedPhases').val((p.linked_phase_ids || []).map(String)).trigger('change');

                $('#lpFaqsContainer').empty();
                if (Array.isArray(p.faqs) && p.faqs.length) {
                    p.faqs.forEach(f => appendFaqRow(f.q || '', f.a || ''));
                } else {
                    appendFaqRow();
                }

                new bootstrap.Modal(document.getElementById('locationPageModal')).show();
            });

            $(document).on('click', '#btnAddFaqRow', () => appendFaqRow());
            $(document).on('click', '.btn-rm-faq', function() {
                $(this).closest('.faq-row-item').remove();
            });

            // Save Location Page (Create / Update)
            $(document).on('submit', '#locationPageForm', function(e) {
                e.preventDefault();
                const id = $('#lpId').val();
                const isEdit = Boolean(id);

                const highlights = ($('#lpHighlights').val() || '').split(/\r?\n/).map(v => v.trim())
                    .filter(Boolean);
                const keywords = ($('#lpKeywords').val() || '').split(/[\r\n,]+/).map(v => v.trim()).filter(
                    Boolean);
                const faqs = [];
                $('#lpFaqsContainer .faq-row-item').each(function() {
                    const q = ($(this).find('.faq-q').val() || '').trim();
                    const a = ($(this).find('.faq-a').val() || '').trim();
                    if (q && a) faqs.push({
                        q,
                        a
                    });
                });

                const $btn = $('#btnSaveLocationPage').prop('disabled', true).html(
                    '<i class="fas fa-spinner fa-spin me-1"></i> Saving...');

                $.ajax({
                    url: isEdit ? `/api/v1/seo-manager/pages/${id}` : '/api/v1/seo-manager/pages',
                    type: isEdit ? 'PUT' : 'POST',
                    contentType: 'application/json',
                    data: JSON.stringify({
                        location_name: $('#lpLocationName').val(),
                        city_name: $('#lpCityName').val(),
                        slug: slugify($('#lpSlug').val()),
                        status: $('#lpStatus').val(),
                        starting_price_override: $('#lpStartingPrice').val(),
                        sort_order: Number($('#lpSortOrder').val() || 0),
                        show_in_footer: $('#lpShowInFooter').is(':checked'),
                        meta_title: $('#lpMetaTitle').val(),
                        h1_heading: $('#lpH1Heading').val(),
                        meta_description: $('#lpMetaDesc').val(),
                        hero_subtitle: $('#lpHeroSubtitle').val(),
                        intro_content: $('#lpIntroContent').val(),
                        highlights: highlights,
                        keywords: keywords,
                        faqs: faqs,
                        linked_project_ids: ($('#lpLinkedProjects').val() || []).map(
                            Number),
                        linked_phase_ids: ($('#lpLinkedPhases').val() || []).map(Number),
                    }),
                    success: function(res) {
                        bootstrap.Modal.getInstance(document.getElementById(
                            'locationPageModal'))?.hide();
                        Swal.fire('Success!', res.message, 'success');
                        loadSeoManager();
                    },
                    error: function(xhr) {
                        const errObj = xhr.responseJSON?.errors;
                        const firstErr = errObj ? Object.values(errObj)[0]?.[0] : null;
                        Swal.fire('Error', firstErr || xhr.responseJSON?.message ||
                            'Save failed.', 'error');
                    },
                    complete: function() {
                        $btn.prop('disabled', false).html(
                            '<i class="fas fa-save me-1"></i> Save Location Page');
                    }
                });
            });

            // 1-Click Publish / Draft Toggle
            $(document).on('click', '.btn-toggle-page-status', function() {
                const id = $(this).data('id');
                $.post(`/api/v1/seo-manager/pages/${id}/toggle-status`, function(res) {
                    Swal.fire('Updated!', res.message, 'success');
                    loadSeoManager();
                }).fail(xhr => Swal.fire('Error', xhr.responseJSON?.message || 'Update failed.',
                    'error'));
            });

            // Delete Location Page
            $(document).on('click', '.btn-del-loc-page', function() {
                const id = $(this).data('id');
                Swal.fire({
                    title: 'Delete Location Page?',
                    text: 'Ye URL website aur sitemap dono se hat jayega.',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#E53E3E',
                    confirmButtonText: 'Yes, Delete'
                }).then((r) => {
                    if (!r.isConfirmed) return;
                    $.ajax({
                        url: `/api/v1/seo-manager/pages/${id}`,
                        type: 'DELETE',
                        success: function(res) {
                            Swal.fire('Deleted!', res.message, 'success');
                            loadSeoManager();
                        },
                        error: xhr => Swal.fire('Error', xhr.responseJSON?.message ||
                            'Delete failed.', 'error')
                    });
                });
            });

            loadSeoManager();
        });
    </script>
@endpush
