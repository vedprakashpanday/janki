@extends('layout.frontend-app')

@php
    $currentPage = max(1, (int) request()->integer('page', 1));
    $indexTitle =
        $currentPage > 1
            ? "Blogs & Site Updates (Page {$currentPage}) — Janki Villa | Amitabh Builders Darbhanga"
            : 'Blogs & Site Updates — Janki Villa | Amitabh Builders Darbhanga';

    $indexMetaDesc =
        'Read daily site progress, project launches, plot updates, and real estate news from Janki Villa & Amitabh Builders in Darbhanga and Madhubani, Bihar.';

    $canonicalUrl = $currentPage > 1 ? url('/blogs?page=' . $currentPage) : route('blogs.index');

    $videoExts = ['mp4', 'mov', 'webm'];
    $firstOgImg = asset('uploads/harihomes1-logo.png');
    $schemaBlogItems = [];

    foreach ($posts as $idx => $p) {
        $pImages = is_array($p->images) ? $p->images : [];
        $pImgUrl = null;
        foreach ($pImages as $imgPath) {
            if (!in_array(strtolower(pathinfo((string) $imgPath, PATHINFO_EXTENSION)), $videoExts, true)) {
                $pImgUrl = asset($imgPath);
                break;
            }
        }
        if ($pImgUrl && $firstOgImg === asset('uploads/harihomes1-logo.png')) {
            $firstOgImg = $pImgUrl;
        }

        $pHeadline = trim(
            (string) ($p->title ?:
            \Illuminate\Support\Str::limit(
                preg_replace('/\s+/', ' ', strip_tags((string) $p->description)),
                65,
                '...',
            )),
        );
        $pDateIso = ($p->approved_at ?? $p->created_at)->toAtomString();

        $schemaBlogItems[] = [
            '@type' => 'ListItem',
            'position' => ($currentPage - 1) * $posts->perPage() + $idx + 1,
            'url' => route('blogs.show', $p->slug),
            'name' => $pHeadline,
            'item' => [
                '@type' => 'BlogPosting',
                'headline' => $pHeadline,
                'url' => route('blogs.show', $p->slug),
                'datePublished' => $pDateIso,
                'image' => $pImgUrl ?: asset('uploads/harihomes1-logo.png'),
                'author' => [
                    '@type' => 'Person',
                    'name' => $p->author_name ?: 'Amitabh Builders Team',
                ],
            ],
        ];
    }

    $blogListSchema = [
        '@context' => 'https://schema.org',
        '@type' => 'CollectionPage',
        'name' => $indexTitle,
        'description' => $indexMetaDesc,
        'url' => $canonicalUrl,
        'inLanguage' => 'en-IN',
        'mainEntity' => [
            '@type' => 'ItemList',
            'itemListElement' => $schemaBlogItems,
        ],
    ];

    $breadcrumbSchema = [
        '@context' => 'https://schema.org',
        '@type' => 'BreadcrumbList',
        'itemListElement' => [
            ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => url('/')],
            ['@type' => 'ListItem', 'position' => 2, 'name' => 'Blogs & Updates', 'item' => route('blogs.index')],
        ],
    ];
@endphp

@section('title', $indexTitle)
@section('meta_description', $indexMetaDesc)
@section('canonical_url', $canonicalUrl)
@section('og_type', 'website')
@section('og_image', $firstOgImg)

@push('og_extra')
    @if ($posts->previousPageUrl())
        <link rel="prev" href="{{ $posts->previousPageUrl() }}">
    @endif
    @if ($posts->nextPageUrl())
        <link rel="next" href="{{ $posts->nextPageUrl() }}">
    @endif
@endpush

@push('schema')
    <script type="application/ld+json">{!! json_encode($blogListSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
    <script type="application/ld+json">{!! json_encode($breadcrumbSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
@endpush

@push('styles')
    <style>
        .blog-hero {
            background: linear-gradient(135deg, var(--navy) 0%, #162a3d 100%);
            color: #fff;
            padding: 52px 16px 46px;
            text-align: center;
            border-bottom: 3px solid var(--gold);
        }

        .blog-breadcrumb {
            display: inline-flex;
            flex-wrap: wrap;
            justify-content: center;
            align-items: center;
            gap: 6px 8px;
            font-size: 12px;
            color: rgba(255, 255, 255, 0.78);
            margin-bottom: 14px;
            padding: 5px 14px;
            border-radius: 999px;
            background: rgba(255, 255, 255, 0.08);
            border: 1px solid rgba(212, 172, 90, 0.3);
        }

        .blog-breadcrumb a {
            color: var(--gold-light);
            text-decoration: none;
        }

        .blog-breadcrumb a:hover {
            text-decoration: underline;
        }

        .blog-hero .hero-badge {
            display: inline-block;
            font-size: 11px;
            letter-spacing: 2px;
            text-transform: uppercase;
            color: var(--gold-light);
            border: 1px solid rgba(212, 172, 90, 0.4);
            padding: 4px 14px;
            border-radius: 30px;
            margin-bottom: 12px;
        }

        .blog-hero h1 {
            font-family: var(--serif);
            font-size: 44px;
            font-weight: 600;
            color: #fff;
            margin-bottom: 8px;
        }

        .blog-hero p {
            color: rgba(255, 255, 255, 0.72);
            font-size: 14px;
            max-width: 580px;
            margin: 0 auto;
        }

        .blog-card {
            background: #fff;
            border: 1px solid rgba(184, 145, 58, 0.16);
            border-radius: 14px;
            overflow: hidden;
            transition: transform 0.25s ease, box-shadow 0.25s ease;
            height: 100%;
            display: flex;
            flex-direction: column;
        }

        .blog-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 14px 34px rgba(13, 27, 42, 0.1);
        }

        .blog-thumb-wrap {
            position: relative;
            overflow: hidden;
            background: var(--navy-mid);
            aspect-ratio: 16 / 10;
        }

        .blog-thumb {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.4s ease;
        }

        .blog-card:hover .blog-thumb {
            transform: scale(1.04);
        }

        .blog-date-pill {
            position: absolute;
            top: 12px;
            left: 12px;
            background: rgba(13, 27, 42, 0.88);
            color: var(--gold-light);
            font-size: 11px;
            font-weight: 600;
            padding: 4px 10px;
            border-radius: 6px;
            backdrop-filter: blur(4px);
            z-index: 2;
        }

        .blog-video-badge {
            position: absolute;
            bottom: 12px;
            right: 12px;
            background: rgba(13, 27, 42, 0.88);
            color: #fff;
            font-size: 11px;
            font-weight: 600;
            padding: 4px 10px;
            border-radius: 20px;
            backdrop-filter: blur(4px);
            z-index: 2;
        }

        .blog-body {
            padding: 20px;
            flex: 1;
            display: flex;
            flex-direction: column;
        }

        .blog-branch-tag {
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 1px;
            color: var(--gold);
            font-weight: 600;
            margin-bottom: 6px;
        }

        .blog-title {
            font-family: var(--serif);
            font-size: 23px;
            font-weight: 600;
            color: var(--navy);
            margin-bottom: 10px;
            line-height: 1.25;
        }

        .blog-excerpt {
            font-size: 13.5px;
            color: var(--text-mid);
            line-height: 1.65;
            margin-bottom: 16px;
            flex: 1;
        }

        .blog-footer {
            border-top: 1px solid #f1ece2;
            padding-top: 12px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 8px;
        }

        .blog-author {
            font-size: 12px;
            color: var(--text-muted);
            line-height: 1.3;
        }

        .blog-author strong {
            color: var(--navy);
            display: block;
        }

        .btn-read-more {
            background: var(--navy);
            color: var(--gold-light);
            font-size: 11px;
            font-weight: 600;
            text-decoration: none;
            padding: 7px 14px;
            border-radius: 6px;
            letter-spacing: 0.6px;
            text-transform: uppercase;
            white-space: nowrap;
            transition: 0.2s;
        }

        .btn-read-more:hover {
            background: var(--gold);
            color: #fff;
        }

        @media (max-width: 576px) {
            .blog-hero {
                padding: 36px 12px 32px;
            }

            .blog-hero h1 {
                font-size: 30px;
            }

            .blog-body {
                padding: 14px;
            }

            .blog-title {
                font-size: 20px;
            }
        }
    </style>
@endpush

@section('content')
    <section class="blog-hero">
        <div class="container">
            <nav class="blog-breadcrumb" aria-label="Breadcrumb">
                <a href="{{ url('/') }}">Home</a>
                <span>/</span>
                <span aria-current="page">Blogs &amp; Site Updates</span>
            </nav>
            <div>
                <span class="hero-badge">Official Updates</span>
            </div>
            <h1>Blogs &amp; Site News</h1>
            <p>Latest project updates, site progress, plot launches, and real estate insights from Amitabh Builders &amp;
                Developers in Darbhanga &amp; Madhubani.</p>
        </div>
    </section>

    <section class="py-4 py-md-5">
        <div class="container px-2 px-md-3">
            @if ($posts->count() > 0)
                <div class="row g-3 g-md-4">
                    @foreach ($posts as $post)
                        @php
                            $images = is_array($post->images) ? $post->images : [];
                            $firstPath = count($images) > 0 ? $images[0] : null;
                            $thumb = $firstPath ? asset($firstPath) : null;
                            $isVideo =
                                $firstPath &&
                                in_array(strtolower(pathinfo($firstPath, PATHINFO_EXTENSION)), ['mp4', 'mov', 'webm']);
                            $cardTitle = trim(
                                (string) ($post->title ?:
                                \Illuminate\Support\Str::limit(
                                    preg_replace('/\s+/', ' ', strip_tags((string) $post->description)),
                                    65,
                                    '...',
                                )),
                            );
                            $postDateObj = $post->approved_at ?? $post->created_at;
                        @endphp
                        <div class="col-12 col-md-6 col-lg-4">
                            <article class="blog-card">
                                @if ($thumb)
                                    <a href="{{ route('blogs.show', $post->slug) }}" class="blog-thumb-wrap d-block"
                                        aria-label="Read {{ $cardTitle }}">
                                        @if ($isVideo)
                                            <video src="{{ $thumb }}#t=0.5" class="blog-thumb bg-dark" muted
                                                playsinline preload="metadata"></video>
                                            <span class="blog-video-badge"><i class="fas fa-play me-1"></i> Video</span>
                                        @else
                                            <img src="{{ $thumb }}" alt="{{ $cardTitle }} — Janki Villa Darbhanga"
                                                class="blog-thumb" loading="lazy" decoding="async">
                                        @endif
                                        <time class="blog-date-pill" datetime="{{ $postDateObj->toAtomString() }}">
                                            <i class="far fa-calendar-alt me-1"></i>{{ $postDateObj->format('d M Y') }}
                                        </time>
                                    </a>
                                @endif

                                <div class="blog-body">
                                    <div class="blog-branch-tag">
                                        <i class="fas fa-map-marker-alt me-1"></i>{{ $post->branch_name ?? 'Head Office' }}
                                        @if (!$thumb)
                                            <time class="text-muted ms-2" datetime="{{ $postDateObj->toAtomString() }}">•
                                                {{ $postDateObj->format('d M Y') }}</time>
                                        @endif
                                    </div>

                                    <h2 class="blog-title">
                                        <a href="{{ route('blogs.show', $post->slug) }}" class="text-decoration-none"
                                            style="color: inherit;">
                                            {{ $cardTitle }}
                                        </a>
                                    </h2>

                                    <p class="blog-excerpt">
                                        {{ \Illuminate\Support\Str::limit(preg_replace('/\s+/', ' ', strip_tags((string) $post->description)), 135) }}
                                    </p>

                                    <div class="blog-footer">
                                        <div class="blog-author">
                                            <span style="font-size: 10.5px;">Posted By</span>
                                            <strong>{{ $post->author_name }}</strong>
                                        </div>
                                        <a href="{{ route('blogs.show', $post->slug) }}" class="btn-read-more">
                                            Read <i class="fas fa-arrow-right ms-1"></i>
                                        </a>
                                    </div>
                                </div>
                            </article>
                        </div>
                    @endforeach
                </div>

                <div class="d-flex justify-content-center mt-4 mt-md-5">
                    {{ $posts->links('pagination::bootstrap-5') }}
                </div>
            @else
                <div class="text-center py-5">
                    <i class="fas fa-newspaper fa-3x mb-3" style="color: var(--gold); opacity: 0.5;"></i>
                    <h2 class="h5" style="color: var(--navy);">No blog posts published yet.</h2>
                    <p class="text-muted small">Check back soon for updates from our team.</p>
                </div>
            @endif
        </div>
    </section>
@endsection
