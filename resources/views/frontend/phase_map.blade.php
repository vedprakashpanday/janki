@extends('layout.frontend-app')

@php
    $projectName = trim((string) ($project->project_name ?? 'Janki Villa'));
    $phaseName   = trim((string) ($phase->phase_name ?? 'Phase Layout'));
    $phaseLoc    = trim((string) ($phase->phase_location ?? 'Darbhanga, Bihar'));
    $fullLabel   = "{$projectName} — {$phaseName}";

    $canonicalUrl = url('/projects/phase/' . $phase->id . '/map');
    $ogImgPath    = file_exists(public_path('uploads/3rd-img.jpeg'))
        ? asset('uploads/3rd-img.jpeg')
        : asset('uploads/harihomes1-logo.png');

    // Build crawlable HTML plot list & area range from sanitized $units
    $nonBookableKeywords = ['road', 'park', 'garden', 'temple', 'compass', 'gate', 'drain', 'boundary', 'water', 'club', 'text', 'label'];
    $groupedPlots = [];
    $allPlotAreas = [];

    foreach ($units ?? [] as $u) {
        $eTypeLower = strtolower(trim((string) ($u['entity_type'] ?? 'plot')));
        $skipUnit = false;
        foreach ($nonBookableKeywords as $kw) {
            if (str_contains($eTypeLower, $kw)) {
                $skipUnit = true;
                break;
            }
        }
        $isBookable = !$skipUnit && (($u['virtual_area'] ?? null) !== null || ($u['property_area_id'] ?? null) !== null);
        if (!$isBookable) {
            continue;
        }

        $dispName = trim((string) ($u['display_unit_number'] ?: ($u['unit_number'] ?? '')));
        if ($dispName === '') {
            continue;
        }
        $st = strtolower(trim((string) ($u['availability_status'] ?? 'available')));
        $gKey = $dispName . '|' . $st;

        $uArea = 0.0;
        if (!empty($u['virtual_area']) && is_numeric($u['virtual_area'])) {
            $uArea = (float) $u['virtual_area'];
        } elseif (isset($u['area']['area_name'])) {
            $uArea = (float) preg_replace('/[^0-9.]/', '', (string) $u['area']['area_name']);
        }

        $rawB = (!empty($u['is_sliced']) && !empty($u['virtual_boundaries']))
            ? $u['virtual_boundaries']
            : ($u['boundaries'] ?? null);
        $bArr = is_string($rawB) ? (json_decode($rawB, true) ?? []) : (is_array($rawB) ? $rawB : []);

        if (!isset($groupedPlots[$gKey])) {
            $groupedPlots[$gKey] = [
                'id'           => (int) $u['id'],
                'disp_name'    => $dispName,
                'entity_type'  => ucfirst(str_replace('_temp', '', (string) ($u['entity_type'] ?? 'Plot'))),
                'status'       => $st,
                'area_sum'     => 0.0,
                'is_sliced'    => !empty($u['is_sliced']) || !empty($u['parent_id']),
                'unit_count'   => 0,
                'unit_names'   => [],
                'charges'      => is_array($u['charge_names'] ?? null) ? $u['charge_names'] : [],
                'boundaries'   => [],
            ];
        }

        $groupedPlots[$gKey]['area_sum'] += $uArea;
        $groupedPlots[$gKey]['unit_count']++;
        $groupedPlots[$gKey]['unit_names'][] = trim((string) ($u['unit_number'] ?? ''));
        $groupedPlots[$gKey]['boundaries'][] = $bArr;
        if (!empty($u['charge_names']) && is_array($u['charge_names'])) {
            $groupedPlots[$gKey]['charges'] = array_values(array_unique(array_merge($groupedPlots[$gKey]['charges'], $u['charge_names'])));
        }
    }

    $plotTableRows = [];
    foreach ($groupedPlots as $gp) {
        if ($gp['area_sum'] > 0) {
            $allPlotAreas[] = $gp['area_sum'];
        }

        // Compute facing direction from external Road boundaries
        $roadDirs = [];
        $dirLabels = ['east' => 'East', 'west' => 'West', 'north' => 'North', 'south' => 'South'];
        foreach ($dirLabels as $dk => $dl) {
            foreach ($gp['boundaries'] as $bItem) {
                $val = trim((string) ($bItem[$dk] ?? ''));
                if ($val !== '' && !in_array($val, $gp['unit_names'], true) && stripos($val, 'road') !== false) {
                    $roadDirs[$dk] = $dl;
                    break;
                }
            }
        }
        $facing = empty($roadDirs)
            ? '-'
            : (count($roadDirs) === 1 ? reset($roadDirs) . ' Facing' : implode(' & ', $roadDirs) . ' (Corner)');

        $areaFmt = $gp['area_sum'] > 0
            ? rtrim(rtrim(number_format($gp['area_sum'], 2, '.', ''), '0'), '.') . ' Sq.Ft.'
            : 'N/A';

        $plotTableRows[] = [
            'id'          => $gp['id'],
            'disp_name'   => $gp['disp_name'],
            'entity_type' => $gp['entity_type'],
            'area_fmt'    => $areaFmt,
            'facing'      => $facing,
            'charges'     => !empty($gp['charges']) ? implode(', ', $gp['charges']) : 'Standard',
            'status'      => $gp['status'],
            'is_merged'   => $gp['unit_count'] > 1,
            'is_sliced'   => $gp['is_sliced'],
        ];
    }

    usort($plotTableRows, fn($a, $b) => strnatcasecmp($a['disp_name'], $b['disp_name']));

    $areaRangeText = '';
    if (!empty($allPlotAreas)) {
        sort($allPlotAreas);
        $minA = (int) round($allPlotAreas[0]);
        $maxA = (int) round($allPlotAreas[count($allPlotAreas) - 1]);
        $areaRangeText = ($minA === $maxA) ? "{$minA} Sq.Ft." : "{$minA}–{$maxA} Sq.Ft.";
    }

    $availCount  = (int) ($stats['available'] ?? 0);
    $bookedCount = (int) ($stats['booked'] ?? 0);
    $holdCount   = (int) ($stats['hold'] ?? 0);

    $seoPageTitle = "{$projectName} {$phaseName} Layout Map — Plots in {$phaseLoc} | Amitabh Builders";
    $rawMetaDesc  = "Interactive plot layout map of {$projectName} ({$phaseName}) at {$phaseLoc}. {$availCount} plots currently available"
        . ($areaRangeText ? " ({$areaRangeText})" : '')
        . " with clear title, wide roads & flexible EMI by Amitabh Builders.";
    $seoMetaDesc = \Illuminate\Support\Str::limit(preg_replace('/\s+/', ' ', $rawMetaDesc), 158, '...');

    // Clean, XSS-safe JSON-LD Schemas
    $breadcrumbSchema = [
        '@context'        => 'https://schema.org',
        '@type'           => 'BreadcrumbList',
        'itemListElement' => [
            ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => url('/')],
            ['@type' => 'ListItem', 'position' => 2, 'name' => $projectName, 'item' => url('/#properties')],
            ['@type' => 'ListItem', 'position' => 3, 'name' => "{$phaseName} Layout Map", 'item' => $canonicalUrl],
        ],
    ];

    $listingSchema = [
        '@context'    => 'https://schema.org',
        '@type'       => 'RealEstateListing',
        'name'        => "{$fullLabel} Layout Plan",
        'description' => $seoMetaDesc,
        'url'         => $canonicalUrl,
        'image'       => [$ogImgPath],
        'provider'    => [
            '@type'     => 'RealEstateAgent',
            'name'      => 'Amitabh Builders & Developers Pvt. Ltd.',
            'telephone' => '+91-9472467007',
            'url'       => url('/'),
        ],
        'contentLocation' => [
            '@type'   => 'Place',
            'name'    => $phaseLoc,
            'address' => [
                '@type'           => 'PostalAddress',
                'addressLocality' => 'Darbhanga',
                'addressRegion'   => 'Bihar',
                'addressCountry'  => 'IN',
            ],
        ],
    ];

    $faqItems = [
        [
            'q' => "How many plots are currently available in {$fullLabel}?",
            'a' => "As per live records, {$availCount} plots/units are currently available in {$fullLabel}" . ($bookedCount > 0 ? ", and {$bookedCount} units are already booked." : '.') . " You can tap any white plot on the layout map above or check the availability table below.",
        ],
        [
            'q' => "How can I check exact plot size, road facing, and boundaries for {$phaseName}?",
            'a' => "Click or tap any plot directly on the interactive layout map above (or click View on Map in the table below) to view its area in Sq.Ft., East/West/North/South boundaries, and applicable location charges.",
        ],
        [
            'q' => "How do I book a site visit or ask about EMI plans for {$fullLabel}?",
            'a' => "Call or WhatsApp +91 94724 67007, or use the Enquire About This Plot button inside any available plot card. Our team arranges free site visits and shares active EMI options and payment schedules.",
        ],
    ];

    $faqSchema = [
        '@context'   => 'https://schema.org',
        '@type'      => 'FAQPage',
        'mainEntity' => array_map(fn($f) => [
            '@type'          => 'Question',
            'name'           => $f['q'],
            'acceptedAnswer' => [
                '@type' => 'Answer',
                'text'  => $f['a'],
            ],
        ], $faqItems),
    ];
@endphp

@section('title', $seoPageTitle)
@section('meta_description', $seoMetaDesc)
@section('canonical_url', $canonicalUrl)
@section('meta_robots', 'index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1')
@section('og_type', 'website')
@section('og_image', $ogImgPath)

@push('schema')
    <script type="application/ld+json">{!! json_encode($breadcrumbSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
    <script type="application/ld+json">{!! json_encode($listingSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
    <script type="application/ld+json">{!! json_encode($faqSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
@endpush

@push('styles')
    <style>
        .pm-header-strip {
            background: var(--navy);
            color: #ffffff;
            padding: 16px 40px;
            border-bottom: 2px solid var(--gold);
        }

     .pm-breadcrumb {
            display: flex;
            width: fit-content;
            max-width: 100%;
            flex-wrap: wrap;
            align-items: center;
            gap: 6px 8px;
            font-size: 11.5px;
            color: rgba(255, 255, 255, 0.55);
            margin-bottom: 10px;
            padding: 4px 12px;
            background: rgba(255, 255, 255, 0.08);
            border: 1px solid rgba(212, 172, 90, 0.32);
            border-radius: 999px;
        }

        .pm-breadcrumb a {
            color: var(--gold-light);
            text-decoration: none;
            font-weight: 500;
        }

        .pm-breadcrumb a:hover {
            text-decoration: underline;
        }

        .pm-breadcrumb span[aria-current="page"] {
            color: #ffffff;
            font-weight: 600;
        }

        .pm-title {
            font-family: var(--serif);
            font-size: 28px;
            font-weight: 600;
            color: #ffffff;
            line-height: 1.15;
            margin: 0;
        }

        .pm-title span {
            color: var(--gold-light);
        }

        .pm-sub-meta {
            font-size: 12px;
            color: rgba(255, 255, 255, 0.78);
            margin-top: 3px;
        }

        .pm-phase-pills {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            margin-top: 10px;
        }

        .pm-phase-pill {
            font-size: 11.5px;
            font-weight: 600;
            padding: 5px 14px;
            border-radius: 50px;
            text-decoration: none;
            border: 1px solid rgba(212, 172, 90, 0.45);
            color: rgba(255, 255, 255, 0.85);
            background: rgba(255, 255, 255, 0.06);
            transition: all 0.2s ease;
        }

        .pm-phase-pill:hover,
        .pm-phase-pill.active {
            background: var(--gold);
            border-color: var(--gold);
            color: var(--navy);
        }

        .pm-status-badges {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            align-items: center;
        }

        .pm-stat-pill {
            font-size: 11.5px;
            font-weight: 600;
            padding: 5px 12px;
            border-radius: 50px;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }

        /* Main Direct Interactive Map Workspace */
        .pm-workspace {
            display: flex;
            width: 100%;
            height: calc(100vh - 205px);
            min-height: 500px;
            background: #ffffff;
            border-bottom: 1px solid rgba(184, 145, 58, 0.2);
            position: relative;
            overflow: hidden;
        }

        .pm-workspace.is-fullscreen {
            position: fixed;
            inset: 0;
            height: 100dvh;
            z-index: 1100;
            border: 0;
        }

        #viewerCanvasContainer {
            flex: 1 1 0%;
            min-width: 0;
            min-height: 0;
            position: relative;
            overflow: hidden;
            background: #ffffff;
            touch-action: none;
            -webkit-user-select: none;
            user-select: none;
        }

        #viewerCanvas {
            display: block;
            width: 100%;
            height: 100%;
            cursor: grab;
        }

        #viewerCanvas.is-panning {
            cursor: grabbing;
        }

        .map-zoom-controls {
            position: absolute;
            right: 14px;
            bottom: 14px;
            z-index: 20;
            display: flex;
            flex-direction: column;
            gap: 7px;
        }

        .map-zoom-controls .btn {
            width: 40px;
            height: 40px;
            padding: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            box-shadow: 0 3px 10px rgba(0, 0, 0, 0.18);
        }

        .map-legend-box {
            position: absolute;
            bottom: 14px;
            left: 14px;
            z-index: 20;
            background: rgba(255, 255, 255, 0.96);
            font-size: 11.5px;
            max-width: 195px;
            border: 1px solid rgba(184, 145, 58, 0.3);
        }

       .map-tap-hint {
            position: absolute;
            top: 10px;
            left: 50%;
            transform: translateX(-50%);
            z-index: 15;
            background: rgba(13, 27, 42, 0.86);
            color: var(--gold-light);
            font-size: 11.5px;
            font-weight: 500;
            padding: 5px 14px;
            border-radius: 50px;
            pointer-events: none;
            white-space: nowrap;
            max-width: calc(100% - 24px);
            overflow: hidden;
            text-overflow: ellipsis;
            text-align: center;
        }

        #viewerRightPanel {
            width: 330px;
            flex: 0 0 330px;
            overflow-y: auto;
            background: #ffffff;
            border-left: 1px solid #e2e8f0;
        }

        .pm-enquire-btn {
            background: linear-gradient(135deg, #25D366, #128C7E);
            color: #ffffff !important;
            border: none;
            font-weight: 600;
            font-size: 13px;
            padding: 9px 14px;
            border-radius: 8px;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 7px;
            width: 100%;
            transition: opacity 0.2s ease;
        }

        .pm-enquire-btn:hover {
            opacity: 0.92;
        }

        /* Crawlable SEO Content Section */
        .pm-seo-section {
            background: var(--cream);
            padding: 40px 0 56px;
        }

        .pm-seo-card {
            background: #ffffff;
            border: 1px solid rgba(184, 145, 58, 0.2);
            border-radius: 12px;
            padding: 26px;
            box-shadow: 0 6px 20px rgba(13, 27, 42, 0.04);
        }

        .pm-seo-heading {
            font-family: var(--serif);
            font-size: 28px;
            font-weight: 600;
            color: var(--navy);
            margin-bottom: 10px;
        }

        .pm-meta-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 12px;
            margin-top: 18px;
        }

        .pm-meta-tile {
            background: var(--cream);
            border: 1px solid #e7e0d4;
            border-radius: 8px;
            padding: 12px 14px;
        }

        .pm-meta-tile small {
            display: block;
            font-size: 10.5px;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            color: var(--text-muted);
            font-weight: 600;
        }

        .pm-meta-tile strong {
            font-size: 16px;
            color: var(--navy);
        }

        .pm-table-wrap {
            max-height: 390px;
            overflow-y: auto;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
        }

        .pm-plot-table {
            font-size: 12.5px;
            margin-bottom: 0;
        }

        .pm-plot-table thead th {
            position: sticky;
            top: 0;
            background: var(--navy);
            color: #ffffff;
            font-size: 11.5px;
            font-weight: 600;
            white-space: nowrap;
            z-index: 2;
        }

        .pm-plot-table tbody tr {
            cursor: pointer;
        }

        .pm-plot-table tbody tr:hover {
            background: rgba(184, 145, 58, 0.08);
        }

        .pm-filter-btn {
            font-size: 11.5px;
            font-weight: 600;
            padding: 4px 12px;
            border-radius: 50px;
            border: 1px solid #cbd5e1;
            background: #ffffff;
            color: var(--navy);
            cursor: pointer;
        }

        .pm-filter-btn.active {
            background: var(--navy);
            border-color: var(--navy);
            color: var(--gold-light);
        }

        .pm-faq-item {
            border: 1px solid #e7e0d4;
            border-radius: 8px;
            padding: 12px 16px;
            background: #faf9f6;
        }

        .pm-faq-item summary {
            font-weight: 600;
            color: var(--navy);
            font-size: 14px;
            cursor: pointer;
            list-style: none;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 10px;
        }

        .pm-faq-item summary::-webkit-details-marker {
            display: none;
        }

        .pm-faq-item summary::after {
            content: '+';
            color: var(--gold);
            font-size: 18px;
            font-weight: 700;
        }

        .pm-faq-item[open] summary::after {
            content: '−';
        }

        .pm-faq-item p {
            margin: 8px 0 0;
            font-size: 13px;
            color: var(--text-mid);
            line-height: 1.65;
        }

        @media (max-width: 991.98px) {
            .pm-header-strip {
                padding: 14px 18px;
            }

            .pm-title {
                font-size: 22px;
            }

            .pm-workspace {
                height: 68vh;
                min-height: 410px;
            }

            .map-tap-hint {
                font-size: 10.5px;
                padding: 4px 11px;
            }

            .pm-meta-grid {
                grid-template-columns: repeat(2, 1fr);
            }

            .pm-seo-card {
                padding: 18px;
            }

            .pm-seo-heading {
                font-size: 24px;
            }
        }
    </style>
@endpush

@section('content')
    <!-- Project & Phase Header Strip with Breadcrumb -->
    <section class="pm-header-strip">
        <nav class="pm-breadcrumb" aria-label="Breadcrumb">
            <a href="{{ url('/') }}">Home</a>
            <span>/</span>
            <a href="{{ url('/#properties') }}">{{ $projectName }}</a>
            <span>/</span>
            <span aria-current="page">{{ $phaseName }} Layout Map</span>
        </nav>

        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div>
                <h1 class="pm-title">
                    {{ $projectName }}
                    <span>— {{ $phaseName }}</span>
                </h1>
                <div class="pm-sub-meta">
                    <i class="fas fa-map-marker-alt me-1" style="color: var(--gold);"></i>{{ $phaseLoc }}
                    @if ($areaRangeText)
                        <span class="mx-2">&bull;</span>
                        <span>Plot Sizes: {{ $areaRangeText }}</span>
                    @endif
                </div>

                @if ($siblingPhases->count() > 1)
                    <div class="pm-phase-pills">
                        @foreach ($siblingPhases as $sp)
                            <a href="{{ url('/projects/phase/' . $sp->id . '/map') }}"
                                class="pm-phase-pill {{ (int) $sp->id === (int) $phase->id ? 'active' : '' }}">
                                {{ $sp->phase_name }}
                            </a>
                        @endforeach
                    </div>
                @endif
            </div>

            <div class="pm-status-badges">
                <span class="pm-stat-pill bg-success text-white">
                    <i class="fas fa-check-circle"></i> Available: {{ $availCount }}
                </span>
                <span class="pm-stat-pill bg-danger text-white">
                    <i class="fas fa-times-circle"></i> Booked: {{ $bookedCount }}
                </span>
                @if ($holdCount > 0)
                    <span class="pm-stat-pill bg-warning text-dark">
                        <i class="fas fa-pause-circle"></i> Hold: {{ $holdCount }}
                    </span>
                @endif
            </div>
        </div>
    </section>

    <!-- Direct Full-Width Interactive Map (Zero Print Options) -->
    <section class="pm-workspace" id="pmWorkspace" aria-label="Interactive Layout Map for {{ $fullLabel }}">
        <div id="viewerCanvasContainer">
            <canvas id="viewerCanvas" aria-label="{{ $fullLabel }} interactive plot layout map">
                Interactive layout map for {{ $fullLabel }} in {{ $phaseLoc }}. Currently {{ $availCount }} plots are available. See the availability table below for full text details.
            </canvas>

            <div class="map-tap-hint">
                <i class="fas fa-hand-pointer me-1"></i> Tap / Click any plot for details &bull; Pinch or Scroll to Zoom
            </div>

            <!-- Legend -->
            <div id="mapLegendBox" class="map-legend-box p-2 rounded shadow-sm d-none d-md-block">
                <h6 class="fw-bold mb-2 border-bottom pb-1" style="font-size: 12px; color: var(--navy);">Map Legend</h6>
                <div class="d-flex align-items-center mb-1">
                    <span class="border me-2"
                        style="width:14px; height:14px; background:#ffffff; border-color:#28a745 !important;"></span>
                    Residential Plot
                </div>
                <div class="d-flex align-items-center mb-1">
                    <span class="border me-2"
                        style="width:14px; height:14px; background:#ffc107; border-color:#e0a800 !important;"></span>
                    Commercial / Hold
                </div>
                <div class="d-flex align-items-center mb-1">
                    <span class="border me-2"
                        style="width:14px; height:14px; background:#dc3545; border-color:#000000 !important;"></span>
                    Booked Plot
                </div>
                <div class="d-flex align-items-center mb-1">
                    <span class="border me-2"
                        style="width:14px; height:14px; background:#646464; border-color:#000000 !important;"></span>
                    Road
                </div>
                <div class="d-flex align-items-center">
                    <span class="border me-2"
                        style="width:14px; height:14px; background:#28a745; border-color:#1e7e34 !important;"></span>
                    Park / Garden
                </div>
            </div>

            <!-- Zoom / Fit / Fullscreen Controls (No Print Button) -->
            <div class="map-zoom-controls">
                <button type="button" class="btn btn-light border d-md-none"
                    onclick="$('#mapLegendBox').toggleClass('d-none')" title="Toggle Legend" aria-label="Toggle Legend">
                    <i class="fas fa-layer-group text-dark"></i>
                </button>
                <button type="button" class="btn btn-light border" onclick="zoomViewerBy(1.25)" title="Zoom In"
                    aria-label="Zoom In">
                    <i class="fas fa-plus text-dark"></i>
                </button>
                <button type="button" class="btn btn-light border" onclick="zoomViewerBy(0.8)" title="Zoom Out"
                    aria-label="Zoom Out">
                    <i class="fas fa-minus text-dark"></i>
                </button>
                <button type="button" class="btn btn-primary" onclick="fitMapToScreen()" title="Fit Map to Screen"
                    aria-label="Fit Map to Screen">
                    <i class="fas fa-compress-arrows-alt"></i>
                </button>
                <button type="button" class="btn btn-dark" id="btnToggleFullscreen" onclick="toggleMapFullscreen()"
                    title="Full Screen" aria-label="Toggle Full Screen">
                    <i class="fas fa-expand"></i>
                </button>
            </div>
        </div>

        <!-- Desktop Right Details Panel -->
        <div class="p-3 shadow-sm d-none" id="viewerRightPanel">
            <div class="d-flex justify-content-end mb-1">
                <button type="button" class="btn-close btn-sm" onclick="closeViewerRightPanel()"
                    aria-label="Close details"></button>
            </div>
            <div class="text-center mb-3 pb-2 border-bottom">
                <h4 id="vu_name" class="fw-bold mb-0" style="color: var(--navy);"></h4>
                <span id="vu_type" class="badge bg-secondary text-uppercase mt-1"></span>
            </div>

            <div id="vu_plot_details">
                <p class="mb-2 small"><i class="fas fa-vector-square text-muted me-2"></i> <strong>Area:</strong>
                    <span id="vu_area"></span>
                </p>
                <p class="mb-2 small"><i class="fas fa-rupee-sign text-muted me-2"></i> <strong>Charges:</strong>
                    <span id="vu_charges"></span>
                </p>

                <h6 class="mt-3 fw-bold border-bottom pb-1 small text-muted">Boundaries</h6>
                <p class="mb-1 small"><strong>East:</strong> <span id="vu_east"></span></p>
                <p class="mb-1 small"><strong>West:</strong> <span id="vu_west"></span></p>
                <p class="mb-1 small"><strong>North:</strong> <span id="vu_north"></span></p>
                <p class="mb-1 small"><strong>South:</strong> <span id="vu_south"></span></p>
            </div>

            <div class="mt-3 p-3 bg-light rounded text-center border">
                <h6 class="fw-bold mb-1 small text-muted text-uppercase">Availability</h6>
                <div id="vu_status"></div>
            </div>

            <div class="mt-3" id="vu_enquire_wrap">
                <a href="#" target="_blank" rel="noopener" id="vu_whatsapp_link" class="pm-enquire-btn">
                    <i class="fab fa-whatsapp fs-5"></i> Enquire About This Plot
                </a>
            </div>
        </div>
    </section>

    <!-- Crawlable SEO Overview + Live Plot Availability Table + FAQs -->
    <section class="pm-seo-section">
        <div class="container px-3">
            <!-- 1. Phase Overview -->
            <article class="pm-seo-card mb-4">
                <h2 class="pm-seo-heading">About {{ $fullLabel }} Layout Plan</h2>
                <p class="mb-2" style="font-size: 14px; color: var(--text-mid); line-height: 1.75;">
                    Explore the live interactive plot layout map of <strong>{{ $fullLabel }}</strong>, located at
                    <strong>{{ $phaseLoc }}</strong> and developed by <strong>Amitabh Builders &amp; Developers Pvt. Ltd.</strong>
                    Check real-time plot availability, dimensions, road-facing options, and surrounding boundaries before
                    scheduling a site visit.
                </p>
                <div class="pm-meta-grid">
                    <div class="pm-meta-tile">
                        <small>Available Plots</small>
                        <strong class="text-success">{{ $availCount }}</strong>
                    </div>
                    <div class="pm-meta-tile">
                        <small>Booked Plots</small>
                        <strong class="text-danger">{{ $bookedCount }}</strong>
                    </div>
                    <div class="pm-meta-tile">
                        <small>Plot Size Range</small>
                        <strong>{{ $areaRangeText ?: 'On Request' }}</strong>
                    </div>
                    <div class="pm-meta-tile">
                        <small>Location</small>
                        <strong style="font-size: 13.5px;">{{ $phaseLoc }}</strong>
                    </div>
                </div>

                <div class="d-flex flex-wrap gap-2 mt-3">
                    <a href="tel:+919472467007" class="btn btn-sm px-3 fw-semibold"
                        style="background: var(--navy); color: var(--gold-light);">
                        <i class="fas fa-phone-alt me-1"></i> Book Free Site Visit
                    </a>
                    <a href="{{ url('/#emi-plans') }}" class="btn btn-sm btn-outline-dark px-3 fw-semibold">
                        <i class="fas fa-calculator me-1"></i> Check EMI Plans
                    </a>
                    <a href="{{ route('blogs.index') }}" class="btn btn-sm btn-outline-secondary px-3 fw-semibold">
                        <i class="fas fa-newspaper me-1"></i> Latest Site Updates
                    </a>
                </div>
            </article>

            <!-- 2. Crawlable HTML Plot Availability Table -->
            @if (!empty($plotTableRows))
                <div class="pm-seo-card mb-4">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                        <div>
                            <h2 class="pm-seo-heading mb-0" style="font-size: 24px;">
                                Plot Availability List — {{ $phaseName }}
                            </h2>
                            <small class="text-muted">Click any row to highlight that plot on the map above.</small>
                        </div>
                        <div class="d-flex gap-1 flex-wrap" id="plotTableFilters">
                            <button type="button" class="pm-filter-btn active" onclick="filterPlotTable(this, 'all')">
                                All ({{ count($plotTableRows) }})
                            </button>
                            <button type="button" class="pm-filter-btn" onclick="filterPlotTable(this, 'available')">
                                Available ({{ $availCount }})
                            </button>
                            <button type="button" class="pm-filter-btn" onclick="filterPlotTable(this, 'booked')">
                                Booked ({{ $bookedCount }})
                            </button>
                        </div>
                    </div>

                    <div class="pm-table-wrap">
                        <table class="table table-sm table-hover align-middle pm-plot-table" id="plotAvailabilityTable">
                            <thead>
                                <tr>
                                    <th class="px-3 py-2">Plot / Unit</th>
                                    <th class="px-2 py-2">Type</th>
                                    <th class="px-2 py-2 text-end">Area</th>
                                    <th class="px-2 py-2">Road / Facing</th>
                                    <th class="px-2 py-2">Charges</th>
                                    <th class="px-2 py-2 text-center">Status</th>
                                    <th class="px-3 py-2 text-end">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($plotTableRows as $row)
                                    <tr data-status="{{ $row['status'] }}"
                                        onclick="window.focusMapUnit({{ $row['id'] }})">
                                        <td class="px-3 fw-bold" style="color: var(--navy);">
                                            {{ $row['disp_name'] }}
                                            @if ($row['is_merged'])
                                                <small class="text-muted fw-normal">(Combined)</small>
                                            @elseif ($row['is_sliced'])
                                                <small class="text-muted fw-normal">(Part)</small>
                                            @endif
                                        </td>
                                        <td class="px-2">{{ $row['entity_type'] }}</td>
                                        <td class="px-2 text-end fw-semibold">{{ $row['area_fmt'] }}</td>
                                        <td class="px-2">{{ $row['facing'] }}</td>
                                        <td class="px-2 text-muted">{{ $row['charges'] }}</td>
                                        <td class="px-2 text-center">
                                            @if ($row['status'] === 'available')
                                                <span class="badge bg-success">Available</span>
                                            @elseif ($row['status'] === 'booked')
                                                <span class="badge bg-danger">Booked</span>
                                            @else
                                                <span class="badge bg-warning text-dark">Hold</span>
                                            @endif
                                        </td>
                                        <td class="px-3 text-end">
                                            <button type="button" class="btn btn-sm btn-outline-dark py-0 px-2"
                                                style="font-size: 11px;">
                                                View on Map
                                            </button>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif

            <!-- 3. Local SEO FAQ Section (Matches FAQPage JSON-LD) -->
            <div class="pm-seo-card">
                <h2 class="pm-seo-heading mb-3" style="font-size: 24px;">Frequently Asked Questions</h2>
                <div class="d-flex flex-column gap-2">
                    @foreach ($faqItems as $idx => $faq)
                        <details class="pm-faq-item" {{ $idx === 0 ? 'open' : '' }}>
                            <summary>{{ $faq['q'] }}</summary>
                            <p>{{ $faq['a'] }}</p>
                        </details>
                    @endforeach
                </div>
            </div>
        </div>
    </section>

    <!-- Mobile Plot Details Modal (Bootstrap 5) -->
    <div class="modal fade" id="mobilePlotDetailModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg">
                <div class="modal-header py-2 px-3" style="background: var(--navy); color: #fff;">
                    <h6 class="modal-title fw-bold mb-0">
                        <i class="fas fa-map-pin me-1" style="color: var(--gold);"></i> Plot Details
                    </h6>
                    <button type="button" class="btn-close btn-close-white btn-sm" data-bs-dismiss="modal"
                        aria-label="Close"></button>
                </div>
                <div class="modal-body p-3" id="mobilePlotModalBody"></div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        (function() {
            const PROJECT_NAME = @json($projectName);
            const PHASE_NAME = @json($phaseName);
            const currentMapUnits = @json($units ?? []);

            let renderedShapes = [];
            let mapBounds = null;
            let mapView = { scale: 1, tx: 0, ty: 0 };
            let canvasCssW = 0;
            let canvasCssH = 0;
            let mapEventsAttached = false;
            let resizeObserverInstance = null;
            let viewerResizeTimer = null;
            let highlightedUnitId = null;

            const ENTITY_HEX_COLORS = {
                'plot': '#ffffff',
                'road': '#646464',
                'park': '#28a745',
                'commercial': '#ffc107',
                'temple': '#fd7e14'
            };

            function safeJsonParse(val, fallback) {
                if (val === null || val === undefined || val === '') return fallback;
                if (typeof val !== 'string') return val;
                try {
                    return JSON.parse(val);
                } catch (e) {
                    return fallback;
                }
            }

            function escHtml(str) {
                if (str === null || str === undefined) return '';
                return String(str)
                    .replace(/&/g, '&amp;')
                    .replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;')
                    .replace(/"/g, '&quot;')
                    .replace(/'/g, '&#39;');
            }

            function pointInPolygon(x, y, pts) {
                if (!Array.isArray(pts) || pts.length < 3) return false;
                let inside = false;
                for (let i = 0, j = pts.length - 1; i < pts.length; j = i++) {
                    let xi = pts[i].x, yi = pts[i].y;
                    let xj = pts[j].x, yj = pts[j].y;
                    let intersect = ((yi > y) !== (yj > y)) &&
                        (x < ((xj - xi) * (y - yi)) / ((yj - yi) || 1e-10) + xi);
                    if (intersect) inside = !inside;
                }
                return inside;
            }

            function prepareRenderShapes(units) {
                renderedShapes = [];
                let minX = Infinity, minY = Infinity, maxX = -Infinity, maxY = -Infinity;
                let hasAny = false;

                units.forEach(unit => {
                    let rawCoords = (unit.is_sliced && unit.virtual_map_coordinates)
                        ? unit.virtual_map_coordinates : unit.map_coordinates;
                    let parsedPts = safeJsonParse(rawCoords, []);
                    if (!Array.isArray(parsedPts) || parsedPts.length < 2) return;

                    let points = parsedPts
                        .map(p => ({ x: Number(p.x), y: Number(p.y) }))
                        .filter(p => !isNaN(p.x) && !isNaN(p.y));
                    if (points.length < 2) return;

                    let pMinX = Infinity, pMinY = Infinity, pMaxX = -Infinity, pMaxY = -Infinity;
                    points.forEach(p => {
                        if (p.x < pMinX) pMinX = p.x;
                        if (p.y < pMinY) pMinY = p.y;
                        if (p.x > pMaxX) pMaxX = p.x;
                        if (p.y > pMaxY) pMaxY = p.y;

                        if (p.x < minX) minX = p.x;
                        if (p.y < minY) minY = p.y;
                        if (p.x > maxX) maxX = p.x;
                        if (p.y > maxY) maxY = p.y;
                        hasAny = true;
                    });

                    let rawBounds = (unit.is_sliced && unit.virtual_boundaries)
                        ? unit.virtual_boundaries : unit.boundaries;
                    let bData = safeJsonParse(rawBounds, {}) || {};

                    let cx = (pMinX + pMaxX) / 2;
                    let cy = (pMinY + pMaxY) / 2;
                    let polyW = Math.max(1, pMaxX - pMinX);
                    let polyH = Math.max(1, pMaxY - pMinY);

                    let eTypeLower = (unit.entity_type || '').toLowerCase();
                    let isCompass = (eTypeLower === 'compass');

                    let isBookableEntity = (unit.virtual_area != null || unit.property_area_id != null);
                    let fillCol = bData.color || ENTITY_HEX_COLORS[eTypeLower] || '#ffffff';
                    let txtColor = bData.text_color || '#000000';
                    let strokeCol = '#000000';
                    let strokeWidth = 2.5;

                    if (isBookableEntity) {
                        let st = (unit.availability_status || '').toLowerCase();
                        if (st === 'booked') {
                            fillCol = '#dc3545';
                            strokeCol = '#000000';
                            txtColor = '#ffffff';
                        } else if (st === 'hold' || st === 'locked') {
                            fillCol = '#ffc107';
                            strokeCol = '#000000';
                        }
                    }

                    let dispName = (unit.display_unit_number || unit.unit_number || '').toString().trim();
                    let unitNumStr = (unit.unit_number ?? '').toString().trim();
                    let isMergedGroup = (unitNumStr !== dispName);
                    let anchorPart = dispName.split('+')[0].trim();
                    let isGroupAnchor = (!isMergedGroup || unitNumStr === anchorPart);
                    let textToDraw = isGroupAnchor ? dispName : '';

                    if (isMergedGroup) {
                        strokeCol = fillCol;
                        strokeWidth = 2.5;
                    }

                    let textAngle = bData.text_angle ? parseFloat(bData.text_angle) : 0;
                    let dbTextSize = bData.text_size ? parseFloat(bData.text_size) : 50;
                    let isRotated = (Math.abs(textAngle) === 90 || Math.abs(textAngle) === 270);
                    let textLenLimit = Math.max(1, dispName.length * 0.55);
                    let maxAllowedW = (isRotated ? polyH : polyW) * 0.8 / textLenLimit;
                    let maxAllowedH = (isRotated ? polyW : polyH) * 0.7;
                    let textSize = Math.min(dbTextSize, maxAllowedH, maxAllowedW);
                    if (isNaN(textSize) || textSize < 8) textSize = 8;

                    renderedShapes.push({
                        unit: unit,
                        points: points,
                        minX: pMinX, minY: pMinY, maxX: pMaxX, maxY: pMaxY,
                        cx: cx, cy: cy, polyW: polyW, polyH: polyH,
                        isCompass: isCompass,
                        compassAngle: bData.angle ? parseFloat(bData.angle) : 0,
                        fillCol: fillCol,
                        strokeCol: strokeCol,
                        strokeWidth: strokeWidth,
                        txtColor: txtColor,
                        textToDraw: textToDraw,
                        textSize: textSize,
                        textAngle: textAngle
                    });
                });

                mapBounds = hasAny ? { minX, minY, maxX, maxY } : null;
            }

            function syncCanvasSizeAndDraw(refit = false) {
                let container = document.getElementById('viewerCanvasContainer');
                let canvas = document.getElementById('viewerCanvas');
                if (!container || !canvas) return;

                let rect = container.getBoundingClientRect();
                let w = Math.floor(rect.width > 50 ? rect.width : window.innerWidth);
                let h = Math.floor(rect.height > 50 ? rect.height : 460);

                let dpr = Math.min(window.devicePixelRatio || 1, 2);
                canvasCssW = w;
                canvasCssH = h;

                if (canvas.width !== Math.floor(w * dpr) || canvas.height !== Math.floor(h * dpr)) {
                    canvas.width = Math.floor(w * dpr);
                    canvas.height = Math.floor(h * dpr);
                }

                if (refit) fitMapToScreen();
                else drawMapCanvas();

                if (!resizeObserverInstance && typeof ResizeObserver !== 'undefined') {
                    resizeObserverInstance = new ResizeObserver(() => syncCanvasSizeAndDraw(false));
                    resizeObserverInstance.observe(container);
                }
            }

         window.fitMapToScreen = function() {
                if (!mapBounds || canvasCssW <= 0 || canvasCssH <= 0) {
                    drawMapCanvas();
                    return;
                }

                let padX = (canvasCssW < 768) ? 16 : 42;
                let padTop = (canvasCssW < 768) ? 44 : 54;
                let padBottom = (canvasCssW < 768) ? 18 : 26;
                let bW = Math.max(1, mapBounds.maxX - mapBounds.minX);
                let bH = Math.max(1, mapBounds.maxY - mapBounds.minY);

                let availW = Math.max(50, canvasCssW - padX * 2);
                let availH = Math.max(50, canvasCssH - padTop - padBottom);

                let scale = Math.min(availW / bW, availH / bH);
                if (scale > 3) scale = 3;
                if (scale < 0.01) scale = 0.01;

                let cx = (mapBounds.minX + mapBounds.maxX) / 2;
                let cy = (mapBounds.minY + mapBounds.maxY) / 2;

                mapView.scale = scale;
                mapView.tx = (canvasCssW / 2) - (cx * scale);
                mapView.ty = padTop + (availH / 2) - (cy * scale);

                drawMapCanvas();
            };
            
            window.zoomViewerBy = function(factor) {
                zoomAtScreenPoint(canvasCssW / 2, canvasCssH / 2, factor);
            };

            window.toggleMapFullscreen = function() {
                const ws = document.getElementById('pmWorkspace');
                const btn = document.getElementById('btnToggleFullscreen');
                ws.classList.toggle('is-fullscreen');
                const isFs = ws.classList.contains('is-fullscreen');
                btn.innerHTML = isFs ? '<i class="fas fa-compress"></i>' : '<i class="fas fa-expand"></i>';
                setTimeout(() => syncCanvasSizeAndDraw(true), 80);
            };

            // Table Row Click -> Scroll to Map, Zoom, Highlight & Open Plot Details
            window.focusMapUnit = function(unitId) {
                const shape = renderedShapes.find(s => Number(s.unit.id) === Number(unitId));
                if (!shape) return;

                highlightedUnitId = Number(unitId);
                document.getElementById('pmWorkspace').scrollIntoView({ behavior: 'smooth', block: 'center' });

                setTimeout(() => {
                    syncCanvasSizeAndDraw(false);
                    const targetScale = Math.min(4, Math.max(mapView.scale, Math.min(canvasCssW / (shape.polyW * 4), canvasCssH / (shape.polyH * 4))));
                    mapView.scale = Math.max(0.05, Math.min(25, targetScale));
                    mapView.tx = (canvasCssW / 2) - (shape.cx * mapView.scale);
                    mapView.ty = (canvasCssH / 2) - (shape.cy * mapView.scale);
                    drawMapCanvas();
                    showViewerDetails(shape.unit);
                }, 260);
            };

            window.filterPlotTable = function(btn, status) {
                document.querySelectorAll('#plotTableFilters .pm-filter-btn').forEach(b => b.classList.remove('active'));
                btn.classList.add('active');

                document.querySelectorAll('#plotAvailabilityTable tbody tr').forEach(tr => {
                    const rowSt = tr.getAttribute('data-status');
                    tr.style.display = (status === 'all' || rowSt === status) ? '' : 'none';
                });
            };

            function zoomAtScreenPoint(px, py, factor) {
                let newScale = mapView.scale * factor;
                if (newScale > 25) newScale = 25;
                if (newScale < 0.01) newScale = 0.01;

                let wx = (px - mapView.tx) / mapView.scale;
                let wy = (py - mapView.ty) / mapView.scale;

                mapView.scale = newScale;
                mapView.tx = px - (wx * newScale);
                mapView.ty = py - (wy * newScale);

                drawMapCanvas();
            }

            function drawMapCanvas() {
                let canvas = document.getElementById('viewerCanvas');
                if (!canvas) return;
                let ctx = canvas.getContext('2d');
                if (!ctx) return;

                let dpr = Math.min(window.devicePixelRatio || 1, 2);

                ctx.setTransform(1, 0, 0, 1, 0, 0);
                ctx.fillStyle = '#ffffff';
                ctx.fillRect(0, 0, canvas.width, canvas.height);

                ctx.setTransform(dpr * mapView.scale, 0, 0, dpr * mapView.scale, dpr * mapView.tx, dpr * mapView.ty);
                ctx.lineJoin = 'round';
                ctx.lineCap = 'round';

                renderedShapes.forEach(s => {
                    if (s.isCompass) return;

                    ctx.beginPath();
                    ctx.moveTo(s.points[0].x, s.points[0].y);
                    for (let i = 1; i < s.points.length; i++) {
                        ctx.lineTo(s.points[i].x, s.points[i].y);
                    }
                    ctx.closePath();

                    ctx.fillStyle = s.fillCol;
                    ctx.fill();

                    if (highlightedUnitId !== null && Number(s.unit.id) === highlightedUnitId) {
                        ctx.strokeStyle = '#B8913A';
                        ctx.lineWidth = Math.max(4, s.strokeWidth * 2.2);
                        ctx.stroke();
                    } else if (s.strokeWidth > 0) {
                        ctx.strokeStyle = s.strokeCol;
                        ctx.lineWidth = s.strokeWidth;
                        ctx.stroke();
                    }

                    if (s.textToDraw) {
                        ctx.save();
                        ctx.translate(s.cx, s.cy);
                        if (s.textAngle) ctx.rotate((s.textAngle * Math.PI) / 180);
                        ctx.fillStyle = s.txtColor;
                        ctx.font = `bold ${s.textSize}px Arial, sans-serif`;
                        ctx.textAlign = 'center';
                        ctx.textBaseline = 'middle';
                        ctx.fillText(s.textToDraw, 0, 0);
                        ctx.restore();
                    }
                });

                // Compass on top
                renderedShapes.forEach(s => {
                    if (!s.isCompass) return;
                    let r = Math.min(s.polyW, s.polyH) * 0.45;
                    if (r < 5) r = 5;

                    ctx.save();
                    ctx.translate(s.cx, s.cy);
                    if (s.compassAngle) ctx.rotate((s.compassAngle * Math.PI) / 180);

                    ctx.beginPath();
                    ctx.arc(0, 0, r, 0, Math.PI * 2);
                    ctx.fillStyle = '#ffffff';
                    ctx.fill();
                    ctx.strokeStyle = '#333333';
                    ctx.lineWidth = Math.max(1, r * 0.06);
                    ctx.stroke();

                    ctx.beginPath();
                    ctx.moveTo(0, -r * 0.85);
                    ctx.lineTo(r * 0.22, 0);
                    ctx.lineTo(0, -r * 0.12);
                    ctx.lineTo(-r * 0.22, 0);
                    ctx.closePath();
                    ctx.fillStyle = '#e74c3c';
                    ctx.fill();

                    ctx.beginPath();
                    ctx.moveTo(0, r * 0.85);
                    ctx.lineTo(r * 0.22, 0);
                    ctx.lineTo(0, r * 0.12);
                    ctx.lineTo(-r * 0.22, 0);
                    ctx.closePath();
                    ctx.fillStyle = '#95a5a6';
                    ctx.fill();

                    ctx.fillStyle = '#000000';
                    ctx.font = `bold ${Math.max(8, r * 0.36)}px Arial, sans-serif`;
                    ctx.textAlign = 'center';
                    ctx.textBaseline = 'middle';
                    ctx.fillText('N', 0, -r * 0.48);

                    ctx.restore();
                });
            }

            function findUnitAtClientPoint(clientX, clientY) {
                let canvas = document.getElementById('viewerCanvas');
                if (!canvas || renderedShapes.length === 0) return null;

                let rect = canvas.getBoundingClientRect();
                let sx = clientX - rect.left;
                let sy = clientY - rect.top;
                let wx = (sx - mapView.tx) / mapView.scale;
                let wy = (sy - mapView.ty) / mapView.scale;

                for (let i = renderedShapes.length - 1; i >= 0; i--) {
                    let s = renderedShapes[i];
                    if (s.isCompass) continue;
                    if (wx >= s.minX && wx <= s.maxX && wy >= s.minY && wy <= s.maxY) {
                        if (pointInPolygon(wx, wy, s.points)) return s.unit;
                    }
                }

                let pad = 6 / mapView.scale;
                for (let i = renderedShapes.length - 1; i >= 0; i--) {
                    let s = renderedShapes[i];
                    if (s.isCompass) continue;
                    if (wx >= s.minX - pad && wx <= s.maxX + pad && wy >= s.minY - pad && wy <= s.maxY + pad) {
                        return s.unit;
                    }
                }
                return null;
            }

            function attachNativeCanvasEvents() {
                if (mapEventsAttached) return;
                let canvas = document.getElementById('viewerCanvas');
                if (!canvas) return;
                mapEventsAttached = true;

                let isMouseDown = false, mouseDragged = false;
                let downX = 0, downY = 0, lastX = 0, lastY = 0, lastTouchTs = 0;

                canvas.addEventListener('wheel', function(e) {
                    e.preventDefault();
                    let rect = canvas.getBoundingClientRect();
                    zoomAtScreenPoint(e.clientX - rect.left, e.clientY - rect.top, e.deltaY < 0 ? 1.15 : 0.87);
                }, { passive: false });

                canvas.addEventListener('mousedown', function(e) {
                    if (Date.now() - lastTouchTs < 500) return;
                    isMouseDown = true;
                    mouseDragged = false;
                    downX = lastX = e.clientX;
                    downY = lastY = e.clientY;
                });

                window.addEventListener('mousemove', function(e) {
                    if (!isMouseDown) return;
                    if (Math.abs(e.clientX - downX) > 5 || Math.abs(e.clientY - downY) > 5) {
                        mouseDragged = true;
                        canvas.classList.add('is-panning');
                    }
                    if (mouseDragged) {
                        mapView.tx += (e.clientX - lastX);
                        mapView.ty += (e.clientY - lastY);
                        lastX = e.clientX;
                        lastY = e.clientY;
                        drawMapCanvas();
                    }
                });

                window.addEventListener('mouseup', function(e) {
                    if (!isMouseDown) return;
                    let wasDragged = mouseDragged;
                    isMouseDown = false;
                    mouseDragged = false;
                    canvas.classList.remove('is-panning');

                    if (!wasDragged && (Date.now() - lastTouchTs >= 500)) {
                        let hitUnit = findUnitAtClientPoint(e.clientX, e.clientY);
                        if (hitUnit) {
                            highlightedUnitId = Number(hitUnit.id);
                            drawMapCanvas();
                            showViewerDetails(hitUnit);
                        }
                    }
                });

                let isTouchPanning = false, isPinching = false, touchMoved = false;
                let tStartX = 0, tStartY = 0, tLastX = 0, tLastY = 0;
                let pinchStartDist = 0, pinchStartScale = 1, pinchWorldX = 0, pinchWorldY = 0;

                canvas.addEventListener('touchstart', function(e) {
                    lastTouchTs = Date.now();
                    e.preventDefault();

                    if (e.touches.length === 1) {
                        isTouchPanning = true;
                        isPinching = false;
                        touchMoved = false;
                        tStartX = tLastX = e.touches[0].clientX;
                        tStartY = tLastY = e.touches[0].clientY;
                    } else if (e.touches.length === 2) {
                        isTouchPanning = false;
                        isPinching = true;
                        touchMoved = true;

                        pinchStartDist = Math.hypot(
                            e.touches[0].clientX - e.touches[1].clientX,
                            e.touches[0].clientY - e.touches[1].clientY
                        );
                        pinchStartScale = mapView.scale;

                        let rect = canvas.getBoundingClientRect();
                        let midX = ((e.touches[0].clientX + e.touches[1].clientX) / 2) - rect.left;
                        let midY = ((e.touches[0].clientY + e.touches[1].clientY) / 2) - rect.top;
                        pinchWorldX = (midX - mapView.tx) / mapView.scale;
                        pinchWorldY = (midY - mapView.ty) / mapView.scale;
                    }
                }, { passive: false });

                canvas.addEventListener('touchmove', function(e) {
                    lastTouchTs = Date.now();
                    e.preventDefault();

                    if (e.touches.length === 1 && isTouchPanning && !isPinching) {
                        let cx = e.touches[0].clientX;
                        let cy = e.touches[0].clientY;
                        if (Math.abs(cx - tStartX) > 6 || Math.abs(cy - tStartY) > 6) touchMoved = true;
                        if (touchMoved) {
                            mapView.tx += (cx - tLastX);
                            mapView.ty += (cy - tLastY);
                            tLastX = cx;
                            tLastY = cy;
                            drawMapCanvas();
                        }
                    } else if (e.touches.length === 2) {
                        isPinching = true;
                        touchMoved = true;

                        let dist = Math.hypot(
                            e.touches[0].clientX - e.touches[1].clientX,
                            e.touches[0].clientY - e.touches[1].clientY
                        );
                        if (pinchStartDist > 0 && dist > 0) {
                            let newScale = Math.min(25, Math.max(0.01, pinchStartScale * (dist / pinchStartDist)));
                            let rect = canvas.getBoundingClientRect();
                            let midX = ((e.touches[0].clientX + e.touches[1].clientX) / 2) - rect.left;
                            let midY = ((e.touches[0].clientY + e.touches[1].clientY) / 2) - rect.top;

                            mapView.scale = newScale;
                            mapView.tx = midX - (pinchWorldX * newScale);
                            mapView.ty = midY - (pinchWorldY * newScale);
                            drawMapCanvas();
                        }
                    }
                }, { passive: false });

                canvas.addEventListener('touchend', function(e) {
                    lastTouchTs = Date.now();
                    e.preventDefault();

                    if (e.touches.length === 0) {
                        if (!touchMoved && !isPinching && e.changedTouches && e.changedTouches.length === 1) {
                            let hitUnit = findUnitAtClientPoint(e.changedTouches[0].clientX, e.changedTouches[0].clientY);
                            if (hitUnit) {
                                highlightedUnitId = Number(hitUnit.id);
                                drawMapCanvas();
                                showViewerDetails(hitUnit);
                            }
                        }
                        isTouchPanning = false;
                        isPinching = false;
                    }
                }, { passive: false });

                canvas.addEventListener('touchcancel', function() {
                    isTouchPanning = false;
                    isPinching = false;
                });

                document.addEventListener('keydown', function(e) {
                    if (e.key === 'Escape') {
                        const ws = document.getElementById('pmWorkspace');
                        if (ws && ws.classList.contains('is-fullscreen')) {
                            toggleMapFullscreen();
                        }
                    }
                });
            }

            window.closeViewerRightPanel = function() {
                highlightedUnitId = null;
                drawMapCanvas();
                $('#viewerRightPanel').addClass('d-none');
                setTimeout(() => syncCanvasSizeAndDraw(false), 60);
            };

            function showViewerDetails(data) {
                if (!data) return;

                let dispName = (data.display_unit_number || data.unit_number || 'N/A').toString().trim();
                let groupUnits = currentMapUnits.filter(u => {
                    let uDisp = (u.display_unit_number || u.unit_number || '').toString().trim();
                    let uNum = (u.unit_number || '').toString().trim();
                    return (uDisp === dispName || uNum === dispName) && u.availability_status === data.availability_status;
                });
                if (groupUnits.length === 0) groupUnits = [data];

                let anchorPart = dispName.split('+')[0].trim();
                let anchorUnit = groupUnits.find(u => (u.unit_number ?? '').toString().trim() === anchorPart) || data;

                let displayType = (anchorUnit.entity_type || 'Unit').toString().replace('_temp', '');
                let typeLower = displayType.toLowerCase();
                let isBookable = typeLower.includes('plot') || typeLower.includes('commercial') ||
                    typeLower.includes('shop') || typeLower.includes('villa') ||
                    typeLower.includes('simplex') || typeLower.includes('duplex') ||
                    anchorUnit.virtual_area != null || anchorUnit.property_area_id != null;

                let stLower = (anchorUnit.availability_status || '').toLowerCase();
                let statusBadge = '<span class="badge bg-warning text-dark fs-6">HOLD</span>';
                if (stLower === 'available') statusBadge = '<span class="badge bg-success fs-6">AVAILABLE</span>';
                else if (stLower === 'booked') statusBadge = '<span class="badge bg-danger fs-6">BOOKED</span>';
                else if (stLower === 'locked') statusBadge = '<span class="badge bg-warning text-dark fs-6">PENDING / HOLD</span>';

                let totalArea = 0;
                let isMerged = groupUnits.length > 1;
                let displayArea = 'N/A';
                let chargesText = 'None';
                let boundEast = 'N/A', boundWest = 'N/A', boundNorth = 'N/A', boundSouth = 'N/A';

                if (isBookable) {
                    groupUnits.forEach(u => {
                        if (u.virtual_area) totalArea += parseFloat(u.virtual_area) || 0;
                        else if (u.area && u.area.area_name) totalArea += parseFloat(u.area.area_name) || 0;
                    });
                    displayArea = totalArea > 0 ? `${totalArea} Sq Ft` : 'N/A';
                    if (isMerged && totalArea > 0) displayArea += ' (Combined)';
                    else if ((anchorUnit.is_sliced || anchorUnit.parent_id) && totalArea > 0) displayArea += ' (Sliced)';

                    chargesText = (Array.isArray(anchorUnit.charge_names) && anchorUnit.charge_names.length > 0)
                        ? anchorUnit.charge_names.join(', ') : 'None';

                    function getExternalBoundary(direction) {
                        let myGroupNames = groupUnits.map(g => (g.unit_number ?? '').toString().trim());
                        let externalName = 'N/A';

                        for (let u of groupUnits) {
                            let uBounds = (u.is_sliced && u.virtual_boundaries) ? u.virtual_boundaries : u.boundaries;
                            let uBData = safeJsonParse(uBounds, {}) || {};
                            let neighborName = uBData[direction] ? uBData[direction].toString().trim() : '';
                            if (neighborName && !myGroupNames.includes(neighborName)) {
                                externalName = neighborName;
                                break;
                            }
                        }

                        if (externalName !== 'N/A' &&
                            !externalName.toLowerCase().includes('road') &&
                            !externalName.toLowerCase().includes('park') &&
                            !externalName.toLowerCase().includes('future')) {
                            let oppositeDir = { east: 'west', west: 'east', north: 'south', south: 'north' }[direction];
                            let exactMatch = currentMapUnits.find(u => (u.unit_number ?? '').toString().trim() === externalName && !u.is_sliced);
                            if (exactMatch) return externalName;

                            let touchingPiece = currentMapUnits.find(u => {
                                if (groupUnits.some(gu => gu.id === u.id)) return false;
                                let uNum = (u.unit_number ?? '').toString().trim();
                                if (uNum.includes(externalName) || externalName.includes(uNum.replace(/[A-Za-z]/g, ''))) {
                                    let nBounds = (u.is_sliced && u.virtual_boundaries) ? u.virtual_boundaries : u.boundaries;
                                    let nBData = safeJsonParse(nBounds, {}) || {};
                                    return myGroupNames.includes((nBData[oppositeDir] ?? '').toString().trim());
                                }
                                return false;
                            });
                            if (touchingPiece) return touchingPiece.unit_number;
                        }
                        return externalName;
                    }

                    boundEast = getExternalBoundary('east');
                    boundWest = getExternalBoundary('west');
                    boundNorth = getExternalBoundary('north');
                    boundSouth = getExternalBoundary('south');
                }

                let waMsg = encodeURIComponent(
                    `Namaste! Main ${PROJECT_NAME} (${PHASE_NAME}) ke Plot/Unit No. ${dispName} (${displayArea}) ke baare me jaankari chahta hun.`
                );
                let waUrl = `https://wa.me/919472467007?text=${waMsg}`;

                if (window.innerWidth < 992) {
                    let html = `
                        <div class="text-center mb-3">
                            <h3 class="fw-bold mb-0" style="color: var(--navy);">${escHtml(dispName)}</h3>
                            <span class="badge bg-secondary text-uppercase mt-1">${escHtml(displayType)}</span>
                        </div>`;

                    if (isBookable) {
                        html += `
                            <div class="p-3 bg-light rounded border mb-3 small">
                                <p class="mb-2"><i class="fas fa-vector-square text-muted me-2"></i> <strong>Area:</strong> ${escHtml(displayArea)}</p>
                                <p class="mb-0"><i class="fas fa-rupee-sign text-muted me-2"></i> <strong>Charges:</strong> <span class="text-primary fw-bold">${escHtml(chargesText)}</span></p>
                            </div>
                            <div class="mb-3 small">
                                <h6 class="fw-bold border-bottom pb-1 text-muted small">Boundaries</h6>
                                <div class="row text-muted">
                                    <div class="col-6 mb-1"><strong>East:</strong> ${escHtml(boundEast)}</div>
                                    <div class="col-6 mb-1"><strong>West:</strong> ${escHtml(boundWest)}</div>
                                    <div class="col-6 mb-1"><strong>North:</strong> ${escHtml(boundNorth)}</div>
                                    <div class="col-6 mb-1"><strong>South:</strong> ${escHtml(boundSouth)}</div>
                                </div>
                            </div>`;
                    }

                    html += `<div class="text-center p-2 bg-light rounded border mb-3">${statusBadge}</div>`;
                    if (isBookable && stLower === 'available') {
                        html += `
                            <a href="${waUrl}" target="_blank" rel="noopener" class="pm-enquire-btn">
                                <i class="fab fa-whatsapp fs-5"></i> Enquire About This Plot
                            </a>`;
                    }

                    $('#mobilePlotModalBody').html(html);
                    bootstrap.Modal.getOrCreateInstance(document.getElementById('mobilePlotDetailModal')).show();
                } else {
                    let wasHidden = $('#viewerRightPanel').hasClass('d-none');
                    $('#viewerRightPanel').removeClass('d-none');
                    if (wasHidden) setTimeout(() => syncCanvasSizeAndDraw(false), 60);

                    $('#vu_name').text(dispName);
                    $('#vu_type').text(displayType);
                    $('#vu_status').html(statusBadge);

                    if (isBookable) {
                        $('#vu_plot_details').show();
                        $('#vu_area').text(displayArea);
                        $('#vu_charges').html(`<span class="text-primary fw-bold">${escHtml(chargesText)}</span>`);
                        $('#vu_east').text(boundEast);
                        $('#vu_west').text(boundWest);
                        $('#vu_north').text(boundNorth);
                        $('#vu_south').text(boundSouth);

                        if (stLower === 'available') {
                            $('#vu_whatsapp_link').attr('href', waUrl);
                            $('#vu_enquire_wrap').show();
                        } else {
                            $('#vu_enquire_wrap').hide();
                        }
                    } else {
                        $('#vu_plot_details').hide();
                        $('#vu_enquire_wrap').hide();
                    }
                }
            }

            $(document).ready(function() {
                prepareRenderShapes(currentMapUnits);
                attachNativeCanvasEvents();
                syncCanvasSizeAndDraw(true);

                $(window).on('resize orientationchange', function() {
                    clearTimeout(viewerResizeTimer);
                    viewerResizeTimer = setTimeout(() => syncCanvasSizeAndDraw(true), 160);
                });
            });
        })();
    </script>
@endpush