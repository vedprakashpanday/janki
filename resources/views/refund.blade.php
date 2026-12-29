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

    $canonicalUrl = url('/refund-policy');
    $pageTitle = 'Refund & Cancellation Policy — Amitabh Builders & Janki Villa Infratech';
    $pageDesc =
        'Read the Refund & Cancellation Policy for property bookings and plot reservations at Amitabh Builders & Developers Pvt. Ltd. and Janki Villa Infratech Private Limited.';

    $tocItems = [
        ['id' => 'sec-1', 'num' => '01', 'title' => 'Refund Eligibility'],
        ['id' => 'sec-2', 'num' => '02', 'title' => 'Amount & Percentage'],
        ['id' => 'sec-3', 'num' => '03', 'title' => 'Case-by-Case Review'],
        ['id' => 'sec-4', 'num' => '04', 'title' => 'Special Refunds'],
        ['id' => 'sec-5', 'num' => '05', 'title' => 'Request Procedure'],
        ['id' => 'sec-6', 'num' => '06', 'title' => 'Refund Processing'],
        ['id' => 'sec-7', 'num' => '07', 'title' => 'Important Terms'],
        ['id' => 'sec-8', 'num' => '08', 'title' => 'Policy Updates'],
        ['id' => 'sec-9', 'num' => '09', 'title' => 'Contact Us'],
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
            ['@type' => 'ListItem', 'position' => 2, 'name' => 'Refund & Cancellation Policy', 'item' => $canonicalUrl],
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
            max-width: 720px;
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

        .lg-shell {
            max-width: 1140px;
            margin: 0 auto;
            padding: 24px 16px 48px;
        }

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

        .lg-doc-sheet {
            display: flex;
            flex-direction: column;
            gap: 12px;
        }

        .lg-intro-banner {
            background: linear-gradient(145deg, #ffffff, #f9f5ec);
            border: 1px solid rgba(184, 145, 58, 0.25);
            border-left: 4px solid var(--gold);
            border-radius: 0 12px 12px 0;
            padding: 16px 20px;
            font-size: 14.3px;
            line-height: 1.7;
            color: var(--text-mid);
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

        /* Compact Visual Grid for Refund Tiers */
        .rf-tier-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 10px;
            margin-top: 12px;
        }

        .rf-tier-card {
            background: var(--cream);
            border: 1px solid #e6dfd2;
            border-top: 3px solid var(--gold);
            border-radius: 10px;
            padding: 12px 14px;
        }

        .rf-tier-card.full-span {
            grid-column: 1 / -1;
            border-top-color: var(--navy);
        }

        .rf-tier-badge {
            display: inline-block;
            font-size: 11px;
            font-weight: 700;
            color: var(--gold-light);
            background: var(--navy);
            padding: 2px 8px;
            border-radius: 5px;
            margin-bottom: 6px;
        }

        .rf-tier-card p {
            margin: 0 !important;
            font-size: 13.3px !important;
            line-height: 1.55 !important;
            color: var(--text-mid);
        }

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

            .lg-intro-banner {
                padding: 12px;
                font-size: 13.5px;
                border-radius: 0 9px 9px 0;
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

            .rf-tier-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
                gap: 8px;
            }

            .rf-tier-card {
                padding: 10px;
            }

            .rf-tier-card p {
                font-size: 12.6px !important;
            }

            .lg-contact-grid {
                grid-template-columns: 1fr;
                gap: 8px;
            }

            .lg-contact-tile {
                padding: 10px;
            }
        }

        @media (max-width: 399.98px) {
            .rf-tier-grid {
                grid-template-columns: 1fr;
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
                    <span aria-current="page">Refund &amp; Cancellation Policy</span>
                </nav>

                <h1 class="lg-title">Refund &amp; Cancellation Policy</h1>
                <p class="lg-subtitle">
                    Transparent guidelines for cancellation and refund requests across Amitabh Builders &amp; Developers
                    Pvt. Ltd. and Janki Villa Infratech Private Limited.
                </p>

                <div class="lg-meta-row">
                    <span class="lg-meta-pill"><i class="far fa-calendar-alt"></i> Effective: September 2026</span>
                    <span class="lg-meta-pill"><i class="fas fa-list-ol"></i> 9 Sections</span>
                </div>
            </div>
        </section>

        <!-- Seamless Legal Policy Switcher -->
        <div class="lg-switcher-wrap">
            <nav class="lg-switcher" aria-label="Legal Policies">
                <a href="{{ url('/terms') }}" class="lg-tab-link">
                    <i class="fas fa-file-contract"></i> <span>Terms</span>
                </a>
                <a href="{{ url('/privacy-policy') }}" class="lg-tab-link">
                    <i class="fas fa-shield-alt"></i> <span>Privacy</span>
                </a>
                <a href="{{ url('/refund-policy') }}" class="lg-tab-link active" aria-current="page">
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
                            <div class="lg-side-title" style="color: var(--gold-light);">Refund Support</div>
                            <p class="small mb-3" style="color: rgba(255,255,255,0.74); line-height: 1.55;">
                                Share your booking/application details and payment receipts for review.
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
                        <div class="lg-intro-banner">
                            At <strong>Amitabh Builders &amp; Developers Pvt. Ltd.</strong> and <strong>Janki Villa
                                Infratech Private Limited</strong>, we believe in maintaining transparency, fairness, and
                            trust in all our real estate transactions. This Refund &amp; Cancellation Policy explains
                            the process and conditions applicable to refund and cancellation requests made by our
                            customers.
                        </div>

                        <section class="lg-section-card" id="sec-1">
                            <div class="lg-sec-head">
                                <span class="lg-sec-num">01</span>
                                <h2 class="lg-sec-title">Refund Eligibility</h2>
                            </div>
                            <p>
                                Customers may request a refund in connection with property bookings, plot reservations,
                                or other real estate transactions. Every refund request will be reviewed individually
                                based on the customer's circumstances, payment details, booking status, applicable
                                agreements, and other relevant factors.
                            </p>
                        </section>

                        <section class="lg-section-card" id="sec-2">
                            <div class="lg-sec-head">
                                <span class="lg-sec-num">02</span>
                                <h2 class="lg-sec-title">Refund Amount &amp; Percentage</h2>
                            </div>
                            <p>
                                We do not follow a single fixed refund percentage for all customers. The refund amount
                                may vary depending on the specific circumstances of each case and the decision taken by
                                the company's authorized management.
                            </p>
                            <p class="mb-0">Depending on the situation, the company may provide:</p>

                            <div class="rf-tier-grid">
                                <div class="rf-tier-card">
                                    <span class="rf-tier-badge">100% Refund</span>
                                    <p>A full refund of the amount paid by the customer.</p>
                                </div>
                                <div class="rf-tier-card">
                                    <span class="rf-tier-badge">75% Refund</span>
                                    <p>A refund of 75% of the amount paid.</p>
                                </div>
                                <div class="rf-tier-card">
                                    <span class="rf-tier-badge">25% Refund</span>
                                    <p>A refund of 25% of the amount paid.</p>
                                </div>
                                <div class="rf-tier-card">
                                    <span class="rf-tier-badge">Other Refund Amounts</span>
                                    <p>Any other percentage or amount depending on the circumstances of the case.</p>
                                </div>
                                <div class="rf-tier-card full-span">
                                    <span class="rf-tier-badge">Additional Refund</span>
                                    <p>
                                        In exceptional circumstances, the company may refund an amount greater than the
                                        total amount originally paid by the customer, subject to management approval and
                                        applicable laws.
                                    </p>
                                </div>
                            </div>
                        </section>

                        <section class="lg-section-card" id="sec-3">
                            <div class="lg-sec-head">
                                <span class="lg-sec-num">03</span>
                                <h2 class="lg-sec-title">Case-by-Case Evaluation</h2>
                            </div>
                            <p>
                                Each refund request is treated separately. The company may consider the reason for
                                cancellation, payment history, project status, customer circumstances, booking terms,
                                and mutual understanding before determining the final refund amount.
                            </p>
                            <p>
                                Refund percentages or amounts provided to one customer do not automatically apply to
                                another customer.
                            </p>
                        </section>

                        <section class="lg-section-card" id="sec-4">
                            <div class="lg-sec-head">
                                <span class="lg-sec-num">04</span>
                                <h2 class="lg-sec-title">Special Refund Considerations</h2>
                            </div>
                            <p>
                                In certain special circumstances, the company may offer additional financial relief or a
                                refund exceeding the amount originally paid by the customer. Such decisions may be taken
                                as a special goodwill gesture or through a mutually agreed settlement, subject to
                                appropriate authorization and applicable legal requirements.
                            </p>
                        </section>

                        <section class="lg-section-card" id="sec-5">
                            <div class="lg-sec-head">
                                <span class="lg-sec-num">05</span>
                                <h2 class="lg-sec-title">Refund Request Procedure</h2>
                            </div>
                            <p>
                                Customers wishing to request a cancellation or refund should contact the company through
                                its official communication channels and provide the following details:
                            </p>
                            <ul class="lg-list">
                                <li>Customer's full name.</li>
                                <li>Booking or application number, if applicable.</li>
                                <li>Property or project details.</li>
                                <li>Payment receipts or transaction details.</li>
                                <li>Reason for requesting cancellation or refund.</li>
                                <li>Bank account details, if required for processing.</li>
                            </ul>
                        </section>

                        <section class="lg-section-card" id="sec-6">
                            <div class="lg-sec-head">
                                <span class="lg-sec-num">06</span>
                                <h2 class="lg-sec-title">Refund Processing</h2>
                            </div>
                            <p>
                                Once a refund request has been reviewed and approved, the customer will be informed
                                about the approved refund amount and payment process.
                            </p>
                            <p>
                                Refunds will generally be processed through the original payment method or the
                                customer's verified bank account, subject to applicable banking procedures and legal
                                requirements. Processing time may vary depending on verification, approval, and banking
                                procedures.
                            </p>
                        </section>

                        <section class="lg-section-card" id="sec-7">
                            <div class="lg-sec-head">
                                <span class="lg-sec-num">07</span>
                                <h2 class="lg-sec-title">Important Terms &amp; Conditions</h2>
                            </div>
                            <ul class="lg-list">
                                <li>Every refund request will be evaluated individually.</li>
                                <li>No fixed refund percentage is guaranteed for every booking or transaction.</li>
                                <li>Any applicable deductions will be subject to the signed agreement and applicable laws.
                                </li>
                                <li>Special refund approvals will be handled by the company's authorized management.</li>
                                <li>This policy shall be read together with the applicable booking documents and customer
                                    agreements.</li>
                                <li>Nothing in this policy limits or overrides any statutory rights available to customers
                                    under applicable laws, including RERA and consumer protection laws.</li>
                            </ul>
                        </section>

                        <section class="lg-section-card" id="sec-8">
                            <div class="lg-sec-head">
                                <span class="lg-sec-num">08</span>
                                <h2 class="lg-sec-title">Policy Updates</h2>
                            </div>
                            <p>
                                The company reserves the right to update or modify this Refund &amp; Cancellation Policy
                                from time to time, subject to applicable laws and regulations. Any updated version will
                                be published on this website.
                            </p>
                        </section>

                        <section class="lg-section-card" id="sec-9">
                            <div class="lg-sec-head">
                                <span class="lg-sec-num">09</span>
                                <h2 class="lg-sec-title">Contact Us</h2>
                            </div>
                            <p>
                                If you have any questions regarding this Refund &amp; Cancellation Policy or wish to
                                submit a refund request, please contact us:
                            </p>

                            <div class="lg-contact-grid">
                                <div class="lg-contact-tile full-span">
                                    <i class="fas fa-building"></i>
                                    <div>
                                        <small>Companies</small>
                                        <strong>Amitabh Builders &amp; Developers Pvt. Ltd. / Janki Villa Infratech Private
                                            Limited</strong>
                                    </div>
                                </div>
                                <a href="mailto:{{ $lgCompany->email }}" class="lg-contact-tile">
                                    <i class="fas fa-envelope"></i>
                                    <div>
                                        <small>Email</small>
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
                                        <small>Address</small>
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
