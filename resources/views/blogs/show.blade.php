@extends('layout.frontend-app')

@php
    $plainDesc = trim(preg_replace('/\s+/', ' ', strip_tags((string) $post->description)));
    $postHeadline = trim((string) ($post->title ?: \Illuminate\Support\Str::limit($plainDesc, 68, '...')));
    $postMetaDesc = \Illuminate\Support\Str::limit($plainDesc, 158, '...');
    $canonicalUrl = route('blogs.show', $post->slug);

    $postMedia = is_array($post->images) ? $post->images : [];
    $vidExts = ['mp4', 'mov', 'webm'];
    $postImageUrls = [];
    foreach ($postMedia as $mPath) {
        if (!in_array(strtolower(pathinfo((string) $mPath, PATHINFO_EXTENSION)), $vidExts, true)) {
            $postImageUrls[] = asset($mPath);
        }
    }
    $postOgImg = !empty($postImageUrls) ? $postImageUrls[0] : asset('uploads/harihomes1-logo.png');

    $pubDateObj = $post->approved_at ?? $post->created_at;
    $modDateObj = $post->updated_at ?? $pubDateObj;
    $pubDateIso = $pubDateObj->toAtomString();
    $modDateIso = $modDateObj->toAtomString();

    $cleanWordText = preg_replace('/https?:\/\/\S+|#[\p{L}\p{N}_]+/u', ' ', $plainDesc);
    preg_match_all('/[\p{L}\p{N}]+/u', (string) $cleanWordText, $wMatches);
    $wordCount = count($wMatches[0] ?? []);
    $thinMinWords = app(\App\Services\SeoConfigService::class)->getThinPostMinWords();
    $isThinPost = $thinMinWords > 0 && $wordCount < $thinMinWords;
    $branchLabel = $post->branch_name ?? 'Head Office';

    $articleSchema = [
        '@context' => 'https://schema.org',
        '@type' => 'BlogPosting',
        'headline' => $postHeadline,
        'description' => $postMetaDesc,
        'articleBody' => $plainDesc,
        'wordCount' => $wordCount > 0 ? $wordCount : null,
        'inLanguage' => 'en-IN',
        'articleSection' => "Real Estate Updates — {$branchLabel}",
        'image' => !empty($postImageUrls) ? array_slice($postImageUrls, 0, 5) : [$postOgImg],
        'datePublished' => $pubDateIso,
        'dateModified' => $modDateIso,
        'author' => [
            '@type' => 'Person',
            'name' => $post->author_name ?: 'Amitabh Builders Team',
        ],
        'publisher' => [
            '@type' => 'Organization',
            'name' => 'Amitabh Builders & Developers Pvt. Ltd.',
            'url' => url('/'),
            'logo' => [
                '@type' => 'ImageObject',
                'url' => asset('uploads/harihomes1-logo.png'),
            ],
        ],
        'mainEntityOfPage' => [
            '@type' => 'WebPage',
            '@id' => $canonicalUrl,
        ],
    ];
    $articleSchema = array_filter($articleSchema, fn($v) => $v !== null);

    $breadcrumbSchema = [
        '@context' => 'https://schema.org',
        '@type' => 'BreadcrumbList',
        'itemListElement' => [
            ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => url('/')],
            ['@type' => 'ListItem', 'position' => 2, 'name' => 'Blogs', 'item' => route('blogs.index')],
            ['@type' => 'ListItem', 'position' => 3, 'name' => $postHeadline, 'item' => $canonicalUrl],
        ],
    ];
@endphp

@section('title', $postHeadline . ' — Janki Villa | Amitabh Builders')
@section('meta_description', $postMetaDesc)
@section('canonical_url', $canonicalUrl)
@section('og_type', 'article')
@section('og_image', $postOgImg)
@section('meta_robots',
    $isThinPost
    ? 'noindex, follow'
    : 'index, follow, max-image-preview:large, max-snippet:-1,
    max-video-preview:-1')

    @push('og_extra')
        <meta property="article:published_time" content="{{ $pubDateIso }}">
        <meta property="article:modified_time" content="{{ $modDateIso }}">
        <meta property="article:author" content="{{ $post->author_name ?: 'Amitabh Builders Team' }}">
        <meta property="article:section" content="Real Estate Updates">
    @endpush

    @push('schema')
        <script type="application/ld+json">{!! json_encode($articleSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
        <script type="application/ld+json">{!! json_encode($breadcrumbSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
    @endpush

    @push('styles')
        <style>
            .single-blog-wrap {
                padding: 28px 0 60px;
            }

            .sb-breadcrumb {
                display: flex;
                flex-wrap: wrap;
                align-items: center;
                gap: 6px;
                font-size: 12px;
                color: var(--text-muted);
                margin-bottom: 16px;
                padding: 8px 14px;
                background: rgba(255, 255, 255, 0.78);
                border: 1px solid rgba(184, 145, 58, 0.18);
                border-radius: 8px;
            }

            .sb-breadcrumb a {
                color: var(--gold);
                text-decoration: none;
                font-weight: 600;
            }

            .sb-breadcrumb a:hover {
                text-decoration: underline;
            }

            .single-blog-card {
                background: #fff;
                border: 1px solid rgba(184, 145, 58, 0.16);
                border-radius: 14px;
                padding: 34px;
            }

            .single-blog-title {
                font-family: var(--serif);
                font-size: 38px;
                font-weight: 600;
                color: var(--navy);
                line-height: 1.2;
                margin-bottom: 18px;
            }

            .single-blog-hero-img {
                width: 100%;
                max-height: 480px;
                object-fit: cover;
                border-radius: 10px;
            }

            .single-blog-content {
                font-size: 15.5px;
                line-height: 1.85;
                color: var(--text);
                white-space: pre-line;
            }

            .posted-by-box {
                background: var(--cream);
                border-left: 4px solid var(--gold);
                padding: 16px 20px;
                border-radius: 0 10px 10px 0;
                margin-top: 28px;
                display: flex;
                flex-wrap: wrap;
                justify-content: space-between;
                align-items: center;
                gap: 12px;
            }

            .sidebar-box {
                background: #fff;
                border: 1px solid rgba(184, 145, 58, 0.16);
                border-radius: 14px;
                padding: 22px;
            }

            .sidebar-cta-box {
                background: var(--navy);
                color: #fff;
                border-radius: 14px;
                padding: 22px;
                border-top: 3px solid var(--gold);
            }

            .share-btn {
                width: 34px;
                height: 34px;
                border-radius: 50%;
                display: inline-flex;
                align-items: center;
                justify-content: center;
                text-decoration: none;
                font-size: 14px;
                transition: 0.2s;
            }

            @media (max-width: 768px) {
                .single-blog-wrap {
                    padding: 18px 0 40px;
                }

                .single-blog-card {
                    padding: 16px;
                    border-radius: 10px;
                }

                .single-blog-title {
                    font-size: 26px;
                }

                .single-blog-content {
                    font-size: 14.5px;
                }

                .sidebar-box,
                .sidebar-cta-box {
                    padding: 16px;
                }
            }
        </style>
    @endpush

@section('content')
    <section class="single-blog-wrap">
        <div class="container px-2 px-md-3">
            <!-- Semantic Breadcrumb Navigation -->
            <nav class="sb-breadcrumb" aria-label="Breadcrumb">
                <a href="{{ url('/') }}">Home</a>
                <span>/</span>
                <a href="{{ route('blogs.index') }}">Blogs</a>
                <span>/</span>
                <span aria-current="page">{{ \Illuminate\Support\Str::limit($postHeadline, 55) }}</span>
            </nav>

            <div class="row g-3 g-lg-4">
                <div class="col-lg-8">
                    <article class="single-blog-card shadow-sm">
                        <div class="d-flex flex-wrap align-items-center gap-2 small mb-2"
                            style="color: var(--gold); font-weight: 600;">
                            <time datetime="{{ $pubDateIso }}">
                                <i class="far fa-calendar-alt me-1"></i>{{ $pubDateObj->format('d M Y, h:i A') }}
                            </time>
                            <span>•</span>
                            <span><i class="fas fa-map-marker-alt me-1"></i>{{ $branchLabel }}</span>
                        </div>

                        <h1 class="single-blog-title">{{ $postHeadline }}</h1>

                        @if (count($postMedia) > 0)
                            @php
                                $heroIsVideo = in_array(
                                    strtolower(pathinfo((string) $postMedia[0], PATHINFO_EXTENSION)),
                                    $vidExts,
                                    true,
                                );
                            @endphp
                            <div class="mb-4">
                                @if ($heroIsVideo)
                                    <video src="{{ asset($postMedia[0]) }}" class="single-blog-hero-img bg-dark mb-2"
                                        controls playsinline preload="metadata"></video>
                                @else
                                    <a href="{{ asset($postMedia[0]) }}" target="_blank" rel="noopener noreferrer">
                                        <img src="{{ asset($postMedia[0]) }}"
                                            alt="{{ $postHeadline }} — Janki Villa Darbhanga"
                                            class="single-blog-hero-img mb-2" fetchpriority="high" decoding="async">
                                    </a>
                                @endif

                                @if (count($postMedia) > 1)
                                    <div class="row g-2 mt-1">
                                        @foreach (array_slice($postMedia, 1) as $gIdx => $img)
                                            @php
                                                $itemIsVideo = in_array(
                                                    strtolower(pathinfo((string) $img, PATHINFO_EXTENSION)),
                                                    $vidExts,
                                                    true,
                                                );
                                            @endphp
                                            <div class="col-4 col-sm-3">
                                                @if ($itemIsVideo)
                                                    <video src="{{ asset($img) }}" class="rounded border w-100 bg-dark"
                                                        style="height: 85px; object-fit: cover;" controls playsinline
                                                        preload="metadata"></video>
                                                @else
                                                    <a href="{{ asset($img) }}" target="_blank"
                                                        rel="noopener noreferrer">
                                                        <img src="{{ asset($img) }}"
                                                            alt="{{ $postHeadline }} — Photo {{ $gIdx + 2 }}"
                                                            loading="lazy" decoding="async"
                                                            class="img-fluid rounded border w-100"
                                                            style="height: 85px; object-fit: cover;">
                                                    </a>
                                                @endif
                                            </div>
                                        @endforeach
                                    </div>
                                @endif
                            </div>
                        @endif

                        <div class="single-blog-content">{{ $post->description }}</div>

                        <!-- Posted By + Branch Box + Quick Share -->
                        <div class="posted-by-box">
                            <div style="font-size: 13.5px; color: var(--text-mid);">
                                <div class="fw-bold" style="color: var(--navy);">
                                    <i class="fas fa-pen-nib me-1" style="color: var(--gold);"></i> Posted By -
                                    {{ $post->author_name }}
                                </div>
                                <div class="small text-muted mt-1">
                                    <i class="fas fa-code-branch me-1" style="color: var(--gold);"></i> Branch -
                                    {{ $branchLabel }}
                                </div>
                            </div>
                            <div class="d-flex gap-2">
                                <a href="https://wa.me/?text={{ urlencode($postHeadline . ' - ' . $canonicalUrl) }}"
                                    target="_blank" rel="noopener noreferrer" class="share-btn bg-success text-white"
                                    title="Share on WhatsApp" aria-label="Share on WhatsApp">
                                    <i class="fab fa-whatsapp"></i>
                                </a>
                                <a href="https://www.facebook.com/sharer/sharer.php?u={{ urlencode($canonicalUrl) }}"
                                    target="_blank" rel="noopener noreferrer" class="share-btn bg-primary text-white"
                                    title="Share on Facebook" aria-label="Share on Facebook">
                                    <i class="fab fa-facebook-f"></i>
                                </a>
                            </div>
                        </div>
                    </article>
                </div>

                <!-- Sidebar: Recent Posts + Internal Project Links -->
                <aside class="col-lg-4">
                    <div class="sidebar-box shadow-sm mb-3">
                        <h2 class="fw-bold mb-3 pb-2 border-bottom"
                            style="font-family: var(--serif); color: var(--navy); font-size: 24px;">
                            Recent Updates
                        </h2>
                        @forelse($recentPosts as $recent)
                            @php
                                $rDateObj = $recent->approved_at ?? $recent->created_at;
                            @endphp
                            <div class="mb-3 pb-3 border-bottom">
                                <a href="{{ route('blogs.show', $recent->slug) }}"
                                    class="text-decoration-none fw-semibold d-block mb-1"
                                    style="color: var(--navy); font-size: 14px; line-height: 1.4;">
                                    {{ $recent->title ?: \Illuminate\Support\Str::limit(preg_replace('/\s+/', ' ', strip_tags((string) $recent->description)), 60) }}
                                </a>
                                <small class="text-muted" style="font-size: 11px;">
                                    <time
                                        datetime="{{ $rDateObj->toAtomString() }}">{{ $rDateObj->format('d M Y') }}</time>
                                    • {{ $recent->author_name }}
                                </small>
                            </div>
                        @empty
                            <p class="small text-muted mb-0">No other posts yet.</p>
                        @endforelse
                        <div class="mt-2">
                            <a href="{{ route('blogs.index') }}" class="text-decoration-none small fw-semibold"
                                style="color: var(--gold);">
                                View All Site Updates <i class="fas fa-arrow-right ms-1"></i>
                            </a>
                        </div>
                    </div>

                    <!-- Internal Linking CTA Box for Local SEO & Lead Capture -->
                    <div class="sidebar-cta-box shadow-sm">
                        <h2 class="h5 fw-bold mb-2"
                            style="font-family: var(--serif); font-size: 24px; color: var(--gold-light);">
                            Looking for Plots in Darbhanga?
                        </h2>
                        <p class="small mb-3" style="color: rgba(255,255,255,0.75); line-height: 1.6;">
                            Explore live layout maps, RERA-registered plots &amp; flexible EMI plans at Janki Villa by
                            Amitabh Builders.
                        </p>
                        <div class="d-grid gap-2">
                            <a href="{{ url('/#properties') }}" class="btn btn-sm fw-semibold py-2"
                                style="background: var(--gold); color: var(--navy);">
                                <i class="fas fa-city me-1"></i> View Projects &amp; Maps
                            </a>
                            <a href="{{ url('/#emi-plans') }}" class="btn btn-sm btn-outline-light fw-semibold py-2">
                                <i class="fas fa-calculator me-1"></i> Check EMI Calculator
                            </a>
                            <a href="tel:+919472467007" class="btn btn-sm btn-outline-warning fw-semibold py-2">
                                <i class="fas fa-phone-alt me-1"></i> Call +91 94724 67007
                            </a>
                        </div>
                    </div>
                </aside>
            </div>
        </div>
    </section>
@endsection
