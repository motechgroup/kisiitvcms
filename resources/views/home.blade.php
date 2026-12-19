@extends('layouts.news')

@section('content')
<div class="max-w-7xl mx-auto px-3 sm:px-6 lg:px-8 py-4 sm:py-6">

    <!-- ========================================== -->
    <!-- SECTION 1: FLAGSHIP AL JAZEERA HERO GRID   -->
    <!-- ========================================== -->
    <section class="pb-8 border-b border-neutral-200">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 lg:gap-8">

            <!-- LEFT & CENTER (8 COLS): SPOTLIGHT OR LEAD FEATURE + 2 SUB-FEATURES -->
            <div class="lg:col-span-8 flex flex-col justify-between space-y-6">

                @if(! empty($heroSpotlight))
                    <article class="group bg-[#141414] text-white border-t-4 border-[#0151d6] overflow-hidden">
                        <div class="grid grid-cols-1 md:grid-cols-12 items-stretch">
                            <a href="{{ $heroSpotlight['url'] }}" class="md:col-span-5 min-w-0 relative block w-full aspect-[16/10] md:aspect-auto md:min-h-[340px] overflow-hidden bg-black">
                                @php $spotImg = $heroSpotlight['type'] === 'event' ? $heroSpotlight['image_url'] : $heroSpotlight['poster_url']; @endphp
                                @if($spotImg)
                                    <img src="{{ $spotImg }}" alt="{{ $heroSpotlight['title'] }}" class="absolute inset-0 w-full h-full object-cover object-center group-hover:scale-[1.03] transition duration-500">
                                @else
                                    <div class="absolute inset-0 flex items-center justify-center bg-[#1c1c1c]">
                                        <svg class="w-16 h-16 text-[#4d94ff]/40 fill-current" viewBox="0 0 24 24"><path d="M8 5v14l11-7z"/></svg>
                                    </div>
                                @endif
                                <span class="absolute top-3 left-3 z-10 px-2.5 py-1 text-[10px] font-bold uppercase tracking-wider flex items-center gap-1.5 {{ $heroSpotlight['type'] === 'event' ? 'bg-emerald-500 text-[#141414]' : 'bg-[#d9252a] text-white' }}">
                                    <span class="w-1.5 h-1.5 rounded-full {{ $heroSpotlight['type'] === 'event' ? 'bg-[#141414]' : 'bg-white' }} animate-pulse"></span>
                                    <span>
                                        @if($heroSpotlight['type'] === 'event')
                                            Featured Event
                                        @elseif($heroSpotlight['has_countdown'] || $heroSpotlight['status'] === 'scheduled')
                                            Upcoming Live Stream
                                        @else
                                            Live Broadcast Now
                                        @endif
                                    </span>
                                </span>
                            </a>

                            <div class="md:col-span-7 min-w-0 p-5 sm:p-7 flex flex-col justify-between">
                                <div>
                                    @if($heroSpotlight['type'] === 'event')
                                        <div class="text-[11px] font-bold uppercase tracking-wider text-emerald-400 mb-2">
                                            {{ $heroSpotlight['date_label'] }}
                                        </div>
                                        <h1 class="text-2xl lg:text-3xl font-extrabold font-headline text-white leading-tight tracking-tight group-hover:text-[#4d94ff] transition">
                                            <a href="{{ $heroSpotlight['url'] }}">{{ $heroSpotlight['title'] }}</a>
                                        </h1>
                                        <p class="text-xs sm:text-sm text-neutral-300 mt-2.5 line-clamp-2 leading-relaxed">
                                            {{ $heroSpotlight['venue'] }}{{ $heroSpotlight['city'] ? ', '.$heroSpotlight['city'] : '' }}
                                            @if($heroSpotlight['summary'])
                                                — {{ $heroSpotlight['summary'] }}
                                            @endif
                                        </p>
                                    @else
                                        @if($heroSpotlight['scheduled_label'])
                                            <div class="text-[11px] font-bold uppercase tracking-wider text-[#4d94ff] mb-2">
                                                {{ $heroSpotlight['scheduled_label'] }}
                                            </div>
                                        @endif
                                        <h1 class="text-2xl lg:text-3xl font-extrabold font-headline text-white leading-tight tracking-tight group-hover:text-[#4d94ff] transition">
                                            <a href="{{ $heroSpotlight['url'] }}">{{ $heroSpotlight['title'] }}</a>
                                        </h1>
                                        @if($heroSpotlight['description'])
                                            <p class="text-xs sm:text-sm text-neutral-300 mt-2 line-clamp-2 leading-relaxed">
                                                {{ $heroSpotlight['description'] }}
                                            </p>
                                        @endif

                                        @if($heroSpotlight['has_countdown'] && $heroSpotlight['scheduled_iso'])
                                            <div class="mt-4"
                                                x-data="{
                                                    targetIso: @js($heroSpotlight['scheduled_iso']),
                                                    d: '00', h: '00', m: '00', s: '00',
                                                    init() {
                                                        const tick = () => {
                                                            const diff = new Date(this.targetIso).getTime() - Date.now();
                                                            if (diff <= 0) { this.d = this.h = this.m = this.s = '00'; return; }
                                                            this.d = String(Math.floor(diff / 86400000)).padStart(2, '0');
                                                            this.h = String(Math.floor((diff % 86400000) / 3600000)).padStart(2, '0');
                                                            this.m = String(Math.floor((diff % 3600000) / 60000)).padStart(2, '0');
                                                            this.s = String(Math.floor((diff % 60000) / 1000)).padStart(2, '0');
                                                        };
                                                        tick();
                                                        setInterval(tick, 1000);
                                                    }
                                                }">
                                                <div class="text-[10px] font-bold uppercase tracking-[0.18em] text-[#4d94ff] mb-2">Event Starts In</div>
                                                <div class="grid grid-cols-4 gap-2 max-w-xs">
                                                    <div class="bg-neutral-900 border border-neutral-700 py-2 text-center">
                                                        <span class="block text-lg font-extrabold font-mono tabular-nums leading-none" x-text="d">00</span>
                                                        <span class="block text-[9px] font-bold uppercase text-neutral-400 mt-1">Days</span>
                                                    </div>
                                                    <div class="bg-neutral-900 border border-neutral-700 py-2 text-center">
                                                        <span class="block text-lg font-extrabold font-mono tabular-nums leading-none" x-text="h">00</span>
                                                        <span class="block text-[9px] font-bold uppercase text-neutral-400 mt-1">Hours</span>
                                                    </div>
                                                    <div class="bg-neutral-900 border border-neutral-700 py-2 text-center">
                                                        <span class="block text-lg font-extrabold font-mono tabular-nums leading-none" x-text="m">00</span>
                                                        <span class="block text-[9px] font-bold uppercase text-neutral-400 mt-1">Mins</span>
                                                    </div>
                                                    <div class="bg-neutral-900 border border-[#d9252a]/60 py-2 text-center">
                                                        <span class="block text-lg font-extrabold font-mono tabular-nums text-red-400 leading-none" x-text="s">00</span>
                                                        <span class="block text-[9px] font-bold uppercase text-red-300 mt-1">Secs</span>
                                                    </div>
                                                </div>
                                            </div>
                                        @endif
                                    @endif
                                </div>

                                <div class="pt-5 mt-5 border-t border-neutral-800 flex flex-wrap items-center justify-between gap-3">
                                    <div class="text-xs font-bold text-neutral-300">
                                        @if($heroSpotlight['type'] === 'event' && $heroSpotlight['starting_price'] !== null)
                                            <span class="text-emerald-400">
                                                {{ (float) $heroSpotlight['starting_price'] > 0 ? 'From '.$heroSpotlight['currency'].' '.number_format((float) $heroSpotlight['starting_price'], 0) : 'Free Entry' }}
                                            </span>
                                        @elseif($heroSpotlight['type'] === 'stream' && $heroSpotlight['is_sod'])
                                            @php $spotPrice = (float) $heroSpotlight['price']; @endphp
                                            <span class="text-[#4d94ff]">
                                                {{ $spotPrice > 0 ? $heroSpotlight['currency'].' '.number_format($spotPrice, fmod($spotPrice, 1.0) !== 0.0 ? 2 : 0).' Stream Pass' : 'Free Stream Pass' }}
                                            </span>
                                        @else
                                            <span class="text-red-400">Kisii TV Live Studio</span>
                                        @endif
                                    </div>
                                    <a href="{{ $heroSpotlight['url'] }}"
                                        class="inline-flex items-center gap-2 px-5 py-2.5 font-bold uppercase tracking-wider text-xs transition {{ $heroSpotlight['type'] === 'event' ? 'bg-emerald-500 hover:bg-emerald-400 text-[#141414]' : 'bg-[#0151d6] hover:bg-[#0040ad] text-white' }}">
                                        @if($heroSpotlight['type'] === 'event')
                                            <span>Get Tickets &rarr;</span>
                                        @elseif($heroSpotlight['is_sod'] && $heroSpotlight['has_countdown'])
                                            <span>Pay &amp; Reserve Pass &rarr;</span>
                                        @else
                                            <span>Watch Live &rarr;</span>
                                        @endif
                                    </a>
                                </div>
                            </div>
                        </div>
                    </article>
                @elseif($leadStory)
                    <article class="group bg-white pb-6 border-b border-neutral-200">
                        <div class="grid grid-cols-1 md:grid-cols-12 gap-5 lg:gap-7 items-center">
                            <a href="{{ route('articles.show', $leadStory->slug) }}" class="md:col-span-7 min-w-0 relative block w-full aspect-[16/10] md:aspect-[16/10] overflow-hidden bg-neutral-900">
                                <img src="{{ $leadStory->featured_image }}" alt="{{ $leadStory->title }}" class="w-full h-full object-cover group-hover:scale-[1.03] transition duration-500">
                                @if($leadStory->is_breaking)
                                    <span class="absolute top-3 left-3 z-10 bg-[#d9252a] text-white text-[10px] font-bold uppercase tracking-wider px-2.5 py-1 flex items-center gap-1.5">
                                        <span class="w-1.5 h-1.5 rounded-full bg-white animate-pulse"></span>
                                        <span>Breaking Story</span>
                                    </span>
                                @endif
                                @if($leadStory->article_type === 'video' || $leadStory->video_url)
                                    <div class="absolute bottom-3 right-3 z-10 bg-[#0151d6]/95 text-white p-2.5 flex items-center justify-center">
                                        <svg class="w-4 h-4 fill-current" viewBox="0 0 24 24"><path d="M8 5v14l11-7z"/></svg>
                                    </div>
                                @endif
                            </a>

                            <div class="md:col-span-5 min-w-0 flex flex-col justify-between space-y-3">
                                <div class="space-y-2.5">
                                    <div class="flex items-center gap-2 text-[11px] font-bold uppercase tracking-wider">
                                        <span class="text-[#b45309]">{{ $leadStory->category->name ?? 'Special Report' }}</span>
                                        <span class="text-neutral-300">&middot;</span>
                                        <span class="text-neutral-500 font-medium normal-case">{{ $leadStory->published_at?->diffForHumans() }}</span>
                                    </div>

                                    <h1 class="text-2xl lg:text-[28px] font-extrabold tracking-tight text-[#141414] leading-[1.15] font-headline">
                                        <a href="{{ route('articles.show', $leadStory->slug) }}" class="group-hover:underline decoration-2 underline-offset-4 decoration-[#0151d6]">
                                            {{ $leadStory->title }}
                                        </a>
                                    </h1>

                                    <p class="text-xs sm:text-sm text-neutral-600 line-clamp-3 leading-relaxed">
                                        {{ $leadStory->summary }}
                                    </p>
                                </div>

                                <div class="pt-3 flex items-center justify-between gap-2 text-[11px] text-neutral-500">
                                    <div class="flex items-center gap-2 min-w-0">
                                        <span class="font-semibold text-neutral-800 truncate">By {{ $leadStory->author->name ?? 'Kisii TV Desk' }}</span>
                                        <span>&middot;</span>
                                        <span class="shrink-0">{{ $leadStory->reading_time_minutes ?? 4 }} min read</span>
                                    </div>
                                    <a href="{{ route('articles.show', $leadStory->slug) }}" class="shrink-0 font-bold text-[#141414] group-hover:text-[#b45309] uppercase tracking-wider text-[10px] transition">
                                        Read &rarr;
                                    </a>
                                </div>
                            </div>
                        </div>
                    </article>
                @endif

                <!-- 2 Secondary Featured Stories Below the Lead -->
                <div class="grid grid-cols-2 gap-4 sm:gap-6">
                    @foreach($secondaryFeatured->take(2) as $article)
                        <article class="group bg-white flex flex-col justify-between">
                            <div>
                                <a href="{{ route('articles.show', $article->slug) }}" class="relative block w-full aspect-[16/10] overflow-hidden bg-neutral-900 mb-2.5">
                                    <img src="{{ $article->featured_image }}" alt="{{ $article->title }}" loading="lazy" class="w-full h-full object-cover group-hover:scale-[1.03] transition duration-300">
                                </a>
                                <div class="text-[10px] font-bold uppercase tracking-wider text-neutral-500 mb-1">
                                    {{ $article->category->name ?? 'News' }}
                                </div>
                                <h3 class="text-sm sm:text-base font-bold text-[#141414] leading-snug font-headline line-clamp-3 sm:line-clamp-2">
                                    <a href="{{ route('articles.show', $article->slug) }}" class="group-hover:underline decoration-2 underline-offset-4 decoration-[#0151d6]">
                                        {{ $article->title }}
                                    </a>
                                </h3>
                                <p class="hidden sm:block text-xs text-neutral-600 line-clamp-2 mt-1.5 leading-relaxed">
                                    {{ $article->summary }}
                                </p>
                            </div>
                            <div class="text-[11px] text-neutral-500 pt-2 flex items-center justify-between gap-1">
                                <span class="truncate">{{ $article->published_at?->diffForHumans() }}</span>
                                <span class="hidden sm:inline truncate">By {{ $article->author->name ?? 'News Desk' }}</span>
                            </div>
                        </article>
                    @endforeach
                </div>

            </div>

            <!-- RIGHT COLUMN (4 COLS): TOP HEADLINES WIRE -->
            <div class="lg:col-span-4 flex flex-col justify-between border-t lg:border-t-0 lg:border-l border-neutral-200 pt-6 lg:pt-0 lg:pl-7 space-y-5">

                <div class="flex items-center justify-between pt-2 pb-2.5 border-t-2 border-[#141414] border-b border-neutral-200">
                    <h2 class="text-sm font-extrabold uppercase tracking-wider text-[#141414] font-headline flex items-center gap-2">
                        <span class="w-2 h-2 bg-[#d9252a] inline-block"></span>
                        <span>Top Headlines Wire</span>
                    </h2>
                    <span class="text-[10px] font-bold text-[#d9252a] uppercase tracking-wider">Live Desk</span>
                </div>

                @if($secondaryFeatured->count() > 2)
                    @php $thirdFeature = $secondaryFeatured->get(2); @endphp
                    <article class="group pb-4 border-b border-neutral-200">
                        <a href="{{ route('articles.show', $thirdFeature->slug) }}" class="relative block w-full aspect-[16/9] overflow-hidden bg-neutral-900 mb-2.5">
                            <img src="{{ $thirdFeature->featured_image }}" alt="{{ $thirdFeature->title }}" class="w-full h-full object-cover group-hover:scale-[1.03] transition duration-300">
                            <span class="absolute top-2 left-2 bg-[#0151d6]/95 text-white text-[9px] font-bold uppercase tracking-wider px-2 py-0.5">
                                Editorial Pick
                            </span>
                        </a>
                        <span class="text-[10px] font-bold uppercase tracking-wider text-neutral-500 block">
                            {{ $thirdFeature->category->name ?? 'Special' }}
                        </span>
                        <h4 class="text-sm font-bold text-[#141414] leading-snug font-headline line-clamp-2 mt-0.5">
                            <a href="{{ route('articles.show', $thirdFeature->slug) }}" class="group-hover:underline decoration-2 underline-offset-4 decoration-[#0151d6]">
                                {{ $thirdFeature->title }}
                            </a>
                        </h4>
                    </article>
                @endif

                <div class="divide-y divide-neutral-200 grow flex flex-col justify-between">
                    @foreach($latestNews->take(3) as $wireItem)
                        <article class="group py-3 first:pt-0 last:pb-0 flex items-start gap-3">
                            <a href="{{ route('articles.show', $wireItem->slug) }}" class="w-20 aspect-[16/10] shrink-0 overflow-hidden bg-neutral-900 block">
                                <img src="{{ $wireItem->featured_image }}" alt="{{ $wireItem->title }}" loading="lazy" class="w-full h-full object-cover group-hover:scale-[1.04] transition">
                            </a>
                            <div class="grow min-w-0">
                                <span class="text-[10px] font-bold uppercase tracking-wider text-neutral-500 block">
                                    {{ $wireItem->category->name ?? 'Wire' }}
                                </span>
                                <h5 class="text-xs font-bold text-[#141414] leading-snug font-headline line-clamp-2 mt-0.5">
                                    <a href="{{ route('articles.show', $wireItem->slug) }}" class="group-hover:underline decoration-2 underline-offset-4 decoration-[#0151d6]">
                                        {{ $wireItem->title }}
                                    </a>
                                </h5>
                                <span class="text-[10px] text-neutral-400 block mt-0.5">
                                    {{ $wireItem->published_at?->diffForHumans() }}
                                </span>
                            </div>
                        </article>
                    @endforeach
                </div>

                <!-- Minimal Newsroom Alert Strip -->
                <div class="bg-[#141414] text-white p-3.5 border-l-4 border-[#0151d6] text-xs">
                    <div class="flex items-center gap-2">
                        <span class="bg-[#d9252a] text-white text-[9px] font-bold uppercase px-1.5 py-0.5 tracking-wider">Flash</span>
                        <span class="font-bold text-[10px] uppercase tracking-wider text-[#4d94ff]">County Desk</span>
                    </div>
                    <div class="font-medium text-neutral-200 mt-1.5 text-xs leading-relaxed">
                        Devolution Commission announces technical disbursement schedule for 47 counties.
                    </div>
                </div>

            </div>

        </div>
    </section>

    <!-- ======================================================== -->
    <!-- SUPPORT KISII TV EDITORIAL FUND (CORPORATE PATRON BAND)  -->
    <!-- ======================================================== -->
    <section class="my-8 bg-[#f7f7f7] text-[#141414] p-5 sm:p-7 border border-neutral-200 border-l-4 border-l-[#141414]">
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-6">
            <div class="space-y-1.5 max-w-2xl">
                <span class="text-[10px] font-bold uppercase tracking-widest text-[#b45309] block">Independent Journalism</span>
                <h3 class="text-lg sm:text-xl font-extrabold font-headline text-[#141414] leading-tight">
                    Help Kisii TV Keep In-Depth County Investigations &amp; Live News Free For All
                </h3>
                <p class="text-xs sm:text-sm text-neutral-600 leading-relaxed">
                    We rely on reader support to send reporters into the field, cover county barazas, and broadcast breaking news live without paywalls.
                </p>
            </div>

            <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3 shrink-0">
                <div class="grid grid-cols-3 gap-1.5">
                    <button type="button" @click="$dispatch('open-donate-modal', { amount: 200 })"
                        class="px-3 py-2 bg-white border border-neutral-300 hover:border-[#141414] text-xs font-bold text-[#141414] transition cursor-pointer">
                        KES 200
                    </button>
                    <button type="button" @click="$dispatch('open-donate-modal', { amount: 500 })"
                        class="px-3 py-2 bg-white border border-neutral-300 hover:border-[#141414] text-xs font-bold text-[#141414] transition cursor-pointer">
                        KES 500
                    </button>
                    <button type="button" @click="$dispatch('open-donate-modal', { amount: 1000 })"
                        class="px-3 py-2 bg-white border border-neutral-300 hover:border-[#141414] text-xs font-bold text-[#141414] transition cursor-pointer">
                        KES 1,000
                    </button>
                </div>

                <a href="{{ route('donations.index') }}" @click.prevent="$dispatch('open-donate-modal')"
                    class="px-5 py-2.5 bg-[#141414] hover:bg-[#0151d6] text-white hover:text-white font-bold text-xs uppercase tracking-wider transition flex items-center justify-center gap-2 cursor-pointer whitespace-nowrap">
                    <span>Donate to Kisii TV</span>
                </a>
            </div>
        </div>
    </section>

    <!-- ======================================================== -->
    <!-- SECTION 2: 3-COLUMN WIRE (LATEST, MOST READ, SIDEBAR)    -->
    <!-- ======================================================== -->
    <section class="py-8 border-b border-neutral-200">
        <div class="grid grid-cols-1 md:grid-cols-12 gap-8">

            <!-- Col 1: Latest News Wire (5 Cols) -->
            <div class="md:col-span-5">
                <div class="flex items-center justify-between pt-2 pb-2.5 mb-3 border-t-2 border-[#141414] border-b border-neutral-200">
                    <h2 class="text-sm font-extrabold uppercase tracking-wider text-[#141414] font-headline">
                        Latest News Wire
                    </h2>
                    <span class="text-[10px] font-bold text-neutral-500 uppercase tracking-wider">Live Desk</span>
                </div>

                <div class="divide-y divide-neutral-200">
                    @foreach($latestNews as $article)
                        <x-article-card :article="$article" variant="horizontal" />
                    @endforeach
                </div>
            </div>

            <!-- Col 2: Most Read Stories (4 Cols) -->
            <div class="md:col-span-4 border-neutral-200 md:border-l md:border-r px-0 md:px-6">
                <div class="flex items-center justify-between pt-2 pb-2.5 mb-4 border-t-2 border-[#0151d6] border-b border-neutral-200">
                    <h2 class="text-sm font-extrabold uppercase tracking-wider text-[#141414] font-headline">
                        Trending / Most Read
                    </h2>
                    <span class="text-[10px] font-bold text-[#b45309] uppercase tracking-wider">Top Reads</span>
                </div>

                <div class="divide-y divide-neutral-200">
                    @foreach($mostRead as $index => $article)
                        <div class="flex items-start gap-3.5 py-3 first:pt-0 last:pb-0 group">
                            <span class="text-2xl font-extrabold text-neutral-300 group-hover:text-[#0151d6] transition shrink-0 font-headline leading-none pt-0.5">
                                {{ sprintf('%02d', $index + 1) }}
                            </span>
                            <div class="grow min-w-0">
                                <span class="text-[10px] font-bold uppercase tracking-wider text-neutral-500">
                                    {{ $article->category->name ?? 'News' }}
                                </span>
                                <h3 class="text-xs sm:text-sm font-bold text-[#141414] leading-snug font-headline mt-0.5">
                                    <a href="{{ route('articles.show', $article->slug) }}" class="group-hover:underline decoration-2 underline-offset-4 decoration-[#0151d6]">
                                        {{ $article->title }}
                                    </a>
                                </h3>
                                <span class="text-[11px] text-neutral-400 mt-1 block">
                                    {{ number_format($article->view_count) }} views
                                </span>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <!-- Col 3: Sidebar Rail (3 Cols) -->
            <div class="md:col-span-3 space-y-6">
                <div class="w-full bg-[#f7f7f7] border border-neutral-200 p-2.5 text-center">
                    <span class="text-[9px] font-bold uppercase tracking-widest text-neutral-400 block mb-1.5">Sponsored Content</span>
                    @if($adsenseSidebarUnit = \App\Models\SiteSetting::renderAdsenseUnit('adsense_sidebar_code'))
                        <div class="w-full min-h-[250px] flex items-center justify-center overflow-hidden">
                            {!! $adsenseSidebarUnit !!}
                        </div>
                    @elseif(isset($sidebarAd) && $sidebarAd)
                        <a href="{{ $sidebarAd->target_url }}" target="_blank" rel="noopener" class="block overflow-hidden group">
                            <img src="{{ $sidebarAd->image_path }}" alt="{{ $sidebarAd->title }}" class="w-full h-auto object-cover group-hover:opacity-95 transition">
                        </a>
                    @else
                        <div class="w-full h-56 bg-[#141414] text-white p-5 flex flex-col justify-between text-left border-t-2 border-[#0151d6]">
                            <div>
                                <span class="text-[10px] font-bold uppercase tracking-wider text-[#4d94ff]">Kisii TV Commercial</span>
                                <h4 class="text-sm font-bold mt-1.5 leading-snug">Target 500,000+ Regional Decision Makers</h4>
                            </div>
                            <a href="{{ route('login') }}" class="py-2 px-3 bg-white hover:bg-[#0151d6] text-[#141414] hover:text-white text-center text-xs font-bold uppercase tracking-wider transition">
                                Reserve Slot
                            </a>
                        </div>
                    @endif
                </div>

                <!-- Trending Topics Cloud -->
                <div class="bg-[#f7f7f7] p-4 border border-neutral-200">
                    <h3 class="text-xs font-extrabold uppercase tracking-wider text-[#141414] pb-2 mb-3 border-b border-neutral-300">
                        Trending News Topics
                    </h3>
                    <div class="flex flex-wrap gap-1.5">
                        @foreach($trendingTags as $tag)
                            <span class="text-[11px] font-medium bg-white border border-neutral-300 px-2.5 py-1 text-neutral-700 hover:bg-[#141414] hover:text-white hover:border-[#141414] transition cursor-pointer">
                                #{{ $tag->name }}
                            </span>
                        @endforeach
                    </div>
                </div>

                <!-- Patron Support Card -->
                <div class="bg-[#141414] border-t-2 border-[#0151d6] p-5 text-white space-y-3">
                    <span class="text-[10px] font-bold uppercase tracking-widest text-[#4d94ff] block">Support Our Desk</span>
                    <div>
                        <h4 class="text-sm font-bold font-headline text-white">Stand With Independent Journalism</h4>
                        <p class="text-xs text-neutral-400 mt-1 leading-relaxed">
                            Support Kisii TV's ground reporting, investigative scoops, and community broadcasts across Kenya.
                        </p>
                    </div>
                    <a href="{{ route('donations.index') }}" @click.prevent="$dispatch('open-donate-modal')"
                        class="w-full py-2.5 px-3 bg-[#0151d6] hover:bg-[#0040ad] text-white font-bold text-xs uppercase tracking-wider text-center block transition cursor-pointer">
                        Support Kisii TV Now
                    </a>
                </div>

                <!-- Tip Line -->
                @php
                    $deskEmail = \App\Models\SiteSetting::get('contact_email', 'kisiitelevision@gmail.com');
                @endphp
                <div class="border-l-2 border-[#d9252a] bg-[#f7f7f7] p-3.5 text-xs text-neutral-700">
                    <div class="font-bold uppercase tracking-wider text-[10px] text-[#d9252a]">Newsroom Tip Line</div>
                    <p class="mt-1 leading-relaxed">Got breaking news or an investigative tip? Reach our 24/7 confidential editorial desk at <a href="mailto:{{ $deskEmail }}" class="font-bold text-[#141414] underline">{{ $deskEmail }}</a>.</p>
                </div>
            </div>

        </div>
    </section>

    <!-- ======================================================== -->
    <!-- SECTION 3: LIVE BLOG DEVELOPING COVERAGE                 -->
    <!-- ======================================================== -->
    @if(isset($liveBlog) && $liveBlog)
        <section id="live-coverage" class="my-10 bg-[#141414] text-white border-t-4 border-[#d9252a] p-6 lg:p-8">
            <div class="flex flex-col md:flex-row md:items-center justify-between pb-4 mb-6 border-b border-neutral-800 gap-4">
                <div class="flex items-center gap-3">
                    <span class="relative flex h-2.5 w-2.5">
                        <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-red-400 opacity-75"></span>
                        <span class="relative inline-flex rounded-full h-2.5 w-2.5 bg-[#d9252a]"></span>
                    </span>
                    <span class="bg-[#d9252a] text-white text-[10px] font-bold uppercase tracking-wider px-2 py-0.5">Developing Story</span>
                    <h2 class="text-lg sm:text-xl font-bold tracking-tight text-white font-headline">
                        {{ $liveBlog->title }}
                    </h2>
                </div>
                <div class="text-xs text-neutral-400">
                    Live Coverage Started: {{ $liveBlog->started_at?->timezone('Africa/Nairobi')->format('H:i T') }}
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8">
                <div class="lg:col-span-5 space-y-3">
                    @if($liveBlog->cover_image)
                        <div class="w-full aspect-video overflow-hidden bg-black border border-neutral-800">
                            <img src="{{ $liveBlog->cover_image }}" alt="{{ $liveBlog->title }}" class="w-full h-full object-cover">
                        </div>
                    @endif
                    <p class="text-xs sm:text-sm text-neutral-300 leading-relaxed">
                        {{ $liveBlog->summary }}
                    </p>
                </div>

                <div class="lg:col-span-7 space-y-4">
                    <div class="text-xs font-bold uppercase tracking-wider text-[#4d94ff] mb-2">Live Timeline Entries</div>
                    <div class="space-y-4 max-h-96 overflow-y-auto pr-2 divide-y divide-neutral-800">
                        @foreach($liveBlog->updates as $update)
                            <div class="pt-3 first:pt-0">
                                <div class="flex items-center gap-2 text-[11px] text-neutral-400 mb-1">
                                    <span class="bg-neutral-900 text-red-400 font-mono font-bold px-1.5 py-0.5 border border-neutral-800">
                                        {{ $update->published_at->timezone('Africa/Nairobi')->format('H:i') }} EAT
                                    </span>
                                    @if($update->is_pinned)
                                        <span class="bg-[#0151d6] text-white font-bold uppercase text-[9px] px-1.5 py-0.5">PINNED KEY EVENT</span>
                                    @endif
                                    <span>By {{ $update->author->name ?? 'Newsroom Desk' }}</span>
                                </div>
                                @if($update->title)
                                    <h4 class="text-sm font-bold text-white mb-1">{{ $update->title }}</h4>
                                @endif
                                <div class="text-xs text-neutral-300 leading-relaxed">
                                    {{ $update->content }}
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </section>
    @endif

    <!-- ======================================================== -->
    <!-- CATEGORY HERO + RESPONSIVE GRID SECTIONS                 -->
    <!-- ======================================================== -->
    @if(isset($categoryArticles['kenya']))
        <x-category-section
            id="category-kenya"
            title="Kenya & National"
            slug="kenya"
            link-label="National Wire"
            :articles="$categoryArticles['kenya']['articles']"
        />
    @endif

    @if(isset($categoryArticles['politics']))
        <x-category-section
            id="category-politics"
            title="Politics & Governance"
            slug="politics"
            link-label="Political Wire"
            :articles="$categoryArticles['politics']['articles']"
        />
    @endif

    @if(isset($categoryArticles['counties']))
        <x-category-section
            id="category-counties"
            title="Counties & Devolution"
            subtitle="Grassroots reporting from Kisii, Nyamira, Nairobi, Mombasa & Western"
            slug="counties"
            link-label="All Counties"
            :articles="$categoryArticles['counties']['articles']"
        />
    @endif

    <!-- ======================================================== -->
    <!-- SECTION 7: IN-CONTENT BILLBOARD AD (970x250)             -->
    <!-- ======================================================== -->
    <section class="my-8 py-2">
        <div class="w-full bg-[#f7f7f7] border border-neutral-200 p-3 text-center max-w-5xl mx-auto">
            <span class="text-[9px] font-bold uppercase tracking-widest text-neutral-400 block mb-1.5">Sponsored Commercial Feature</span>
            @if($adsenseInArticleUnit = \App\Models\SiteSetting::renderAdsenseUnit('adsense_in_article_code'))
                <div class="w-full min-h-[120px] flex items-center justify-center overflow-hidden">
                    {!! $adsenseInArticleUnit !!}
                </div>
            @elseif(isset($contentAd) && $contentAd)
                <a href="{{ $contentAd->target_url }}" target="_blank" rel="noopener" class="block overflow-hidden group">
                    <img src="{{ $contentAd->image_path }}" alt="{{ $contentAd->title }}" loading="lazy" class="w-full h-auto max-h-56 object-cover mx-auto">
                </a>
            @else
                <div class="w-full bg-[#141414] text-white p-5 sm:p-6 border-t-2 border-[#0151d6] flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 text-left">
                    <div>
                        <span class="text-[10px] font-bold uppercase tracking-widest text-[#4d94ff]">Media Partnership Opportunities</span>
                        <h3 class="text-base sm:text-xl font-bold font-headline mt-1">Connect Your Brand with Kisii TV's Expanding Audience</h3>
                        <p class="text-xs text-neutral-400 mt-1 hidden sm:block">Leaderboard campaigns, native stories, and prime television broadcast sponsorships.</p>
                    </div>
                    <a href="{{ route('login') }}" class="px-5 py-2.5 bg-white hover:bg-[#0151d6] text-[#141414] hover:text-white text-xs font-bold uppercase tracking-wider transition shrink-0">
                        Inquire Rates
                    </a>
                </div>
            @endif
        </div>
    </section>

    @if(isset($categoryArticles['business']))
        <x-category-section
            id="category-business"
            title="Business & Economy"
            slug="business"
            link-label="Market Desk"
            :articles="$categoryArticles['business']['articles']"
        />
    @endif

    @if(isset($categoryArticles['technology']))
        <x-category-section
            id="category-technology"
            title="Technology & Innovation"
            subtitle="AI, Fintech, Mobile Broadband & Green Energy"
            slug="technology"
            link-label="Tech Pulse"
            :articles="$categoryArticles['technology']['articles']"
        />
    @endif

    @if(isset($categoryArticles['crime']))
        <x-category-section
            id="category-crime"
            title="Crime & Courts"
            slug="crime"
            link-label="Investigative Files"
            accent="red"
            :articles="$categoryArticles['crime']['articles']"
        />
    @endif

    @if(isset($categoryArticles['education']))
        <x-category-section
            id="category-education"
            title="Education & Campus"
            slug="education"
            link-label="Education Wire"
            :articles="$categoryArticles['education']['articles']"
        />
    @endif

    @if(isset($categoryArticles['sports']))
        <x-category-section
            id="category-sports"
            title="Sports & Athletics"
            subtitle="Marathons, Harambee Stars, Shujaa Sevens & Grassroots Soccer"
            slug="sports"
            link-label="Sports Desk"
            :articles="$categoryArticles['sports']['articles']"
        />
    @endif

    @if(isset($categoryArticles['world']))
        <x-category-section
            id="category-world"
            title="World & Regional"
            slug="world"
            link-label="Diplomatic Desk"
            :articles="$categoryArticles['world']['articles']"
        />
    @endif

    @if(isset($categoryArticles['entertainment']))
        <x-category-section
            id="category-entertainment"
            title="Entertainment & Culture"
            subtitle="Cinema, Gusii Heritage, Performing Arts & Celebrity"
            slug="entertainment"
            link-label="Arts & Culture"
            :articles="$categoryArticles['entertainment']['articles']"
        />
    @endif

    @if(isset($categoryArticles['lifestyle']))
        <x-category-section
            id="category-lifestyle"
            title="Lifestyle & Travel"
            subtitle="Healthy Living, Safari Getaways & Culinary Explorations"
            slug="lifestyle"
            link-label="Lifestyle Wire"
            :articles="$categoryArticles['lifestyle']['articles']"
        />
    @endif

    <!-- ======================================================== -->
    <!-- SECTION 16: FEATURED VIDEO BROADCAST SHOWCASE            -->
    <!-- ======================================================== -->
    @if(isset($categoryArticles['video']) && $categoryArticles['video']['articles']->isNotEmpty())
        <section id="featured-videos" class="my-10 bg-[#141414] text-white p-5 sm:p-8 border-t-4 border-[#0151d6]">
            <div class="flex items-center justify-between gap-2 pb-3 mb-6 border-b border-neutral-800">
                <div class="flex items-center gap-2.5 min-w-0">
                    <span class="bg-[#0151d6] text-white p-1.5 shrink-0">
                        <svg class="w-4 h-4 fill-current" viewBox="0 0 24 24"><path d="M8 5v14l11-7z"/></svg>
                    </span>
                    <h2 class="text-base sm:text-2xl font-extrabold tracking-tight text-white font-headline truncate">
                        Video Broadcasts
                    </h2>
                </div>
                <a href="{{ route('categories.show', 'video') }}" class="text-xs font-bold uppercase tracking-wider text-[#4d94ff] hover:text-white transition shrink-0">
                    All Videos &rarr;
                </a>
            </div>

            <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 sm:gap-5">
                @foreach($categoryArticles['video']['articles'] as $article)
                    <x-article-card :article="$article" variant="video" />
                @endforeach
            </div>
        </section>
    @endif

    <!-- ======================================================== -->
    <!-- SECTION 17: OPINION & EDITORIAL COMMENTARY               -->
    <!-- ======================================================== -->
    @if(isset($categoryArticles['opinion']) && $categoryArticles['opinion']['articles']->isNotEmpty())
        <section id="category-opinion" class="py-8 border-t-2 border-[#141414]">
            <div class="flex items-baseline justify-between gap-2 pb-4">
                <h2 class="text-lg sm:text-2xl font-extrabold tracking-tight text-[#141414] font-headline">
                    Opinion &amp; Editorial
                </h2>
                <a href="{{ route('categories.show', 'opinion') }}" class="text-xs font-bold uppercase tracking-wider text-[#141414] hover:text-[#b45309] transition shrink-0">
                    All Columnists &rarr;
                </a>
            </div>

            <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 sm:gap-6">
                @foreach($categoryArticles['opinion']['articles'] as $article)
                    <div class="border border-neutral-200 bg-[#f7f7f7] p-4 sm:p-5 flex flex-col justify-between hover:border-[#141414] transition group">
                        <div>
                            <span class="text-[10px] font-bold uppercase tracking-widest text-[#b45309] block mb-2">Columnist</span>
                            <h3 class="text-xs sm:text-base font-bold text-[#141414] font-headline leading-snug line-clamp-3">
                                <a href="{{ route('articles.show', $article->slug) }}" class="group-hover:underline decoration-2 underline-offset-4 decoration-[#0151d6]">
                                    {{ $article->title }}
                                </a>
                            </h3>
                            <p class="hidden sm:block text-xs text-neutral-600 mt-2 line-clamp-3 leading-relaxed">
                                {{ $article->summary }}
                            </p>
                        </div>
                        <div class="flex items-center gap-2.5 pt-3 mt-4 border-t border-neutral-200">
                            <div class="w-8 h-8 rounded-full bg-[#141414] text-white font-bold text-[10px] flex items-center justify-center shrink-0 uppercase">
                                {{ substr($article->author->name ?? 'ED', 0, 2) }}
                            </div>
                            <div class="text-[10px] sm:text-xs min-w-0">
                                <div class="font-bold text-[#141414] truncate">{{ $article->author->name ?? 'Editorial Desk' }}</div>
                                <div class="text-neutral-500 text-[10px] truncate">{{ $article->author->job_title ?? 'Columnist' }}</div>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </section>
    @endif

</div>
@endsection
