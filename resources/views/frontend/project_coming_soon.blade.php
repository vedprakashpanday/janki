@extends('layout.frontend-app')

@php
    $projectName = trim((string) ($project->project_name ?? 'Janki Villa'));
    $phaseName = !empty($phase) ? trim((string) ($phase->phase_name ?? '')) : '';
    $fullTitle = $phaseName !== '' ? "{$projectName} — {$phaseName}" : $projectName;

    $canonicalUrl = !empty($phase)
        ? url('/projects/phase/' . $phase->id . '/map')
        : url('/projects/' . ($project->id ?? 0) . '/coming-soon');

    $ogImgPath = file_exists(public_path('uploads/3rd-img.jpeg'))
        ? asset('uploads/3rd-img.jpeg')
        : asset('uploads/harihomes1-logo.png');

    $seoPageTitle = "{$fullTitle} — Layout Map Coming Soon | Amitabh Builders";
    $seoMetaDesc = \Illuminate\Support\Str::limit(
        "The interactive layout map for {$fullTitle} by Amitabh Builders & Developers is coming soon. Call +91 94724 67007 for plot availability, pricing & site visits in Darbhanga.",
        158,
        '...',
    );

    $breadcrumbItems = [
        ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => url('/')],
        ['@type' => 'ListItem', 'position' => 2, 'name' => $projectName, 'item' => url('/#properties')],
    ];
    if ($phaseName !== '') {
        $breadcrumbItems[] = ['@type' => 'ListItem', 'position' => 3, 'name' => $phaseName, 'item' => $canonicalUrl];
    }

    $breadcrumbSchema = [
        '@context' => 'https://schema.org',
        '@type' => 'BreadcrumbList',
        'itemListElement' => $breadcrumbItems,
    ];
@endphp

@section('title', $seoPageTitle)
@section('meta_description', $seoMetaDesc)
@section('canonical_url', $canonicalUrl)
{{-- Keep unlaunched/empty map pages out of Google index to protect crawl budget & quality signals --}}
@section('meta_robots', 'noindex, follow')
@section('og_type', 'website')
@section('og_image', $ogImgPath)

@push('schema')
    <script type="application/ld+json">{!! json_encode($breadcrumbSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
@endpush

@push('styles')
    <style>
        .cs-section {
            min-height: 74vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 54px 20px;
            background: radial-gradient(circle at top right, rgba(184, 145, 58, 0.14), transparent 55%), var(--cream);
        }

        .cs-card {
            max-width: 720px;
            width: 100%;
            background: #ffffff;
            border: 1px solid rgba(184, 145, 58, 0.28);
            border-top: 4px solid var(--gold);
            border-radius: 14px;
            padding: 40px 34px;
            text-align: center;
            box-shadow: 0 18px 48px rgba(13, 27, 42, 0.08);
        }

        .cs-breadcrumb {
            display: flex;
            width: fit-content;
            max-width: 100%;
            justify-content: center;
            align-items: center;
            flex-wrap: wrap;
            gap: 6px 8px;
            font-size: 11.5px;
            color: var(--text-muted);
            margin: 0 auto 20px;
            padding: 5px 14px;
            background: var(--cream);
            border: 1px solid rgba(184, 145, 58, 0.28);
            border-radius: 999px;
        }

        .cs-breadcrumb a {
            color: var(--gold);
            text-decoration: none;
            font-weight: 600;
        }

        .cs-breadcrumb a:hover {
            text-decoration: underline;
        }

        .cs-breadcrumb span[aria-current="page"] {
            color: var(--navy);
            font-weight: 600;
        }

        .cs-icon-wrap {
            width: 76px;
            height: 76px;
            border-radius: 50%;
            background: var(--navy);
            color: var(--gold-light);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 30px;
            margin-bottom: 18px;
            box-shadow: 0 10px 24px rgba(13, 27, 42, 0.18);
        }

        .cs-eyebrow {
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 2.2px;
            text-transform: uppercase;
            color: var(--gold);
            margin-bottom: 10px;
        }

        .cs-heading {
            font-family: var(--serif);
            font-size: 38px;
            font-weight: 600;
            color: var(--navy);
            line-height: 1.15;
            margin-bottom: 14px;
        }

        .cs-desc {
            font-size: 14.5px;
            color: var(--text-mid);
            line-height: 1.72;
            max-width: 540px;
            margin: 0 auto 28px;
        }

        .cs-actions {
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            gap: 12px;
        }

        .cs-btn-primary {
            background: var(--navy);
            color: var(--gold-light) !important;
            padding: 12px 26px;
            border-radius: 6px;
            text-decoration: none;
            font-size: 12.5px;
            font-weight: 600;
            letter-spacing: 0.8px;
            text-transform: uppercase;
            transition: opacity 0.2s;
        }

        .cs-btn-whatsapp {
            background: linear-gradient(135deg, #25D366, #128C7E);
            color: #ffffff !important;
            padding: 12px 26px;
            border-radius: 6px;
            text-decoration: none;
            font-size: 12.5px;
            font-weight: 600;
            letter-spacing: 0.8px;
            text-transform: uppercase;
            transition: opacity 0.2s;
        }

        .cs-btn-primary:hover,
        .cs-btn-whatsapp:hover {
            opacity: 0.9;
        }

        .cs-other-phases {
            margin-top: 28px;
            padding-top: 22px;
            border-top: 1px solid #eef0f3;
        }

        .cs-sub-heading {
            font-size: 13px;
            font-weight: 700;
            color: var(--navy);
            margin-bottom: 12px;
        }

        @media (max-width: 575.98px) {
            .cs-card {
                padding: 30px 18px;
            }

            .cs-heading {
                font-size: 30px;
            }
        }
    </style>
@endpush

@section('content')
    <section class="cs-section">
        <article class="cs-card">
            <nav class="cs-breadcrumb" aria-label="Breadcrumb">
                <a href="{{ url('/') }}">Home</a>
                <span>/</span>
                <a href="{{ url('/#properties') }}">{{ $projectName }}</a>
                @if ($phaseName !== '')
                    <span>/</span>
                    <span aria-current="page">{{ $phaseName }}</span>
                @endif
            </nav>

            <div class="cs-icon-wrap" aria-hidden="true">
                <i class="fas fa-compass"></i>
            </div>

            <div class="cs-eyebrow">{{ $fullTitle }}</div>

            <h1 class="cs-heading">We Are Bringing It Soon</h1>

            <p class="cs-desc">
                The interactive master layout map for <strong>{{ $fullTitle }}</strong> is currently being prepared by
                our planning team. Reach out directly for live plot availability, pricing, EMI options, and free site
                visit bookings across Darbhanga and Madhubani.
            </p>

            <div class="cs-actions">
                <a href="tel:+919472467007" class="cs-btn-primary">
                    <i class="fas fa-phone-alt me-2"></i> Call +91 94724 67007
                </a>
                <a href="https://wa.me/919472467007?text={{ urlencode('Namaste! Mujhe ' . $fullTitle . ' ke layout map aur plots ki details chahiye.') }}"
                    target="_blank" rel="noopener" class="cs-btn-whatsapp">
                    <i class="fab fa-whatsapp me-2"></i> WhatsApp Enquiry
                </a>
            </div>

            @php
                $siblingList = $siblingPhases ?? collect();
            @endphp

            @if ($siblingList->count() > 0)
                <div class="cs-other-phases">
                    <h2 class="cs-sub-heading">Explore Phases in {{ $projectName }}</h2>
                    <div class="d-flex flex-wrap justify-content-center gap-2">
                        @foreach ($siblingList as $sp)
                            <a href="{{ url('/projects/phase/' . $sp->id . '/map') }}"
                                class="btn btn-sm {{ !empty($phase) && (int) $phase->id === (int) $sp->id ? 'btn-dark' : 'btn-outline-dark' }} rounded-pill px-3">
                                {{ $sp->phase_name }}
                            </a>
                        @endforeach
                    </div>
                </div>
            @endif

            <div class="cs-other-phases">
                <h2 class="cs-sub-heading">Explore Live Details</h2>
                <div class="d-flex flex-wrap justify-content-center gap-2">
                    <a href="{{ url('/#properties') }}" class="btn btn-sm btn-outline-secondary rounded-pill px-3">
                        <i class="fas fa-city me-1"></i> Available Projects
                    </a>
                    <a href="{{ url('/#emi-plans') }}" class="btn btn-sm btn-outline-secondary rounded-pill px-3">
                        <i class="fas fa-calculator me-1"></i> EMI Calculator
                    </a>
                    <a href="{{ route('blogs.index') }}" class="btn btn-sm btn-outline-secondary rounded-pill px-3">
                        <i class="fas fa-newspaper me-1"></i> Site Progress Blogs
                    </a>
                </div>
            </div>
        </article>
    </section>
@endsection
