@extends('layout.frontend-app')

@php
    $aboutData = \Illuminate\Support\Facades\Cache::remember('frontend_about_company_v1', 600, function () {
        $companyRow = null;
        if (\Illuminate\Support\Facades\Schema::hasTable('companies')) {
            $cq = \Illuminate\Support\Facades\DB::table('companies');
            if (\Illuminate\Support\Facades\Schema::hasColumn('companies', 'deleted_at')) {
                $cq->whereNull('deleted_at');
            }
            if (\Illuminate\Support\Facades\Schema::hasColumn('companies', 'is_head')) {
                $companyRow = (clone $cq)->where('is_head', 1)->first();
            }
            if (!$companyRow) {
                $companyRow = $cq->orderBy('id', 'asc')->first();
            }
        }

        $phoneRaw = trim((string) ($companyRow->phone ?? '9472467007'));
        $waRaw = trim((string) ($companyRow->whatsapp_no ?? ($phoneRaw ?: '9472467007')));
        $waDigits = preg_replace('/\D+/', '', $waRaw);
        if (strlen($waDigits) === 10) {
            $waDigits = '91' . $waDigits;
        } elseif ($waDigits === '') {
            $waDigits = '919472467007';
        }

        $company = (object) [
            'name' => trim((string) ($companyRow->company_name ?? 'Amitabh Builders & Developers Pvt. Ltd.')),
            'cin_no' => trim((string) ($companyRow->cin_no ?? 'U43299BR2024PTC072712')),
            'iso_no' => trim((string) ($companyRow->iso_no ?? '')),
            'phone' => $phoneRaw !== '' ? $phoneRaw : '+91 94724 67007',
            'whatsapp_link' => $waDigits,
            'email' => trim((string) ($companyRow->email ?? 'abdeveloperspl@gmail.com')) ?: 'abdeveloperspl@gmail.com',
            'address' => trim(
                (string) ($companyRow->address ??
                    '1st Floor, Pappu Yadav Building, South of NH-27, Kakarghati Chowk, Bhuskaul, Darbhanga — 846007'),
            ),
        ];

        $projectsWithPhases = collect();
        if (\Illuminate\Support\Facades\Schema::hasTable('projects')) {
            $pq = \Illuminate\Support\Facades\DB::table('projects');
            if (\Illuminate\Support\Facades\Schema::hasColumn('projects', 'deleted_at')) {
                $pq->whereNull('deleted_at');
            }
            if (\Illuminate\Support\Facades\Schema::hasColumn('projects', 'status')) {
                $pq->whereRaw("LOWER(TRIM(status)) = 'active'");
            }
            $projectsList = $pq->orderBy('id', 'asc')->get(['id', 'project_name']);

            if ($projectsList->isNotEmpty() && \Illuminate\Support\Facades\Schema::hasTable('phases')) {
                $phq = \Illuminate\Support\Facades\DB::table('phases')->whereIn(
                    'project_id',
                    $projectsList->pluck('id')->all(),
                );
                if (\Illuminate\Support\Facades\Schema::hasColumn('phases', 'deleted_at')) {
                    $phq->whereNull('deleted_at');
                }
                if (\Illuminate\Support\Facades\Schema::hasColumn('phases', 'status')) {
                    $phq->whereRaw("LOWER(TRIM(status)) = 'active'");
                }
                $phasesCols = ['id', 'project_id', 'phase_name'];
                if (\Illuminate\Support\Facades\Schema::hasColumn('phases', 'phase_location')) {
                    $phasesCols[] = 'phase_location';
                }
                $phasesList = $phq->orderBy('phase_name', 'asc')->get($phasesCols);

                $mapReadyIds = [];
                if ($phasesList->isNotEmpty() && \Illuminate\Support\Facades\Schema::hasTable('property_units')) {
                    $uq = \Illuminate\Support\Facades\DB::table('property_units')
                        ->whereIn('phase_id', $phasesList->pluck('id')->all())
                        ->where(function ($q) {
                            $q->where(function ($sq) {
                                $sq->whereNotNull('map_coordinates')
                                    ->where('map_coordinates', '!=', '')
                                    ->where('map_coordinates', '!=', '[]');
                            })->orWhere(function ($sq) {
                                $sq->whereNotNull('virtual_map_coordinates')
                                    ->where('virtual_map_coordinates', '!=', '')
                                    ->where('virtual_map_coordinates', '!=', '[]');
                            });
                        });
                    if (\Illuminate\Support\Facades\Schema::hasColumn('property_units', 'deleted_at')) {
                        $uq->whereNull('deleted_at');
                    }
                    $mapReadyIds = $uq->distinct()->pluck('phase_id')->map(fn($v) => (int) $v)->all();
                }

                $phasesByProject = $phasesList
                    ->map(function ($ph) use ($mapReadyIds) {
                        $ph->has_map = in_array((int) $ph->id, $mapReadyIds, true);
                        return $ph;
                    })
                    ->groupBy('project_id');

                $projectsWithPhases = $projectsList->map(function ($pr) use ($phasesByProject) {
                    $pr->phases = $phasesByProject->get($pr->id, collect());
                    return $pr;
                });
            }
        }

        return [
            'company' => $company,
            'projects' => $projectsWithPhases,
        ];
    });

    $aboutCompany = $aboutData['company'];
    $aboutProjects = $aboutData['projects'];

    $canonicalUrl = route('about.company');
    $aboutOgImg = file_exists(public_path('uploads/3rd-img.jpeg'))
        ? asset('uploads/3rd-img.jpeg')
        : asset('uploads/harihomes1-logo.png');

    $aboutTitle = 'About ' . $aboutCompany->name . ' — Real Estate Developer in Darbhanga & Madhubani';
    $aboutMetaDesc =
        'Learn about ' .
        $aboutCompany->name .
        ' (incorporated 18 Dec 2024), a RERA APPLIED real estate developer offering residential plots and homes in Darbhanga & Madhubani, Bihar.';

    $faqItems = [
        [
            'q' => 'When was ' . $aboutCompany->name . ' incorporated?',
            'a' =>
                $aboutCompany->name .
                ' was incorporated on December 18, 2024 in Darbhanga, Bihar (CIN: ' .
                $aboutCompany->cin_no .
                '), focusing on residential plots and planned housing developments.',
        ],
        [
            'q' => 'Is Amitabh Builders & Developers RERA APPLIED?',
            'a' =>
                'Yes, the company follows statutory norms and is RERA APPLIED. Customers can review project documents, clear titles, and plot layouts directly before booking.',
        ],
        [
            'q' => 'Where are your residential plots and projects located?',
            'a' =>
                'Our developments serve prime growth corridors across Darbhanga and Madhubani in Bihar, including townships near NH-27, Kakarghati Chowk, Bhuskaul, and Darbhanga Airport.',
        ],
        [
            'q' => 'How can I check live plot availability or visit the site?',
            'a' =>
                'You can explore live interactive layout maps directly under the Projects menu on our website, or call/WhatsApp ' .
                $aboutCompany->phone .
                ' to schedule a free site visit.',
        ],
    ];

    $aboutSchema = [
        '@context' => 'https://schema.org',
        '@type' => 'AboutPage',
        'name' => $aboutTitle,
        'description' => $aboutMetaDesc,
        'url' => $canonicalUrl,
        'inLanguage' => 'en-IN',
        'mainEntity' => [
            '@type' => 'RealEstateAgent',
            'name' => $aboutCompany->name,
            'alternateName' => 'Janki Villa',
            'foundingDate' => '2024-12-18',
            'url' => url('/'),
            'logo' => asset('uploads/harihomes1-logo.png'),
            'telephone' => $aboutCompany->phone,
            'email' => $aboutCompany->email,
            'address' => [
                '@type' => 'PostalAddress',
                'streetAddress' => $aboutCompany->address,
                'addressLocality' => 'Darbhanga',
                'addressRegion' => 'Bihar',
                'postalCode' => '846007',
                'addressCountry' => 'IN',
            ],
            'areaServed' => [
                ['@type' => 'City', 'name' => 'Darbhanga'],
                ['@type' => 'City', 'name' => 'Madhubani'],
                ['@type' => 'State', 'name' => 'Bihar'],
            ],
        ],
    ];

    $breadcrumbSchema = [
        '@context' => 'https://schema.org',
        '@type' => 'BreadcrumbList',
        'itemListElement' => [
            ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => url('/')],
            ['@type' => 'ListItem', 'position' => 2, 'name' => 'About Company', 'item' => $canonicalUrl],
        ],
    ];

    $faqSchema = [
        '@context' => 'https://schema.org',
        '@type' => 'FAQPage',
        'mainEntity' => array_map(
            fn($f) => [
                '@type' => 'Question',
                'name' => $f['q'],
                'acceptedAnswer' => [
                    '@type' => 'Answer',
                    'text' => $f['a'],
                ],
            ],
            $faqItems,
        ),
    ];
@endphp

@section('title', $aboutTitle)
@section('meta_description', $aboutMetaDesc)
@section('canonical_url', $canonicalUrl)
@section('og_type', 'website')
@section('og_image', $aboutOgImg)

@push('schema')
    <script type="application/ld+json">{!! json_encode($aboutSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
    <script type="application/ld+json">{!! json_encode($breadcrumbSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
    <script type="application/ld+json">{!! json_encode($faqSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
@endpush

@push('styles')
    <style>
        .about-page-wrap {
            background-color: var(--cream);
            color: var(--text);
            padding: 32px 0 64px;
        }

        .ac-breadcrumb {
            display: inline-flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 6px 8px;
            font-size: 12px;
            color: var(--text-muted);
            margin-bottom: 22px;
            padding: 5px 14px;
            background: rgba(255, 255, 255, 0.85);
            border: 1px solid rgba(184, 145, 58, 0.25);
            border-radius: 999px;
        }

        .ac-breadcrumb a {
            color: var(--gold);
            text-decoration: none;
            font-weight: 600;
        }

        .ac-breadcrumb a:hover {
            text-decoration: underline;
        }

        .ac-breadcrumb span[aria-current="page"] {
            color: var(--navy);
            font-weight: 600;
        }

        .ac-eyebrow {
            display: inline-flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 14px;
        }

        .ac-gold-line {
            width: 44px;
            height: 2px;
            background-color: var(--gold);
            flex-shrink: 0;
        }

        .ac-eyebrow span {
            font-size: 12px;
            font-weight: 700;
            letter-spacing: 2px;
            text-transform: uppercase;
            color: var(--gold);
        }

        .ac-section-title {
            font-family: var(--serif);
            font-size: 46px;
            font-weight: 600;
            color: var(--navy);
            line-height: 1.12;
            margin-bottom: 18px;
        }

        .ac-info-card {
            background: #ffffff;
            border: 1px solid rgba(184, 145, 58, 0.16);
            border-radius: 14px;
            padding: 24px;
            box-shadow: 0 8px 26px rgba(13, 27, 42, 0.04);
            transition: transform 0.25s ease, box-shadow 0.25s ease, border-color 0.25s ease;
            height: 100%;
        }

        .ac-info-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 14px 32px rgba(184, 145, 58, 0.12);
            border-color: rgba(184, 145, 58, 0.4);
        }

        .ac-info-icon {
            width: 42px;
            height: 42px;
            border-radius: 50%;
            background: rgba(184, 145, 58, 0.12);
            color: var(--gold);
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 12px;
            font-size: 16px;
        }

        .ac-mission-box {
            background: linear-gradient(145deg, #ffffff, #f8f4ec);
            border: 1px solid rgba(184, 145, 58, 0.18);
            border-left: 4px solid var(--gold);
            padding: 24px 26px;
            border-radius: 0 14px 14px 0;
            margin-top: 22px;
        }

        .ac-hero-img {
            height: 310px;
            width: 100%;
            object-fit: cover;
            border-radius: 14px;
            box-shadow: 0 16px 36px rgba(13, 27, 42, 0.12);
            border: 1px solid rgba(184, 145, 58, 0.2);
        }

        .ac-project-list {
            border-left: 2px solid rgba(184, 145, 58, 0.35);
            padding-left: 20px;
            margin-top: 16px;
        }

        .ac-project-item {
            position: relative;
            margin-bottom: 20px;
        }

        .ac-project-item:last-child {
            margin-bottom: 0;
        }

        .ac-project-item::before {
            content: '';
            position: absolute;
            left: -26px;
            top: 6px;
            width: 10px;
            height: 10px;
            border-radius: 50%;
            background: var(--gold);
            box-shadow: 0 0 0 3px rgba(184, 145, 58, 0.18);
        }

        .ac-phase-chip {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            font-size: 11.5px;
            font-weight: 600;
            padding: 4px 11px;
            border-radius: 999px;
            text-decoration: none;
            border: 1px solid rgba(13, 27, 42, 0.16);
            color: var(--navy);
            background: var(--cream);
            transition: all 0.2s ease;
        }

        .ac-phase-chip:hover {
            background: var(--navy);
            border-color: var(--navy);
            color: var(--gold-light);
        }

        .ac-facts-band {
            background: var(--navy);
            color: #ffffff;
            border-radius: 14px;
            padding: 28px;
            border-top: 3px solid var(--gold);
        }

        .ac-fact-item small {
            display: block;
            font-size: 10.5px;
            text-transform: uppercase;
            letter-spacing: 1px;
            color: var(--gold-light);
            margin-bottom: 4px;
        }

        .ac-fact-item strong {
            font-size: 13.5px;
            color: #ffffff;
            font-weight: 600;
            line-height: 1.45;
            display: block;
            word-break: break-word;
        }

        .ac-faq-card {
            background: #ffffff;
            border: 1px solid rgba(184, 145, 58, 0.18);
            border-radius: 14px;
            padding: 28px;
        }

        .ac-faq-item {
            border: 1px solid #e7e0d4;
            border-radius: 8px;
            padding: 12px 16px;
            background: #faf9f6;
        }

        .ac-faq-item summary {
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

        .ac-faq-item summary::-webkit-details-marker {
            display: none;
        }

        .ac-faq-item summary::after {
            content: '+';
            color: var(--gold);
            font-size: 18px;
            font-weight: 700;
        }

        .ac-faq-item[open] summary::after {
            content: '−';
        }

        .ac-faq-item p {
            margin: 8px 0 0;
            font-size: 13.5px;
            color: var(--text-mid);
            line-height: 1.65;
        }

        @media (max-width: 767.98px) {
            .about-page-wrap {
                padding: 20px 0 44px;
            }

            .ac-section-title {
                font-size: 32px;
            }

            .ac-hero-img {
                height: 230px;
            }

            .ac-facts-band,
            .ac-faq-card,
            .ac-info-card {
                padding: 18px;
            }
        }
    </style>
@endpush

@section('content')
    <section class="about-page-wrap">
        <div class="container px-3">
            <!-- Semantic Breadcrumb -->
            <nav class="ac-breadcrumb" aria-label="Breadcrumb">
                <a href="{{ url('/') }}">Home</a>
                <span>/</span>
                <span aria-current="page">About Company</span>
            </nav>

            <!-- Main Identity & Dynamic Projects Grid -->
            <div class="row g-4 g-lg-5 align-items-start">
                <!-- Left Column: Company Identity & Core Pillars -->
                <div class="col-lg-6">
                    <div class="ac-eyebrow">
                        <div class="ac-gold-line"></div>
                        <span>Our Identity</span>
                    </div>

                    <h1 class="ac-section-title">{{ $aboutCompany->name }}</h1>

                    <p class="fs-5 mb-3" style="color: var(--text-mid); line-height: 1.65;">
                        Since our incorporation on <strong>December 18, 2024</strong> in Darbhanga, Bihar, we have been
                        committed to redefining transparency and trust in the local real estate market.
                    </p>
                    <p class="mb-4" style="color: var(--text-muted); font-size: 14.5px; line-height: 1.75;">
                        Our focus lies in providing residential plots and planned housing options in Darbhanga and
                        Madhubani that balance legal clarity, durability, and modern township connectivity — turning raw
                        land into thriving, well-connected communities for families.
                    </p>

                    <div class="row g-3">
                        <div class="col-sm-6">
                            <article class="ac-info-card">
                                <div class="ac-info-icon"><i class="fas fa-shield-alt"></i></div>
                                <h2 class="h6 fw-bold mb-1" style="color: var(--navy);">RERA APPLIED</h2>
                                <p class="text-muted small mb-0" style="line-height: 1.6;">
                                    We follow statutory norms and RERA guidelines so your residential plot investment
                                    stays transparent and legally documented.
                                </p>
                            </article>
                        </div>
                        <div class="col-sm-6">
                            <article class="ac-info-card">
                                <div class="ac-info-icon"><i class="fas fa-chart-line"></i></div>
                                <h2 class="h6 fw-bold mb-1" style="color: var(--navy);">Prime Growth Zones</h2>
                                <p class="text-muted small mb-0" style="line-height: 1.6;">
                                    Our developments sit in fast-growing corridors of Darbhanga and Madhubani near key
                                    highways and airport connectivity.
                                </p>
                            </article>
                        </div>
                        <div class="col-sm-6">
                            <article class="ac-info-card">
                                <div class="ac-info-icon"><i class="fas fa-map-marked-alt"></i></div>
                                <h2 class="h6 fw-bold mb-1" style="color: var(--navy);">Live Layout Transparency</h2>
                                <p class="text-muted small mb-0" style="line-height: 1.6;">
                                    Inspect exact plot dimensions, boundaries, road width, and live availability online
                                    before visiting the site.
                                </p>
                            </article>
                        </div>
                        <div class="col-sm-6">
                            <article class="ac-info-card">
                                <div class="ac-info-icon"><i class="fas fa-hand-holding-usd"></i></div>
                                <h2 class="h6 fw-bold mb-1" style="color: var(--navy);">Flexible EMI Options</h2>
                                <p class="text-muted small mb-0" style="line-height: 1.6;">
                                    Multiple structured EMI tenures and digital receipt passbook tracking make home
                                    ownership simpler for every family.
                                </p>
                            </article>
                        </div>
                    </div>

                    <div class="ac-mission-box shadow-sm">
                        <h2 class="h5 fw-bold mb-2" style="font-family: var(--serif); font-size: 26px; color: var(--navy);">
                            Our Mission
                        </h2>
                        <p class="mb-0" style="color: var(--text-mid); font-size: 14px; line-height: 1.7;">
                            To provide well-planned residential plots and housing solutions at accessible terms with
                            complete documentation, honest communication, and a customer-first approach in every
                            project we deliver.
                        </p>
                    </div>

                    <div class="d-flex flex-wrap gap-2 mt-4">
                        <a href="{{ route('about.director') }}" class="btn btn-sm px-3 py-2 fw-semibold"
                            style="background: var(--navy); color: var(--gold-light);">
                            <i class="fas fa-user-tie me-1"></i> Read Director's Message
                        </a>
                        <a href="{{ route('blogs.index') }}" class="btn btn-sm btn-outline-dark px-3 py-2 fw-semibold">
                            <i class="fas fa-newspaper me-1"></i> Daily Site Updates
                        </a>
                    </div>
                </div>

                <!-- Right Column: Township Image & Dynamic Active Projects -->
                <div class="col-lg-6">
                    <img src="{{ asset('uploads/3rd-img.jpeg') }}"
                        alt="Janki Villa Darbhanga Township by {{ $aboutCompany->name }}" class="ac-hero-img mb-4"
                        loading="eager" decoding="async" fetchpriority="high">

                    <div class="ac-info-card">
                        <div class="d-flex justify-content-between align-items-center gap-2 mb-2">
                            <h2 class="h5 fw-bold mb-0"
                                style="font-family: var(--serif); font-size: 26px; color: var(--navy);">
                                Current Projects &amp; Phases
                            </h2>
                            <a href="{{ url('/#properties') }}" class="small fw-semibold text-decoration-none"
                                style="color: var(--gold);">View All</a>
                        </div>
                        <p class="text-muted small mb-3">
                            Click any phase below to open its interactive layout map and check live availability.
                        </p>

                        @if ($aboutProjects->isNotEmpty())
                            <div class="ac-project-list">
                                @foreach ($aboutProjects as $proj)
                                    <div class="ac-project-item">
                                        <h3 class="h6 fw-bold mb-2" style="color: var(--navy);">
                                            {{ $proj->project_name }}
                                        </h3>
                                        @if ($proj->phases->isNotEmpty())
                                            <div class="d-flex flex-wrap gap-2">
                                                @foreach ($proj->phases as $ph)
                                                    <a href="{{ url('/projects/phase/' . $ph->id . '/map') }}"
                                                        class="ac-phase-chip">
                                                        <i
                                                            class="fas {{ $ph->has_map ? 'fa-map-marked-alt text-success' : 'fa-clock text-warning' }}"></i>
                                                        <span>{{ $ph->phase_name }}</span>
                                                    </a>
                                                @endforeach
                                            </div>
                                            @php
                                                $firstLoc =
                                                    $proj->phases->firstWhere('phase_location', '!=', null)
                                                        ->phase_location ?? null;
                                            @endphp
                                            @if (!empty($firstLoc))
                                                <div class="text-muted mt-1" style="font-size: 11.5px;">
                                                    <i class="fas fa-map-marker-alt me-1"
                                                        style="color: var(--gold);"></i>{{ $firstLoc }}
                                                </div>
                                            @endif
                                        @else
                                            <a href="{{ url('/projects/' . $proj->id . '/coming-soon') }}"
                                                class="ac-phase-chip">
                                                <i class="fas fa-clock text-warning"></i> Coming Soon
                                            </a>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        @else
                            <div class="ac-project-list">
                                <div class="ac-project-item">
                                    <h3 class="h6 fw-bold mb-1" style="color: var(--navy);">Janki Villa, Darbhanga</h3>
                                    <p class="text-muted small mb-0">
                                        Gated residential plotting community near NH-27 and Darbhanga Airport.
                                    </p>
                                </div>
                            </div>
                        @endif

                        <div class="d-flex flex-wrap gap-2 mt-4">
                            <a href="{{ url('/#emi-plans') }}" class="btn btn-dark flex-fill rounded-pill py-2 fw-semibold"
                                style="font-size: 13px;">
                                <i class="fas fa-calculator me-1"></i> Explore EMI Calculator
                            </a>
                            <button type="button" class="btn flex-fill rounded-pill py-2 fw-semibold"
                                style="background: var(--gold); color: var(--navy); font-size: 13px;"
                                onclick="toggleNeha()">
                                <i class="fas fa-robot me-1"></i> Ask Janki AI
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Corporate Registration & Head Office Facts Band -->
            <div class="ac-facts-band mt-4 mt-lg-5 shadow-sm">
                <div class="row g-3">
                    <div class="col-6 col-lg-3 ac-fact-item">
                        <small>Incorporated On</small>
                        <strong>18 December 2024</strong>
                    </div>
                    <div class="col-6 col-lg-3 ac-fact-item">
                        <small>CIN Number</small>
                        <strong>{{ $aboutCompany->cin_no }}</strong>
                    </div>
                    @if (!empty($aboutCompany->iso_no))
                        <div class="col-6 col-lg-3 ac-fact-item">
                            <small>ISO Certification</small>
                            <strong>ISO {{ $aboutCompany->iso_no }}</strong>
                        </div>
                    @else
                        <div class="col-6 col-lg-3 ac-fact-item">
                            <small>Compliance</small>
                            <strong>RERA APPLIED</strong>
                        </div>
                    @endif
                    <div class="col-6 col-lg-3 ac-fact-item">
                        <small>Direct Contact</small>
                        <strong>
                            <a href="tel:+{{ $aboutCompany->whatsapp_link }}" class="text-white text-decoration-none">
                                {{ $aboutCompany->phone }}
                            </a>
                        </strong>
                    </div>
                    <div class="col-12 pt-2 border-top" style="border-color: rgba(255,255,255,0.12) !important;">
                        <small class="text-uppercase"
                            style="color: var(--gold-light); font-size: 10.5px; letter-spacing: 1px;">
                            Head Office Address
                        </small>
                        <div class="small text-white-50 mt-1">{{ $aboutCompany->address }}</div>
                    </div>
                </div>
            </div>

            <!-- Local SEO FAQ Section (Matches FAQPage JSON-LD) -->
            <div class="ac-faq-card mt-4 shadow-sm">
                <h2 class="h4 fw-bold mb-3" style="font-family: var(--serif); font-size: 28px; color: var(--navy);">
                    Frequently Asked Questions
                </h2>
                <div class="d-flex flex-column gap-2">
                    @foreach ($faqItems as $idx => $faq)
                        <details class="ac-faq-item" {{ $idx === 0 ? 'open' : '' }}>
                            <summary>{{ $faq['q'] }}</summary>
                            <p>{{ $faq['a'] }}</p>
                        </details>
                    @endforeach
                </div>
            </div>
        </div>
    </section>
@endsection
