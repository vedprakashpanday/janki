@extends('layout.frontend-app')

@php
    $lgCompany = \Illuminate\Support\Facades\Cache::remember('frontend_legal_company_v1', 600, function () {
        $row = null;
        try {
            if (\Illuminate\Support\Facades\Schema::hasTable('companies')) {
                $q = \Illuminate\Support\Facades\DB::table('companies');
                if (\Illuminate\Support\Facades\Schema::hasColumn('companies', 'deleted_at')) {
                    $q->whereNull('deleted_at');
                }
                if (\Illuminate\Support\Facades\Schema::hasColumn('companies', 'is_head')) {
                    $row = (clone $q)->where('is_head', 1)->first();
                }
                if (!$row) {
                    $row = $q->orderBy('id', 'asc')->first();
                }
            }
        } catch (\Throwable $e) {
            $row = null;
        }

        $phoneRaw = trim((string) ($row->phone ?? '+91 94724 67007'));
        $waRaw = trim((string) ($row->whatsapp_no ?? ($phoneRaw ?: '9472467007')));
        $waDigits = preg_replace('/\D+/', '', $waRaw);
        if (strlen($waDigits) === 10) {
            $waDigits = '91' . $waDigits;
        } elseif ($waDigits === '') {
            $waDigits = '919472467007';
        }

        return (object) [
            'name' => trim((string) ($row->company_name ?? 'Amitabh Builders & Developers Pvt. Ltd.')),
            'phone' => $phoneRaw !== '' ? $phoneRaw : '+91 94724 67007',
            'whatsapp_link' => $waDigits,
            'email' => trim((string) ($row->email ?? 'abdeveloperspl@gmail.com')) ?: 'abdeveloperspl@gmail.com',
            'address' => trim(
                (string) ($row->address ??
                    '1st Floor, Pappu Yadav Building, South of NH-27, Kakarghati Chowk, Bhuskaul, Darbhanga — 846007'),
            ),
        ];
    });

    $canonicalUrl = url('/terms');
    $pageTitle = 'Terms & Conditions — ' . $lgCompany->name;
    $pageDesc =
        'Read the Terms and Conditions for property bookings, EMI plans, communication policies, and website usage at ' .
        $lgCompany->name .
        ' in Darbhanga & Madhubani, Bihar.';

    $tocItems = [
        ['id' => 'sec-1', 'num' => '01', 'title' => 'Acceptance of Terms'],
        ['id' => 'sec-2', 'num' => '02', 'title' => 'Description of Services'],
        ['id' => 'sec-3', 'num' => '03', 'title' => 'Communication Policies'],
        ['id' => 'sec-4', 'num' => '04', 'title' => 'Bookings and Payments'],
        ['id' => 'sec-5', 'num' => '05', 'title' => 'Intellectual Property'],
        ['id' => 'sec-6', 'num' => '06', 'title' => 'Limitation of Liability'],
        ['id' => 'sec-7', 'num' => '07', 'title' => 'Governing Law'],
        ['id' => 'sec-8', 'num' => '08', 'title' => 'Contact Information'],
    ];

    $webPageSchema = [
        '@context' => 'https://schema.org',
        '@type' => 'WebPage',
        'name' => $pageTitle,
        'description' => $pageDesc,
        'url' => $canonicalUrl,
        'inLanguage' => 'en-IN',
        'dateModified' => '2026-09-01',
        'isPartOf' => [
            '@type' => 'WebSite',
            'name' => $lgCompany->name,
            'url' => url('/'),
        ],
    ];

    $breadcrumbSchema = [
        '@context' => 'https://schema.org',
        '@type' => 'BreadcrumbList',
        'itemListElement' => [
            ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => url('/')],
            ['@type' => 'ListItem', 'position' => 2, 'name' => 'Terms & Conditions', 'item' => $canonicalUrl],
        ],
    ];
@endphp

@section('title', $pageTitle)
@section('meta_description', $pageDesc)
@section('canonical_url', $canonicalUrl)
@section('og_type', 'website')
@section('meta_robots', 'index, follow')

@push('schema')
    <script type="application/ld+json">{!! json_encode($webPageSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
    <script type="application/ld+json">{!! json_encode($breadcrumbSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
@endpush

@push('styles')
    <style>
        .lg-page {
            background: var(--cream);
            color: var(--text);
            overflow-x: clip;
        }

        .lg-hero {
            background: linear-gradient(135deg, var(--navy) 0%, #162a3d 100%);
            color: #ffffff;
            padding: 34px 20px 26px;
            border-bottom: 3px solid var(--gold);
        }

        .lg-hero-inner {
            max-width: 1140px;
            margin: 0 auto;
        }

        .lg-breadcrumb {
            display: inline-flex;
            max-width: 100%;
            flex-wrap: wrap;
            align-items: center;
            gap: 6px 8px;
            font-size: 11.5px;
            color: rgba(255, 255, 255, 0.62);
            padding: 4px 12px;
            border-radius: 999px;
            background: rgba(255, 255, 255, 0.08);
            border: 1px solid rgba(212, 172, 90, 0.32);
            margin-bottom: 12px;
        }

        .lg-breadcrumb a {
            color: var(--gold-light);
            text-decoration: none;
            font-weight: 500;
        }

        .lg-breadcrumb a:hover {
            text-decoration: underline;
        }

        .lg-breadcrumb span[aria-current="page"] {
            color: #ffffff;
            font-weight: 600;
        }

        .lg-title {
            font-family: var(--serif);
            font-size: clamp(27px, 4.2vw, 44px);
            font-weight: 600;
            line-height: 1.12;
            color: #ffffff;
            margin: 0 0 8px;
        }

        .lg-subtitle {
            font-size: clamp(12.5px, 1.4vw, 14px);
            color: rgba(255, 255, 255, 0.76);
            margin: 0 0 12px;
            line-height: 1.55;
            max-width: 680px;
        }

        .lg-meta-row {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
        }

        .lg-meta-pill {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-size: 11px;
            font-weight: 600;
            padding: 4px 11px;
            border-radius: 6px;
            background: rgba(184, 145, 58, 0.18);
            border: 1px solid rgba(212, 172, 90, 0.38);
            color: var(--gold-light);
        }

        /* Legal Switcher Tabs (Seamless 3-col Bar) */
        .lg-switcher-wrap {
            background: #ffffff;
            border-bottom: 1px solid rgba(184, 145, 58, 0.2);
        }

        .lg-switcher {
            max-width: 1140px;
            margin: 0 auto;
            display: grid;
            grid-template-columns: repeat(3, 1fr);
        }

        .lg-tab-link {
            text-align: center;
            text-decoration: none;
            font-size: 12.5px;
            font-weight: 600;
            color: var(--text-mid);
            padding: 12px 8px;
            border-bottom: 3px solid transparent;
            transition: background 0.18s ease, color 0.18s ease, border-color 0.18s ease;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
        }

        .lg-tab-link:hover {
            background: rgba(184, 145, 58, 0.06);
            color: var(--navy);
        }

        .lg-tab-link.active {
            color: var(--navy);
            border-bottom-color: var(--gold);
            background: rgba(184, 145, 58, 0.08);
        }

        /* Main Shell */
        .lg-shell {
            max-width: 1140px;
            margin: 0 auto;
            padding: 24px 16px 48px;
        }

        /* Mobile Horizontal Jump Chips */
        .lg-mobile-toc {
            display: flex;
            gap: 7px;
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
            scrollbar-width: none;
            padding: 2px 0 12px;
        }

        .lg-mobile-toc::-webkit-scrollbar {
            display: none;
        }

        .lg-toc-chip {
            flex: 0 0 auto;
            text-decoration: none;
            font-size: 11.5px;
            font-weight: 600;
            color: var(--navy);
            background: #ffffff;
            border: 1px solid rgba(184, 145, 58, 0.28);
            border-radius: 999px;
            padding: 5px 11px;
            white-space: nowrap;
        }

        .lg-toc-chip:hover {
            background: var(--navy);
            color: var(--gold-light);
            border-color: var(--navy);
        }

        /* Desktop Sticky Sidebar */
        .lg-sidebar {
            position: sticky;
            top: 96px;
            display: flex;
            flex-direction: column;
            gap: 14px;
        }

        .lg-side-card {
            background: #ffffff;
            border: 1px solid rgba(184, 145, 58, 0.18);
            border-radius: 12px;
            padding: 16px;
            box-shadow: 0 6px 20px rgba(13, 27, 42, 0.04);
        }

        .lg-side-title {
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 1.4px;
            text-transform: uppercase;
            color: var(--gold);
            margin-bottom: 10px;
        }

        .lg-side-links {
            list-style: none;
            padding: 0;
            margin: 0;
            display: flex;
            flex-direction: column;
            gap: 4px;
        }

        .lg-side-links a {
            display: flex;
            align-items: center;
            gap: 8px;
            text-decoration: none;
            font-size: 12.5px;
            color: var(--text-mid);
            padding: 6px 8px;
            border-radius: 6px;
            transition: background 0.18s ease, color 0.18s ease;
        }

        .lg-side-links a:hover {
            background: rgba(184, 145, 58, 0.1);
            color: var(--navy);
            font-weight: 600;
        }

        .lg-side-num {
            font-size: 10.5px;
            font-weight: 700;
            color: var(--gold);
            min-width: 18px;
        }

        /* Document Content Sheet */
        .lg-doc-sheet {
            display: flex;
            flex-direction: column;
            gap: 12px;
        }

        .lg-section-card {
            background: #ffffff;
            border: 1px solid rgba(184, 145, 58, 0.18);
            border-radius: 12px;
            padding: 22px 24px;
            box-shadow: 0 4px 16px rgba(13, 27, 42, 0.03);
            scroll-margin-top: 94px;
        }

        .lg-sec-head {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 10px;
            padding-bottom: 8px;
            border-bottom: 1px solid #f0ebe0;
        }

        .lg-sec-num {
            width: 30px;
            height: 30px;
            border-radius: 8px;
            background: var(--navy);
            color: var(--gold-light);
            font-size: 12px;
            font-weight: 700;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }

        .lg-sec-title {
            font-family: var(--serif);
            font-size: clamp(20px, 2.3vw, 24px);
            font-weight: 600;
            color: var(--navy);
            line-height: 1.2;
            margin: 0;
        }

        .lg-section-card p {
            font-size: 14.5px;
            line-height: 1.75;
            color: var(--text-mid);
            margin-bottom: 10px;
            overflow-wrap: anywhere;
        }

        .lg-section-card p:last-child {
            margin-bottom: 0;
        }

        .lg-list {
            list-style: none;
            padding: 0;
            margin: 6px 0 0;
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .lg-list li {
            position: relative;
            padding-left: 20px;
            font-size: 14.2px;
            line-height: 1.65;
            color: var(--text-mid);
            overflow-wrap: anywhere;
        }

        .lg-list li::before {
            content: '';
            position: absolute;
            left: 0;
            top: 9px;
            width: 7px;
            height: 7px;
            border-radius: 50%;
            background: var(--gold);
        }

        /* Contact Action Strip */
        .lg-contact-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 10px;
            margin-top: 12px;
        }

        .lg-contact-tile {
            display: flex;
            align-items: flex-start;
            gap: 10px;
            padding: 12px;
            border-radius: 10px;
            background: var(--cream);
            border: 1px solid #e6dfd2;
            text-decoration: none;
            color: var(--text);
            transition: border-color 0.18s ease, background 0.18s ease;
        }

        .lg-contact-tile:hover {
            border-color: var(--gold);
            background: #fdfbf7;
            color: var(--navy);
        }

        .lg-contact-tile i {
            color: var(--gold);
            font-size: 15px;
            margin-top: 2px;
            flex-shrink: 0;
        }

        .lg-contact-tile small {
            display: block;
            font-size: 10.5px;
            text-transform: uppercase;
            letter-spacing: 0.7px;
            color: var(--text-muted);
            font-weight: 600;
        }

        .lg-contact-tile strong {
            font-size: 13px;
            color: var(--navy);
            overflow-wrap: anywhere;
        }

        .lg-contact-tile.full-span {
            grid-column: 1 / -1;
        }

        /* Maximize Usable Mobile Screen Area */
        @media (max-width: 767.98px) {
            .lg-hero {
                padding: 16px 10px 14px;
            }

            .lg-breadcrumb {
                font-size: 11px;
                padding: 3px 10px;
                margin-bottom: 8px;
            }

            .lg-subtitle {
                margin-bottom: 9px;
            }

            .lg-tab-link {
                font-size: 11.5px;
                padding: 10px 4px;
                gap: 4px;
            }

            .lg-shell {
                padding: 8px 6px 22px;
            }

            .lg-doc-sheet {
                gap: 8px;
            }

            .lg-section-card {
                border-radius: 9px;
                padding: 14px 12px;
                scroll-margin-top: 84px;
            }

            .lg-sec-head {
                gap: 8px;
                margin-bottom: 8px;
                padding-bottom: 6px;
            }

            .lg-sec-num {
                width: 26px;
                height: 26px;
                font-size: 11px;
                border-radius: 6px;
            }

            .lg-section-card p,
            .lg-list li {
                font-size: 13.7px;
                line-height: 1.62;
            }

            .lg-contact-grid {
                grid-template-columns: 1fr;
                gap: 8px;
            }

            .lg-contact-tile {
                padding: 10px;
            }
        }
    </style>
@endpush

@section('content')
    <div class="lg-page">
        <!-- Compact Header Band -->
        <section class="lg-hero">
            <div class="lg-hero-inner">
                <nav class="lg-breadcrumb" aria-label="Breadcrumb">
                    <a href="{{ url('/') }}">Home</a>
                    <span>/</span>
                    <span aria-current="page">Terms &amp; Conditions</span>
                </nav>

                <h1 class="lg-title">Terms &amp; Conditions</h1>
                <p class="lg-subtitle">
                    Clear guidelines governing website usage, property bookings, EMI plans, and official communications
                    with {{ $lgCompany->name }}.
                </p>

                <div class="lg-meta-row">
                    <span class="lg-meta-pill"><i class="far fa-calendar-alt"></i> Effective: September 2026</span>
                    <span class="lg-meta-pill"><i class="fas fa-list-ol"></i> 8 Sections</span>
                </div>
            </div>
        </section>

        <!-- Seamless Legal Policy Switcher -->
        <div class="lg-switcher-wrap">
            <nav class="lg-switcher" aria-label="Legal Policies">
                <a href="{{ url('/terms') }}" class="lg-tab-link active" aria-current="page">
                    <i class="fas fa-file-contract"></i> <span>Terms</span>
                </a>
                <a href="{{ url('/privacy-policy') }}" class="lg-tab-link">
                    <i class="fas fa-shield-alt"></i> <span>Privacy</span>
                </a>
                <a href="{{ url('/refund-policy') }}" class="lg-tab-link">
                    <i class="fas fa-undo-alt"></i> <span>Refund</span>
                </a>
            </nav>
        </div>

        <!-- Main Reading Area -->
        <div class="lg-shell">
            <!-- Mobile Horizontal Quick-Jump TOC -->
            <div class="lg-mobile-toc d-lg-none" aria-label="Jump to section">
                @foreach ($tocItems as $item)
                    <a href="#{{ $item['id'] }}" class="lg-toc-chip">{{ $item['num'] }}. {{ $item['title'] }}</a>
                @endforeach
            </div>

            <div class="row g-3 g-lg-4 align-items-start m-0">
                <!-- Desktop Sticky Sidebar -->
                <aside class="col-lg-3 d-none d-lg-block ps-0">
                    <div class="lg-sidebar">
                        <div class="lg-side-card">
                            <div class="lg-side-title">On This Page</div>
                            <ul class="lg-side-links">
                                @foreach ($tocItems as $item)
                                    <li>
                                        <a href="#{{ $item['id'] }}">
                                            <span class="lg-side-num">{{ $item['num'] }}</span>
                                            <span>{{ $item['title'] }}</span>
                                        </a>
                                    </li>
                                @endforeach
                            </ul>
                        </div>

                        <div class="lg-side-card" style="background: var(--navy); border-top: 3px solid var(--gold);">
                            <div class="lg-side-title" style="color: var(--gold-light);">Need Clarification?</div>
                            <p class="small mb-3" style="color: rgba(255,255,255,0.74); line-height: 1.55;">
                                Call or email our office for any booking or legal document queries.
                            </p>
                            <a href="tel:+{{ $lgCompany->whatsapp_link }}" class="btn btn-sm w-100 fw-semibold mb-2"
                                style="background: var(--gold); color: var(--navy);">
                                <i class="fas fa-phone-alt me-1"></i> {{ $lgCompany->phone }}
                            </a>
                            <a href="mailto:{{ $lgCompany->email }}" class="btn btn-sm btn-outline-light w-100">
                                <i class="fas fa-envelope me-1"></i> Email Office
                            </a>
                        </div>
                    </div>
                </aside>

                <!-- Document Content -->
                <div class="col-12 col-lg-9 p-0">
                    <article class="lg-doc-sheet">
                        <section class="lg-section-card" id="sec-1">
                            <div class="lg-sec-head">
                                <span class="lg-sec-num">01</span>
                                <h2 class="lg-sec-title">Acceptance of Terms</h2>
                            </div>
                            <p>
                                By accessing and using the website and services of {{ $lgCompany->name }}, you accept
                                and agree to be bound by the terms and provisions of this agreement. If you do not agree
                                to these terms, please do not use our services.
                            </p>
                        </section>

                        <section class="lg-section-card" id="sec-2">
                            <div class="lg-sec-head">
                                <span class="lg-sec-num">02</span>
                                <h2 class="lg-sec-title">Description of Services</h2>
                            </div>
                            <p>
                                {{ $lgCompany->name }} provides real estate development services, including the sale
                                of premium residential plots and luxury villas in Darbhanga and Madhubani. All property
                                details, floor plans, and pricing listed on the website are subject to change without
                                prior notice.
                            </p>
                        </section>

                        <section class="lg-section-card" id="sec-3">
                            <div class="lg-sec-head">
                                <span class="lg-sec-num">03</span>
                                <h2 class="lg-sec-title">Communication Policies</h2>
                            </div>
                            <p>
                                By registering your contact details with us, you consent to receive communication via
                                Phone Calls, SMS, Email, and WhatsApp. This includes promotional offers, site visit
                                confirmations, and payment reminders. You can opt out of these communications at any
                                time.
                            </p>
                        </section>

                        <section class="lg-section-card" id="sec-4">
                            <div class="lg-sec-head">
                                <span class="lg-sec-num">04</span>
                                <h2 class="lg-sec-title">Bookings and Payments</h2>
                            </div>
                            <ul class="lg-list">
                                <li>All property bookings are subject to availability and management approval.</li>
                                <li>Advance payments and EMI plans are governed by the specific legal agreements signed
                                    during the property purchase.</li>
                                <li>Automated receipts generated via our portal are provisional and subject to bank
                                    realization.</li>
                            </ul>
                        </section>

                        <section class="lg-section-card" id="sec-5">
                            <div class="lg-sec-head">
                                <span class="lg-sec-num">05</span>
                                <h2 class="lg-sec-title">Intellectual Property Rights</h2>
                            </div>
                            <p>
                                All content, logos, site design, text, graphics, and layouts on this website are the
                                exclusive property of {{ $lgCompany->name }}. Unauthorized use, reproduction, or
                                distribution is strictly prohibited.
                            </p>
                        </section>

                        <section class="lg-section-card" id="sec-6">
                            <div class="lg-sec-head">
                                <span class="lg-sec-num">06</span>
                                <h2 class="lg-sec-title">Limitation of Liability</h2>
                            </div>
                            <p>
                                While we strive to keep our website information accurate and up-to-date, we make no
                                warranties of any kind regarding the completeness, accuracy, or reliability of the
                                website content. We shall not be liable for any direct, indirect, or consequential
                                damages arising out of the use of our website or services.
                            </p>
                        </section>

                        <section class="lg-section-card" id="sec-7">
                            <div class="lg-sec-head">
                                <span class="lg-sec-num">07</span>
                                <h2 class="lg-sec-title">Governing Law</h2>
                            </div>
                            <p>
                                These terms and conditions are governed by and construed in accordance with the laws of
                                India. Any disputes relating to these terms and conditions will be subject to the
                                exclusive jurisdiction of the courts of Darbhanga, Bihar.
                            </p>
                        </section>

                        <section class="lg-section-card" id="sec-8">
                            <div class="lg-sec-head">
                                <span class="lg-sec-num">08</span>
                                <h2 class="lg-sec-title">Contact Information</h2>
                            </div>
                            <p>For any legal or service-related inquiries, please reach out to us directly:</p>

                            <div class="lg-contact-grid">
                                <a href="mailto:{{ $lgCompany->email }}" class="lg-contact-tile">
                                    <i class="fas fa-envelope"></i>
                                    <div>
                                        <small>Official Email</small>
                                        <strong>{{ $lgCompany->email }}</strong>
                                    </div>
                                </a>
                                <a href="tel:+{{ $lgCompany->whatsapp_link }}" class="lg-contact-tile">
                                    <i class="fas fa-phone-alt"></i>
                                    <div>
                                        <small>Phone / WhatsApp</small>
                                        <strong>{{ $lgCompany->phone }}</strong>
                                    </div>
                                </a>
                                <div class="lg-contact-tile full-span">
                                    <i class="fas fa-map-marker-alt"></i>
                                    <div>
                                        <small>Head Office</small>
                                        <strong>{{ $lgCompany->address }}</strong>
                                    </div>
                                </div>
                            </div>
                        </section>
                    </article>
                </div>
            </div>
        </div>
    </div>
@endsection
