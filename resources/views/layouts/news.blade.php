<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full bg-white">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ $title ?? 'Breaking News, Latest Headlines & In-Depth Analysis' }} - {{ \App\Models\SiteSetting::get('site_name', 'Kisii TV') }}</title>
    <meta name="description" content="{{ $metaDescription ?? \App\Models\SiteSetting::get('site_description', 'Kisii TV (Amandegere Y\'Omogusii) delivers fearless investigations, breaking news, politics, devolution, business, culture, and national Kenyan affairs.') }}">
    <meta name="keywords" content="{{ $metaKeywords ?? \App\Models\SiteSetting::get('site_keywords', 'Kisii TV, Amandegere Y’omogusii, Kisii News, Kenya Breaking News, Kevin Ombwori, Gusii Politics, Nyamira News, Devolution Kenya, Gusii Culture') }}">
    <meta name="author" content="{{ $authorName ?? 'Kisii TV Newsroom' }}">
    <meta name="robots" content="index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1">
    <meta name="google-site-verification" content="TVCSjm1BF7YJLuXkz3iBPhwy-ZqlctUpzsKAAh_V0LI" />
    <link rel="canonical" href="{{ $canonicalUrl ?? url()->current() }}">

    <!-- Local & Regional SEO Geo Tags -->
    <meta name="geo.region" content="KE-16">
    <meta name="geo.placename" content="Kisii, Kenya">
    <meta name="geo.position" content="-0.6817;34.7667">
    <meta name="ICBM" content="-0.6817, 34.7667">

    <!-- Open Graph Protocol (Facebook, WhatsApp, LinkedIn) -->
    <meta property="og:site_name" content="{{ \App\Models\SiteSetting::get('site_name', 'Kisii TV') }} - {{ \App\Models\SiteSetting::get('site_tagline', 'Amandegere Y\'Omogusii') }}">
    <meta property="og:locale" content="en_KE">
    <meta property="og:type" content="{{ $ogType ?? 'website' }}">
    <meta property="og:title" content="{{ $ogTitle ?? ($title ?? 'Breaking News, Latest Headlines & In-Depth Analysis') . ' - ' . \App\Models\SiteSetting::get('site_name', 'Kisii TV') }}">
    <meta property="og:description" content="{{ $ogDescription ?? ($metaDescription ?? \App\Models\SiteSetting::get('site_description')) }}">
    <meta property="og:url" content="{{ $ogUrl ?? ($canonicalUrl ?? url()->current()) }}">
    <meta property="og:image" content="{{ $ogImage ?? (\App\Models\SiteSetting::get('site_logo') ?: asset('images/kisii-tv-logo.png')) }}">
    <meta property="og:image:alt" content="{{ \App\Models\SiteSetting::get('site_name', 'Kisii TV') }} Logo">
    @yield('extra_og_tags')

    <!-- Twitter / X Cards -->
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:site" content="@kisiitv">
    <meta name="twitter:creator" content="@kisiitv">
    <meta name="twitter:title" content="{{ $ogTitle ?? ($title ?? 'Breaking News, Latest Headlines & In-Depth Analysis') . ' - ' . \App\Models\SiteSetting::get('site_name', 'Kisii TV') }}">
    <meta name="twitter:description" content="{{ $ogDescription ?? ($metaDescription ?? \App\Models\SiteSetting::get('site_description')) }}">
    <meta name="twitter:image" content="{{ $ogImage ?? (\App\Models\SiteSetting::get('site_logo') ?: asset('images/kisii-tv-logo.png')) }}">

    <!-- Favicon & Mobile Touch Icons -->
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">
    <link rel="shortcut icon" href="{{ asset('favicon.ico') }}">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ \App\Models\SiteSetting::get('site_favicon') ?: asset('favicon-32x32.png') }}">
    <link rel="icon" type="image/png" sizes="16x16" href="{{ \App\Models\SiteSetting::get('site_favicon') ?: asset('favicon-16x16.png') }}">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ \App\Models\SiteSetting::get('site_favicon') ?: asset('apple-touch-icon.png') }}">
    <link rel="manifest" href="{{ asset('site.webmanifest') }}">
    <meta name="theme-color" content="#141414">

    <!-- News RSS Syndication Auto-Discovery -->
    <link rel="alternate" type="application/rss+xml" title="{{ \App\Models\SiteSetting::get('site_name', 'Kisii TV') }} RSS Feed" href="{{ route('seo.rss') }}">
    <link rel="sitemap" type="application/xml" title="Sitemap" href="{{ route('seo.sitemap') }}">

    <!-- Google Fonts: Playfair Display for Editorial Headlines & Instrument Sans for Sharp Copy -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Instrument+Sans:ital,wght@0,400..700;1,400..700&family=Playfair+Display:ital,wght@0,600;0,700;0,900;1,600&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <!-- JSON-LD Structured Data: NewsMediaOrganization & WebSite -->
    <script type="application/ld+json">
    {
        "@@context": "https://schema.org",
        "@graph": [
            {
                "@type": "NewsMediaOrganization",
                "@id": "{{ url('/#organization') }}",
                "name": "{{ \App\Models\SiteSetting::get('site_name', 'Kisii TV') }}",
                "alternateName": ["Kisii TV News", "Kisii TV Amandegere Y'Omogusii", "Kisii Television"],
                "url": "{{ url('/') }}",
                "logo": {
                    "@type": "ImageObject",
                    "@id": "{{ url('/#logo') }}",
                    "url": "{{ \App\Models\SiteSetting::get('site_logo') ?: asset('images/kisii-tv-logo.png') }}",
                    "caption": "{{ \App\Models\SiteSetting::get('site_name', 'Kisii TV') }}"
                },
                "image": "{{ \App\Models\SiteSetting::get('site_logo') ?: asset('images/kisii-tv-logo.png') }}",
                "slogan": "{{ \App\Models\SiteSetting::get('site_tagline', 'Amandegere Y\'Omogusii') }}",
                "description": "{{ \App\Models\SiteSetting::get('site_description') }}",
                "email": "{{ \App\Models\SiteSetting::get('contact_email', 'kisiitelevision@gmail.com') }}",
                "telephone": "{{ \App\Models\SiteSetting::get('contact_phone', '+254726547363') }}",
                "address": {
                    "@type": "PostalAddress",
                    "streetAddress": "{{ \App\Models\SiteSetting::get('newsroom_address', 'Sansora Complex, Kisii Town & Nairobi Media Center') }}",
                    "addressLocality": "Kisii",
                    "addressRegion": "Kisii County",
                    "addressCountry": "KE"
                },
                "sameAs": [
                    "{{ \App\Models\SiteSetting::get('social_youtube', 'https://www.youtube.com/@kisiitv') }}",
                    "{{ \App\Models\SiteSetting::get('social_facebook', 'https://www.facebook.com/KisiitvAmandegere') }}",
                    "{{ \App\Models\SiteSetting::get('social_tiktok', 'https://www.tiktok.com/@kevinombworisnr') }}",
                    "{{ \App\Models\SiteSetting::get('social_x', 'https://x.com/kisiitv') }}",
                    "{{ \App\Models\SiteSetting::get('social_instagram', 'https://www.instagram.com/kisiitv') }}",
                    "{{ \App\Models\SiteSetting::get('social_whatsapp', 'https://wa.me/254726547363') }}"
                ]
            },
            {
                "@type": "WebSite",
                "@id": "{{ url('/#website') }}",
                "url": "{{ url('/') }}",
                "name": "{{ \App\Models\SiteSetting::get('site_name', 'Kisii TV') }}",
                "publisher": { "@id": "{{ url('/#organization') }}" },
                "inLanguage": "en-KE",
                "potentialAction": {
                    "@type": "SearchAction",
                    "target": "{{ url('/#search') }}?q={search_term_string}",
                    "query-input": "required name=search_term_string"
                }
            }
        ]
    }
    </script>
    @stack('schema')

    <!-- Google Search Console Verification -->
    @if(($googleVerification = trim((string) \App\Models\SiteSetting::get('google_site_verification', ''))) && $googleVerification !== 'TVCSjm1BF7YJLuXkz3iBPhwy-ZqlctUpzsKAAh_V0LI')
        <meta name="google-site-verification" content="{{ $googleVerification }}">
    @endif

    <!-- Google Analytics 4 (GA4) & Custom Analytics -->
    @if((bool) \App\Models\SiteSetting::get('google_analytics_enabled', false))
        @if($gaMeasurementId = trim((string) \App\Models\SiteSetting::get('google_analytics_id', '')))
            <script async src="https://www.googletagmanager.com/gtag/js?id={{ urlencode($gaMeasurementId) }}"></script>
            <script>
                window.dataLayer = window.dataLayer || [];
                function gtag(){dataLayer.push(arguments);}
                gtag('js', new Date());
                gtag('config', '{{ addslashes($gaMeasurementId) }}');
            </script>
        @endif
        @if($gaCustomScript = trim((string) \App\Models\SiteSetting::get('google_analytics_custom_script', '')))
            {!! $gaCustomScript !!}
        @endif
    @endif

    <!-- Google AdSense Auto Ads & Head Script -->
    @if((bool) \App\Models\SiteSetting::get('adsense_enabled', false))
        @if($adsenseClientId = \App\Models\SiteSetting::normalizedAdsenseClientId())
            <meta name="google-adsense-account" content="{{ $adsenseClientId }}">
            @if((bool) \App\Models\SiteSetting::get('adsense_auto_ads', true))
                <script async src="https://pagead2.googlesyndication.com/pagead/js/adsbygoogle.js?client={{ urlencode($adsenseClientId) }}" crossorigin="anonymous"></script>
            @endif
        @endif
        @if($adsenseHeadScript = trim((string) \App\Models\SiteSetting::get('adsense_head_script', '')))
            {!! $adsenseHeadScript !!}
        @endif
    @endif

    <style>
        :root {
            --brand-primary: {{ \App\Models\SiteSetting::get('primary_color', '#141414') }};
            --brand-accent: {{ \App\Models\SiteSetting::get('accent_color', '#0151d6') }};
            --brand-header-bg: {{ \App\Models\SiteSetting::get('header_bg_color', '#141414') }};
            --brand-ticker-bg: {{ \App\Models\SiteSetting::get('ticker_bg_color', '#141414') }};
        }
        .font-headline {
            font-family: 'Instrument Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            letter-spacing: -0.02em;
        }
        .font-sans-body {
            font-family: 'Instrument Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
        }
        .editorial-rule {
            border-bottom: 2px solid #141414;
        }
        .editorial-subrule {
            border-bottom: 1px solid #e5e5e5;
        }
        [x-cloak] {
            display: none !important;
        }
        .no-scrollbar::-webkit-scrollbar {
            display: none;
        }
        .no-scrollbar {
            -ms-overflow-style: none;
            scrollbar-width: none;
        }
    </style>
</head>
@php
    $globalActiveGateways = \App\Models\PaymentGateway::cachedActivePublic();
    $globalDefaultGateway = $globalActiveGateways->first()?->code ?? 'paystack';
    $headerActiveEvent = \App\Models\Event::cachedHeaderEvent();
    $headerPromotedSod = \App\Models\LiveStream::cachedHeaderSodStream();
    $showEventsInMenu = (bool) \App\Models\SiteSetting::get('show_events_in_menu', true);
@endphp
<body class="min-h-full font-sans-body antialiased text-[#141414] bg-white flex flex-col justify-between selection:bg-[#0151d6] selection:text-white" x-data="{ mobileMenuOpen: false, searchOpen: false, globalDonateOpen: false, globalAmount: '500', globalGateway: '{{ $globalDefaultGateway }}' }" @open-donate-modal.window="globalDonateOpen = true; if ($event.detail && $event.detail.amount) globalAmount = $event.detail.amount; if ($event.detail && $event.detail.gateway) globalGateway = $event.detail.gateway;">

    <!-- 1. MINIMAL CORPORATE TOP UTILITY BAR (Desktop Only) -->
    <div class="hidden md:block bg-[#141414] text-neutral-300 text-[11px] border-b border-neutral-800">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-9 flex items-center justify-between gap-4">
            <div class="flex items-center gap-3 text-neutral-400">
                <span class="font-medium tracking-wide">
                    {{ now()->timezone('Africa/Nairobi')->format('l, F j, Y') }}
                </span>
                <span class="text-neutral-700">&middot;</span>
                <span class="uppercase tracking-widest text-[10px] font-semibold text-neutral-400">{{ \App\Models\SiteSetting::get('site_tagline', "Amandegere Y'Omogusii") }}</span>
            </div>

            <div class="hidden lg:flex items-center gap-4 text-neutral-400">
                <a href="{{ \App\Models\SiteSetting::get('social_youtube', 'https://www.youtube.com/@kisiitv') }}" target="_blank" rel="noopener" class="hover:text-white transition" title="YouTube @kisiitv">YouTube</a>
                <a href="{{ \App\Models\SiteSetting::get('social_facebook', 'https://www.facebook.com/KisiitvAmandegere') }}" target="_blank" rel="noopener" class="hover:text-white transition" title="Facebook @KisiitvAmandegere">Facebook</a>
                <a href="{{ \App\Models\SiteSetting::get('social_tiktok', 'https://www.tiktok.com/@kevinombworisnr') }}" target="_blank" rel="noopener" class="hover:text-white transition" title="TikTok @kevinombworisnr">TikTok</a>
                <a href="{{ \App\Models\SiteSetting::get('social_x', 'https://x.com/kisiitv') }}" target="_blank" rel="noopener" class="hover:text-white transition font-semibold" title="X / Twitter @kisiitv">𝕏</a>
                <a href="{{ \App\Models\SiteSetting::get('social_whatsapp', 'https://wa.me/254726547363') }}" target="_blank" rel="noopener" class="text-emerald-400 hover:text-emerald-300 transition font-semibold" title="WhatsApp Hotline {{ \App\Models\SiteSetting::get('contact_phone', '+254 726 547 363') }}">Hotline</a>
            </div>

            <div class="flex items-center gap-3.5">
                <a href="{{ route('donations.index') }}" @click.prevent="$dispatch('open-donate-modal')" class="text-neutral-200 hover:text-[#4d94ff] transition font-semibold uppercase tracking-wider text-[10px] cursor-pointer">
                    Support Kisii TV
                </a>

                <span class="text-neutral-700">|</span>

                @auth
                    <div class="relative" x-data="{ userMenuOpen: false }" @click.outside="userMenuOpen = false">
                        <button type="button" @click="userMenuOpen = !userMenuOpen"
                            class="flex items-center gap-1.5 py-0.5 px-2 bg-neutral-900 hover:bg-neutral-800 text-neutral-200 hover:text-white transition focus:outline-none border border-neutral-700 cursor-pointer">
                            <img src="{{ auth()->user()->avatar_url }}" alt="{{ auth()->user()->username }}"
                                class="w-4 h-4 rounded-full object-cover shrink-0">
                            <span class="text-[11px] font-mono text-[#4d94ff]">{{ '@' . auth()->user()->username }}</span>
                            <svg class="w-3 h-3 text-neutral-400 transition-transform duration-150" :class="{ 'rotate-180': userMenuOpen }" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                        </button>

                        <div x-show="userMenuOpen"
                            x-transition:enter="transition ease-out duration-100"
                            x-transition:enter-start="opacity-0 scale-95"
                            x-transition:enter-end="opacity-100 scale-100"
                            x-transition:leave="transition ease-in duration-75"
                            x-transition:leave-start="opacity-100 scale-100"
                            x-transition:leave-end="opacity-0 scale-95"
                            style="display: none;"
                            class="absolute right-0 mt-2 w-64 bg-white text-neutral-900 border border-neutral-200 shadow-xl py-1.5 z-50 text-xs">

                            <div class="px-4 py-2.5 border-b border-neutral-100 flex items-center gap-3">
                                <img src="{{ auth()->user()->avatar_url }}" alt="{{ auth()->user()->name }}"
                                    class="w-9 h-9 rounded-full object-cover border border-neutral-200 shrink-0">
                                <div class="min-w-0 grow">
                                    <div class="font-bold text-neutral-950 truncate">{{ auth()->user()->name }}</div>
                                    <div class="font-mono text-[11px] text-neutral-500 truncate">{{ '@' . auth()->user()->username }}</div>
                                    <div class="text-[10px] text-neutral-400 truncate">{{ auth()->user()->job_title ?? 'Kisii TV Staff' }}</div>
                                </div>
                            </div>

                            <div class="py-1">
                                @if(auth()->user()->canAccessAdmin())
                                    <a href="{{ route('admin.profile.edit') }}"
                                        class="flex items-center gap-2.5 px-4 py-2 text-neutral-700 hover:bg-neutral-100 hover:text-neutral-950 transition">
                                        <span class="font-semibold">Profile Settings &amp; Info</span>
                                    </a>
                                    <a href="{{ route('admin.dashboard') }}"
                                        class="flex items-center gap-2.5 px-4 py-2 text-neutral-700 hover:bg-neutral-100 hover:text-neutral-950 transition">
                                        <span>Newsroom Editorial Desk</span>
                                    </a>
                                    @if(auth()->user()->isAdmin())
                                        <a href="{{ route('admin.settings.index') }}"
                                            class="flex items-center gap-2.5 px-4 py-2 text-neutral-700 hover:bg-neutral-100 hover:text-neutral-950 transition">
                                            <span>Platform &amp; Theme Settings</span>
                                        </a>
                                    @endif
                                @else
                                    <a href="{{ route('events.index') }}"
                                        class="flex items-center gap-2.5 px-4 py-2 text-neutral-700 hover:bg-neutral-100 hover:text-neutral-950 transition">
                                        <span>Browse Kisii TV Events</span>
                                    </a>
                                @endif
                            </div>

                            <div class="pt-1 border-t border-neutral-100">
                                <form method="POST" action="{{ route('logout') }}" class="w-full">
                                    @csrf
                                    <button type="submit"
                                        class="w-full flex items-center gap-2.5 px-4 py-2 text-neutral-500 hover:text-[#d9252a] hover:bg-neutral-50 transition text-left cursor-pointer">
                                        <span>Sign Out</span>
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                @else
                    <div class="flex items-center gap-2.5">
                        <a href="{{ route('login') }}" class="text-neutral-300 hover:text-white font-medium">Staff Login</a>
                        <span class="text-neutral-700">/</span>
                        <a href="{{ route('register') }}" class="text-neutral-300 hover:text-white font-medium">Join</a>
                    </div>
                @endauth
            </div>
        </div>
    </div>

    <!-- 2. SLEEK STICKY AL JAZEERA STYLE WHITE MASTHEAD & SINGLE-ROW NAVIGATION -->
    <header class="sticky top-0 z-40 bg-white border-b border-neutral-200">
        @php
            $mainNavLimit = 7;
            $primaryNavCategories = $navCategories->take($mainNavLimit);
            $moreNavCategories = $navCategories->skip($mainNavLimit);
        @endphp

        <div class="max-w-7xl mx-auto px-3 sm:px-6 lg:px-8">
            <div class="h-14 sm:h-16 flex items-center justify-between gap-4">
                <!-- Left: Minimal Brand Mark -->
                <a href="{{ route('home') }}" class="group flex items-center gap-2.5 shrink-0 min-w-0">
                    <img src="{{ \App\Models\SiteSetting::get('site_logo') ?: asset('images/kisii-tv-logo.png') }}"
                        alt="{{ \App\Models\SiteSetting::get('site_name', 'Kisii TV') }}"
                        class="h-8 sm:h-10 w-auto object-contain shrink-0">
                    <div class="flex flex-col leading-none">
                        <span class="text-lg sm:text-xl font-black font-headline tracking-tight text-[#141414] flex items-center gap-0.5">
                            <span>KISII</span><span class="text-[#0151d6]">TV</span>
                        </span>
                        <span class="hidden sm:block text-[9px] font-semibold uppercase tracking-[0.14em] text-neutral-500 mt-0.5 truncate max-w-[160px]">
                            {{ \App\Models\SiteSetting::get('site_tagline', "Amandegere Y'Omogusii") }}
                        </span>
                    </div>
                </a>

                <!-- Center: Clean Desktop Section Links -->
                <nav class="hidden md:flex items-center gap-0.5 lg:gap-1 h-full overflow-visible">
                    <a href="{{ route('home') }}"
                        class="h-full inline-flex items-center px-2.5 text-[13px] font-semibold tracking-tight whitespace-nowrap border-b-2 transition {{ request()->is('/') ? 'border-[#0151d6] text-[#141414] font-bold' : 'border-transparent text-neutral-700 hover:text-[#141414] hover:border-neutral-300' }}">
                        Home
                    </a>

                    @foreach($primaryNavCategories as $cat)
                        <div class="relative h-full flex items-center group" x-data="{ open: false }" @mouseenter="open = true" @mouseleave="open = false">
                            <a href="{{ route('categories.show', $cat->slug) }}"
                                class="h-full inline-flex items-center gap-1 px-2 lg:px-2.5 text-[13px] font-semibold tracking-tight whitespace-nowrap border-b-2 transition {{ request()->is('category/'.$cat->slug) ? 'border-[#0151d6] text-[#141414] font-bold' : 'border-transparent text-neutral-700 hover:text-[#141414] hover:border-neutral-300' }}">
                                <span>{{ $cat->name }}</span>
                                @if($cat->children->isNotEmpty())
                                    <svg class="w-3 h-3 text-neutral-400 group-hover:text-neutral-900" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                                    </svg>
                                @endif
                            </a>

                            @if($cat->children->isNotEmpty())
                                <div x-show="open"
                                    x-cloak
                                    style="display: none;"
                                    x-transition:enter="transition ease-out duration-100"
                                    x-transition:enter-start="opacity-0 translate-y-1"
                                    x-transition:enter-end="opacity-100 translate-y-0"
                                    x-transition:leave="transition ease-in duration-75"
                                    x-transition:leave-start="opacity-100 translate-y-0"
                                    x-transition:leave-end="opacity-0 translate-y-1"
                                    class="absolute left-0 top-full w-52 bg-white text-neutral-900 shadow-lg border border-neutral-200 border-t-2 border-t-[#0151d6] py-1.5 z-50">
                                    @foreach($cat->children as $sub)
                                        <a href="{{ route('categories.show', $sub->slug) }}" class="block px-4 py-2 text-xs font-medium text-neutral-700 hover:bg-neutral-50 hover:text-[#141414] transition">
                                            {{ $sub->name }}
                                        </a>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    @endforeach

                    @if($moreNavCategories->isNotEmpty())
                        <div class="relative h-full flex items-center group" x-data="{ open: false }" @mouseenter="open = true" @mouseleave="open = false">
                            <button type="button"
                                class="h-full inline-flex items-center gap-1 px-2.5 text-[13px] font-semibold tracking-tight text-neutral-600 hover:text-[#141414] border-b-2 border-transparent hover:border-neutral-300 transition whitespace-nowrap cursor-pointer">
                                <span>More</span>
                                <svg class="w-3 h-3 text-neutral-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                                </svg>
                            </button>

                            <div x-show="open"
                                x-cloak
                                style="display: none;"
                                x-transition:enter="transition ease-out duration-100"
                                x-transition:enter-start="opacity-0 translate-y-1"
                                x-transition:enter-end="opacity-100 translate-y-0"
                                x-transition:leave="transition ease-in duration-75"
                                x-transition:leave-start="opacity-100 translate-y-0"
                                x-transition:leave-end="opacity-0 translate-y-1"
                                class="absolute right-0 top-full w-64 bg-white text-neutral-900 shadow-xl border border-neutral-200 border-t-2 border-t-[#0151d6] p-3 z-50 divide-y divide-neutral-100">
                                <div class="text-[10px] font-bold uppercase tracking-widest text-neutral-500 pb-2 px-2">
                                    More News Sections
                                </div>
                                <div class="pt-1.5 space-y-0.5">
                                    @foreach($moreNavCategories as $cat)
                                        <a href="{{ route('categories.show', $cat->slug) }}" class="flex items-center justify-between px-2 py-1.5 text-xs font-semibold text-neutral-800 hover:bg-neutral-50 hover:text-[#141414] transition">
                                            <span>{{ $cat->name }}</span>
                                            @if($cat->children->isNotEmpty())
                                                <span class="text-[10px] text-neutral-400">({{ $cat->children->count() }})</span>
                                            @endif
                                        </a>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    @endif

                    @if($showEventsInMenu)
                        <a href="{{ route('events.index') }}"
                            class="h-full inline-flex items-center gap-1.5 px-2.5 text-[13px] font-semibold tracking-tight whitespace-nowrap border-b-2 transition {{ request()->is('events*') ? 'border-[#0151d6] text-[#141414] font-bold' : 'border-transparent text-neutral-700 hover:text-[#141414] hover:border-neutral-300' }}">
                            @if($headerActiveEvent)
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-600"></span>
                            @endif
                            <span>Events</span>
                        </a>
                    @endif
                </nav>

                <!-- Right: Live, Donate, Search & Mobile Toggle -->
                <div class="flex items-center gap-2 shrink-0">
                    <a href="{{ route('live.index') }}"
                        class="inline-flex items-center gap-1.5 px-2.5 py-1.5 border border-neutral-900 text-[#141414] hover:bg-[#141414] hover:text-white text-[11px] font-bold uppercase tracking-wider transition">
                        <span class="w-1.5 h-1.5 rounded-full bg-[#d9252a] animate-pulse"></span>
                        <span class="hidden sm:inline">Live TV</span>
                        <span class="sm:hidden">Live</span>
                    </a>

                    <a href="{{ route('donations.index') }}" @click.prevent="$dispatch('open-donate-modal')"
                        class="inline-flex items-center gap-1 px-2.5 py-1.5 bg-[#141414] hover:bg-[#0151d6] text-white hover:text-white text-[11px] font-bold uppercase tracking-wider transition cursor-pointer">
                        <span>Donate</span>
                    </a>

                    <button type="button" @click="searchOpen = !searchOpen" aria-label="Search"
                        class="p-2 text-neutral-700 hover:text-[#141414] hover:bg-neutral-100 transition cursor-pointer">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                        </svg>
                    </button>

                    <button type="button" @click="mobileMenuOpen = !mobileMenuOpen" aria-label="Menu"
                        class="md:hidden p-1.5 text-neutral-800 hover:bg-neutral-100 focus:outline-none">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path x-show="!mobileMenuOpen" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"></path>
                            <path x-show="mobileMenuOpen" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                        </svg>
                    </button>
                </div>
            </div>

            <!-- Mobile Clean Horizontal Scrollable Section Strip -->
            <div class="flex md:hidden items-center gap-4 overflow-x-auto no-scrollbar border-t border-neutral-100 py-2">
                <a href="{{ route('home') }}"
                    class="text-xs font-semibold uppercase tracking-wider whitespace-nowrap shrink-0 pb-0.5 {{ request()->is('/') ? 'text-[#141414] border-b-2 border-[#0151d6]' : 'text-neutral-600' }}">
                    Home
                </a>
                @foreach($navCategories as $cat)
                    <a href="{{ route('categories.show', $cat->slug) }}"
                        class="text-xs font-semibold uppercase tracking-wider whitespace-nowrap shrink-0 pb-0.5 {{ request()->is('category/'.$cat->slug) ? 'text-[#141414] border-b-2 border-[#0151d6]' : 'text-neutral-600' }}">
                        {{ $cat->name }}
                    </a>
                @endforeach
                @if($showEventsInMenu)
                    <a href="{{ route('events.index') }}"
                        class="text-xs font-semibold uppercase tracking-wider whitespace-nowrap shrink-0 pb-0.5 {{ request()->is('events*') ? 'text-[#141414] border-b-2 border-[#0151d6]' : 'text-neutral-600' }}">
                        Events
                    </a>
                @endif
            </div>
        </div>

        <!-- Dropdown Search Drawer -->
        <div x-show="searchOpen" x-cloak style="display: none;" x-transition class="bg-[#f7f7f7] border-t border-neutral-200 py-4 px-4">
            <div class="max-w-3xl mx-auto">
                <form action="#" method="GET" class="relative flex items-center">
                    <input type="text" name="q" placeholder="Search breaking news, politics, business, county developments..."
                        class="w-full bg-white text-[#141414] placeholder-neutral-400 px-4 py-2.5 text-sm border border-neutral-300 focus:outline-none focus:border-[#141414]">
                    <button type="submit" class="bg-[#141414] hover:bg-[#0151d6] text-white hover:text-white px-5 py-2.5 font-bold text-xs uppercase tracking-wider transition shrink-0 cursor-pointer">
                        Search
                    </button>
                </form>
            </div>
        </div>

        <!-- Mobile Drawer -->
        <div x-show="mobileMenuOpen" x-cloak style="display: none;" x-transition class="md:hidden bg-[#141414] text-white border-t border-neutral-800 px-4 py-4 space-y-2.5">
            <div class="grid grid-cols-2 gap-2 pb-3 border-b border-neutral-800">
                <a href="{{ route('donations.index') }}" @click="mobileMenuOpen = false; $dispatch('open-donate-modal')" class="px-3 py-2 text-center text-xs font-bold uppercase tracking-wider text-white bg-[#0151d6] hover:bg-[#0040ad] flex items-center justify-center transition cursor-pointer">
                    <span>Support Kisii TV</span>
                </a>
                <a href="{{ route('live.index') }}" class="px-3 py-2 text-center text-xs font-bold uppercase tracking-wider text-white bg-[#d9252a] flex items-center justify-center gap-1.5 transition">
                    <span class="w-1.5 h-1.5 rounded-full bg-white animate-pulse"></span>
                    <span>Watch Live</span>
                </a>
            </div>

            <a href="{{ route('home') }}" class="block px-2 py-2 text-sm font-bold uppercase tracking-wider text-white border-b border-neutral-800">
                Home
            </a>
            @foreach($navCategories as $cat)
                <div class="border-b border-neutral-800 pb-1">
                    <a href="{{ route('categories.show', $cat->slug) }}" class="block px-2 py-2 text-sm font-semibold uppercase tracking-wider text-neutral-200">
                        {{ $cat->name }}
                    </a>
                    @if($cat->children->isNotEmpty())
                        <div class="pl-5 space-y-1 pb-1">
                            @foreach($cat->children as $sub)
                                <a href="{{ route('categories.show', $sub->slug) }}" class="block py-1 text-xs text-neutral-400 hover:text-white">
                                    {{ $sub->name }}
                                </a>
                            @endforeach
                        </div>
                    @endif
                </div>
            @endforeach

            <div class="pt-3 flex items-center justify-between text-xs text-neutral-400">
                <span>Follow Us</span>
                <div class="flex items-center gap-3">
                    <a href="{{ \App\Models\SiteSetting::get('social_youtube', 'https://www.youtube.com/@kisiitv') }}" target="_blank" rel="noopener" class="hover:text-white">YouTube</a>
                    <a href="{{ \App\Models\SiteSetting::get('social_facebook', 'https://www.facebook.com/KisiitvAmandegere') }}" target="_blank" rel="noopener" class="hover:text-white">Facebook</a>
                    <a href="{{ \App\Models\SiteSetting::get('social_tiktok', 'https://www.tiktok.com/@kevinombworisnr') }}" target="_blank" rel="noopener" class="hover:text-white">TikTok</a>
                    <a href="{{ \App\Models\SiteSetting::get('social_x', 'https://x.com/kisiitv') }}" target="_blank" rel="noopener" class="hover:text-white">𝕏</a>
                    <a href="{{ \App\Models\SiteSetting::get('social_whatsapp', 'https://wa.me/254726547363') }}" target="_blank" rel="noopener" class="text-emerald-400">WhatsApp</a>
                </div>
            </div>
        </div>
    </header>

    <!-- Optional Clean Leaderboard Advertisement Band -->
    @if(($adsenseHeaderUnit = \App\Models\SiteSetting::renderAdsenseUnit('adsense_header_code')) || (isset($headerAd) && $headerAd))
        <div class="hidden lg:block bg-[#f7f7f7] border-b border-neutral-200 py-2.5">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex justify-center">
                <div class="w-[728px] h-[90px] bg-white border border-neutral-200 relative overflow-hidden">
                    @if($adsenseHeaderUnit)
                        <div class="w-full h-full flex items-center justify-center overflow-hidden">
                            {!! $adsenseHeaderUnit !!}
                        </div>
                    @elseif(isset($headerAd) && $headerAd)
                        <a href="{{ $headerAd->target_url }}" target="_blank" rel="noopener" class="block w-full h-full">
                            @if($headerAd->creative_type === 'image')
                                <img src="{{ $headerAd->image_path }}" alt="{{ $headerAd->title }}" class="w-full h-full object-cover">
                            @else
                                {!! $headerAd->html_code !!}
                            @endif
                            <span class="absolute bottom-0 right-0 bg-neutral-900/80 text-[9px] text-neutral-300 px-1 uppercase">Advertisement</span>
                        </a>
                    @endif
                </div>
            </div>
        </div>
    @endif

    <!-- Auto-Generated Promoted SOD Live Stream Banner -->
    @if($headerPromotedSod && ! request()->is('sod/'.$headerPromotedSod['slug']))
        @php
            $headerCountry = app(\App\Services\GeoLocationService::class)->resolveCountryCode(request());
            $headerSodPricing = \App\Models\LiveStream::resolveRegionalSodPricing(
                (float) ($headerPromotedSod['sod_price'] ?? 0),
                $headerPromotedSod['sod_currency'] ?? 'KES',
                $headerPromotedSod['sod_international_price'] ?? null,
                $headerPromotedSod['sod_international_currency'] ?? 'USD',
                $headerCountry
            );
            $headerPrice = (float) $headerSodPricing['price'];
            $headerCurrency = $headerSodPricing['currency'];
        @endphp
        <div class="bg-[#141414] text-white border-b border-neutral-800">
            <div class="max-w-7xl mx-auto px-3 sm:px-6 lg:px-8 py-2.5 flex items-center justify-between gap-3">
                <a href="{{ route('sod.show', $headerPromotedSod['slug']) }}" class="flex items-center gap-3 min-w-0 group flex-1">
                    @if($headerPromotedSod['poster_url'])
                        <img src="{{ $headerPromotedSod['poster_url'] }}"
                            alt="{{ $headerPromotedSod['title'] }}"
                            class="w-10 h-10 object-cover border border-neutral-700 shrink-0">
                    @endif
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-x-2 text-[10px] font-bold uppercase tracking-wider">
                            @if($headerPromotedSod['is_scheduled'])
                                <span class="text-[#4d94ff]">Upcoming SOD Live Stream</span>
                                @if($headerPromotedSod['scheduled_short'])
                                    <span class="text-neutral-500">&middot;</span>
                                    <span class="text-neutral-300">{{ $headerPromotedSod['scheduled_short'] }}</span>
                                @endif
                            @else
                                <span class="text-[#d9252a] flex items-center gap-1">
                                    <span class="w-1.5 h-1.5 rounded-full bg-[#d9252a] animate-pulse"></span>
                                    SOD Live Now
                                </span>
                            @endif
                            <span class="text-neutral-500">&middot;</span>
                            <span class="text-neutral-300">
                                {{ $headerPrice > 0 ? $headerCurrency.' '.number_format($headerPrice, fmod($headerPrice, 1.0) !== 0.0 ? 2 : 0) : 'Free Pass' }}
                            </span>
                        </div>
                        <div class="text-xs sm:text-sm font-bold text-white group-hover:text-[#4d94ff] transition truncate">
                            {{ $headerPromotedSod['title'] }}
                        </div>
                    </div>
                </a>
                <a href="{{ route('sod.show', $headerPromotedSod['slug']) }}"
                    class="px-3.5 py-1.5 bg-[#0151d6] hover:bg-[#0040ad] text-white font-bold text-[11px] uppercase tracking-wider transition whitespace-nowrap shrink-0">
                    {{ $headerPromotedSod['is_scheduled'] ? 'Reserve Pass →' : 'Watch Live →' }}
                </a>
            </div>
        </div>
    @endif

    <!-- Auto-Generated Active Event Promo Banner -->
    @if($headerActiveEvent && ! request()->is('events/'.$headerActiveEvent['slug']))
        <div class="bg-[#1c1c1c] text-white border-b border-neutral-800">
            <div class="max-w-7xl mx-auto px-3 sm:px-6 lg:px-8 py-2.5 flex items-center justify-between gap-3">
                <a href="{{ route('events.show', $headerActiveEvent['slug']) }}" class="flex items-center gap-3 min-w-0 group flex-1">
                    <img src="{{ $headerActiveEvent['flyer_image_url'] ?: $headerActiveEvent['cover_image_url'] }}"
                        alt="{{ $headerActiveEvent['title'] }}"
                        class="w-10 h-10 object-cover border border-neutral-700 shrink-0">
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-x-2 text-[10px] font-bold uppercase tracking-wider">
                            <span class="text-emerald-400">Upcoming Event</span>
                            <span class="text-neutral-500">&middot;</span>
                            <span class="text-neutral-300">{{ $headerActiveEvent['date_short'] }}</span>
                            @if($headerActiveEvent['starting_price'] !== null)
                                <span class="text-neutral-500">&middot;</span>
                                <span class="text-[#4d94ff]">
                                    {{ (float) $headerActiveEvent['starting_price'] > 0 ? 'From '.$headerActiveEvent['currency'].' '.number_format((float) $headerActiveEvent['starting_price'], 0) : 'Free Entry' }}
                                </span>
                            @endif
                        </div>
                        <div class="text-xs sm:text-sm font-bold text-white group-hover:text-[#4d94ff] transition truncate">
                            {{ $headerActiveEvent['title'] }}
                        </div>
                    </div>
                </a>
                <a href="{{ route('events.show', $headerActiveEvent['slug']) }}"
                    class="px-3.5 py-1.5 bg-white hover:bg-[#0151d6] text-[#141414] hover:text-white font-bold text-[11px] uppercase tracking-wider transition whitespace-nowrap shrink-0">
                    Get Tickets &rarr;
                </a>
            </div>
        </div>
    @endif

    <!-- 3. MINIMALIST BREAKING NEWS WIRE -->
    @if(\App\Models\SiteSetting::get('breaking_ticker_enabled', true) && isset($breakingNews) && $breakingNews->isNotEmpty())
        <section style="background-color: var(--brand-ticker-bg);" class="bg-[#141414] text-white border-b border-neutral-800 overflow-hidden" x-data="{
            currentIndex: 0,
            items: {{ Js::from($breakingNews->pluck('alert_text')) }},
            links: {{ Js::from($breakingNews->map(fn($item) => $item->article ? route('articles.show', $item->article->slug) : ($item->url ?? route('home')))) }},
            timer: null,
            init() {
                if (this.items.length > 1) {
                    this.timer = setInterval(() => {
                        this.currentIndex = (this.currentIndex + 1) % this.items.length;
                    }, 6000);
                }
            }
        }">
            <div class="max-w-7xl mx-auto px-3 sm:px-6 lg:px-8 py-2 flex items-center">
                <div class="flex items-center gap-2 bg-[#d9252a] text-white uppercase text-[10px] font-bold px-2.5 py-1 tracking-wider shrink-0 mr-4">
                    <span class="relative flex h-1.5 w-1.5">
                        <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-white opacity-75"></span>
                        <span class="relative inline-flex rounded-full h-1.5 w-1.5 bg-white"></span>
                    </span>
                    <span>Breaking News</span>
                </div>

                <div class="overflow-hidden grow relative h-5">
                    <template x-for="(text, index) in items" :key="index">
                        <div x-show="currentIndex === index"
                            x-transition:enter="transition ease-out duration-300"
                            x-transition:enter-start="opacity-0 translate-y-2"
                            x-transition:enter-end="opacity-100 translate-y-0"
                            x-transition:leave="transition ease-in duration-200"
                            x-transition:leave-start="opacity-100 translate-y-0"
                            x-transition:leave-end="opacity-0 -translate-y-2"
                            class="absolute inset-0 flex items-center">
                            <a :href="links[index]" class="text-neutral-100 hover:text-[#4d94ff] font-medium text-xs sm:text-[13px] truncate block transition" x-text="text"></a>
                        </div>
                    </template>
                </div>

                <div class="hidden sm:flex items-center gap-2 ml-4 shrink-0 text-neutral-400 text-xs">
                    <button type="button" @click="currentIndex = (currentIndex - 1 + items.length) % items.length" class="p-1 hover:text-white cursor-pointer">
                        &#9664;
                    </button>
                    <span x-text="(currentIndex + 1) + '/' + items.length" class="font-mono text-[10px]"></span>
                    <button type="button" @click="currentIndex = (currentIndex + 1) % items.length" class="p-1 hover:text-white cursor-pointer">
                        &#9654;
                    </button>
                </div>
            </div>
        </section>
    @endif

    <!-- 4. MAIN EDITORIAL CONTENT -->
    <main class="grow">
        @yield('content')
    </main>

    <!-- 5. ARCHITECTURAL CORPORATE EDITORIAL FOOTER -->
    <footer class="bg-[#141414] text-neutral-300 border-t-4 border-[#0151d6] mt-16 pt-12 pb-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 pb-10 border-b border-neutral-800">
                <div class="lg:col-span-6 space-y-4">
                    <div class="flex items-center gap-3">
                        <img src="{{ \App\Models\SiteSetting::get('site_logo') ?: asset('images/kisii-tv-logo.png') }}" alt="{{ \App\Models\SiteSetting::get('site_name', 'Kisii TV') }}" class="h-11 w-auto object-contain">
                        <div>
                            <div class="text-xl font-black font-headline tracking-tight text-white">
                                {{ \App\Models\SiteSetting::get('site_name', 'Kisii TV') }}
                            </div>
                            <div class="text-[11px] font-medium uppercase tracking-widest text-[#4d94ff]">
                                {{ \App\Models\SiteSetting::get('site_tagline', "Amandegere Y'Omogusii") }}
                            </div>
                        </div>
                    </div>
                    <p class="text-xs text-neutral-400 leading-relaxed max-w-xl">
                        {{ \App\Models\SiteSetting::get('footer_about', 'Kisii TV (Amandegere Y\'Omogusii) is an independent Kenyan broadcast and digital news organization committed to fearless investigative reporting, authoritative political analysis, comprehensive county governance coverage, cultural storytelling, and live national affairs.') }}
                    </p>
                    <div class="flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-neutral-400">
                        <span>{{ \App\Models\SiteSetting::get('newsroom_address', 'Sansora Complex, Kisii Town & Nairobi Media Center, Kenya') }}</span>
                        <span>&middot;</span>
                        <span>Desk: <a href="mailto:{{ \App\Models\SiteSetting::get('contact_email', 'kisiitelevision@gmail.com') }}" class="text-white hover:text-[#4d94ff]">{{ \App\Models\SiteSetting::get('contact_email', 'kisiitelevision@gmail.com') }}</a></span>
                        <span>&middot;</span>
                        <span>Hotline: <a href="tel:{{ str_replace(' ', '', \App\Models\SiteSetting::get('contact_phone', '+254726547363')) }}" class="text-white hover:text-[#4d94ff]">{{ \App\Models\SiteSetting::get('contact_phone', '+254 726 547 363') }}</a></span>
                    </div>

                    <div class="flex flex-wrap items-center gap-4 pt-1 text-xs font-medium text-neutral-400">
                        <a href="{{ \App\Models\SiteSetting::get('social_youtube', 'https://www.youtube.com/@kisiitv') }}" target="_blank" rel="noopener" class="hover:text-white transition">YouTube</a>
                        <a href="{{ \App\Models\SiteSetting::get('social_facebook', 'https://www.facebook.com/KisiitvAmandegere') }}" target="_blank" rel="noopener" class="hover:text-white transition">Facebook</a>
                        <a href="{{ \App\Models\SiteSetting::get('social_tiktok', 'https://www.tiktok.com/@kevinombworisnr') }}" target="_blank" rel="noopener" class="hover:text-white transition">TikTok</a>
                        <a href="{{ \App\Models\SiteSetting::get('social_x', 'https://x.com/kisiitv') }}" target="_blank" rel="noopener" class="hover:text-white transition">𝕏 @kisiitv</a>
                        <a href="{{ \App\Models\SiteSetting::get('social_whatsapp', 'https://wa.me/254726547363') }}" target="_blank" rel="noopener" class="text-emerald-400 hover:text-emerald-300 transition">WhatsApp</a>
                    </div>
                </div>

                <!-- Minimal Newsletter -->
                <div class="lg:col-span-6 bg-neutral-900/70 p-6 border border-neutral-800 flex flex-col justify-between">
                    <div>
                        <div class="text-[10px] font-bold uppercase tracking-widest text-[#4d94ff] mb-1">Morning Briefing</div>
                        <h3 class="text-base font-bold text-white tracking-tight">Subscribe to the Daily Wire</h3>
                        <p class="text-xs text-neutral-400 mt-1.5 leading-relaxed">
                            Receive curations of the top investigative stories, market analysis, and breaking Kenya headlines delivered straight to your inbox every morning at 06:00 EAT.
                        </p>
                    </div>
                    <form action="#" method="POST" class="flex flex-col sm:flex-row gap-2 mt-4">
                        @csrf
                        <input type="email" placeholder="Enter your email address..." required
                            class="bg-[#141414] text-white placeholder-neutral-500 text-xs px-4 py-2.5 grow border border-neutral-700 focus:outline-none focus:border-[#0151d6]">
                        <button type="submit" class="bg-[#0151d6] hover:bg-[#0040ad] text-white text-xs font-bold uppercase tracking-wider px-5 py-2.5 transition shrink-0 cursor-pointer">
                            Subscribe Now
                        </button>
                    </form>
                </div>
            </div>

            <!-- Category Sitemap Links -->
            <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-6 gap-6 py-8 border-b border-neutral-800 text-xs">
                <div>
                    <h4 class="font-bold text-white uppercase tracking-wider mb-3 text-[11px]">News</h4>
                    <ul class="space-y-1.5 text-neutral-400">
                        <li><a href="{{ route('categories.show', 'kenya') }}" class="hover:text-[#4d94ff] transition">Kenya Headlines</a></li>
                        <li><a href="{{ route('categories.show', 'politics') }}" class="hover:text-[#4d94ff] transition">Politics &amp; Law</a></li>
                        <li><a href="{{ route('categories.show', 'counties') }}" class="hover:text-[#4d94ff] transition">Counties &amp; Devolution</a></li>
                        <li><a href="{{ route('categories.show', 'crime') }}" class="hover:text-[#4d94ff] transition">Crime &amp; Courts</a></li>
                    </ul>
                </div>
                <div>
                    <h4 class="font-bold text-white uppercase tracking-wider mb-3 text-[11px]">Markets &amp; Economy</h4>
                    <ul class="space-y-1.5 text-neutral-400">
                        <li><a href="{{ route('categories.show', 'business') }}" class="hover:text-[#4d94ff] transition">Financial Markets</a></li>
                        <li><a href="{{ route('categories.show', 'business') }}" class="hover:text-[#4d94ff] transition">Banking &amp; Fintech</a></li>
                        <li><a href="{{ route('categories.show', 'business') }}" class="hover:text-[#4d94ff] transition">Agribusiness</a></li>
                        <li><a href="{{ route('categories.show', 'technology') }}" class="hover:text-[#4d94ff] transition">Silicon Savannah</a></li>
                    </ul>
                </div>
                <div>
                    <h4 class="font-bold text-white uppercase tracking-wider mb-3 text-[11px]">World</h4>
                    <ul class="space-y-1.5 text-neutral-400">
                        <li><a href="{{ route('categories.show', 'world') }}" class="hover:text-[#4d94ff] transition">East Africa Community</a></li>
                        <li><a href="{{ route('categories.show', 'world') }}" class="hover:text-[#4d94ff] transition">Pan-African Affairs</a></li>
                        <li><a href="{{ route('categories.show', 'world') }}" class="hover:text-[#4d94ff] transition">Global Geopolitics</a></li>
                    </ul>
                </div>
                <div>
                    <h4 class="font-bold text-white uppercase tracking-wider mb-3 text-[11px]">Culture &amp; Sports</h4>
                    <ul class="space-y-1.5 text-neutral-400">
                        <li><a href="{{ route('categories.show', 'sports') }}" class="hover:text-[#4d94ff] transition">Athletics &amp; Marathons</a></li>
                        <li><a href="{{ route('categories.show', 'sports') }}" class="hover:text-[#4d94ff] transition">Football &amp; Rugby</a></li>
                        <li><a href="{{ route('categories.show', 'entertainment') }}" class="hover:text-[#4d94ff] transition">Music &amp; Arts</a></li>
                    </ul>
                </div>
                <div>
                    <h4 class="font-bold text-white uppercase tracking-wider mb-3 text-[11px]">Opinion</h4>
                    <ul class="space-y-1.5 text-neutral-400">
                        <li><a href="{{ route('categories.show', 'opinion') }}" class="hover:text-[#4d94ff] transition">Editorials</a></li>
                        <li><a href="{{ route('categories.show', 'opinion') }}" class="hover:text-[#4d94ff] transition">Guest Columnists</a></li>
                        <li><a href="{{ route('categories.show', 'opinion') }}" class="hover:text-[#4d94ff] transition">Letters to Editor</a></li>
                    </ul>
                </div>
                <div>
                    <h4 class="font-bold text-white uppercase tracking-wider mb-3 text-[11px]">Newsroom &amp; Legal</h4>
                    <ul class="space-y-1.5 text-neutral-400">
                        <li><a href="{{ route('login') }}" class="hover:text-[#4d94ff] transition">Editorial Desk Portal</a></li>
                        <li><a href="#" class="hover:text-[#4d94ff] transition">Editorial Policy</a></li>
                        <li><a href="#" class="hover:text-[#4d94ff] transition">Corrections Policy</a></li>
                        <li><a href="#" class="hover:text-[#4d94ff] transition">Privacy &amp; Terms</a></li>
                    </ul>
                </div>
            </div>

            <!-- Footer Legal & Feeds -->
            <div class="pt-6 flex flex-col md:flex-row items-center justify-between text-xs text-neutral-500 gap-4">
                <p>&copy; {{ date('Y') }} {{ \App\Models\SiteSetting::get('footer_copyright', 'Kisii TV Media Network (Amandegere Y’Omogusii). All rights reserved.') }}</p>
                <div class="flex flex-wrap items-center gap-x-5 gap-y-2">
                    <a href="{{ route('donations.index') }}" @click.prevent="$dispatch('open-donate-modal')" class="text-[#4d94ff] hover:text-white font-semibold transition cursor-pointer">
                        Support Kisii TV
                    </a>
                    <a href="{{ route('seo.sitemap') }}" class="hover:text-white transition">Sitemap (XML)</a>
                    <a href="{{ route('seo.rss') }}" class="hover:text-white transition">RSS Feed</a>
                    <a href="#" class="hover:text-white transition">About Kisii TV</a>
                    <a href="#" class="hover:text-white transition">Code of Ethics</a>
                    <a href="#" class="hover:text-white transition">Advertise With Us</a>
                    <a href="#" class="hover:text-white transition">Contact Bureau</a>
                </div>
            </div>
        </div>
    </footer>

    <!-- Global Donation / Support Kisii TV Modal -->
    @if((bool) \App\Models\SiteSetting::get('live_donations_enabled', true) && $globalActiveGateways->isNotEmpty())
        <div x-show="globalDonateOpen"
            x-cloak
            style="display: none;"
            class="fixed inset-0 z-50 overflow-y-auto bg-black/85 backdrop-blur-sm flex items-center justify-center p-4"
            x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="opacity-0"
            x-transition:enter-end="opacity-100"
            x-transition:leave="transition ease-in duration-150"
            x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0">

            <div @click.outside="globalDonateOpen = false"
                class="bg-white text-[#141414] border border-neutral-200 border-t-4 border-t-[#0151d6] w-full max-w-md shadow-2xl overflow-hidden my-8">

                <!-- Modal Header -->
                <div class="bg-[#f7f7f7] px-6 py-4 border-b border-neutral-200 flex items-center justify-between gap-4">
                    <div>
                        <span class="text-[10px] font-bold uppercase tracking-widest text-[#b45309] block">Independent Journalism</span>
                        <h2 class="text-base font-extrabold font-headline text-[#141414] leading-tight mt-0.5">
                            Support Kisii TV Newsroom
                        </h2>
                        <p class="text-[11px] text-neutral-500 mt-0.5">
                            Fast &amp; secure contribution
                        </p>
                    </div>
                    <button type="button" @click="globalDonateOpen = false"
                        class="w-8 h-8 flex items-center justify-center text-neutral-500 hover:text-[#141414] hover:bg-neutral-200 text-xl font-bold leading-none transition cursor-pointer">
                        &times;
                    </button>
                </div>

                <!-- Modal Body -->
                <div class="p-6 max-h-[82vh] overflow-y-auto bg-white">
                    <x-donation-form
                        :gateways="$globalActiveGateways"
                        amount-model="globalAmount"
                        gateway-model="globalGateway"
                        cancel-action="globalDonateOpen = false"
                    />
                </div>
            </div>
        </div>
    @endif

</body>
</html>
