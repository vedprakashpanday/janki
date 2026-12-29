@extends('layout.frontend-app')

@php
    $directorData = \Illuminate\Support\Facades\Cache::remember('frontend_about_director_v1', 600, function () {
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

        return [
            'company' => (object) [
                'name' => trim((string) ($companyRow->company_name ?? 'Amitabh Builders & Developers Pvt. Ltd.')),
                'cin_no' => trim((string) ($companyRow->cin_no ?? 'U43299BR2024PTC072712')),
                'phone' => $phoneRaw !== '' ? $phoneRaw : '+91 94724 67007',
                'whatsapp_link' => $waDigits,
                'email' =>
                    trim((string) ($companyRow->email ?? 'abdeveloperspl@gmail.com')) ?: 'abdeveloperspl@gmail.com',
                'address' => trim(
                    (string) ($companyRow->address ??
                        '1st Floor, Pappu Yadav Building, South of NH-27, Kakarghati Chowk, Bhuskaul, Darbhanga — 846007'),
                ),
            ],
        ];
    });

    $dirCompany = $directorData['company'];
    $directorName = 'Amitabh Kumar';
    $directorRole = 'Chairman & Managing Director';
    $canonicalUrl = route('about.director');

    $directorImgUrl = file_exists(public_path('uploads/Director-img.jpeg'))
        ? asset('uploads/Director-img.jpeg')
        : asset('uploads/harihomes1-logo.png');

    $pageTitle = "{$directorName} — {$directorRole} | {$dirCompany->name}";
    $pageMetaDesc = "Message from {$directorName}, {$directorRole} of {$dirCompany->name} — building RERA APPLIED residential communities with trust and transparency in Darbhanga, Bihar.";

    $faqItems = [
        [
            'q' => "Who is the Chairman & Managing Director of {$dirCompany->name}?",
            'a' => "{$directorName} is the {$directorRole} of {$dirCompany->name}, leading residential plotting and digital real estate initiatives across Darbhanga and Madhubani, Bihar.",
        ],
        [
            'q' => 'What principles guide the leadership of the company?',
            'a' =>
                'Leadership focuses on RERA guidelines, clear land documentation, transparent pricing, digital passbook tracking, and long-term value for every family investing in our townships.',
        ],
        [
            'q' => 'How can buyers connect with the company office for site visits or guidance?',
            'a' => "You can call or WhatsApp {$dirCompany->phone}, email {$dirCompany->email}, or visit our Head Office in Darbhanga to explore active layouts, pricing, and EMI plans.",
        ],
    ];

    $profileSchema = [
        '@context' => 'https://schema.org',
        '@type' => 'ProfilePage',
        'name' => $pageTitle,
        'description' => $pageMetaDesc,
        'url' => $canonicalUrl,
        'inLanguage' => 'en-IN',
        'mainEntity' => [
            '@type' => 'Person',
            'name' => $directorName,
            'jobTitle' => $directorRole,
            'image' => $directorImgUrl,
            'url' => $canonicalUrl,
            'worksFor' => [
                '@type' => 'RealEstateAgent',
                'name' => $dirCompany->name,
                'url' => url('/'),
                'address' => [
                    '@type' => 'PostalAddress',
                    'streetAddress' => $dirCompany->address,
                    'addressLocality' => 'Darbhanga',
                    'addressRegion' => 'Bihar',
                    'postalCode' => '846007',
                    'addressCountry' => 'IN',
                ],
            ],
        ],
    ];

    $breadcrumbSchema = [
        '@context' => 'https://schema.org',
        '@type' => 'BreadcrumbList',
        'itemListElement' => [
            ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => url('/')],
            ['@type' => 'ListItem', 'position' => 2, 'name' => 'About Company', 'item' => route('about.company')],
            ['@type' => 'ListItem', 'position' => 3, 'name' => 'About Director', 'item' => $canonicalUrl],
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

@section('title', $pageTitle)
@section('meta_description', $pageMetaDesc)
@section('canonical_url', $canonicalUrl)
@section('og_type', 'profile')
@section('og_image', $directorImgUrl)

@push('og_extra')
    <meta property="profile:first_name" content="Amitabh">
    <meta property="profile:last_name" content="Kumar">
@endpush

@push('schema')
    <script type="application/ld+json">{!! json_encode($profileSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
    <script type="application/ld+json">{!! json_encode($breadcrumbSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
    <script type="application/ld+json">{!! json_encode($faqSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
@endpush

@push('styles')
    <style>
        .director-page-wrap {
            background-color: var(--cream);
            color: var(--text);
            padding: clamp(20px, 4vw, 44px) 0 clamp(44px, 6vw, 72px);
            overflow-x: hidden;
        }

        .ad-breadcrumb {
            display: inline-flex;
            max-width: 100%;
            flex-wrap: wrap;
            align-items: center;
            gap: 6px 8px;
            font-size: 12px;
            color: var(--text-muted);
            margin-bottom: clamp(18px, 3vw, 28px);
            padding: 5px 14px;
            background: rgba(255, 255, 255, 0.88);
            border: 1px solid rgba(184, 145, 58, 0.25);
            border-radius: 999px;
        }

        .ad-breadcrumb a {
            color: var(--gold);
            text-decoration: none;
            font-weight: 600;
        }

        .ad-breadcrumb a:hover {
            text-decoration: underline;
        }

        .ad-breadcrumb span[aria-current="page"] {
            color: var(--navy);
            font-weight: 600;
        }

        /* Photo Card & Safe Responsive Offset Frame (Zero X-Overflow) */
        .ad-photo-card {
            width: 100%;
            max-width: 390px;
            margin: 0 auto;
        }

        .ad-img-frame {
            position: relative;
            width: 100%;
            padding: 0 14px 14px 0;
        }

        .ad-img-frame::after {
            content: '';
            position: absolute;
            top: 14px;
            right: 0;
            bottom: 0;
            left: 14px;
            border: 2px solid var(--gold);
            border-radius: 16px;
            pointer-events: none;
            z-index: 0;
        }

        .ad-img {
            position: relative;
            z-index: 1;
            display: block;
            width: 100%;
            aspect-ratio: 4 / 5;
            object-fit: cover;
            object-position: top center;
            border-radius: 14px;
            background: #e9e4da;
            box-shadow: 0 18px 38px rgba(13, 27, 42, 0.14);
        }

        .ad-caption {
            text-align: center;
            background: #ffffff;
            border: 1px solid rgba(184, 145, 58, 0.2);
            border-top: 3px solid var(--gold);
            border-radius: 12px;
            padding: 16px 14px;
            margin-top: 16px;
            box-shadow: 0 8px 24px rgba(13, 27, 42, 0.05);
        }

        .ad-director-name {
            font-family: var(--serif);
            font-size: clamp(24px, 3vw, 30px);
            font-weight: 600;
            color: var(--navy);
            line-height: 1.15;
            margin: 0 0 4px;
        }

        .ad-director-role {
            font-size: 11.5px;
            font-weight: 700;
            letter-spacing: 1.4px;
            text-transform: uppercase;
            color: var(--gold);
            margin: 0 0 4px;
        }

        .ad-director-company {
            font-size: 12.5px;
            color: var(--text-muted);
            margin: 0;
        }

        /* Message Column */
        .ad-eyebrow {
            display: inline-flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 12px;
        }

        .ad-gold-line {
            width: 40px;
            height: 2px;
            background-color: var(--gold);
            flex-shrink: 0;
        }

        .ad-eyebrow span {
            font-size: 11.5px;
            font-weight: 700;
            letter-spacing: 2px;
            text-transform: uppercase;
            color: var(--gold);
        }

        .ad-hero-title {
            font-family: var(--serif);
            font-size: clamp(30px, 4.4vw, 50px);
            font-weight: 600;
            color: var(--navy);
            line-height: 1.12;
            margin-bottom: 18px;
        }

        .ad-hero-title em {
            color: var(--gold);
            font-style: italic;
        }

        .ad-quote-box {
            margin: 0 0 22px;
            padding: clamp(16px, 2.5vw, 22px) clamp(16px, 3vw, 24px);
            background: linear-gradient(145deg, #ffffff, #f8f4ec);
            border: 1px solid rgba(184, 145, 58, 0.2);
            border-left: 4px solid var(--gold);
            border-radius: 0 12px 12px 0;
            box-shadow: 0 6px 20px rgba(13, 27, 42, 0.04);
        }

        .ad-quote-box p {
            margin: 0;
            font-family: var(--serif);
            font-size: clamp(18px, 2.2vw, 21px);
            font-style: italic;
            line-height: 1.55;
            color: var(--navy);
        }

        .ad-feature-card {
            background: #ffffff;
            border: 1px solid rgba(184, 145, 58, 0.16);
            border-radius: 14px;
            padding: 20px;
            height: 100%;
            box-shadow: 0 6px 20px rgba(13, 27, 42, 0.04);
            transition: transform 0.22s ease, box-shadow 0.22s ease, border-color 0.22s ease;
        }

        .ad-feature-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 12px 28px rgba(184, 145, 58, 0.12);
            border-color: rgba(184, 145, 58, 0.42);
        }

        .ad-feature-icon {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 12px;
            font-size: 15px;
            background: var(--navy);
            color: var(--gold-light);
        }

        .ad-feature-icon.gold {
            background: rgba(184, 145, 58, 0.16);
            color: var(--gold);
        }

        .ad-body-copy {
            font-size: clamp(13.5px, 1.4vw, 14.8px);
            line-height: 1.75;
            color: var(--text-mid);
        }

        .ad-cta-group {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin-top: 22px;
        }

        .ad-cta-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 7px;
            min-height: 44px;
            padding: 10px 18px;
            border-radius: 8px;
            font-size: 12.5px;
            font-weight: 600;
            text-decoration: none;
            transition: opacity 0.2s ease, transform 0.2s ease;
            border: 1px solid transparent;
            cursor: pointer;
        }

        .ad-cta-btn:hover {
            opacity: 0.92;
            transform: translateY(-1px);
        }

        .ad-cta-navy {
            background: var(--navy);
            color: var(--gold-light) !important;
        }

        .ad-cta-gold {
            background: var(--gold);
            color: var(--navy) !important;
        }

        .ad-cta-outline {
            background: #ffffff;
            color: var(--navy) !important;
            border-color: rgba(13, 27, 42, 0.22);
        }

        /* Leadership & Head Office Connect Band */
        .ad-connect-band {
            background: var(--navy);
            color: #ffffff;
            border-radius: 14px;
            padding: clamp(20px, 3vw, 28px);
            border-top: 3px solid var(--gold);
        }

        .ad-connect-item small {
            display: block;
            font-size: 10.5px;
            text-transform: uppercase;
            letter-spacing: 1px;
            color: var(--gold-light);
            margin-bottom: 4px;
        }

        .ad-connect-item strong,
        .ad-connect-item a {
            font-size: 13.5px;
            color: #ffffff;
            font-weight: 600;
            text-decoration: none;
            overflow-wrap: anywhere;
            word-break: break-word;
            display: block;
        }

        .ad-connect-item a:hover {
            color: var(--gold-light);
        }

        /* FAQ Card */
        .ad-faq-card {
            background: #ffffff;
            border: 1px solid rgba(184, 145, 58, 0.18);
            border-radius: 14px;
            padding: clamp(18px, 3vw, 28px);
        }

        .ad-faq-item {
            border: 1px solid #e7e0d4;
            border-radius: 8px;
            padding: 12px 16px;
            background: #faf9f6;
        }

        .ad-faq-item summary {
            min-height: 30px;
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

        .ad-faq-item summary::-webkit-details-marker {
            display: none;
        }

        .ad-faq-item summary::after {
            content: '+';
            color: var(--gold);
            font-size: 18px;
            font-weight: 700;
            flex-shrink: 0;
        }

        .ad-faq-item[open] summary::after {
            content: '−';
        }

        .ad-faq-item p {
            margin: 8px 0 0;
            font-size: 13.5px;
            color: var(--text-mid);
            line-height: 1.65;
        }

        /* Tablet & Phone Specific Tweaks */
        @media (max-width: 991.98px) {
            .ad-photo-card {
                max-width: 340px;
            }

            .ad-eyebrow {
                margin-top: 6px;
            }
        }

        @media (max-width: 575.98px) {
            .ad-photo-card {
                max-width: 300px;
            }

            .ad-img-frame {
                padding: 0 10px 10px 0;
            }

            .ad-img-frame::after {
                top: 10px;
                left: 10px;
                border-radius: 14px;
            }

            .ad-feature-card {
                padding: 16px;
            }

            .ad-cta-group {
                flex-direction: column;
            }

            .ad-cta-btn {
                width: 100%;
            }
        }
    </style>
@endpush

@section('content')
    <section class="director-page-wrap">
        <div class="container px-3">
            <!-- Semantic Breadcrumb -->
            <nav class="ad-breadcrumb" aria-label="Breadcrumb">
                <a href="{{ url('/') }}">Home</a>
                <span>/</span>
                <a href="{{ route('about.company') }}">About Company</a>
                <span>/</span>
                <span aria-current="page">About Director</span>
            </nav>

            <!-- Main Portrait & Message Grid -->
            <div class="row g-4 g-lg-5 align-items-start">
                <!-- Director Portrait & Profile Caption -->
                <div class="col-12 col-lg-5">
                    <div class="ad-photo-card">
                        <div class="ad-img-frame">
                            <img src="{{ $directorImgUrl }}"
                                alt="{{ $directorName }} — {{ $directorRole }} of {{ $dirCompany->name }}" class="ad-img"
                                loading="eager" decoding="async" fetchpriority="high">
                        </div>
                        <div class="ad-caption">
                            <h2 class="ad-director-name">{{ $directorName }}</h2>
                            <p class="ad-director-role">{{ $directorRole }}</p>
                            <p class="ad-director-company">{{ $dirCompany->name }}</p>
                        </div>
                    </div>
                </div>

                <!-- Director's Message -->
                <div class="col-12 col-lg-7">
                    <div class="ad-eyebrow">
                        <div class="ad-gold-line"></div>
                        <span>Director's Message</span>
                    </div>

                    <h1 class="ad-hero-title">
                        Building Foundations of <em>Trust and Innovation</em>
                    </h1>

                    <blockquote class="ad-quote-box">
                        <p>
                            "I wish to express my deepest appreciation to our dedicated team. Their honesty and
                            relentless hard work are the primary drivers of our company's rapid growth and standing in
                            the community."
                        </p>
                    </blockquote>

                    <div class="row g-3 mb-4">
                        <div class="col-12 col-sm-6">
                            <article class="ad-feature-card">
                                <div class="ad-feature-icon"><i class="fas fa-shield-alt"></i></div>
                                <h2 class="h6 fw-bold mb-1" style="color: var(--navy);">Modern Systems</h2>
                                <p class="text-muted small mb-0" style="line-height: 1.6;">
                                    Implementing AI-driven insights, interactive layout maps, and secure digital
                                    bookings to make your property journey smooth and transparent.
                                </p>
                            </article>
                        </div>
                        <div class="col-12 col-sm-6">
                            <article class="ad-feature-card">
                                <div class="ad-feature-icon gold"><i class="fas fa-star"></i></div>
                                <h2 class="h6 fw-bold mb-1" style="color: var(--navy);">Ethics &amp; Safety</h2>
                                <p class="text-muted small mb-0" style="line-height: 1.6;">
                                    Strict adherence to RERA guidelines and legal frameworks, keeping every RERA
                                    registered residential plot well-documented for your family.
                                </p>
                            </article>
                        </div>
                        <div class="col-12 col-sm-6">
                            <article class="ad-feature-card">
                                <div class="ad-feature-icon gold"><i class="fas fa-book-open"></i></div>
                                <h2 class="h6 fw-bold mb-1" style="color: var(--navy);">Digital Transparency</h2>
                                <p class="text-muted small mb-0" style="line-height: 1.6;">
                                    Structured payment records, passbook tracking, and clear allotment documentation
                                    give buyers complete peace of mind at every step.
                                </p>
                            </article>
                        </div>
                        <div class="col-12 col-sm-6">
                            <article class="ad-feature-card">
                                <div class="ad-feature-icon"><i class="fas fa-handshake"></i></div>
                                <h2 class="h6 fw-bold mb-1" style="color: var(--navy);">Customer First</h2>
                                <p class="text-muted small mb-0" style="line-height: 1.6;">
                                    Guided site visits, clear communication, and flexible EMI options tailored for
                                    families across Darbhanga and Madhubani.
                                </p>
                            </article>
                        </div>
                    </div>

                    <p class="ad-body-copy mb-3">
                        The real estate world is moving fast. We don't just follow trends — we set them by adopting
                        advanced data analytics and digital platforms to find the best residential opportunities for
                        the people of Darbhanga and Madhubani.
                    </p>
                    <p class="ad-body-copy fw-medium mb-0" style="color: var(--navy);">
                        Every project we undertake is a testament to our promise of quality and transparency. We
                        believe in creating spaces that are not just structures, but legacies for future generations.
                    </p>

                    <div class="ad-cta-group">
                        <a href="{{ url('/#properties') }}" class="ad-cta-btn ad-cta-navy">
                            <i class="fas fa-city"></i> Explore Projects
                        </a>
                        <a href="{{ route('about.company') }}" class="ad-cta-btn ad-cta-outline">
                            <i class="fas fa-building"></i> About Company
                        </a>
                        <a href="https://wa.me/{{ $dirCompany->whatsapp_link }}?text={{ urlencode('Namaste! Mujhe ' . $dirCompany->name . ' ke projects aur site visit ki details chahiye.') }}"
                            target="_blank" rel="noopener noreferrer" class="ad-cta-btn ad-cta-gold">
                            <i class="fab fa-whatsapp"></i> Connect on WhatsApp
                        </a>
                    </div>
                </div>
            </div>

            <!-- Corporate & Direct Connect Strip -->
            <div class="ad-connect-band mt-4 mt-lg-5 shadow-sm">
                <div class="row g-3">
                    <div class="col-12 col-sm-6 col-lg-3 ad-connect-item">
                        <small>Company</small>
                        <strong>{{ $dirCompany->name }}</strong>
                    </div>
                    <div class="col-6 col-sm-6 col-lg-3 ad-connect-item">
                        <small>CIN Number</small>
                        <strong>{{ $dirCompany->cin_no }}</strong>
                    </div>
                    <div class="col-6 col-sm-6 col-lg-3 ad-connect-item">
                        <small>Call / WhatsApp</small>
                        <a href="tel:+{{ $dirCompany->whatsapp_link }}">{{ $dirCompany->phone }}</a>
                    </div>
                    <div class="col-12 col-sm-6 col-lg-3 ad-connect-item">
                        <small>Official Email</small>
                        <a href="mailto:{{ $dirCompany->email }}">{{ $dirCompany->email }}</a>
                    </div>
                    <div class="col-12 pt-2 border-top" style="border-color: rgba(255,255,255,0.12) !important;">
                        <small class="text-uppercase"
                            style="color: var(--gold-light); font-size: 10.5px; letter-spacing: 1px;">
                            Head Office Address
                        </small>
                        <div class="small text-white-50 mt-1">{{ $dirCompany->address }}</div>
                    </div>
                </div>
            </div>

            <!-- FAQ Section (Matches FAQPage JSON-LD) -->
            <div class="ad-faq-card mt-4 shadow-sm">
                <h2 class="fw-bold mb-3"
                    style="font-family: var(--serif); font-size: clamp(24px, 3vw, 28px); color: var(--navy);">
                    Frequently Asked Questions
                </h2>
                <div class="d-flex flex-column gap-2">
                    @foreach ($faqItems as $idx => $faq)
                        <details class="ad-faq-item" {{ $idx === 0 ? 'open' : '' }}>
                            <summary>{{ $faq['q'] }}</summary>
                            <p>{{ $faq['a'] }}</p>
                        </details>
                    @endforeach
                </div>
            </div>
        </div>
    </section>
@endsection
