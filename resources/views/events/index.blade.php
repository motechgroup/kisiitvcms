@extends('layouts.news')

@php
    $title = 'Kisii TV Events — Discover What\'s Happening Near You';
    $metaDescription = 'Discover upcoming and past Kisii TV live events, cultural festivals, town halls, and concerts. Book digital tickets with instant M-Pesa, Visa, and Mastercard checkout.';
@endphp

@section('content')
<div class="bg-white text-[#141414] min-h-screen">
    <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-8 sm:py-12 space-y-8">

        <!-- Hero Heading & Minimal Search -->
        <div class="pt-4 pb-6 border-t-4 border-[#141414] border-b border-neutral-200 flex flex-col md:flex-row md:items-end justify-between gap-5">
            <div class="space-y-2">
                <span class="text-[11px] font-bold uppercase tracking-widest text-[#b45309] block">Kisii TV Live Events</span>
                <h1 class="text-3xl sm:text-5xl font-extrabold tracking-tight text-[#141414] leading-[1.1]">
                    Discover what's happening near you.
                </h1>
                <p class="text-xs sm:text-sm text-neutral-600 max-w-xl">
                    Concerts, cultural festivals, county town halls, and Kisii TV live experiences — instant M-Pesa &amp; card digital passes.
                </p>
            </div>

            <form method="GET" action="{{ route('events.index') }}" class="w-full md:w-80">
                <input type="hidden" name="tab" value="{{ $tab }}">
                <div class="relative flex items-center">
                    <svg class="w-4 h-4 text-neutral-400 absolute left-3 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                    <input type="text" name="q" value="{{ $search }}" placeholder="Search events, venues, cities..."
                        class="w-full bg-[#f7f7f7] focus:bg-white border border-neutral-300 focus:border-[#141414] pl-9 pr-16 py-2.5 text-xs sm:text-sm text-[#141414] placeholder-neutral-400 focus:outline-none transition">
                    @if($search !== '')
                        <a href="{{ route('events.index', ['tab' => $tab]) }}"
                            class="absolute right-14 text-neutral-400 hover:text-[#141414] text-sm font-bold px-1">&times;</a>
                    @endif
                    <button type="submit"
                        class="absolute right-1.5 px-3.5 py-1.5 bg-[#141414] hover:bg-[#fa9000] text-white hover:text-[#141414] font-bold text-[11px] uppercase tracking-wider transition cursor-pointer">
                        Find
                    </button>
                </div>
            </form>
        </div>

        <!-- Filter Bar -->
        <div class="flex flex-wrap items-center justify-between gap-3 pb-4 border-b border-neutral-200">
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('events.index', array_filter(['tab' => 'upcoming', 'q' => $search])) }}"
                    class="px-4 py-2 text-xs font-bold uppercase tracking-wider transition inline-flex items-center gap-2 {{ $tab === 'upcoming' ? 'bg-[#141414] text-white border border-[#141414]' : 'bg-white text-neutral-700 border border-neutral-300 hover:border-[#141414]' }}">
                    <span>Upcoming</span>
                    <span class="text-[10px] font-mono {{ $tab === 'upcoming' ? 'text-[#fa9000]' : 'text-neutral-400' }}">
                        {{ $upcomingCount }}
                    </span>
                </a>

                <a href="{{ route('events.index', array_filter(['tab' => 'past', 'q' => $search])) }}"
                    class="px-4 py-2 text-xs font-bold uppercase tracking-wider transition inline-flex items-center gap-2 {{ $tab === 'past' ? 'bg-[#141414] text-white border border-[#141414]' : 'bg-white text-neutral-700 border border-neutral-300 hover:border-[#141414]' }}">
                    <span>Past events</span>
                    <span class="text-[10px] font-mono {{ $tab === 'past' ? 'text-[#fa9000]' : 'text-neutral-400' }}">
                        {{ $pastCount }}
                    </span>
                </a>
            </div>

            <div class="text-xs text-neutral-500">
                <span class="px-3 py-1.5 border border-neutral-200 bg-[#f7f7f7] font-medium text-neutral-700">
                    Sort: <strong class="font-bold text-[#141414]">{{ $tab === 'past' ? 'Most recent' : 'Date · Soonest' }}</strong>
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
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-x-6 gap-y-9">
                @foreach($events as $event)
                    @php
                        $minPrice = $event->startingPrice();
                        $ended = $event->isPast();
                        $posterUrl = $event->flyerImageUrl() ?: $event->coverImageUrl();
                    @endphp
                    <a href="{{ route('events.show', $event->slug) }}" class="group block space-y-3">
                        <div class="relative aspect-square overflow-hidden bg-neutral-100 border border-neutral-200 transition">
                            <img src="{{ $posterUrl }}" alt="{{ $event->title }}" loading="lazy"
                                class="w-full h-full object-cover group-hover:scale-[1.03] transition duration-500 {{ $ended ? 'opacity-75 grayscale-[25%]' : '' }}">

                            @if($ended)
                                <span class="absolute top-3 left-3 px-2.5 py-1 bg-[#141414] text-white text-[10px] font-bold uppercase tracking-wider">
                                    Past Event
                                </span>
                            @elseif($event->is_featured)
                                <span class="absolute top-3 left-3 px-2.5 py-1 bg-[#fa9000] text-[#141414] text-[10px] font-bold uppercase tracking-wider">
                                    Featured
                                </span>
                            @endif

                            @if(! $ended)
                                <span class="absolute bottom-3 right-3 px-2.5 py-1 bg-[#141414]/90 text-white text-[10px] font-bold tracking-wide">
                                    {{ $minPrice !== null && $minPrice > 0 ? $event->currency.' '.number_format($minPrice, 0) : 'FREE' }}
                                </span>
                            @endif
                        </div>

                        <div class="space-y-1">
                            <div class="text-[11px] font-semibold uppercase tracking-wide text-neutral-500">
                                {{ $event->starts_at->timezone('Africa/Nairobi')->format('D j M, g:i A') }}
                            </div>
                            <h3 class="text-[15px] font-extrabold tracking-tight text-[#141414] group-hover:underline decoration-2 underline-offset-4 decoration-[#fa9000] leading-snug line-clamp-2">
                                {{ $event->title }}
                            </h3>
                            <p class="text-xs text-neutral-500 truncate">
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
