@extends('layouts.news')

@php
    $title = 'Kisii TV Events — Discover What\'s Happening Near You';
    $metaDescription = 'Discover upcoming and past Kisii TV live events, cultural festivals, town halls, and concerts. Book digital tickets with instant M-Pesa, Visa, and Mastercard checkout.';
@endphp

@section('content')
<div class="relative bg-white text-slate-900 min-h-screen overflow-hidden">
    <!-- Subtle Warm Ambient Accent (Madfun-inspired editorial glow) -->
    <div class="pointer-events-none absolute -top-24 -right-24 w-[420px] h-[420px] rounded-full bg-gradient-to-br from-amber-200/40 via-rose-100/30 to-transparent blur-3xl"></div>

    <div class="relative max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-8 sm:py-12 space-y-8">

        <!-- Hero Heading & Pill Search -->
        <div class="flex flex-col md:flex-row md:items-end justify-between gap-5">
            <div class="space-y-2">
                <h1 class="text-3xl sm:text-5xl font-black tracking-tight text-slate-900 leading-[1.1]">
                    Discover what's
                    <span class="bg-gradient-to-r from-amber-500 via-orange-500 to-rose-500 bg-clip-text text-transparent">happening</span>
                    near you.
                </h1>
                <p class="text-xs sm:text-sm text-slate-500 max-w-xl">
                    Concerts, cultural festivals, county town halls, and Kisii TV live experiences — instant M-Pesa &amp; card digital passes.
                </p>
            </div>

            <!-- Pill Search Bar -->
            <form method="GET" action="{{ route('events.index') }}" class="w-full md:w-80">
                <input type="hidden" name="tab" value="{{ $tab }}">
                <div class="relative flex items-center">
                    <svg class="w-4 h-4 text-slate-400 absolute left-3.5 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                    <input type="text" name="q" value="{{ $search }}" placeholder="Search events, venues, cities..."
                        class="w-full bg-slate-100/90 hover:bg-slate-100 focus:bg-white border border-slate-200 focus:border-slate-400 rounded-full pl-10 pr-16 py-2.5 text-xs sm:text-sm text-slate-900 placeholder-slate-400 focus:outline-none transition">
                    @if($search !== '')
                        <a href="{{ route('events.index', ['tab' => $tab]) }}"
                            class="absolute right-14 text-slate-400 hover:text-slate-700 text-sm font-bold px-1">&times;</a>
                    @endif
                    <button type="submit"
                        class="absolute right-1.5 px-3.5 py-1.5 rounded-full bg-slate-900 hover:bg-slate-800 text-white font-bold text-[11px] transition cursor-pointer">
                        Find
                    </button>
                </div>
            </form>
        </div>

        <!-- Filter Pills Bar -->
        <div class="flex flex-wrap items-center justify-between gap-3 pb-4 border-b border-slate-100">
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('events.index', array_filter(['tab' => 'upcoming', 'q' => $search])) }}"
                    class="px-4 py-2 rounded-full text-xs font-semibold transition inline-flex items-center gap-1.5 {{ $tab === 'upcoming' ? 'bg-slate-900 text-white shadow-sm' : 'bg-white text-slate-600 border border-slate-200 hover:border-slate-400 hover:text-slate-900' }}">
                    <span>Upcoming</span>
                    <span class="text-[10px] font-mono {{ $tab === 'upcoming' ? 'text-slate-300' : 'text-slate-400' }}">
                        {{ $upcomingCount }}
                    </span>
                </a>

                <a href="{{ route('events.index', array_filter(['tab' => 'past', 'q' => $search])) }}"
                    class="px-4 py-2 rounded-full text-xs font-semibold transition inline-flex items-center gap-1.5 {{ $tab === 'past' ? 'bg-slate-900 text-white shadow-sm' : 'bg-white text-slate-600 border border-slate-200 hover:border-slate-400 hover:text-slate-900' }}">
                    <span>Past events</span>
                    <span class="text-[10px] font-mono {{ $tab === 'past' ? 'text-slate-300' : 'text-slate-400' }}">
                        {{ $pastCount }}
                    </span>
                </a>
            </div>

            <div class="flex items-center gap-2 text-xs text-slate-500">
                <span class="px-3.5 py-1.5 rounded-full border border-slate-200 bg-white font-medium text-slate-700">
                    Sort: <strong class="font-semibold text-slate-900">{{ $tab === 'past' ? 'Most recent' : 'Date · Soonest' }}</strong>
                </span>
            </div>
        </div>

        @if(session('error'))
            <div class="p-4 rounded-2xl bg-red-50 border border-red-200 text-red-700 text-xs font-semibold">
                {{ session('error') }}
            </div>
        @endif

        <!-- Section Header -->
        <div class="flex items-center justify-between">
            <h2 class="text-sm font-bold text-slate-900">
                {{ $search !== '' ? 'Results for "'.$search.'"' : ($tab === 'past' ? 'Past events' : 'All events') }}
            </h2>
            <span class="text-xs text-slate-400">{{ $events->total() }} {{ \Illuminate\Support\Str::plural('event', $events->total()) }}</span>
        </div>

        @if($events->isEmpty())
            <div class="bg-slate-50 border border-slate-200/80 rounded-3xl p-12 text-center space-y-2.5">
                <h3 class="text-lg font-bold text-slate-900">
                    {{ $tab === 'past' ? 'No past events found' : 'No upcoming events found' }}
                </h3>
                <p class="text-xs text-slate-500 max-w-md mx-auto">
                    @if($search !== '')
                        No events matched "{{ $search }}". Try a different keyword or switch tabs.
                    @else
                        Check back soon for upcoming Kisii TV live shows, community forums, and concerts.
                    @endif
                </p>
                @if($tab === 'upcoming' && $pastCount > 0)
                    <a href="{{ route('events.index', ['tab' => 'past']) }}"
                        class="inline-block mt-2 px-5 py-2.5 rounded-full bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold transition">
                        Browse past events &rarr;
                    </a>
                @endif
            </div>
        @else
            <!-- Madfun-Inspired Clean 3-Column Square Poster Grid -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-x-6 gap-y-9">
                @foreach($events as $event)
                    @php
                        $minPrice = $event->startingPrice();
                        $ended = $event->isPast();
                        $posterUrl = $event->flyerImageUrl() ?: $event->coverImageUrl();
                    @endphp
                    <a href="{{ route('events.show', $event->slug) }}" class="group block space-y-3">
                        <!-- Rounded Square Event Poster -->
                        <div class="relative aspect-square rounded-2xl overflow-hidden bg-slate-100 shadow-sm group-hover:shadow-xl transition-all duration-300">
                            <img src="{{ $posterUrl }}" alt="{{ $event->title }}" loading="lazy"
                                class="w-full h-full object-cover group-hover:scale-[1.03] transition duration-500 {{ $ended ? 'opacity-75 grayscale-[25%]' : '' }}">

                            @if($ended)
                                <span class="absolute top-3 left-3 px-2.5 py-1 rounded-full bg-slate-900/85 backdrop-blur-sm text-white text-[10px] font-bold uppercase tracking-wider">
                                    Past Event
                                </span>
                            @elseif($event->is_featured)
                                <span class="absolute top-3 left-3 px-2.5 py-1 rounded-full bg-white/95 backdrop-blur-sm text-slate-900 text-[10px] font-black uppercase tracking-wider shadow-sm">
                                    Featured
                                </span>
                            @endif

                            @if(! $ended)
                                <span class="absolute bottom-3 right-3 px-2.5 py-1 rounded-full bg-slate-950/85 backdrop-blur-sm text-white text-[10px] font-bold tracking-wide shadow">
                                    {{ $minPrice !== null && $minPrice > 0 ? $event->currency.' '.number_format($minPrice, 0) : 'FREE' }}
                                </span>
                            @endif
                        </div>

                        <!-- Clean 3-Line Metadata Below Poster -->
                        <div class="space-y-1 px-0.5">
                            <div class="text-[11px] font-semibold uppercase tracking-wide text-slate-500">
                                {{ $event->starts_at->timezone('Africa/Nairobi')->format('D j M, g:i A') }}
                            </div>
                            <h3 class="text-[15px] font-black uppercase tracking-tight text-slate-900 group-hover:text-[#d9252a] transition leading-snug line-clamp-2">
                                {{ $event->title }}
                            </h3>
                            <p class="text-xs text-slate-500 truncate">
                                {{ $event->venue }}{{ $event->city ? ', '.$event->city : '' }}
                            </p>
                        </div>
                    </a>
                @endforeach
            </div>

            <!-- Pagination -->
            @if($events->hasPages())
                <div class="pt-6 border-t border-slate-100">
                    {{ $events->links() }}
                </div>
            @endif
        @endif

        <!-- Compact Past Events Showcase below Upcoming Tab -->
        @if($recentPastEvents->isNotEmpty())
            <section class="pt-10 border-t border-slate-100 space-y-5">
                <div class="flex items-center justify-between">
                    <div>
                        <span class="text-[10px] font-bold uppercase tracking-widest text-slate-400">Archive</span>
                        <h2 class="text-lg font-black text-slate-900">Recent past events</h2>
                    </div>
                    <a href="{{ route('events.index', ['tab' => 'past']) }}"
                        class="text-xs font-bold text-slate-700 hover:text-slate-950 underline underline-offset-4">
                        View all ({{ $pastCount }}) &rarr;
                    </a>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-5">
                    @foreach($recentPastEvents as $past)
                        @php $pastPoster = $past->flyerImageUrl() ?: $past->coverImageUrl(); @endphp
                        <a href="{{ route('events.show', $past->slug) }}"
                            class="group flex items-center gap-3.5 bg-slate-50 hover:bg-slate-100/80 border border-slate-200/70 rounded-2xl p-3 transition">
                            <img src="{{ $pastPoster }}" alt="{{ $past->title }}" loading="lazy"
                                class="w-16 h-16 rounded-xl object-cover opacity-80 shrink-0">
                            <div class="min-w-0">
                                <div class="text-[10px] font-semibold uppercase text-slate-400">
                                    {{ $past->starts_at->timezone('Africa/Nairobi')->format('D j M, Y') }}
                                </div>
                                <h3 class="text-xs font-black uppercase text-slate-900 group-hover:text-[#d9252a] transition truncate mt-0.5">
                                    {{ $past->title }}
                                </h3>
                                <div class="text-[11px] text-slate-500 truncate">{{ $past->venue }}</div>
                            </div>
                        </a>
                    @endforeach
                </div>
            </section>
        @endif
    </div>
</div>
@endsection
