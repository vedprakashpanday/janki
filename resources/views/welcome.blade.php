@extends('layout.frontend-app')

@php
    $seoBundle = app(\App\Services\SeoConfigService::class)->getBundle();
    $seoCfg = $seoBundle['settings'];
    $homeTitle = $seoCfg['home_title'];
    $homeMetaDesc =
        'Buy RERA APPLIED residential plots & luxury villas at Janki Villa, Darbhanga & Madhubani by ' .
        ($company->name ?? 'Amitabh Builders & Developers Pvt. Ltd.') .
        '. Starting ' .
        ($stats['starting_price'] ?? '₹12L') .
        ' with flexible ' .
        ($stats['emi_range_text'] ?? '12–60 mo') .
        ' EMI plans & live layout maps.';
    $homeOgImg = file_exists(public_path('uploads/3rd-img.jpeg'))
        ? asset('uploads/3rd-img.jpeg')
        : asset('uploads/harihomes1-logo.png');

    $faqItems = [
        [
            'q' => 'Is ' . ($company->name ?? 'Amitabh Builders & Developers Pvt. Ltd.') . ' RERA APPLIED?',
            'a' =>
                'Yes, our company is RERA APPLIED' .
                (!empty($company->iso_no) ? ' and ISO ' . $company->iso_no . ' certified' : '') .
                ' (CIN: ' .
                ($company->cin_no ?? 'U43299BR2024PTC072712') .
                '). Buyers can inspect clear title documents and layout maps directly before booking.',
        ],
        [
            'q' => 'Where are Janki Villa residential plots located in Darbhanga?',
            'a' =>
                'Our developments are located in prime growth zones of Darbhanga and Madhubani near NH-27, Kakarghati Chowk, Bhuskaul, Kharthua, and within ~2 km of Darbhanga Airport.',
        ],
        [
            'q' => 'What EMI plans are available for plots and villas?',
            'a' =>
                'We offer flexible active EMI tenures (' .
                ($stats['emi_range_text'] ?? '12–60 mo') .
                ') with multiple downpayment options. Use the live Plot Cost & EMI Calculator on this page to compare plans instantly.',
        ],
        [
            'q' => 'How can I check live available plots and book a free site visit?',
            'a' =>
                'Click Map on any project card above (or use the Projects menu) to open the interactive layout map. To schedule a free site visit, call ' .
                ($company->phone ?? '9060218-222/333/666') .
                ' or WhatsApp ' .
                ($company->whatsapp_display ?? '+91 94724 67007') .
                '.',
        ],
    ];

    $websiteSchema = [
        '@context' => 'https://schema.org',
        '@type' => 'WebSite',
        'name' => ($company->name ?? 'Amitabh Builders & Developers') . ' — Janki Villa',
        'alternateName' => 'Janki Villa',
        'url' => url('/'),
        'inLanguage' => 'en-IN',
    ];

    $localBusinessSchema = [
        '@context' => 'https://schema.org',
        '@type' => 'RealEstateAgent',
        'name' => 'Janki Villa — ' . ($company->name ?? 'Amitabh Builders & Developers Pvt. Ltd.'),
        'url' => url('/'),
        'image' => $homeOgImg,
        'telephone' => $company->phone_tel ?? '+919472467007',
        'email' => $company->email ?? 'abdeveloperspl@gmail.com',
        'priceRange' => ($stats['starting_price'] ?? '₹12L') . ' onwards',
        'address' => [
            '@type' => 'PostalAddress',
            'streetAddress' =>
                $company->address ?? '1st Floor, Pappu Yadav Building, South of NH-27, Kakarghati Chowk, Bhuskaul',
            'addressLocality' => $company->district ?? 'Darbhanga',
            'addressRegion' => $company->state ?? 'Bihar',
            'postalCode' => '846007',
            'addressCountry' => 'IN',
        ],
        'geo' => [
            '@type' => 'GeoCoordinates',
            'latitude' => $company->latitude ?? 26.18857598,
            'longitude' => $company->longitude ?? 85.95333639,
        ],
        'areaServed' => $seoBundle['area_names'] ?? ['Darbhanga', 'Kharthua', 'Madhubani', 'Saharsa', 'Bihar'],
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

@section('title', $homeTitle)
@section('meta_description', $homeMetaDesc)
@section('canonical_url', url('/'))
@section('og_type', 'website')
@section('og_image', $homeOgImg)

@push('schema')
    <script type="application/ld+json">{!! json_encode($websiteSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
    <script type="application/ld+json">{!! json_encode($localBusinessSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
    <script type="application/ld+json">{!! json_encode($faqSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
@endpush

@push('styles')
    <style>
        :root {
            --gold: #B8913A;
            --gold-light: #D4AC5A;
            --gold-pale: #F0E4C8;
            --navy: #0D1B2A;
            --navy-mid: #1B2F42;
            --cream: #F5F2ED;
            --cream-dark: #EDE8DF;
            --text: #1A1610;
            --text-mid: #4A4038;
            --text-muted: #8A7D6E;
            --serif: 'Cormorant Garamond', Georgia, serif;
            --sans: 'DM Sans', sans-serif;
        }

        html,
        body {
            width: 100%;
            max-width: 100vw;
            overflow-x: clip;
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        *,
        *::before,
        *::after {
            box-sizing: inherit;
        }

        body {
            font-family: var(--sans);
            background: var(--cream);
            color: var(--text);
        }

        /* ── HERO CINEMATIC ─────────────────────────────────── */
        .hero-new {
            min-height: 96vh;
            position: relative;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            margin-top: -75px;
            padding-top: 75px;
        }

        .hero-bg-slider {
            position: absolute;
            inset: 0;
            z-index: 0;
        }

        .hero-slide {
            position: absolute;
            inset: 0;
            background-size: cover;
            background-position: center;
            opacity: 0;
            transition: opacity 1.2s ease;
        }

        .hero-slide.active {
            opacity: 1;
        }

        .hero-slide:nth-child(1) {
            background-image: url('https://images.unsplash.com/photo-1564013799919-ab600027ffc6?w=1600&q=80');
        }

        .hero-slide:nth-child(2) {
            background-image: url('https://images.unsplash.com/photo-1582407947304-fd86f028f716?w=1600&q=80');
        }

        .hero-slide:nth-child(3) {
            background-image: url('https://images.unsplash.com/photo-1600596542815-ffad4c1539a9?w=1600&q=80');
        }

        .hero-slide:nth-child(4) {
            background-image: url('https://images.unsplash.com/photo-1570129477492-45c003edd2be?w=1600&q=80');
        }

        .hero-overlay {
            position: absolute;
            inset: 0;
            z-index: 1;
            background: linear-gradient(160deg, rgba(13, 27, 42, 0.86) 0%, rgba(13, 27, 42, 0.66) 45%, rgba(13, 27, 42, 0.92) 100%);
        }

        .hero-overlay::after {
            content: '';
            position: absolute;
            inset: 0;
            pointer-events: none;
            background-image: linear-gradient(rgba(184, 145, 58, 0.06) 1px, transparent 1px), linear-gradient(90deg, rgba(184, 145, 58, 0.06) 1px, transparent 1px);
            background-size: 80px 80px;
        }

        .hero-inner {
            position: relative;
            z-index: 2;
            padding: 36px 56px;
            display: grid;
            grid-template-columns: 1fr 420px;
            gap: 54px;
            align-items: center;
            max-width: 1400px;
            margin: 0 auto;
            width: 100%;
        }

        .hero-text {
            padding-bottom: 10px;
        }

        .hero-eyebrow-new {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 20px;
            animation: slideRight 0.8s ease both;
        }

        .hero-eyebrow-new .line {
            width: 36px;
            height: 1.5px;
            background: var(--gold);
            flex-shrink: 0;
        }

        .hero-eyebrow-new span {
            font-size: 11px;
            font-weight: 600;
            letter-spacing: 2.5px;
            text-transform: uppercase;
            color: var(--gold-light);
        }

        .hero-h1 {
            font-family: var(--serif);
            font-size: clamp(34px, 5.2vw, 70px);
            font-weight: 400;
            color: #fff;
            line-height: 1.05;
            letter-spacing: -0.8px;
            margin-bottom: 20px;
            animation: slideRight 0.8s ease 0.1s both;
        }

        .hero-h1 em {
            color: var(--gold-light);
            font-style: italic;
        }

        .hero-desc-new {
            font-size: clamp(13.5px, 1.4vw, 15px);
            color: rgba(255, 255, 255, 0.72);
            line-height: 1.75;
            max-width: 530px;
            margin-bottom: 30px;
            animation: slideRight 0.8s ease 0.2s both;
        }

        .hero-actions-new {
            display: flex;
            gap: 14px;
            flex-wrap: wrap;
            animation: slideRight 0.8s ease 0.3s both;
        }

        .btn-primary-hero {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            background: var(--gold);
            color: var(--navy);
            padding: 14px 30px;
            border-radius: 5px;
            font-size: 12px;
            font-weight: 700;
            letter-spacing: 1.8px;
            text-transform: uppercase;
            text-decoration: none;
            transition: all 0.25s;
            border: 2px solid var(--gold);
            cursor: pointer;
        }

        .btn-primary-hero:hover {
            background: transparent;
            color: var(--gold-light);
        }

        .btn-ghost-hero {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            background: transparent;
            color: rgba(255, 255, 255, 0.88);
            padding: 14px 30px;
            border-radius: 5px;
            font-size: 12px;
            font-weight: 600;
            letter-spacing: 1.8px;
            text-transform: uppercase;
            text-decoration: none;
            border: 2px solid rgba(255, 255, 255, 0.28);
            transition: all 0.25s;
            cursor: pointer;
        }

        .btn-ghost-hero:hover {
            border-color: var(--gold);
            color: var(--gold-light);
        }

        /* Mobile Quick Shortcuts (Visible <=1024px) */
        .mobile-hero-shortcuts {
            display: none;
            grid-template-columns: repeat(3, 1fr);
            gap: 8px;
            margin-top: 18px;
        }

        .mh-shortcut-btn {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 4px;
            padding: 10px 6px;
            border-radius: 8px;
            background: rgba(255, 255, 255, 0.1);
            border: 1px solid rgba(212, 172, 90, 0.35);
            color: #ffffff;
            text-decoration: none;
            font-size: 11px;
            font-weight: 600;
            backdrop-filter: blur(8px);
        }

        .mh-shortcut-btn i {
            color: var(--gold-light);
            font-size: 14px;
        }

        .hero-stats-bar {
            display: flex;
            gap: 34px;
            margin-top: 40px;
            padding-top: 24px;
            border-top: 1px solid rgba(255, 255, 255, 0.14);
            animation: slideRight 0.8s ease 0.4s both;
            flex-wrap: wrap;
        }

        .hstat-num {
            font-family: var(--serif);
            font-size: clamp(26px, 3vw, 36px);
            color: var(--gold-light);
            line-height: 1;
            font-weight: 600;
        }

        .hstat-label {
            font-size: 10.5px;
            color: rgba(255, 255, 255, 0.56);
            letter-spacing: 0.9px;
            text-transform: uppercase;
            margin-top: 4px;
            display: block;
        }

        /* Right Panel - Search */
        .hero-panel-new {
            animation: slideUp 0.8s ease 0.3s both;
        }

        .hero-search-card {
            background: rgba(255, 255, 255, 0.97);
            border-radius: 12px;
            padding: 28px;
            box-shadow: 0 30px 80px rgba(0, 0, 0, 0.4);
            margin-bottom: 16px;
            width: 100%;
        }

        .hsc-title {
            font-family: var(--serif);
            font-size: 22px;
            color: var(--navy);
            margin-bottom: 18px;
            font-weight: 600;
        }

        .hsc-tabs {
            display: flex;
            background: #f5f2ed;
            border-radius: 6px;
            padding: 4px;
            margin-bottom: 18px;
            width: 100%;
        }

        .hsc-tab {
            flex: 1;
            padding: 9px 0;
            text-align: center;
            font-size: 11.5px;
            font-weight: 600;
            letter-spacing: 0.9px;
            text-transform: uppercase;
            color: var(--text-muted);
            border-radius: 4px;
            border: none;
            background: none;
            transition: 0.2s;
            cursor: pointer;
        }

        .hsc-tab.active {
            background: var(--navy);
            color: var(--gold-light);
        }

        .hsc-field label {
            display: block;
            font-size: 10px;
            font-weight: 700;
            letter-spacing: 1.4px;
            text-transform: uppercase;
            color: var(--text-muted);
            margin-bottom: 6px;
        }

        .hsc-field select {
            width: 100%;
            padding: 12px 14px;
            border: 1.5px solid #e8e2d8;
            border-radius: 6px;
            font-family: var(--sans);
            font-size: 13px;
            color: var(--navy);
            background: #fafafa;
            outline: none;
            margin-bottom: 14px;
        }

        .hsc-grid2 {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 12px;
        }

        .btn-search-card {
            width: 100%;
            background: var(--gold);
            color: var(--navy);
            border: none;
            padding: 14px;
            border-radius: 6px;
            font-size: 12px;
            font-weight: 700;
            letter-spacing: 1.8px;
            text-transform: uppercase;
            transition: 0.2s;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            margin-top: 4px;
            cursor: pointer;
        }

        .btn-search-card:hover {
            background: var(--gold-light);
        }

        .hero-avail-tag {
            background: rgba(255, 255, 255, 0.12);
            backdrop-filter: blur(18px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            border-radius: 10px;
            padding: 14px 16px;
            display: flex;
            align-items: center;
            gap: 12px;
            width: 100%;
        }

        .avail-text {
            font-size: 12px;
            color: rgba(255, 255, 255, 0.88);
            line-height: 1.45;
        }

        .avail-text strong {
            display: block;
            color: var(--gold-light);
            font-size: 12.5px;
            margin-bottom: 2px;
        }

        .avail-dot {
            width: 10px;
            height: 10px;
            border-radius: 50%;
            background: #27AE60;
            box-shadow: 0 0 0 3px rgba(39, 174, 96, 0.25);
            animation: pulse 2s ease infinite;
            flex-shrink: 0;
        }

        .hero-slide-dots {
            position: absolute;
            bottom: 22px;
            left: 56px;
            z-index: 3;
            display: flex;
            gap: 8px;
        }

        .slide-dot {
            width: 24px;
            height: 3px;
            background: rgba(255, 255, 255, 0.3);
            border-radius: 2px;
            cursor: pointer;
            transition: 0.3s;
        }

        .slide-dot.active {
            background: var(--gold);
            width: 40px;
        }

        /* ── TRUST BAR ──────────────────────────────────────── */
        .trust-bar {
            background: var(--gold);
            padding: 0 48px;
            display: flex;
            justify-content: space-between;
            align-items: stretch;
            overflow: hidden;
        }

        .trust-item-new {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            padding: 18px 8px;
            flex: 1;
            font-size: 11.5px;
            font-weight: 700;
            color: var(--navy);
            letter-spacing: 0.9px;
            text-transform: uppercase;
            position: relative;
            text-align: center;
        }

        .trust-item-new:not(:last-child)::after {
            content: '';
            position: absolute;
            right: 0;
            top: 20%;
            height: 60%;
            width: 1px;
            background: rgba(13, 27, 42, 0.16);
        }

        /* ── STATS SECTION ──────────────────────────────────── */
        .stats-section {
            background: var(--navy);
            padding: 64px 48px;
            display: grid;
            grid-template-columns: repeat(4, 1fr);
        }

        .stat-block {
            text-align: center;
            padding: 20px 14px;
            position: relative;
        }

        .stat-block:not(:last-child)::after {
            content: '';
            position: absolute;
            right: 0;
            top: 20%;
            height: 60%;
            width: 1px;
            background: rgba(255, 255, 255, 0.08);
        }

        .stat-big {
            font-family: var(--serif);
            font-size: clamp(32px, 4.4vw, 56px);
            color: var(--gold-light);
            line-height: 1;
            font-weight: 600;
        }

        .stat-unit {
            font-size: clamp(16px, 2vw, 25px);
            color: var(--gold);
        }

        .stat-label-big {
            font-size: 11px;
            color: rgba(255, 255, 255, 0.5);
            letter-spacing: 1.6px;
            text-transform: uppercase;
            margin-top: 8px;
        }

        /* ── GENERAL SECTION STYLES ─────────────────────────── */
        section {
            padding: 78px 52px;
            max-width: 100%;
            overflow: hidden;
        }

        .sec-tag {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            font-size: 11px;
            font-weight: 600;
            letter-spacing: 2.8px;
            text-transform: uppercase;
            color: var(--gold);
            margin-bottom: 10px;
        }

        .sec-tag::before {
            content: '';
            width: 28px;
            height: 1.5px;
            background: var(--gold);
        }

        .sec-h2 {
            font-family: var(--serif);
            font-size: clamp(30px, 3.8vw, 46px);
            color: var(--navy);
            font-weight: 500;
            line-height: 1.12;
            letter-spacing: -0.4px;
        }

        .sec-h2 em {
            color: var(--gold);
            font-style: italic;
        }

        /* ── FEATURED PROPERTIES ────────────────────────────── */
        .featured-section {
            background: var(--cream);
        }

        .section-head {
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
            margin-bottom: 38px;
            flex-wrap: wrap;
            gap: 16px;
        }

        .prop-grid-new {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 22px;
            align-items: stretch;
        }

        .pcard-new {
            background: #fff;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.06);
            transition: 0.3s ease;
            display: flex;
            flex-direction: column;
        }

        .pcard-new:hover {
            transform: translateY(-5px);
            box-shadow: 0 18px 42px rgba(0, 0, 0, 0.11);
        }

        .pcard-img {
            position: relative;
            overflow: hidden;
            background: var(--navy-mid);
            height: 220px;
        }

        .pcard-img img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: 0.6s ease;
            display: block;
        }

        .pcard-new:hover .pcard-img img {
            transform: scale(1.06);
        }

        .pcard-img-overlay {
            position: absolute;
            inset: 0;
            background: linear-gradient(to top, rgba(13, 27, 42, 0.88) 0%, transparent 58%);
        }

        .pcard-badge {
            position: absolute;
            top: 12px;
            left: 12px;
            background: var(--navy);
            color: var(--gold-light);
            font-size: 9px;
            font-weight: 700;
            letter-spacing: 1.4px;
            text-transform: uppercase;
            padding: 5px 10px;
            border-radius: 4px;
        }

        .pcard-status {
            position: absolute;
            top: 12px;
            right: 12px;
            font-size: 9px;
            font-weight: 700;
            letter-spacing: 0.9px;
            text-transform: uppercase;
            padding: 5px 10px;
            border-radius: 4px;
            color: #fff;
        }

        .pcard-status.hot {
            background: #e74c3c;
        }

        .pcard-status.new {
            background: #2ecc71;
        }

        .pcard-status.limited {
            background: #e67e22;
        }

        .pcard-img-bottom {
            position: absolute;
            bottom: 12px;
            left: 14px;
            right: 14px;
        }

        .pcard-price-over {
            font-family: var(--serif);
            font-size: 21px;
            color: #fff;
            font-weight: 600;
            line-height: 1.2;
        }

        .pcard-price-over small {
            font-family: var(--sans);
            font-size: 11px;
            color: rgba(255, 255, 255, 0.82);
            display: block;
            font-weight: 400;
            margin-top: 2px;
        }

        .pcard-body {
            padding: 18px 20px;
            display: flex;
            flex-direction: column;
            flex: 1;
        }

        .pcard-title {
            font-family: var(--serif);
            font-size: 22px;
            color: var(--navy);
            margin-bottom: 4px;
            font-weight: 600;
        }

        .pcard-cat-line {
            font-size: 11.5px;
            color: var(--gold);
            font-weight: 600;
            margin-bottom: 6px;
        }

        .pcard-location-row {
            display: flex;
            align-items: center;
            gap: 6px;
            font-size: 12px;
            color: var(--text-muted);
            margin-bottom: 14px;
        }

        .pcard-specs-row {
            display: flex;
            border: 1px solid #ede8df;
            border-radius: 8px;
            overflow: hidden;
            margin-bottom: 14px;
        }

        .pspec-item {
            flex: 1;
            text-align: center;
            padding: 9px 4px;
            position: relative;
        }

        .pspec-item:not(:last-child)::after {
            content: '';
            position: absolute;
            right: 0;
            top: 20%;
            height: 60%;
            width: 1px;
            background: #ede8df;
        }

        .pspec-val {
            font-size: 13px;
            font-weight: 700;
            color: var(--navy);
        }

        .pspec-key {
            font-size: 9.5px;
            color: var(--text-muted);
            letter-spacing: 0.4px;
            margin-top: 2px;
            text-transform: uppercase;
        }

        .pcard-footer-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            margin-top: auto;
            flex-wrap: wrap;
        }

        .pcard-emi-tag {
            font-size: 11px;
            background: rgba(184, 145, 58, 0.12);
            color: var(--gold);
            padding: 5px 10px;
            border-radius: 4px;
            font-weight: 600;
        }

        .pcard-btn-group {
            display: flex;
            gap: 6px;
        }

        .btn-map-view {
            background: transparent;
            color: var(--navy);
            border: 1px solid var(--navy);
            padding: 8px 12px;
            border-radius: 5px;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            text-decoration: none;
            transition: 0.2s;
        }

        .btn-map-view:hover {
            background: var(--gold);
            border-color: var(--gold);
            color: var(--navy);
        }

        .btn-book-now {
            background: var(--navy);
            color: var(--gold-light);
            padding: 9px 14px;
            border-radius: 5px;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            text-decoration: none;
            transition: 0.2s;
        }

        .btn-book-now:hover {
            background: #1B2F42;
            color: #fff;
        }

        /* ── FLEXIBLE EMI PLANS & CALCULATOR ────────────────── */
        .emi-section {
            background: #ffffff;
            border-top: 1px solid rgba(184, 145, 58, 0.15);
            border-bottom: 1px solid rgba(184, 145, 58, 0.15);
        }

        .emi-plan-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 16px;
            margin-bottom: 34px;
        }

        .emi-plan-card {
            background: var(--cream);
            border: 1px solid rgba(184, 145, 58, 0.25);
            border-top: 3.5px solid var(--gold);
            border-radius: 10px;
            padding: 18px;
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }

        .emi-plan-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 12px 26px rgba(13, 27, 42, 0.08);
        }

        .epc-tenure {
            font-family: var(--serif);
            font-size: 27px;
            font-weight: 700;
            color: var(--navy);
            line-height: 1.1;
            margin-bottom: 3px;
        }

        .epc-name {
            font-size: 11.5px;
            font-weight: 700;
            color: var(--gold);
            text-transform: uppercase;
            letter-spacing: 0.8px;
            margin-bottom: 10px;
        }

        .epc-meta {
            font-size: 12.5px;
            color: var(--text-mid);
            display: flex;
            flex-direction: column;
            gap: 5px;
        }

        .epc-meta i {
            color: var(--gold);
            width: 16px;
        }

        .calc-box {
            background: var(--navy);
            color: #ffffff;
            border-radius: 14px;
            padding: 30px;
            box-shadow: 0 20px 50px rgba(13, 27, 42, 0.16);
        }

        .calc-grid {
            display: grid;
            grid-template-columns: 1.35fr 1fr;
            gap: 28px;
            align-items: start;
        }

        .calc-label {
            display: block;
            font-size: 10.5px;
            font-weight: 700;
            letter-spacing: 1.2px;
            text-transform: uppercase;
            color: var(--gold-light);
            margin-bottom: 6px;
        }

        .calc-select {
            width: 100%;
            padding: 11px 13px;
            border-radius: 7px;
            border: 1px solid rgba(255, 255, 255, 0.2);
            background: rgba(255, 255, 255, 0.08);
            color: #ffffff;
            font-size: 13px;
            outline: none;
        }

        .calc-select option {
            color: var(--navy);
            background: #ffffff;
        }

        .calc-select:focus {
            border-color: var(--gold);
        }

        .calc-charge-chip {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            background: rgba(255, 255, 255, 0.08);
            border: 1px solid rgba(212, 172, 90, 0.35);
            border-radius: 50px;
            padding: 5px 12px;
            font-size: 11.5px;
            color: #f8fafc;
            cursor: pointer;
            user-select: none;
        }

        .calc-result-card {
            background: rgba(255, 255, 255, 0.06);
            border: 1px solid rgba(212, 172, 90, 0.35);
            border-radius: 12px;
            padding: 22px;
        }

        .calc-emi-big {
            font-family: var(--serif);
            font-size: clamp(34px, 4vw, 42px);
            font-weight: 700;
            color: var(--gold-light);
            line-height: 1.05;
        }

        .calc-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 10px;
            padding: 7px 0;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            font-size: 13px;
        }

        .calc-row:last-of-type {
            border-bottom: none;
        }

        .calc-row span:first-child {
            color: rgba(255, 255, 255, 0.68);
        }

        .calc-row strong {
            color: #ffffff;
            text-align: right;
        }

        /* ── PLOT SHOWCASE ─────────────────────────────────── */
        .plot-showcase {
            background: var(--navy);
            position: relative;
        }

        .plot-showcase::before {
            content: '';
            position: absolute;
            inset: 0;
            background-image: linear-gradient(rgba(184, 145, 58, 0.04) 1px, transparent 1px), linear-gradient(90deg, rgba(184, 145, 58, 0.04) 1px, transparent 1px);
            background-size: 60px 60px;
        }

        .plot-inner {
            position: relative;
            z-index: 1;
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 64px;
            align-items: center;
        }

        .plot-sec-tag {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            font-size: 11px;
            font-weight: 600;
            letter-spacing: 2.8px;
            text-transform: uppercase;
            color: var(--gold-light);
            margin-bottom: 12px;
        }

        .plot-sec-tag::before {
            content: '';
            width: 28px;
            height: 1.5px;
            background: var(--gold);
        }

        .plot-h2 {
            font-family: var(--serif);
            font-size: clamp(30px, 4vw, 50px);
            color: #fff;
            line-height: 1.08;
            margin-bottom: 20px;
        }

        .plot-h2 em {
            color: var(--gold-light);
            font-style: italic;
        }

        .plot-desc {
            font-size: 14.5px;
            color: rgba(255, 255, 255, 0.65);
            line-height: 1.75;
            margin-bottom: 28px;
        }

        .plot-features-list {
            list-style: none;
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 14px;
            margin-bottom: 28px;
            padding: 0;
        }

        .plot-features-list li {
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 13px;
            color: rgba(255, 255, 255, 0.82);
        }

        .pfl-dot {
            width: 22px;
            height: 22px;
            border-radius: 50%;
            background: rgba(184, 145, 58, 0.16);
            border: 1px solid rgba(184, 145, 58, 0.45);
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            font-size: 10px;
        }

        .plot-visual-wrap {
            position: relative;
        }

        .plot-img-main {
            width: 100%;
            height: 390px;
            object-fit: cover;
            border-radius: 12px;
            display: block;
        }

        .plot-badge-floating {
            position: absolute;
            top: 16px;
            right: -12px;
            background: var(--gold);
            color: var(--navy);
            padding: 12px 18px;
            border-radius: 8px;
            text-align: center;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.3);
        }

        .pbf-big {
            font-family: var(--serif);
            font-size: 26px;
            font-weight: 700;
            display: block;
            line-height: 1;
        }

        .pbf-small {
            font-size: 10px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.9px;
        }

        /* ── AMENITIES ─────────────────────────────────────── */
        .amenities-section {
            background: var(--cream-dark);
        }

        .amenities-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 20px;
            margin-top: 44px;
        }

        .am-card {
            background: #fff;
            border-radius: 12px;
            padding: 30px 22px;
            text-align: center;
            border: 1px solid rgba(184, 145, 58, 0.12);
            transition: 0.3s;
            position: relative;
            overflow: hidden;
        }

        .am-card::before {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            right: 0;
            height: 3px;
            background: var(--gold);
            transform: scaleX(0);
            transition: 0.3s;
        }

        .am-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 18px 42px rgba(0, 0, 0, 0.08);
        }

        .am-card:hover::before {
            transform: scaleX(1);
        }

        .am-icon-wrap {
            width: 66px;
            height: 66px;
            background: rgba(184, 145, 58, 0.1);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 18px;
        }

        .am-title {
            font-family: var(--serif);
            font-size: 19px;
            color: var(--navy);
            margin-bottom: 8px;
            font-weight: 600;
        }

        .am-desc {
            font-size: 13px;
            color: var(--text-muted);
            line-height: 1.6;
        }

        /* ── LATEST BLOGS / SITE UPDATES STRIP ─────────────── */
        .latest-blogs-section {
            background: var(--cream);
            border-bottom: 1px solid rgba(184, 145, 58, 0.16);
        }

        .lb-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 22px;
        }

        .lb-card {
            background: #ffffff;
            border: 1px solid rgba(184, 145, 58, 0.18);
            border-radius: 12px;
            overflow: hidden;
            display: flex;
            flex-direction: column;
            transition: transform 0.25s ease, box-shadow 0.25s ease;
        }

        .lb-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 14px 32px rgba(13, 27, 42, 0.09);
        }

        .lb-thumb-wrap {
            position: relative;
            display: block;
            aspect-ratio: 16 / 10;
            background: var(--navy-mid);
            overflow: hidden;
        }

        .lb-thumb {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
        }

        .lb-date-pill {
            position: absolute;
            top: 10px;
            left: 10px;
            background: rgba(13, 27, 42, 0.88);
            color: var(--gold-light);
            font-size: 10.5px;
            font-weight: 600;
            padding: 4px 9px;
            border-radius: 5px;
        }

        .lb-vid-pill {
            position: absolute;
            bottom: 10px;
            right: 10px;
            background: rgba(13, 27, 42, 0.88);
            color: #fff;
            font-size: 10.5px;
            font-weight: 600;
            padding: 3px 9px;
            border-radius: 999px;
        }

        .lb-body {
            padding: 18px;
            display: flex;
            flex-direction: column;
            flex: 1;
        }

        .lb-branch {
            font-size: 10.5px;
            text-transform: uppercase;
            letter-spacing: 1px;
            color: var(--gold);
            font-weight: 700;
            margin-bottom: 6px;
        }

        .lb-title {
            font-family: var(--serif);
            font-size: 21px;
            font-weight: 600;
            color: var(--navy);
            line-height: 1.24;
            margin-bottom: 8px;
        }

        .lb-title a {
            color: inherit;
            text-decoration: none;
        }

        .lb-title a:hover {
            color: var(--gold);
        }

        .lb-excerpt {
            font-size: 13px;
            color: var(--text-mid);
            line-height: 1.6;
            margin-bottom: 14px;
            flex: 1;
        }

        .lb-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 8px;
            border-top: 1px solid #f0ebe0;
            padding-top: 10px;
            font-size: 12px;
        }

        .lb-read-link {
            color: var(--navy);
            font-weight: 700;
            text-decoration: none;
            font-size: 11.5px;
            text-transform: uppercase;
            letter-spacing: 0.6px;
        }

        .lb-read-link:hover {
            color: var(--gold);
        }

        /* ── CTA BAND ──────────────────────────────────────── */
        .cta-band {
            background: var(--gold);
            padding: 48px 52px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 30px;
        }

        .cta-band-h2 {
            font-family: var(--serif);
            font-size: clamp(28px, 3.6vw, 38px);
            font-weight: 600;
            line-height: 1.15;
            margin-bottom: 6px;
        }

        .cta-band-sub {
            font-size: 14px;
            margin: 0;
        }

        .cta-band-actions {
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
        }

        .btn-cta-dark {
            background: var(--navy);
            color: var(--gold-light);
            padding: 14px 28px;
            border-radius: 5px;
            font-size: 12px;
            font-weight: 700;
            text-transform: uppercase;
            text-decoration: none;
            transition: 0.25s;
        }

        .btn-cta-outline {
            background: transparent;
            color: var(--navy);
            padding: 14px 28px;
            border-radius: 5px;
            font-size: 12px;
            font-weight: 700;
            text-transform: uppercase;
            text-decoration: none;
            border: 2px solid rgba(13, 27, 42, 0.35);
            transition: 0.25s;
        }

        /* ── FAQ SECTION ───────────────────────────────────── */
        .faq-section {
            background: #faf9f6;
            border-bottom: 1px solid rgba(184, 145, 58, 0.14);
        }

        .home-faq-wrap {
            max-width: 900px;
            margin: 0 auto;
        }

        .home-faq-item {
            border: 1px solid #e6dfd2;
            border-radius: 10px;
            padding: 14px 18px;
            background: #ffffff;
        }

        .home-faq-item summary {
            font-weight: 600;
            color: var(--navy);
            font-size: 14.5px;
            cursor: pointer;
            list-style: none;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
        }

        .home-faq-item summary::-webkit-details-marker {
            display: none;
        }

        .home-faq-item summary::after {
            content: '+';
            color: var(--gold);
            font-size: 19px;
            font-weight: 700;
            flex-shrink: 0;
        }

        .home-faq-item[open] summary::after {
            content: '−';
        }

        .home-faq-item p {
            margin: 8px 0 0;
            font-size: 13.8px;
            color: var(--text-mid);
            line-height: 1.65;
        }

        /* ── CONTACT SECTION ───────────────────────────────── */
        .contact-new {
            background: #fff;
        }

        .contact-new-grid {
            display: grid;
            grid-template-columns: 1fr 1.25fr;
            gap: 48px;
            align-items: start;
            margin-top: 38px;
        }

        .cinfo-point {
            display: flex;
            align-items: flex-start;
            gap: 16px;
            margin-bottom: 24px;
        }

        .cinfo-icon-new {
            width: 46px;
            height: 46px;
            background: rgba(184, 145, 58, 0.1);
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }

        .cinfo-title {
            font-size: 13px;
            font-weight: 700;
            color: var(--navy);
            margin-bottom: 4px;
        }

        .cinfo-val {
            font-size: 13.8px;
            color: var(--text-mid);
            line-height: 1.6;
            overflow-wrap: anywhere;
        }

        .cinfo-val a {
            color: var(--navy);
            text-decoration: none;
            font-weight: 600;
        }

        .cinfo-val a:hover {
            color: var(--gold);
        }

        .contact-form-new {
            background: #fff;
            border-radius: 12px;
            border: 1px solid #e8e2d8;
            padding: 36px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.04);
        }

        .cform-title {
            font-family: var(--serif);
            font-size: clamp(26px, 3vw, 32px);
            color: var(--navy);
            margin-bottom: 8px;
            line-height: 1.2;
        }

        .cform-title em {
            font-style: italic;
            color: var(--gold);
        }

        .cform-sub {
            font-size: 13.8px;
            color: var(--text-muted);
            margin-bottom: 24px;
        }

        .cform-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 14px;
        }

        .cform-group {
            margin-bottom: 16px;
            width: 100%;
        }

        .cform-group label {
            display: block;
            font-size: 10px;
            font-weight: 700;
            letter-spacing: 1.4px;
            text-transform: uppercase;
            color: var(--text-muted);
            margin-bottom: 6px;
        }

        .cform-group input,
        .cform-group select,
        .cform-group textarea {
            width: 100%;
            padding: 12px 14px;
            border: 1.5px solid #e8e2d8;
            border-radius: 7px;
            background: #fafafa;
            font-family: var(--sans);
            font-size: 14px;
            outline: none;
        }

        .cform-group input:focus,
        .cform-group select:focus,
        .cform-group textarea:focus {
            border-color: var(--gold);
            background: #fff;
        }

        .btn-submit-new {
            width: 100%;
            background: var(--navy);
            color: var(--gold-light);
            border: none;
            padding: 15px;
            border-radius: 7px;
            font-size: 12px;
            font-weight: 700;
            letter-spacing: 1px;
            text-transform: uppercase;
            cursor: pointer;
            transition: 0.2s;
        }

        .btn-submit-new:hover {
            background: #1B2F42;
        }

        @keyframes slideRight {
            from {
                opacity: 0;
                transform: translateX(-24px);
            }

            to {
                opacity: 1;
                transform: translateX(0);
            }
        }

        @keyframes slideUp {
            from {
                opacity: 0;
                transform: translateY(24px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @keyframes pulse {

            0%,
            100% {
                box-shadow: 0 0 0 3px rgba(39, 174, 96, 0.25);
            }

            50% {
                box-shadow: 0 0 0 8px rgba(39, 174, 96, 0.08);
            }
        }

        .reveal {
            opacity: 0;
            transform: translateY(24px);
            transition: opacity 0.65s ease, transform 0.65s ease;
        }

        .reveal.visible {
            opacity: 1;
            transform: translateY(0);
        }

        /* ================= RESPONSIVE ================= */
        @media (max-width: 1024px) {
            section {
                padding: 64px 28px;
            }

            .hero-inner {
                grid-template-columns: 1fr;
                padding: 28px 28px 54px;
            }

            .hero-panel-new {
                display: none;
            }

            .mobile-hero-shortcuts {
                display: grid;
            }

            .stats-section,
            .prop-grid-new,
            .amenities-grid,
            .lb-grid {
                grid-template-columns: 1fr 1fr;
            }

            .plot-inner,
            .contact-new-grid,
            .calc-grid {
                grid-template-columns: 1fr;
                gap: 32px;
            }
        }

        @media (max-width: 767.98px) {
            section {
                padding: 46px 14px;
            }

            .hero-new {
                min-height: auto;
                padding-top: 96px;
                padding-bottom: 44px;
            }

            .hero-inner {
                padding: 12px 14px 24px;
            }

            .hero-eyebrow-new {
                margin-bottom: 12px;
                gap: 8px;
            }

            .hero-eyebrow-new .line {
                width: 24px;
            }

            .hero-eyebrow-new span {
                font-size: 10px;
                letter-spacing: 1.5px;
            }

            .hero-desc-new {
                margin-bottom: 20px;
                line-height: 1.62;
            }

            .hero-stats-bar {
                display: grid;
                grid-template-columns: repeat(2, 1fr);
                gap: 14px 12px;
                margin-top: 24px;
                padding-top: 18px;
                text-align: center;
            }

            .trust-bar {
                padding: 8px 10px;
                flex-wrap: wrap;
                gap: 4px;
            }

            .trust-item-new {
                flex: 1 1 46%;
                padding: 10px 6px;
                font-size: 10.5px;
                justify-content: flex-start;
                text-align: left;
            }

            .trust-item-new:not(:last-child)::after {
                display: none;
            }

            .stats-section {
                padding: 42px 12px;
                grid-template-columns: repeat(2, 1fr);
                gap: 12px;
            }

            .stat-block {
                padding: 12px 6px;
            }

            .stat-block:not(:last-child)::after {
                display: none;
            }

            .prop-grid-new,
            .lb-grid {
                grid-template-columns: 1fr;
                gap: 16px;
            }

            .pcard-body,
            .lb-body {
                padding: 15px 14px;
            }

            .plot-features-list {
                grid-template-columns: 1fr;
                gap: 10px;
            }

            .plot-img-main {
                height: 270px;
            }

            .plot-badge-floating {
                top: 12px;
                right: 12px;
                padding: 9px 13px;
            }

            .amenities-grid {
                grid-template-columns: repeat(2, 1fr);
                gap: 12px;
                margin-top: 28px;
            }

            .am-card {
                padding: 20px 12px;
            }

            .am-icon-wrap {
                width: 52px;
                height: 52px;
                margin-bottom: 12px;
            }

            .cta-band {
                flex-direction: column;
                text-align: center;
                padding: 36px 16px;
                gap: 18px;
            }

            .cta-band-actions {
                justify-content: center;
                width: 100%;
            }

            .btn-cta-dark,
            .btn-cta-outline {
                flex: 1 1 140px;
                padding: 13px 16px;
            }

            .calc-box {
                padding: 20px 14px;
            }

            .calc-result-card {
                padding: 18px 14px;
            }

            .contact-form-new {
                padding: 22px 14px;
            }

            .cform-row {
                grid-template-columns: 1fr;
                gap: 0;
            }

            .hero-slide-dots {
                left: 50%;
                transform: translateX(-50%);
                bottom: 14px;
            }
        }

        @media (max-width: 479.98px) {
            section {
                padding: 40px 10px;
            }

            .btn-primary-hero,
            .btn-ghost-hero {
                width: 100%;
                padding: 13px 18px;
            }

            .amenities-grid {
                grid-template-columns: 1fr;
            }

            .home-faq-item {
                padding: 12px 14px;
            }
        }
    </style>
@endpush

@section('content')

    <!-- ── HERO CINEMATIC ─────────────────────────────────── -->
    <div class="hero-new" id="home">
        <div class="hero-bg-slider" id="heroSlider">
            <div class="hero-slide active"></div>
            <div class="hero-slide"></div>
            <div class="hero-slide"></div>
            <div class="hero-slide"></div>
        </div>
        <div class="hero-overlay"></div>

        <div class="hero-inner">
            <div class="hero-text">
                <div class="hero-eyebrow-new">
                    <div class="line"></div>
                    <span>RERA APPLIED · Clear Title · Zero Brokerage</span>
                </div>
                <h1 class="hero-h1">
                    Your Dream<br>
                    Plot in <em>Bihar</em>,<br>
                    Now Within Reach
                </h1>
                <p class="hero-desc-new">
                    Premium residential plots and luxury villas by {{ $company->name }}.
                    Immediate possession · Flexible {{ $stats['emi_range_text'] }} EMI plans · Bank loans available.
                </p>
                <div class="hero-actions-new">
                    <button type="button" onclick="toggleNeha()" class="btn-primary-hero">
                        <i class="fas fa-robot"></i> Ask Janki AI
                    </button>
                    <a href="#properties" class="btn-ghost-hero">
                        Explore Projects
                        <svg viewBox="0 0 24 24" width="13" height="13" fill="none" stroke="currentColor"
                            stroke-width="2">
                            <path d="M12 5v14M5 12l7 7 7-7" />
                        </svg>
                    </a>
                </div>

                <!-- Compact Mobile Quick Actions (Replaces hidden desktop search card) -->
                <div class="mobile-hero-shortcuts">
                    <a href="#properties" class="mh-shortcut-btn">
                        <i class="fas fa-map-marked-alt"></i>
                        <span>Plots &amp; Maps</span>
                    </a>
                    <a href="#emi-plans" class="mh-shortcut-btn">
                        <i class="fas fa-calculator"></i>
                        <span>EMI Calc</span>
                    </a>
                    <a href="#contact" class="mh-shortcut-btn">
                        <i class="fas fa-calendar-check"></i>
                        <span>Site Visit</span>
                    </a>
                </div>

                <div class="hero-stats-bar">
                    <div class="hstat">
                        <span class="hstat-num">{{ $stats['happy_families'] }}<span style="font-size:20px">+</span></span>
                        <span class="hstat-label">Happy Families</span>
                    </div>
                    <div class="hstat">
                        <span class="hstat-num">{{ $stats['starting_price'] }}</span>
                        <span class="hstat-label">Starting From</span>
                    </div>
                    <div class="hstat">
                        <span class="hstat-num">{{ $stats['emi_range_text'] }}</span>
                        <span class="hstat-label">Flexible EMI</span>
                    </div>
                    <div class="hstat">
                        <span class="hstat-num">2<span style="font-size:20px">km</span></span>
                        <span class="hstat-label">From Airport</span>
                    </div>
                </div>
            </div>

            <div class="hero-panel-new">
                <div class="hero-search-card">
                    <p class="hsc-title">Find Your Plot</p>
                    <div class="hsc-tabs">
                        <button type="button" class="hsc-tab active" onclick="setTab(this,'buy')">Buy</button>
                        <button type="button" class="hsc-tab" onclick="setTab(this,'emi')">EMI Calc</button>
                        <button type="button" class="hsc-tab" onclick="setTab(this,'visit')">Site Visit</button>
                    </div>
                    <div class="hsc-field">
                        <label for="heroFilterType">Property Type</label>
                        <select id="heroFilterType">
                            <option value="">All Types</option>
                            @forelse ($uniqueTypeNames as $tName)
                                <option value="{{ strtolower($tName) }}">{{ $tName }}</option>
                            @empty
                                <option value="plot">Residential Plot</option>
                                <option value="villa">Villa</option>
                            @endforelse
                        </select>
                    </div>
                    <div class="hsc-grid2">
                        <div class="hsc-field">
                            <label for="heroFilterPhase">Project / Phase</label>
                            <select id="heroFilterPhase">
                                <option value="">Any</option>
                                @foreach ($searchPhases as $sp)
                                    <option value="{{ $sp['id'] }}">{{ $sp['label'] }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="hsc-field">
                            <label for="heroFilterBudget">Budget</label>
                            <select id="heroFilterBudget">
                                <option value="">Any</option>
                                <option value="0-1500000">Under ₹15L</option>
                                <option value="1500000-3000000">₹15L – ₹30L</option>
                                <option value="3000000-999999999">₹30L+</option>
                            </select>
                        </div>
                    </div>
                    <button type="button" class="btn-search-card" onclick="applyHeroSearch()">
                        <i class="fas fa-search"></i> Search Properties
                    </button>
                </div>
                <div class="hero-avail-tag">
                    <div class="avail-dot"></div>
                    <div class="avail-text">
                        <strong>Live Inventory Available</strong>
                        {{ $liveInventoryText }}
                    </div>
                </div>
            </div>
        </div>

        <div class="hero-slide-dots" id="slideDots">
            <div class="slide-dot active" onclick="goSlide(0)"></div>
            <div class="slide-dot" onclick="goSlide(1)"></div>
            <div class="slide-dot" onclick="goSlide(2)"></div>
            <div class="slide-dot" onclick="goSlide(3)"></div>
        </div>
    </div>

    <!-- ── TRUST BAR ──────────────────────────────────────── -->
    <div class="trust-bar">
        <div class="trust-item-new"><i class="fas fa-file-signature fs-5 text-dark"></i> RERA APPLIED</div>
        <div class="trust-item-new"><i class="fas fa-shield-alt fs-5 text-dark"></i> 100% Clear Title</div>
        <div class="trust-item-new"><i class="fas fa-handshake fs-5 text-dark"></i> Zero Brokerage</div>
        <div class="trust-item-new"><i class="fas fa-university fs-5 text-dark"></i> Flexible EMI &amp; Loans</div>
    </div>

    <!-- ── STATS ROW ─────────────────────────────────────── -->
    <div class="stats-section">
        <div class="stat-block reveal">
            <div class="stat-big"><span>{{ $stats['happy_families'] }}</span><span class="stat-unit">+</span></div>
            <div class="stat-label-big">Happy Families</div>
        </div>
        <div class="stat-block reveal" style="transition-delay:0.08s">
            <div class="stat-big"><span>{{ $stats['total_phases'] }}</span><span class="stat-unit"> Phases</span></div>
            <div class="stat-label-big">Active Developments</div>
        </div>
        <div class="stat-block reveal" style="transition-delay:0.16s">
            <div class="stat-big"><span>{{ $stats['total_plots'] }}</span><span class="stat-unit">+</span></div>
            <div class="stat-label-big">Total Plots &amp; Units</div>
        </div>
        <div class="stat-block reveal" style="transition-delay:0.24s">
            <div class="stat-big"><span>{{ $stats['max_emi_months'] }}</span><span class="stat-unit"> Mo</span></div>
            <div class="stat-label-big">Max EMI Tenure</div>
        </div>
    </div>

    <!-- ── FEATURED PROPERTIES (DYNAMIC FROM DB) ─────────── -->
    <section class="featured-section" id="properties">
        <div class="section-head">
            <div class="section-head-left">
                <div class="sec-tag">Our Inventory</div>
                <h2 class="sec-h2">Featured <em>Properties</em></h2>
            </div>
            <div style="display:flex;gap:8px;align-items:center; flex-wrap:wrap;" id="inventoryFilterBtns">
                <button type="button" class="pf-btn active px-3 py-2 border-0 rounded fw-semibold"
                    style="background:var(--navy); color:var(--gold-light); font-size:11.5px; letter-spacing:1px; text-transform:uppercase; cursor:pointer;"
                    onclick="filterCards(this,'all')">All</button>
                @foreach ($filterCategories as $catKey => $catLabel)
                    <button type="button" class="pf-btn px-3 py-2 border rounded fw-semibold"
                        style="background:#fff; color:var(--navy); border-color:#e0d8cd; font-size:11.5px; letter-spacing:1px; text-transform:uppercase; cursor:pointer;"
                        onclick="filterCards(this,'{{ $catKey }}')">{{ $catLabel }}</button>
                @endforeach
            </div>
        </div>

        <div class="prop-grid-new" id="featuredPropertiesGrid">
            @forelse ($featuredCards as $idx => $card)
                <article class="pcard-new reveal" data-cat="{{ $card['cat_key'] }}"
                    data-type="{{ strtolower($card['type_name']) }}" data-phase-id="{{ $card['phase_id'] }}"
                    data-price="{{ $card['price_raw'] }}" style="transition-delay: {{ ($idx % 3) * 0.06 }}s">
                    <div class="pcard-img">
                        <img src="{{ $card['image'] }}"
                            alt="{{ $card['title'] }} — {{ $card['type_name'] }} in {{ $card['location'] }}"
                            loading="lazy" decoding="async">
                        <div class="pcard-img-overlay"></div>
                        <div class="pcard-badge">{{ $card['badge'] }}</div>
                        <div class="pcard-status {{ $card['status_class'] }}">{{ $card['status_text'] }}</div>
                        <div class="pcard-img-bottom">
                            <div class="pcard-price-over">
                                {{ $card['price_display'] }}
                                <small>{{ $card['price_sub'] }}</small>
                            </div>
                        </div>
                    </div>
                    <div class="pcard-body">
                        <h3 class="pcard-title">{{ $card['title'] }}</h3>
                        @if (!empty($card['categories_str']))
                            <div class="pcard-cat-line">{{ $card['categories_str'] }}</div>
                        @endif
                        <div class="pcard-location-row">
                            <i class="fas fa-map-marker-alt text-warning"></i> {{ $card['location'] }}
                        </div>
                        <div class="pcard-specs-row">
                            <div class="pspec-item">
                                <div class="pspec-val">{{ $card['area_display'] }}</div>
                                <div class="pspec-key">Sq.Ft</div>
                            </div>
                            <div class="pspec-item">
                                <div class="pspec-val">{{ $card['avail_display'] }}</div>
                                <div class="pspec-key">Available</div>
                            </div>
                            <div class="pspec-item">
                                <div class="pspec-val">RERA</div>
                                <div class="pspec-key">Applied</div>
                            </div>
                        </div>
                        <div class="pcard-footer-row">
                            <span class="pcard-emi-tag">{{ $card['emi_tag'] }}</span>
                            <div class="pcard-btn-group">
                                <a href="{{ $card['map_url'] }}" class="btn-map-view">
                                    <i class="fas fa-map me-1"></i>Map
                                </a>
                                <a href="#contact" class="btn-book-now"
                                    onclick="preselectEnquiryProperty('{{ addslashes($card['phase_label']) }}')">
                                    Book Now
                                </a>
                            </div>
                        </div>
                    </div>
                </article>
            @empty
                <div class="col-12 text-center py-5 text-muted">
                    No active properties available right now. Please contact us for upcoming launches.
                </div>
            @endforelse
        </div>

        <div id="noMatchingPropsNotice" class="text-center py-4 text-muted d-none">
            <p class="mb-2">No properties matched your selected filter.</p>
            <button type="button" class="btn btn-sm btn-outline-dark rounded-pill px-4"
                onclick="resetPropertyFilters()">
                Show All Properties
            </button>
        </div>
    </section>

    <!-- ── FLEXIBLE EMI PLANS & LIVE COST ESTIMATOR ──────── -->
    @if (!empty($emiShowcaseCards) || !empty($calcPhases))
        <section class="emi-section" id="emi-plans">
            <div class="section-head mb-4">
                <div>
                    <div class="sec-tag">Easy Ownership</div>
                    <h2 class="sec-h2">Flexible <em>EMI Plans</em> &amp; Estimator</h2>
                </div>
                <p class="text-muted mb-0" style="max-width: 420px; font-size: 13.5px;">
                    Compare active payment tenures ({{ $stats['emi_range_text'] }}) with transparent downpayment
                    options and per-Sq.Ft. plan benefits.
                </p>
            </div>

            @if (!empty($emiShowcaseCards))
                <div class="emi-plan-grid">
                    @foreach ($emiShowcaseCards as $plan)
                        <div class="emi-plan-card reveal">
                            <div class="epc-tenure">{{ $plan['tenure_label'] }}</div>
                            <div class="epc-name">{{ $plan['plan_name'] }}</div>
                            <div class="epc-meta">
                                <div><i class="fas fa-wallet"></i> {{ $plan['dp_label'] }}</div>
                                @if ($plan['rate_discount_per_sqft'] > 0)
                                    <div><i class="fas fa-tag"></i> Save
                                        ₹{{ rtrim(rtrim(number_format($plan['rate_discount_per_sqft'], 2, '.', ''), '0'), '.') }}/Sq.Ft.
                                    </div>
                                @else
                                    <div><i class="fas fa-check-circle"></i> Standard Rate Plan</div>
                                @endif
                                @if (!empty($plan['phase_name']))
                                    <div><i class="fas fa-map-pin"></i> {{ $plan['project_name'] }} —
                                        {{ $plan['phase_name'] }}</div>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif

            @if (!empty($calcPhases))
                <div class="calc-box reveal" id="emiCalculatorBox">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4 pb-3"
                        style="border-bottom: 1px solid rgba(255,255,255,0.12);">
                        <div>
                            <h3 class="mb-1"
                                style="font-family: var(--serif); font-size: clamp(24px, 3vw, 30px); color: #fff;">
                                Instant Plot Cost &amp; <em style="color: var(--gold-light);">EMI Calculator</em>
                            </h3>
                            <p class="mb-0 small" style="color: rgba(255,255,255,0.65);">
                                Live calculation based on active company rates, plot sizes &amp; EMI plans
                            </p>
                        </div>
                    </div>

                    <div class="calc-grid">
                        <div class="row g-3">
                            <div class="col-12 col-sm-6">
                                <label class="calc-label" for="calcPhase">Project &amp; Phase</label>
                                <select id="calcPhase" class="calc-select"></select>
                            </div>
                            <div class="col-12 col-sm-6">
                                <label class="calc-label" for="calcRateOption">Property Type / Category</label>
                                <select id="calcRateOption" class="calc-select"></select>
                            </div>
                            <div class="col-12 col-sm-6" id="calcAreaWrap">
                                <label class="calc-label" for="calcArea">Plot Size (Sq.Ft.)</label>
                                <select id="calcArea" class="calc-select"></select>
                            </div>
                            <div class="col-12 col-sm-6">
                                <label class="calc-label" for="calcEmiPlan">EMI Plan</label>
                                <select id="calcEmiPlan" class="calc-select"></select>
                            </div>
                            <div class="col-12" id="calcTenureWrap">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <label class="calc-label mb-0" for="calcTenureRange">Select Tenure</label>
                                    <span class="badge bg-warning text-dark fw-bold" id="calcTenureDisplay">12
                                        Months</span>
                                </div>
                                <input type="range" class="form-range" id="calcTenureRange" min="1"
                                    max="60" value="12">
                            </div>
                            <div class="col-12 d-none" id="calcChargesWrap">
                                <label class="calc-label">Optional PLC / Location Charges</label>
                                <div class="d-flex flex-wrap gap-2" id="calcChargesContainer"></div>
                            </div>
                        </div>

                        <div class="calc-result-card">
                            <div class="small text-uppercase fw-bold mb-1"
                                style="color: var(--gold-light); letter-spacing: 1.2px;">
                                Estimated Monthly EMI
                            </div>
                            <div class="calc-emi-big mb-3" id="calcOutEmi">₹0<span
                                    style="font-size:15px; font-family:var(--sans); color:rgba(255,255,255,0.65);">/mo</span>
                            </div>

                            <div class="calc-row">
                                <span>Base Rate</span>
                                <strong id="calcOutRate">—</strong>
                            </div>
                            <div class="calc-row">
                                <span>Plan Discount</span>
                                <strong id="calcOutDiscount" style="color: #4ade80;">₹0</strong>
                            </div>
                            <div class="calc-row">
                                <span>PLC / Extra Charges</span>
                                <strong id="calcOutCharges">₹0</strong>
                            </div>
                            <div class="calc-row">
                                <span>Total Estimated Cost</span>
                                <strong id="calcOutTotal" style="color: var(--gold-light);">₹0</strong>
                            </div>
                            <div class="calc-row">
                                <span>Booking Downpayment</span>
                                <strong id="calcOutDp">₹0</strong>
                            </div>
                            <div class="calc-row">
                                <span>Balance over <span id="calcOutMonths">0</span> Months</span>
                                <strong id="calcOutBalance">₹0</strong>
                            </div>

                            <a href="#" target="_blank" rel="noopener noreferrer" id="calcWhatsappBtn"
                                class="btn w-100 mt-3 fw-bold py-2"
                                style="background: var(--gold); color: var(--navy); font-size: 12px; letter-spacing: 0.9px; text-transform: uppercase;">
                                <i class="fab fa-whatsapp me-1 fs-6"></i> Get Exact Quote on WhatsApp
                            </a>
                            <div class="mt-2 text-center" style="font-size: 11px; color: rgba(255,255,255,0.52);">
                                Indicative estimate; final payable depends on exact plot size, applicable charges &amp;
                                booking agreement.
                            </div>
                        </div>
                    </div>
                </div>
            @endif
        </section>
    @endif

    <!-- ── PLOT SHOWCASE ─────────────────────────────────── -->
    <section class="plot-showcase" id="about">
        <div class="plot-inner">
            <div class="plot-left reveal">
                <div class="plot-sec-tag">Why Invest With Us</div>
                <h2 class="plot-h2">Darbhanga's Most <em>Trusted</em><br>Land Developer</h2>
                <p class="plot-desc">
                    {{ $company->name }} is committed to building transparent, well-planned residential communities
                    across Darbhanga and Madhubani.
                    Plots come with documented clear title, boundary walls, blacktop roads, and civic infrastructure
                    so families can invest with confidence.
                    @if (!empty($company->iso_no))
                        <span> (ISO {{ $company->iso_no }} Certified)</span>
                    @endif
                </p>
                <ul class="plot-features-list">
                    <li>
                        <div class="pfl-dot"><i class="fas fa-check text-warning"></i></div> Govt. Registered &amp; Clear
                        Title
                    </li>
                    <li>
                        <div class="pfl-dot"><i class="fas fa-check text-warning"></i></div> Blacktop 20ft &amp; 30ft
                        Roads
                    </li>
                    <li>
                        <div class="pfl-dot"><i class="fas fa-check text-warning"></i></div> Immediate Physical Possession
                    </li>
                    <li>
                        <div class="pfl-dot"><i class="fas fa-check text-warning"></i></div>
                        {{ $stats['emi_range_text'] }} Flexible EMI Options
                    </li>
                </ul>
                <div class="d-flex flex-wrap gap-2">
                    <button type="button" onclick="toggleNeha()" class="btn-primary-hero border-0">
                        <i class="fas fa-robot"></i> Chat with AI Expert
                    </button>
                    <a href="{{ route('about.company') }}" class="btn-ghost-hero">About Company</a>
                    <a href="{{ route('about.director') }}" class="btn-ghost-hero">Director's Message</a>
                </div>
            </div>
            <div class="plot-visual-wrap reveal" style="transition-delay:0.15s">
                <img class="plot-img-main" src="https://images.unsplash.com/photo-1602941525421-8f8b81d3edbb?w=900&q=80"
                    alt="Janki Villa Darbhanga Gated Township Layout & Roads" loading="lazy" decoding="async">
                <div class="plot-badge-floating">
                    <span class="pbf-big">2 km</span>
                    <span class="pbf-small">From Airport</span>
                </div>
            </div>
        </div>
    </section>

    <!-- ── AMENITIES ─────────────────────────────────────── -->
    <section class="amenities-section" id="amenities">
        <div style="text-align:center; max-width: 600px; margin: 0 auto;">
            <div class="sec-tag" style="justify-content:center;">World-Class Infrastructure</div>
            <h2 class="sec-h2">Every Amenity <em>Included</em></h2>
            <p class="text-muted mt-2 mb-0">Thoughtfully engineered communities where every detail is built to last.</p>
        </div>
        <div class="amenities-grid">
            <div class="am-card reveal">
                <div class="am-icon-wrap"><i class="fas fa-torii-gate fs-3 text-warning"></i></div>
                <div class="am-title">Grand Entry Gate</div>
                <div class="am-desc">Imposing gated entrance with round-the-clock security.</div>
            </div>
            <div class="am-card reveal" style="transition-delay:0.08s">
                <div class="am-icon-wrap"><i class="fas fa-road fs-3 text-warning"></i></div>
                <div class="am-title">Blacktop Roads</div>
                <div class="am-desc">20ft &amp; 30ft wide internal pitch roads.</div>
            </div>
            <div class="am-card reveal" style="transition-delay:0.16s">
                <div class="am-icon-wrap"><i class="fas fa-water fs-3 text-warning"></i></div>
                <div class="am-title">Underground Drainage</div>
                <div class="am-desc">Scientifically planned sewage and drainage.</div>
            </div>
            <div class="am-card reveal" style="transition-delay:0.24s">
                <div class="am-icon-wrap"><i class="fas fa-tree fs-3 text-warning"></i></div>
                <div class="am-title">Community Park</div>
                <div class="am-desc">Green open spaces and kids' play areas.</div>
            </div>
        </div>
    </section>

    <!-- ── LATEST SITE UPDATES & BLOGS STRIP ─────────────── -->
    @if (!empty($latestBlogs))
        <section class="latest-blogs-section" id="latest-updates">
            <div class="section-head">
                <div>
                    <div class="sec-tag">Daily Progress</div>
                    <h2 class="sec-h2">Latest Site Updates &amp; <em>Blogs</em></h2>
                </div>
                <a href="{{ route('blogs.index') }}"
                    class="btn btn-sm btn-outline-dark rounded-pill px-4 py-2 fw-semibold">
                    View All Updates <i class="fas fa-arrow-right ms-1"></i>
                </a>
            </div>

            <div class="lb-grid">
                @foreach ($latestBlogs as $bIdx => $post)
                    <article class="lb-card reveal" style="transition-delay: {{ $bIdx * 0.08 }}s">
                        @if (!empty($post['media_url']))
                            <a href="{{ $post['url'] }}" class="lb-thumb-wrap" aria-label="Read {{ $post['title'] }}">
                                @if ($post['is_video'])
                                    <video src="{{ $post['media_url'] }}#t=0.5" class="lb-thumb bg-dark" muted
                                        playsinline preload="metadata"></video>
                                    <span class="lb-vid-pill"><i class="fas fa-play me-1"></i> Video</span>
                                @else
                                    <img src="{{ $post['media_url'] }}"
                                        alt="{{ $post['title'] }} — Janki Villa Darbhanga" class="lb-thumb"
                                        loading="lazy" decoding="async">
                                @endif
                                <time class="lb-date-pill" datetime="{{ $post['date_iso'] }}">
                                    <i class="far fa-calendar-alt me-1"></i>{{ $post['date_display'] }}
                                </time>
                            </a>
                        @endif
                        <div class="lb-body">
                            <div class="lb-branch">
                                <i class="fas fa-map-marker-alt me-1"></i>{{ $post['branch_name'] }}
                            </div>
                            <h3 class="lb-title">
                                <a href="{{ $post['url'] }}">{{ $post['title'] }}</a>
                            </h3>
                            <p class="lb-excerpt">{{ $post['excerpt'] }}</p>
                            <div class="lb-footer">
                                <span class="text-muted">{{ $post['author_name'] }}</span>
                                <a href="{{ $post['url'] }}" class="lb-read-link">
                                    Read Update <i class="fas fa-arrow-right ms-1"></i>
                                </a>
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>
        </section>
    @endif

    <!-- ── CTA BAND ──────────────────────────────────────── -->
    <div class="cta-band">
        <div class="cta-band-left">
            <h2 class="cta-band-h2 text-dark">Limited Plots Remaining.<br>Secure Yours Today.</h2>
            <p class="cta-band-sub text-dark opacity-75">{{ $liveInventoryText }}</p>
        </div>
        <div class="cta-band-actions">
            <a href="#contact" class="btn-cta-dark">Book Free Site Visit</a>
            <a href="tel:{{ $company->phone_tel }}" class="btn-cta-outline">
                <i class="fas fa-phone-alt me-2"></i> Call Now
            </a>
        </div>
    </div>

    <!-- ── LOCAL SEO FAQ SECTION ─────────────────────────── -->
    <section class="faq-section" id="faqs">
        <div class="home-faq-wrap">
            <div style="text-align:center; margin-bottom: 30px;">
                <div class="sec-tag" style="justify-content:center;">Common Questions</div>
                <h2 class="sec-h2">Frequently Asked <em>Questions</em></h2>
            </div>
            <div class="d-flex flex-column gap-2">
                @foreach ($faqItems as $idx => $faq)
                    <details class="home-faq-item" {{ $idx === 0 ? 'open' : '' }}>
                        <summary>{{ $faq['q'] }}</summary>
                        <p>{{ $faq['a'] }}</p>
                    </details>
                @endforeach
            </div>
        </div>
    </section>

    <!-- ── CONTACT SECTION (100% DYNAMIC FROM COMPANIES TABLE) ── -->
    <section class="contact-new" id="contact">
        <div style="text-align:center; max-width:600px; margin: 0 auto;">
            <div class="sec-tag" style="justify-content:center;">Get In Touch</div>
            <h2 class="sec-h2">Book a Free <em>Site Visit</em></h2>
            <p class="text-muted mt-2 mb-0">Fill in your details and our property advisors will contact you within 24
                hours.</p>
        </div>

        <div class="contact-new-grid">
            <div class="contact-info-new reveal">
                <div class="cinfo-point">
                    <div class="cinfo-icon-new"><i class="fas fa-phone-alt fs-5 text-warning"></i></div>
                    <div>
                        <div class="cinfo-title">Call / WhatsApp</div>
                        <div class="cinfo-val">
                            <div>
                                <span class="text-muted small">Office:</span>
                                <a href="tel:{{ $company->phone_tel }}">{{ $company->phone }}</a>
                            </div>
                            <div>
                                <span class="text-muted small">WhatsApp:</span>
                                <a href="https://wa.me/{{ $company->whatsapp_link }}" target="_blank"
                                    rel="noopener noreferrer">{{ $company->whatsapp_display }}</a> / +919229957007
                            </div>
                            <span style="font-size:11px;color:var(--text-muted);">Mon–Sat · 9 AM – 7 PM</span>
                        </div>
                    </div>
                </div>

                <div class="cinfo-point">
                    <div class="cinfo-icon-new"><i class="fas fa-envelope fs-5 text-warning"></i></div>
                    <div>
                        <div class="cinfo-title">Email</div>
                        <div class="cinfo-val">
                            <a href="mailto:{{ $company->email }}">{{ $company->email }}</a><br>
                            <span style="font-size:11px;color:var(--text-muted);">We reply within 24 hours</span>
                        </div>
                    </div>
                </div>

                <div class="cinfo-point">
                    <div class="cinfo-icon-new"><i class="fas fa-map-marker-alt fs-5 text-warning"></i></div>
                    <div>
                        <div class="cinfo-title">Head Office ({{ $company->district }})</div>
                        <div class="cinfo-val">{{ $company->address }}</div>
                    </div>
                </div>

                @foreach ($branchOffices as $bOffice)
                    <div class="cinfo-point">
                        <div class="cinfo-icon-new"><i class="fas fa-building fs-5 text-warning"></i></div>
                        <div>
                            <div class="cinfo-title">
                                {{ $bOffice->name }}
                                @if (!empty($bOffice->district))
                                    ({{ $bOffice->district }})
                                @endif
                            </div>
                            <div class="cinfo-val">{{ $bOffice->address }}</div>
                        </div>
                    </div>
                @endforeach

                <div
                    style="border-radius:12px; overflow:hidden; margin-top:20px; border: 1px solid rgba(184,145,58,0.22); box-shadow: 0 10px 30px rgba(0,0,0,0.05);">
                    <iframe src="{{ $company->map_embed_src }}" width="100%" height="300"
                        style="border:0; display:block;" allowfullscreen="" loading="lazy"
                        referrerpolicy="strict-origin-when-cross-origin"
                        title="{{ $company->name }} Office Location"></iframe>
                </div>
            </div>

            <form class="contact-form-new reveal" id="welcomeEnquiryForm" style="transition-delay:0.12s;">
                @csrf
                <h3 class="cform-title">Request Callback &amp;<br><em>Get Brochure</em></h3>
                <p class="cform-sub">Submit your details to instantly receive pricing, layout maps &amp; brochure on
                    WhatsApp.</p>

                <div class="cform-row">
                    <div class="cform-group">
                        <label for="eqFullName">FULL NAME</label>
                        <input type="text" id="eqFullName" name="full_name" placeholder="Your full name" required />
                    </div>
                    <div class="cform-group">
                        <label for="eqMobile">WHATSAPP NUMBER</label>
                        <input type="tel" id="eqMobile" name="mobile" placeholder="10-Digit Mobile No."
                            maxlength="15" required />
                    </div>
                </div>
                <div class="cform-group">
                    <label for="eqEmail">EMAIL ADDRESS</label>
                    <input type="email" id="eqEmail" name="email" placeholder="your@email.com" />
                </div>
                <div class="cform-row">
                    <div class="cform-group">
                        <label for="eqInterestedIn">INTERESTED IN</label>
                        <select id="eqInterestedIn" name="interested_in" required>
                            <option value="">Select Property</option>
                            @foreach ($featuredCards as $card)
                                <option value="{{ $card['phase_label'] }}">{{ $card['phase_label'] }}</option>
                            @endforeach
                            <option value="General Enquiry / Site Visit">General Enquiry / Site Visit</option>
                        </select>
                    </div>
                    <div class="cform-group">
                        <label for="eqTimeframe">PLANNING TO BUY IN</label>
                        <select id="eqTimeframe" name="timeframe" required>
                            <option value="">Select Timeframe</option>
                            <option value="Immediate">Immediate</option>
                            <option value="1-3 Months">1-3 Months</option>
                            <option value="3-6 Months">3-6 Months</option>
                        </select>
                    </div>
                </div>
                <div class="cform-group">
                    <label for="eqMessage">MESSAGE (OPTIONAL)</label>
                    <textarea id="eqMessage" name="message" rows="3" placeholder="Any specific requirements or questions..."></textarea>
                </div>
                <button class="btn-submit-new mt-2" type="submit" id="btnSubmitEnquiry">
                    <i class="fas fa-paper-plane me-2"></i> SEND ON WHATSAPP &amp; GET BROCHURE
                </button>
            </form>
        </div>
    </section>

@endsection

@push('scripts')
    <script>
        const COMPANY_WA_NUMBER = @json($company->whatsapp_link ?? '919472467007');
        const CALC_PHASES = @json($calcPhases ?? []);
        let activeHeroTab = 'buy';

        function fmtINR(num) {
            const n = Math.round(Number(num) || 0);
            return '₹' + n.toLocaleString('en-IN');
        }

        function escHtml(str) {
            return String(str ?? '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#39;');
        }

        // 1. Hero Slider
        let currentSlide = 0;
        const slides = document.querySelectorAll('.hero-slide');
        const dots = document.querySelectorAll('.slide-dot');

        window.goSlide = function(n) {
            slides.forEach(s => s.classList.remove('active'));
            dots.forEach(d => d.classList.remove('active'));
            currentSlide = n;
            if (slides[currentSlide]) slides[currentSlide].classList.add('active');
            if (dots[currentSlide]) dots[currentSlide].classList.add('active');
        };

        setInterval(() => {
            if (slides.length > 0) goSlide((currentSlide + 1) % slides.length);
        }, 5000);

        // 2. Hero Tabs & Search
        window.setTab = function(btn, type) {
            activeHeroTab = type;
            document.querySelectorAll('.hero-search-card .hsc-tab').forEach(b => b.classList.remove('active'));
            btn.classList.add('active');
        };

        window.applyHeroSearch = function() {
            const typeVal = ($('#heroFilterType').val() || '').toLowerCase();
            const phaseId = $('#heroFilterPhase').val() || '';
            const budgetVal = $('#heroFilterBudget').val() || '';

            if (activeHeroTab === 'emi') {
                if (phaseId && $('#calcPhase').length) {
                    $('#calcPhase').val(phaseId).trigger('change');
                }
                const el = document.getElementById('emi-plans');
                if (el) el.scrollIntoView({
                    behavior: 'smooth'
                });
                return;
            }

            if (activeHeroTab === 'visit') {
                const phaseText = phaseId ? $('#heroFilterPhase option:selected').text().trim() : '';
                if (phaseText) preselectEnquiryProperty(phaseText);
                document.getElementById('contact').scrollIntoView({
                    behavior: 'smooth'
                });
                return;
            }

            let minB = 0,
                maxB = Infinity;
            if (budgetVal.includes('-')) {
                const parts = budgetVal.split('-');
                minB = Number(parts[0]) || 0;
                maxB = Number(parts[1]) || Infinity;
            }

            let visibleCount = 0;
            document.querySelectorAll('.pcard-new').forEach(card => {
                const cType = (card.getAttribute('data-type') || '').toLowerCase();
                const cPhase = card.getAttribute('data-phase-id') || '';
                const cPrice = Number(card.getAttribute('data-price') || 0);

                const matchType = !typeVal || cType.includes(typeVal) || typeVal.includes(cType);
                const matchPhase = !phaseId || String(cPhase) === String(phaseId);
                const matchBudget = !budgetVal || cPrice === 0 || (cPrice >= minB && cPrice <= maxB);

                if (matchType && matchPhase && matchBudget) {
                    card.style.display = 'flex';
                    visibleCount++;
                } else {
                    card.style.display = 'none';
                }
            });

            $('#noMatchingPropsNotice').toggleClass('d-none', visibleCount > 0);
            document.getElementById('properties').scrollIntoView({
                behavior: 'smooth'
            });
        };

        window.resetPropertyFilters = function() {
            $('#heroFilterType, #heroFilterPhase, #heroFilterBudget').val('');
            const allBtn = document.querySelector('#inventoryFilterBtns .pf-btn');
            if (allBtn) filterCards(allBtn, 'all');
        };

        window.filterCards = function(btn, cat) {
            document.querySelectorAll('.pf-btn').forEach(b => {
                b.classList.remove('active');
                b.style.background = '#fff';
                b.style.color = 'var(--navy)';
            });
            btn.classList.add('active');
            btn.style.background = 'var(--navy)';
            btn.style.color = 'var(--gold-light)';

            let visibleCount = 0;
            document.querySelectorAll('.pcard-new').forEach(card => {
                if (cat === 'all' || card.getAttribute('data-cat') === cat) {
                    card.style.display = 'flex';
                    visibleCount++;
                } else {
                    card.style.display = 'none';
                }
            });
            $('#noMatchingPropsNotice').toggleClass('d-none', visibleCount > 0);
        };

        window.preselectEnquiryProperty = function(label) {
            const sel = document.getElementById('eqInterestedIn');
            if (!sel || !label) return;
            for (let i = 0; i < sel.options.length; i++) {
                if (sel.options[i].value.toLowerCase().includes(label.toLowerCase())) {
                    sel.selectedIndex = i;
                    return;
                }
            }
        };

        // 3. LIVE EMI & COST CALCULATOR ENGINE
        function initEmiCalculator() {
            if (!Array.isArray(CALC_PHASES) || CALC_PHASES.length === 0 || !$('#calcPhase').length) return;

            let phHtml = '';
            CALC_PHASES.forEach(p => {
                phHtml += `<option value="${escHtml(p.id)}">${escHtml(p.label)}</option>`;
            });
            $('#calcPhase').html(phHtml);

            function getSelectedPhaseObj() {
                const pid = Number($('#calcPhase').val());
                return CALC_PHASES.find(p => p.id === pid) || CALC_PHASES[0];
            }

            function populatePhaseChildren() {
                const ph = getSelectedPhaseObj();
                if (!ph) return;

                const rates = ph.rate_options || [];
                let rHtml = '';
                if (rates.length > 0) {
                    rates.forEach((r, idx) => {
                        const rateTag = r.is_flat ? fmtINR(r.rate_amount) : `${fmtINR(r.rate_amount)}/Sq.Ft`;
                        rHtml += `<option value="${idx}">${escHtml(r.label)} (${escHtml(rateTag)})</option>`;
                    });
                } else {
                    rHtml = `<option value="-1">Contact for Current Rate</option>`;
                }
                $('#calcRateOption').html(rHtml);

                let aHtml = '';
                (ph.areas || []).forEach(a => {
                    aHtml += `<option value="${escHtml(a.sqft)}">${escHtml(a.label)}</option>`;
                });
                $('#calcArea').html(aHtml);

                const charges = ph.charges || [];
                if (charges.length > 0) {
                    let chHtml = '';
                    charges.forEach(c => {
                        chHtml += `
                            <label class="calc-charge-chip">
                                <input type="checkbox" class="calc-charge-cb" value="${escHtml(c.charge_percentage)}" data-name="${escHtml(c.charge_name)}">
                                <span>${escHtml(c.charge_name)} (+${escHtml(c.charge_percentage)}%)</span>
                            </label>`;
                    });
                    $('#calcChargesContainer').html(chHtml);
                    $('#calcChargesWrap').removeClass('d-none');
                } else {
                    $('#calcChargesContainer').empty();
                    $('#calcChargesWrap').addClass('d-none');
                }

                populateEmiPlansForSelection();
            }

            function populateEmiPlansForSelection() {
                const ph = getSelectedPhaseObj();
                const rIdx = Number($('#calcRateOption').val());
                const rateObj = (ph && ph.rate_options && rIdx >= 0) ? ph.rate_options[rIdx] : null;
                const selCatId = rateObj ? rateObj.property_category_id : null;

                let plans = (ph && ph.emi_plans) ? ph.emi_plans.filter(pl => {
                    return !pl.property_category_id || !selCatId || Number(pl.property_category_id) === Number(
                        selCatId);
                }) : [];

                if (plans.length === 0 && ph && ph.emi_plans && ph.emi_plans.length > 0) {
                    plans = ph.emi_plans;
                }

                let pHtml = '';
                if (plans.length > 0) {
                    plans.forEach(pl => {
                        pHtml +=
                            `<option value="${escHtml(pl.id)}">${escHtml(pl.plan_name)} (${escHtml(pl.tenure_label)})</option>`;
                    });
                } else {
                    pHtml = `<option value="0">Standard EMI (12–36 Months)</option>`;
                }
                $('#calcEmiPlan').html(pHtml);
                syncTenureSliderAndCalculate();
            }

            function syncTenureSliderAndCalculate() {
                const ph = getSelectedPhaseObj();
                const planId = Number($('#calcEmiPlan').val());
                const plan = (ph && ph.emi_plans) ? ph.emi_plans.find(p => p.id === planId) : null;

                const minM = plan ? Math.max(1, plan.tenure_from || 1) : 12;
                const maxM = plan ? Math.max(minM, plan.tenure_to || minM) : 36;

                const $slider = $('#calcTenureRange');
                $slider.attr('min', minM).attr('max', maxM);
                let curVal = Number($slider.val());
                if (isNaN(curVal) || curVal < minM || curVal > maxM) curVal = maxM;
                $slider.val(curVal);
                $slider.prop('disabled', minM === maxM);
                $('#calcTenureDisplay').text(curVal + ' Months');

                computeEstimate();
            }

            function computeEstimate() {
                const ph = getSelectedPhaseObj();
                const rIdx = Number($('#calcRateOption').val());
                const rateObj = (ph && ph.rate_options && rIdx >= 0) ? ph.rate_options[rIdx] : null;
                const planId = Number($('#calcEmiPlan').val());
                const plan = (ph && ph.emi_plans) ? ph.emi_plans.find(p => p.id === planId) : null;

                const areaSqft = Number($('#calcArea').val()) || 950;
                const months = Math.max(1, Number($('#calcTenureRange').val()) || 12);
                $('#calcTenureDisplay').text(months + ' Months');

                if (!rateObj) {
                    $('#calcOutEmi').html('On Request');
                    $('#calcOutRate').text('Contact Sales');
                    $('#calcOutDiscount, #calcOutCharges, #calcOutTotal, #calcOutDp, #calcOutBalance').text('—');
                    $('#calcOutMonths').text(months);
                    const waText =
                        `Namaste! Mujhe ${ph ? ph.label : 'Janki Villa'} ke current rate aur EMI plans ki details chahiye.`;
                    $('#calcWhatsappBtn').attr('href',
                        `https://wa.me/${COMPANY_WA_NUMBER}?text=${encodeURIComponent(waText)}`);
                    return;
                }

                $('#calcAreaWrap').toggle(!rateObj.is_flat);

                const discPerSqft = plan ? (Number(plan.rate_discount_per_sqft) || 0) : 0;
                const grossBase = rateObj.is_flat ? rateObj.rate_amount : (rateObj.rate_amount * areaSqft);
                const totalDisc = rateObj.is_flat ? 0 : (discPerSqft * areaSqft);
                const netBase = Math.max(0, grossBase - totalDisc);

                let totalPlcPct = 0;
                const selectedCharges = [];
                $('#calcChargesContainer .calc-charge-cb:checked').each(function() {
                    totalPlcPct += Number($(this).val()) || 0;
                    selectedCharges.push($(this).attr('data-name'));
                });
                const plcAmt = netBase * (totalPlcPct / 100);
                const totalCost = netBase + plcAmt;

                let dpAmt = totalCost * 0.25;
                if (plan) {
                    dpAmt = (plan.dp_type === 'flat') ?
                        Math.min(totalCost, Number(plan.dp_value) || 0) :
                        totalCost * ((Number(plan.dp_value) || 0) / 100);
                }
                const balance = Math.max(0, totalCost - dpAmt);
                const monthlyEmi = Math.round(balance / months);

                $('#calcOutEmi').html(
                    `${fmtINR(monthlyEmi)}<span style="font-size:15px; font-family:var(--sans); color:rgba(255,255,255,0.65);">/mo</span>`
                );
                $('#calcOutRate').text(rateObj.is_flat ? fmtINR(rateObj.rate_amount) + ' (Package)' : fmtINR(rateObj
                    .rate_amount) + ' / Sq.Ft.');
                $('#calcOutDiscount').text(totalDisc > 0 ? ('- ' + fmtINR(totalDisc)) : '₹0');
                $('#calcOutCharges').text(plcAmt > 0 ? ('+ ' + fmtINR(plcAmt)) : '₹0');
                $('#calcOutTotal').text(fmtINR(totalCost));
                $('#calcOutDp').text(fmtINR(dpAmt));
                $('#calcOutMonths').text(months);
                $('#calcOutBalance').text(fmtINR(balance));

                const waText = [
                    'Namaste! EMI Calculator Quote Enquiry:',
                    `Phase: ${ph.label}`,
                    `Property: ${rateObj.label}`,
                    rateObj.is_flat ? null : `Size: ${areaSqft} Sq.Ft.`,
                    `Plan: ${plan ? plan.plan_name : 'Standard'} (${months} Months)`,
                    selectedCharges.length ? `Charges: ${selectedCharges.join(', ')}` : null,
                    `Estimated Total: ${fmtINR(totalCost)} | Downpayment: ${fmtINR(dpAmt)} | EMI: ${fmtINR(monthlyEmi)}/mo`
                ].filter(Boolean).join('\n');

                $('#calcWhatsappBtn').attr('href', `https://wa.me/${COMPANY_WA_NUMBER}?text=${encodeURIComponent(waText)}`);
            }

            $('#calcPhase').on('change', populatePhaseChildren);
            $('#calcRateOption').on('change', populateEmiPlansForSelection);
            $('#calcEmiPlan').on('change', syncTenureSliderAndCalculate);
            $('#calcArea, #calcTenureRange').on('input change', computeEstimate);
            $(document).on('change', '.calc-charge-cb', computeEstimate);

            populatePhaseChildren();
        }

        // 4. Contact Form Submit -> Capture Lead + Open WhatsApp
        $('#welcomeEnquiryForm').on('submit', function(e) {
            e.preventDefault();

            const name = ($('#eqFullName').val() || '').trim();
            const cleanMob = ($('#eqMobile').val() || '').replace(/\D/g, '').slice(-10);
            const email = ($('#eqEmail').val() || '').trim();
            const interested = ($('#eqInterestedIn').val() || '').trim();
            const timeframe = ($('#eqTimeframe').val() || '').trim();
            const msg = ($('#eqMessage').val() || '').trim();

            if (!name || cleanMob.length !== 10) {
                alert('Kripya apna naam aur sahi 10-digit WhatsApp number darj karein.');
                return;
            }

            const $btn = $('#btnSubmitEnquiry');
            $btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin me-2"></i> SENDING...');

            const waLines = [
                'Namaste! Website Enquiry:',
                `Name: ${name}`,
                `Mobile: ${cleanMob}`,
                email ? `Email: ${email}` : null,
                `Interested In: ${interested}`,
                `Timeline: ${timeframe}`,
                msg ? `Message: ${msg}` : null
            ].filter(Boolean).join('\n');

            const waUrl = `https://wa.me/${COMPANY_WA_NUMBER}?text=${encodeURIComponent(waLines)}`;

            $.post('/api/v1/chat/capture-lead', {
                name: name,
                mobile: cleanMob
            }).always(function() {
                $btn.prop('disabled', false).html(
                    '<i class="fas fa-paper-plane me-2"></i> SEND ON WHATSAPP & GET BROCHURE');
                window.open(waUrl, '_blank');
                document.getElementById('welcomeEnquiryForm').reset();
            });
        });

        // 5. Reveal, Counters & Calculator Init
        document.addEventListener("DOMContentLoaded", () => {
            initEmiCalculator();

            const revealElements = document.querySelectorAll('.reveal');
            const revealObserver = new IntersectionObserver((entries) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) entry.target.classList.add('visible');
                });
            }, {
                threshold: 0.08
            });
            revealElements.forEach(el => revealObserver.observe(el));


        });
    </script>
@endpush
