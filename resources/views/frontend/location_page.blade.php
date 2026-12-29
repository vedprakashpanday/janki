@extends('layout.frontend-app')

@php
    $pageTitle = $page->meta_title ?: "Plots & Villas in {$page->location_name} — {$seoCfg['brand_name']} | Easy EMI";
    $pageDesc =
        $page->meta_description ?:
        "Explore RERA registered residential plots and villas in {$page->location_name} by {$seoCfg['brand_name']} (Amitabh Builders & Developers). Clear title & flexible EMI plans.";
    $canonicalUrl = url('/plots-in-' . $page->slug);
    $h1Text = $page->h1_heading ?: "Residential Plots & Villas in {$page->location_name}";
    $highlights = is_array($page->highlights) ? array_values(array_filter($page->highlights)) : [];
    $keywords = is_array($page->keywords) ? array_values(array_filter($page->keywords)) : [];
    $faqs = is_array($page->faqs)
        ? array_values(array_filter($page->faqs, fn($f) => !empty($f['q']) && !empty($f['a'])))
        : [];

    $waDigits = preg_replace('/\D+/', '', (string) ($seoCfg['whatsapp_number'] ?? '9472467007'));
    $waLink = strlen($waDigits) === 10 ? '91' . $waDigits : ($waDigits ?: '919472467007');
    $telLink = preg_replace('/[^0-9+]/', '', (string) ($seoCfg['primary_phone'] ?? '+919472467007')) ?: '+919472467007';

    $breadcrumbSchema = [
        '@context' => 'https://schema.org',
        '@type' => 'BreadcrumbList',
        'itemListElement' => [
            ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => url('/')],
            [
                '@type' => 'ListItem',
                'position' => 2,
                'name' => "Plots in {$page->location_name}",
                'item' => $canonicalUrl,
            ],
        ],
    ];

    $localPlaceSchema = [
        '@context' => 'https://schema.org',
        '@type' => 'RealEstateAgent',
        'name' => ($seoCfg['brand_name'] ?? 'Janki Villa') . ' — ' . $page->location_name,
        'url' => $canonicalUrl,
        'telephone' => $seoCfg['primary_phone'] ?? '+91-9472467007',
        'email' => $seoCfg['primary_email'] ?? 'abdeveloperspl@gmail.com',
        'priceRange' => $page->starting_price_override ?: '₹12L onwards',
        'areaServed' => [
            '@type' => 'Place',
            'name' => $page->location_name,
        ],
        'knowsAbout' => !empty($keywords) ? $keywords : ["Plots in {$page->location_name}"],
    ];

    $faqSchema = !empty($faqs)
        ? [
            '@context' => 'https://schema.org',
            '@type' => 'FAQPage',
            'mainEntity' => array_map(
                fn($f) => [
                    '@type' => 'Question',
                    'name' => trim((string) $f['q']),
                    'acceptedAnswer' => [
                        '@type' => 'Answer',
                        'text' => trim((string) $f['a']),
                    ],
                ],
                $faqs,
            ),
        ]
        : null;
@endphp

@section('title', $pageTitle)
@section('meta_description', $pageDesc)
@section('canonical_url', $canonicalUrl)

@push('schema')
    <script type="application/ld+json">{!! json_encode($breadcrumbSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
    <script type="application/ld+json">{!! json_encode($localPlaceSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
    @if ($faqSchema)
        <script type="application/ld+json">{!! json_encode($faqSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
    @endif
@endpush

@push('styles')
    <style>
        .loc-hero {
            background: linear-gradient(135deg, var(--navy) 0%, #16293d 100%);
            color: #fff;
            padding: 56px 0 48px;
            border-bottom: 3px solid var(--gold);
        }

        .loc-breadcrumb {
            font-size: 12px;
            color: rgba(255, 255, 255, 0.65);
            margin-bottom: 16px;
        }

        .loc-breadcrumb a {
            color: var(--gold-light);
            text-decoration: none;
        }

        .loc-h1 {
            font-family: var(--serif);
            font-size: clamp(32px, 4.2vw, 48px);
            font-weight: 600;
            line-height: 1.15;
            margin-bottom: 14px;
        }

        .loc-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-size: 11.5px;
            padding: 6px 12px;
            border-radius: 999px;
            background: rgba(184, 145, 58, 0.16);
            border: 1px solid rgba(212, 172, 90, 0.35);
            color: var(--gold-light);
            font-weight: 500;
        }

        .loc-card {
            background: #fff;
            border: 1px solid rgba(184, 145, 58, 0.18);
            border-radius: 14px;
            padding: 26px;
        }

        .loc-section-title {
            font-family: var(--serif);
            font-size: 30px;
            font-weight: 600;
            color: var(--navy);
            margin-bottom: 16px;
        }

        .loc-phase-card {
            background: #fff;
            border: 1px solid rgba(184, 145, 58, 0.2);
            border-radius: 12px;
            padding: 20px;
            height: 100%;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }

        .loc-phase-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 12px 26px rgba(13, 27, 42, 0.08);
        }

        .loc-kw-pill {
            display: inline-block;
            font-size: 12px;
            padding: 5px 12px;
            border-radius: 999px;
            background: var(--cream);
            border: 1px solid rgba(184, 145, 58, 0.28);
            color: var(--navy);
        }

        .loc-cta-bar {
            background: var(--navy);
            color: #fff;
            border-radius: 14px;
            padding: 28px;
            border-top: 3px solid var(--gold);
        }
    </style>
@endpush

@section('content')
    <section class="loc-hero">
        <div class="container">
            <nav class="loc-breadcrumb" aria-label="Breadcrumb">
                <a href="{{ url('/') }}">Home</a>
                <span class="mx-2">/</span>
                <span>Plots in {{ $page->location_name }}</span>
            </nav>

            <div class="d-flex flex-wrap gap-2 mb-3">
                <span class="loc-badge"><i class="fas fa-shield-alt"></i> RERA Registered Developer</span>
                <span class="loc-badge"><i class="fas fa-file-signature"></i> Clear Title Registry</span>
                <span class="loc-badge"><i class="fas fa-calendar-check"></i> Flexible Monthly EMI</span>
                @if (!empty($page->starting_price_override))
                    <span class="loc-badge"><i class="fas fa-tag"></i> Starting {{ $page->starting_price_override }}</span>
                @endif
            </div>

            <h1 class="loc-h1">{{ $h1Text }}</h1>

            @if (!empty($page->hero_subtitle))
                <p class="mb-4"
                    style="max-width: 760px; color: rgba(255,255,255,0.82); font-size: 15.5px; line-height: 1.7;">
                    {{ $page->hero_subtitle }}
                </p>
            @endif

            <div class="d-flex flex-wrap gap-2">
                <a href="tel:{{ $telLink }}" class="btn px-4 py-2 fw-semibold"
                    style="background: var(--gold); color: var(--navy);">
                    <i class="fas fa-phone-alt me-2"></i> Call for Site Visit
                </a>
                <a href="https://wa.me/{{ $waLink }}?text={{ urlencode('Hello, I am interested in plots in ' . $page->location_name . '.') }}"
                    target="_blank" rel="noopener noreferrer" class="btn btn-outline-light px-4 py-2 fw-semibold">
                    <i class="fab fa-whatsapp me-2"></i> WhatsApp Enquiry
                </a>
                <a href="{{ url('/#emi-plans') }}" class="btn btn-outline-warning px-4 py-2 fw-semibold">
                    <i class="fas fa-calculator me-2"></i> Check EMI Calculator
                </a>
            </div>
        </div>
    </section>

    <section class="py-5">
        <div class="container">
            <div class="row g-4">
                <div class="col-lg-8">
                    @if (!empty($page->intro_content))
                        <div class="loc-card shadow-sm mb-4">
                            <h2 class="loc-section-title">About Plots in {{ $page->location_name }}</h2>
                            <div style="font-size: 15px; line-height: 1.85; color: var(--text-mid); white-space: pre-line;">
                                {{ $page->intro_content }}
                            </div>
                        </div>
                    @endif

                    @if (!empty($highlights))
                        <div class="loc-card shadow-sm mb-4">
                            <h2 class="loc-section-title">Key Location &amp; Township Highlights</h2>
                            <div class="row g-3">
                                @foreach ($highlights as $hl)
                                    <div class="col-md-6">
                                        <div class="d-flex align-items-start gap-2 p-2 rounded"
                                            style="background: var(--cream);">
                                            <i class="fas fa-check-circle mt-1" style="color: var(--gold);"></i>
                                            <span
                                                style="font-size: 14px; color: var(--navy); font-weight: 500;">{{ $hl }}</span>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    <div class="mb-4">
                        <h2 class="loc-section-title">
                            {{ $isFallbackProjects ? 'Featured Janki Villa Developments & Upcoming Launch' : 'Available Projects & Live Layout Maps' }}
                        </h2>

                        @if ($isFallbackProjects)
                            <div class="alert alert-warning border-0 shadow-sm small mb-3">
                                <i class="fas fa-bullhorn me-1"></i>
                                Upcoming &amp; pre-launch enquiries are open for
                                <strong>{{ $page->location_name }}</strong>. Explore our active phases below or register
                                for priority site visits.
                            </div>
                        @endif

                        <div class="row g-3">
                            @forelse ($matchedPhases as $ph)
                                <div class="col-md-6">
                                    <div class="loc-phase-card shadow-sm">
                                        <div>
                                            <div class="d-flex justify-content-between align-items-center mb-2">
                                                <span class="badge"
                                                    style="background: rgba(184,145,58,0.16); color: var(--navy);">
                                                    {{ $ph->project_name }}
                                                </span>
                                                @if (!$ph->is_coming_soon && $ph->available_count > 0)
                                                    <span class="badge bg-success-subtle text-success">
                                                        {{ $ph->available_count }} Plots Available
                                                    </span>
                                                @else
                                                    <span class="badge bg-secondary-subtle text-secondary">
                                                        Open for Enquiry
                                                    </span>
                                                @endif
                                            </div>
                                            <h3 class="h5 fw-bold mb-1" style="color: var(--navy);">
                                                {{ $ph->phase_name }}
                                            </h3>
                                            <p class="small text-muted mb-3">
                                                <i class="fas fa-map-marker-alt me-1" style="color: var(--gold);"></i>
                                                {{ $ph->location ?: $page->location_name }}
                                            </p>
                                        </div>
                                        <div class="d-flex gap-2">
                                            <a href="{{ $ph->map_url }}" class="btn btn-sm fw-semibold flex-grow-1"
                                                style="background: var(--navy); color: var(--gold-light);">
                                                <i class="fas fa-map-marked-alt me-1"></i>
                                                {{ $ph->is_coming_soon ? 'View Phase Info' : 'View Live Map' }}
                                            </a>
                                            <a href="https://wa.me/{{ $waLink }}?text={{ urlencode('Please share rate & layout for ' . $ph->project_name . ' ' . $ph->phase_name . ' (' . $page->location_name . ')') }}"
                                                target="_blank" rel="noopener noreferrer"
                                                class="btn btn-sm btn-outline-success">
                                                <i class="fab fa-whatsapp"></i>
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            @empty
                                <div class="col-12">
                                    <div class="loc-card text-muted small">
                                        New plots and layout maps for {{ $page->location_name }} are being updated. Contact
                                        our team for pre-launch rates.
                                    </div>
                                </div>
                            @endforelse
                        </div>
                    </div>

                    @if (!empty($faqs))
                        <div class="loc-card shadow-sm mb-4">
                            <h2 class="loc-section-title">Frequently Asked Questions — {{ $page->location_name }}</h2>
                            <div class="accordion" id="locFaqAccordion">
                                @foreach ($faqs as $idx => $faq)
                                    <div class="accordion-item border mb-2 rounded overflow-hidden">
                                        <h3 class="accordion-header">
                                            <button class="accordion-button {{ $idx > 0 ? 'collapsed' : '' }} fw-semibold"
                                                type="button" data-bs-toggle="collapse"
                                                data-bs-target="#locFaq{{ $idx }}"
                                                style="color: var(--navy); font-size: 14.5px;">
                                                {{ $faq['q'] }}
                                            </button>
                                        </h3>
                                        <div id="locFaq{{ $idx }}"
                                            class="accordion-collapse collapse {{ $idx === 0 ? 'show' : '' }}"
                                            data-bs-parent="#locFaqAccordion">
                                            <div class="accordion-body small text-muted" style="line-height: 1.7;">
                                                {{ $faq['a'] }}
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </div>

                <aside class="col-lg-4">
                    <div class="loc-cta-bar shadow-sm mb-4">
                        <h3 class="h4 fw-bold mb-2" style="font-family: var(--serif); color: var(--gold-light);">
                            Book Free Site Visit in {{ $page->location_name }}
                        </h3>
                        <p class="small mb-3" style="color: rgba(255,255,255,0.78); line-height: 1.65;">
                            Get official price sheet, plot size options, registry checklist, and customized monthly EMI
                            schedule directly from Amitabh Builders &amp; Developers.
                        </p>
                        <div class="d-grid gap-2">
                            <a href="tel:{{ $telLink }}" class="btn fw-semibold"
                                style="background: var(--gold); color: var(--navy);">
                                <i class="fas fa-phone-alt me-1"></i> {{ $seoCfg['primary_phone'] ?? '+91-9472467007' }}
                            </a>
                            <a href="https://wa.me/{{ $waLink }}?text={{ urlencode('Hello, please send plot details & EMI plan for ' . $page->location_name) }}"
                                target="_blank" rel="noopener noreferrer" class="btn btn-outline-light fw-semibold">
                                <i class="fab fa-whatsapp me-1"></i> Get Rate Sheet on WhatsApp
                            </a>
                        </div>
                    </div>

                    @if (!empty($keywords))
                        <div class="loc-card shadow-sm mb-4">
                            <h3 class="h6 fw-bold text-uppercase mb-3" style="color: var(--gold); letter-spacing: 1.2px;">
                                Popular Searches in {{ $page->location_name }}
                            </h3>
                            <div class="d-flex flex-wrap gap-2">
                                @foreach ($keywords as $kw)
                                    <span class="loc-kw-pill">{{ $kw }}</span>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    @if ($otherLocations->isNotEmpty())
                        <div class="loc-card shadow-sm">
                            <h3 class="h6 fw-bold text-uppercase mb-3" style="color: var(--gold); letter-spacing: 1.2px;">
                                Explore Other Locations
                            </h3>
                            <div class="d-flex flex-column gap-2">
                                @foreach ($otherLocations as $ol)
                                    <a href="{{ url('/plots-in-' . $ol->slug) }}"
                                        class="text-decoration-none d-flex justify-content-between align-items-center py-2 border-bottom"
                                        style="color: var(--navy); font-size: 13.5px; font-weight: 500;">
                                        <span>Plots in {{ $ol->location_name }}</span>
                                        <i class="fas fa-arrow-right small" style="color: var(--gold);"></i>
                                    </a>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </aside>
            </div>
        </div>
    </section>
@endsection
