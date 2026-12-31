@extends('layouts.news')

@php
    $title = $event->title . ' — Tickets | Kisii TV Events';
    $metaDescription = $event->summary ?: ('Get digital tickets for ' . $event->title . ' at ' . $event->venue . '. Instant SMS and email ticket delivery.');
    $tiersJson = $event->activeTicketTypes->map(fn ($t) => [
        'id' => $t->id,
        'name' => $t->name,
        'price' => (float) $t->price,
        'sold_out' => $t->isSoldOut(),
    ])->values()->all();
    $firstAvailableTier = $event->activeTicketTypes->first(fn ($t) => ! $t->isSoldOut()) ?? $event->activeTicketTypes->first();
    $posterUrl = $event->flyerImageUrl() ?: $event->coverImageUrl();
    $defaultGateway = $activeGateways->first()?->code ?? 'paystack';
    $isPastEvent = $event->isPast();
    $mapsQuery = trim($event->venue . ($event->city ? ', ' . $event->city : ', Kenya'));
    $mapsUrl = 'https://www.google.com/maps/search/?api=1&query=' . urlencode($mapsQuery);
    $mapsEmbedUrl = 'https://maps.google.com/maps?q=' . urlencode($mapsQuery) . '&t=&z=14&ie=UTF8&iwloc=&output=embed';
@endphp

@section('content')
<div class="bg-white text-slate-900 min-h-screen"
    x-data="{
        ticketModalOpen: {{ ($errors->any() || session('error')) ? 'true' : 'false' }},
        detailsModalOpen: false,
        changeTierInModal: false,
        tiers: @js($tiersJson),
        selectedTierId: {{ (int) old('event_ticket_type_id', $firstAvailableTier?->id ?? 0) }},
        quantity: {{ (int) old('quantity', 1) }},
        gateway: '{{ old('gateway_code', $defaultGateway) }}',
        showOptionalDetails: {{ (old('buyer_email') || old('buyer_name') || old('buyer_phone')) ? 'true' : 'false' }},
        deliveryMode: '{{ old('buyer_email') && old('buyer_phone') ? 'both' : (old('buyer_email') && ! old('buyer_phone') ? 'email' : 'phone') }}',
        buyerPhone: @js((string) old('buyer_phone', auth()->user()?->phone ?? '')),
        buyerEmail: @js((string) old('buyer_email', auth()->user()?->email ?? '')),
        buyerName: @js((string) old('buyer_name', auth()->user()?->name ?? '')),
        recognizedName: '',
        lookupTimer: null,
        get activeTier() {
            return this.tiers.find(t => t.id == this.selectedTierId) || this.tiers[0] || { price: 0, name: '' };
        },
        get totalAmount() {
            return (Number(this.activeTier.price || 0) * Number(this.quantity || 1));
        },
        selectTierQty(tierId, delta) {
            if (this.selectedTierId != tierId) {
                this.selectedTierId = tierId;
                this.quantity = delta > 0 ? 1 : 1;
                return;
            }
            const next = Number(this.quantity) + delta;
            if (next >= 1 && next <= 20) {
                this.quantity = next;
            }
        },
        openTicketModal(tierId = null) {
            if (tierId !== null) {
                this.selectedTierId = tierId;
            }
            this.ticketModalOpen = true;
        },
        scheduleLookup() {
            clearTimeout(this.lookupTimer);
            const digits = (this.buyerPhone || '').replace(/\D/g, '');
            if (digits.length < 9) {
                this.recognizedName = '';
                return;
            }
            this.lookupTimer = setTimeout(async () => {
                try {
                    const res = await fetch(`{{ route('events.lookup-attendee') }}?phone=${encodeURIComponent(this.buyerPhone)}`);
                    const data = await res.json();
                    if (data.found) {
                        this.recognizedName = data.name || '';
                        if (!this.buyerName && data.name) this.buyerName = data.name;
                        if (!this.buyerEmail && data.email) this.buyerEmail = data.email;
                    } else {
                        this.recognizedName = '';
                    }
                } catch (e) {}
            }, 350);
        }
    }"
    @keydown.escape.window="ticketModalOpen = false; detailsModalOpen = false">

    <!-- ========================================================== -->
    <!-- MADFUN-INSPIRED BLURRED ATMOSPHERIC HERO BANNER            -->
    <!-- ========================================================== -->
    <div class="relative overflow-hidden bg-slate-900 text-white">
        <!-- Blurred Poster Backdrop -->
        <div class="absolute inset-0 overflow-hidden">
            <img src="{{ $posterUrl }}" alt="" aria-hidden="true"
                class="w-full h-full object-cover scale-125 blur-2xl opacity-55">
            <div class="absolute inset-0 bg-gradient-to-r from-slate-950/85 via-slate-950/65 to-slate-950/75"></div>
        </div>

        <div class="relative max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-8 sm:py-11">
            <!-- Breadcrumb Back Link -->
            <div class="mb-4 flex items-center justify-between">
                <a href="{{ route('events.index') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-white/75 hover:text-white transition">
                    <span>&larr;</span>
                    <span>All Events</span>
                </a>
                @if($isPastEvent)
                    <span class="px-3 py-1 rounded-full bg-white/15 backdrop-blur text-white text-[10px] font-bold uppercase tracking-wider">
                        Past Event
                    </span>
                @endif
            </div>

            <div class="flex flex-col md:flex-row md:items-center justify-between gap-6 lg:gap-10">
                <!-- Left: Eyebrow, Giant Uppercase Title, Inline Date & Venue -->
                <div class="flex-1 space-y-3 min-w-0">
                    <span class="inline-block text-[11px] font-bold uppercase tracking-[0.18em] text-[#4d94ff]">
                        {{ $event->is_featured ? 'Featured Event' : 'Kisii TV Event' }}
                    </span>

                    <h1 class="text-3xl sm:text-5xl font-black uppercase tracking-tight text-white leading-[1.06]">
                        {{ $event->title }}
                    </h1>

                    <div class="pt-1 flex flex-wrap items-center gap-x-5 gap-y-2 text-xs sm:text-sm text-white/90 font-medium">
                        <span class="inline-flex items-center gap-1.5">
                            <svg class="w-4 h-4 text-white/75 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                            </svg>
                            <span>{{ $event->starts_at->timezone('Africa/Nairobi')->format('D j M, g:i a') }}</span>
                        </span>
                        <span class="inline-flex items-center gap-1.5">
                            <svg class="w-4 h-4 text-white/75 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/>
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/>
                            </svg>
                            <span>{{ $event->venue }}{{ $event->city ? ', '.$event->city : '' }}</span>
                        </span>
                    </div>
                </div>

                <!-- Right: Crisp Floating Square Event Poster -->
                <div class="shrink-0">
                    <a href="{{ $posterUrl }}" target="_blank" rel="noopener"
                        class="group block relative w-44 h-44 sm:w-52 sm:h-52 md:w-56 md:h-56 rounded-2xl overflow-hidden shadow-2xl ring-1 ring-white/25 bg-slate-950">
                        <img src="{{ $posterUrl }}" alt="{{ $event->title }}"
                            class="w-full h-full object-cover group-hover:scale-105 transition duration-300">
                        <span class="absolute bottom-2 right-2 px-2 py-0.5 rounded-md bg-black/70 text-[10px] font-bold text-white opacity-0 group-hover:opacity-100 transition">
                            View Poster &nearr;
                        </span>
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- ========================================================== -->
    <!-- CLEAN WHITE 2-COLUMN BODY (ABOUT + VENUE MAP | TICKETS)    -->
    <!-- ========================================================== -->
    <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-8 sm:py-10">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-10 items-start">

            <!-- Left Column: About This Event + Venue Map (7 cols) -->
            <div class="lg:col-span-7 space-y-8">

                <!-- About This Event -->
                <section class="space-y-3">
                    <h2 class="text-xl font-black tracking-tight text-slate-900">About this event</h2>

                    @if($event->summary)
                        <p class="text-sm sm:text-[15px] text-slate-600 leading-relaxed">
                            {{ $event->summary }}
                        </p>
                    @endif

                    @if($event->description)
                        <button type="button" @click="detailsModalOpen = true"
                            class="inline-flex items-center gap-1.5 text-xs font-bold text-slate-900 hover:text-[#d9252a] underline underline-offset-4 transition cursor-pointer">
                            <span>More event details &amp; highlights</span>
                            <span>&rarr;</span>
                        </button>
                    @endif
                </section>

                <!-- Venue & Interactive Google Map -->
                <section class="space-y-3">
                    <h2 class="text-xl font-black tracking-tight text-slate-900">Venue</h2>

                    <div class="rounded-2xl border border-slate-200 bg-white overflow-hidden shadow-sm">
                        <div class="px-5 py-4 flex items-center justify-between gap-4 border-b border-slate-100">
                            <div class="min-w-0">
                                <div class="font-bold text-sm text-slate-900 truncate">{{ $event->venue }}</div>
                                @if($event->city)
                                    <div class="text-xs text-slate-500 mt-0.5">{{ $event->city }}</div>
                                @endif
                            </div>
                            <a href="{{ $mapsUrl }}" target="_blank" rel="noopener"
                                class="shrink-0 inline-flex items-center gap-1.5 px-3.5 py-2 rounded-full border border-slate-200 hover:border-slate-400 text-xs font-semibold text-slate-700 hover:text-slate-950 transition">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/>
                                </svg>
                                <span>View directions</span>
                            </a>
                        </div>

                        <div class="relative h-64 sm:h-72 bg-slate-100">
                            <iframe
                                src="{{ $mapsEmbedUrl }}"
                                title="Map for {{ $event->venue }}"
                                class="w-full h-full border-0"
                                loading="lazy"
                                referrerpolicy="no-referrer-when-downgrade">
                            </iframe>
                            <a href="{{ $mapsUrl }}" target="_blank" rel="noopener"
                                class="absolute bottom-3 left-3 px-3.5 py-1.5 rounded-full bg-white/95 hover:bg-white shadow-md border border-slate-200 text-xs font-bold text-slate-900 transition">
                                Open in Google Maps
                            </a>
                        </div>
                    </div>
                </section>
            </div>

            <!-- Right Column: Sticky White Tickets Card (5 cols) -->
            <div class="lg:col-span-5 lg:sticky lg:top-6">
                <div class="bg-white border border-slate-200 rounded-2xl shadow-lg shadow-slate-200/60 overflow-hidden">
                    <div class="px-6 pt-6 pb-4 flex items-center justify-between">
                        <h2 class="text-xl font-black tracking-tight text-slate-900">Tickets</h2>
                        <span class="text-[11px] font-semibold text-emerald-700 bg-emerald-50 border border-emerald-200 px-2.5 py-0.5 rounded-full">
                            Instant Pass
                        </span>
                    </div>

                    @if($isPastEvent)
                        <div class="px-6 pb-6 text-center space-y-3">
                            <div class="text-sm font-bold text-slate-900">This event has ended</div>
                            <p class="text-xs text-slate-500">Ticket sales are closed. Explore upcoming Kisii TV events instead.</p>
                            <a href="{{ route('events.index') }}"
                                class="inline-block px-5 py-2.5 rounded-full bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold transition">
                                Browse Upcoming Events &rarr;
                            </a>
                        </div>
                    @elseif($event->activeTicketTypes->isEmpty())
                        <div class="px-6 pb-6 text-center text-xs text-slate-500">
                            Ticket sales are not open for this event yet.
                        </div>
                    @else
                        <!-- Ticket Tier Rows with Inline Stepper & Tactile Hover Effect -->
                        <div class="space-y-2 px-4 pb-4">
                            @foreach($event->activeTicketTypes as $tier)
                                @php $soldOut = $tier->isSoldOut(); @endphp
                                <div @if(! $soldOut) @click="selectedTierId = {{ $tier->id }}" @endif
                                    :class="selectedTierId == {{ $tier->id }}
                                        ? 'bg-blue-50/80 border-[#0151d6]/40 shadow-sm'
                                        : 'border-transparent {{ $soldOut ? '' : 'hover:bg-slate-50 hover:border-slate-200 hover:shadow-sm' }}'"
                                    class="group px-3.5 py-3.5 rounded-2xl border transition-all duration-200 flex items-center justify-between gap-4 {{ $soldOut ? 'opacity-55 cursor-not-allowed' : 'cursor-pointer' }}">
                                    <div class="min-w-0 space-y-0.5">
                                        <div class="text-xs sm:text-[13px] font-extrabold uppercase tracking-tight transition"
                                            :class="selectedTierId == {{ $tier->id }} ? 'text-slate-950' : 'text-slate-700 group-hover:text-slate-950'">
                                            {{ $tier->name }}
                                        </div>
                                        <div class="text-xs font-bold text-slate-900">
                                            {{ (float) $tier->price > 0 ? $event->currency.' '.number_format((float) $tier->price, 0) : 'FREE' }}
                                        </div>
                                        @if($tier->description)
                                            <div class="text-[11px] text-slate-400 group-hover:text-slate-500 transition line-clamp-1">{{ $tier->description }}</div>
                                        @endif
                                        @if($tier->remaining() !== null)
                                            <div class="text-[10px] font-semibold {{ $soldOut ? 'text-red-500' : 'text-slate-400' }}">
                                                {{ $soldOut ? 'Sales closed' : $tier->remaining().' left' }}
                                            </div>
                                        @endif
                                    </div>

                                    <div class="shrink-0" @click.stop>
                                        @if($soldOut)
                                            <span class="px-2.5 py-1 rounded-md bg-slate-100 text-slate-400 text-[10px] font-bold uppercase tracking-wider">
                                                Sold Out
                                            </span>
                                        @else
                                            <div class="inline-flex items-center gap-2.5 rounded-full border px-2 py-1 transition"
                                                :class="selectedTierId == {{ $tier->id }} ? 'border-slate-900 bg-white shadow-xs' : 'border-slate-200 bg-white group-hover:border-slate-400'">
                                                <button type="button" @click="selectTierQty({{ $tier->id }}, -1)"
                                                    class="w-6 h-6 rounded-full hover:bg-slate-200 text-slate-700 font-bold text-sm flex items-center justify-center cursor-pointer transition">&minus;</button>
                                                <span class="w-4 text-center font-mono font-bold text-xs text-slate-900"
                                                    x-text="selectedTierId == {{ $tier->id }} ? quantity : 0">0</span>
                                                <button type="button" @click="selectTierQty({{ $tier->id }}, 1)"
                                                    class="w-6 h-6 rounded-full hover:bg-slate-200 text-slate-700 font-bold text-sm flex items-center justify-center cursor-pointer transition">+</button>
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>

                        <!-- Total & Continue to Checkout CTA -->
                        <div class="px-6 py-5 bg-slate-50/70 border-t border-slate-100 space-y-4">
                            <div class="flex items-center justify-between">
                                <span class="text-sm font-semibold text-slate-500">Total</span>
                                <span class="text-xl font-black text-slate-950 font-mono">
                                    <span x-show="totalAmount > 0">{{ $event->currency }} <span x-text="totalAmount.toLocaleString()"></span></span>
                                    <span x-show="totalAmount <= 0" x-cloak class="text-emerald-600">FREE</span>
                                </span>
                            </div>

                            <button type="button" @click="openTicketModal()"
                                class="w-full py-3.5 px-5 rounded-full bg-[#0151d6] hover:bg-[#0040ad] text-white font-black text-xs sm:text-sm uppercase tracking-wider shadow-md shadow-amber-400/25 transition cursor-pointer flex items-center justify-center gap-2">
                                <span>Continue to Checkout</span>
                                <span>&rarr;</span>
                            </button>

                            @if($activeGateways->isNotEmpty())
                                <div class="flex items-center justify-between pt-1">
                                    <span class="text-[10px] font-semibold uppercase tracking-wider text-slate-400">Pay via</span>
                                    <div class="flex items-center gap-2">
                                        @foreach($activeGateways as $gw)
                                            @if($gwLogo = $gw->logoUrl())
                                                <div class="h-6 w-12 rounded overflow-hidden border border-slate-200 flex items-center justify-center {{ $gw->code === 'paystack' ? 'bg-white px-1 py-0.5' : 'bg-white' }}">
                                                    <img src="{{ $gwLogo }}" alt="{{ $gw->name }}" class="w-full h-full {{ $gw->code === 'paystack' ? 'object-contain' : 'object-cover' }}">
                                                </div>
                                            @endif
                                        @endforeach
                                    </div>
                                </div>
                            @endif
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- ========================================================== -->
    <!-- EVENT DETAILS MODAL (FULL DESCRIPTION & HIGHLIGHTS)        -->
    <!-- ========================================================== -->
    <div x-show="detailsModalOpen" x-cloak style="display: none;"
        class="fixed inset-0 z-50 bg-slate-950/75 backdrop-blur-sm flex items-center justify-center p-3 sm:p-4"
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0">

        <div @click.outside="detailsModalOpen = false"
            class="bg-white text-slate-900 border border-slate-200 rounded-3xl w-full max-w-2xl max-h-[90vh] flex flex-col shadow-2xl overflow-hidden">

            <div class="shrink-0 px-6 py-4 border-b border-slate-100 flex items-start justify-between gap-4">
                <div>
                    <span class="text-[10px] font-bold uppercase tracking-widest text-[#0151d6]">Event Details</span>
                    <h2 class="text-lg sm:text-xl font-black text-slate-900 leading-snug mt-0.5">{{ $event->title }}</h2>
                </div>
                <button type="button" @click="detailsModalOpen = false"
                    class="text-slate-400 hover:text-slate-900 p-1.5 rounded-full hover:bg-slate-100 transition cursor-pointer shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>

            <div class="flex-1 overflow-y-auto overscroll-contain p-6 space-y-5">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                    <div class="bg-slate-50 border border-slate-200/80 rounded-2xl p-4">
                        <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Date &amp; Time</div>
                        <div class="font-bold text-slate-900 text-sm mt-1">{{ $event->starts_at->timezone('Africa/Nairobi')->format('l, F j, Y') }}</div>
                        <div class="text-slate-500 mt-0.5">
                            {{ $event->starts_at->timezone('Africa/Nairobi')->format('g:i A') }}
                            @if($event->ends_at)
                                &ndash; {{ $event->ends_at->timezone('Africa/Nairobi')->format('g:i A') }}
                            @endif
                            EAT
                        </div>
                    </div>
                    <div class="bg-slate-50 border border-slate-200/80 rounded-2xl p-4">
                        <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Venue</div>
                        <div class="font-bold text-slate-900 text-sm mt-1">{{ $event->venue }}</div>
                        @if($event->city)
                            <div class="text-slate-500 mt-0.5">{{ $event->city }}</div>
                        @endif
                    </div>
                </div>

                @if($event->summary)
                    <p class="text-sm text-slate-700 font-medium leading-relaxed">{{ $event->summary }}</p>
                @endif

                @if($event->description)
                    <div class="text-xs sm:text-sm text-slate-600 leading-relaxed whitespace-pre-line pt-4 border-t border-slate-100">
                        {{ $event->description }}
                    </div>
                @endif

                <div class="pt-4 border-t border-slate-100 flex flex-wrap items-center justify-between gap-3">
                    <a href="{{ $posterUrl }}" target="_blank" rel="noopener"
                        class="text-xs font-bold text-slate-700 hover:text-slate-950 underline underline-offset-4">
                        Open Full-Size Poster &nearr;
                    </a>
                    <div class="flex items-center gap-2">
                        <button type="button" @click="detailsModalOpen = false"
                            class="px-4 py-2 rounded-full bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition cursor-pointer">
                            Close
                        </button>
                        @if(! $isPastEvent && $event->activeTicketTypes->isNotEmpty())
                            <button type="button" @click="detailsModalOpen = false; openTicketModal()"
                                class="px-5 py-2 rounded-full bg-[#0151d6] hover:bg-[#0040ad] text-white text-xs font-black uppercase tracking-wider transition cursor-pointer">
                                Get Tickets &rarr;
                            </button>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- ========================================================== -->
    <!-- TICKET SELECTION & CHECKOUT MODAL                          -->
    <!-- ========================================================== -->
    @if(! $isPastEvent && $event->activeTicketTypes->isNotEmpty())
        <div x-show="ticketModalOpen" x-cloak style="display: none;"
            class="fixed inset-0 z-50 bg-slate-950/75 backdrop-blur-sm flex items-center justify-center p-3 sm:p-4"
            x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="opacity-0"
            x-transition:enter-end="opacity-100"
            x-transition:leave="transition ease-in duration-150"
            x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0">

            <div @click.outside="ticketModalOpen = false"
                class="bg-white text-slate-900 border border-slate-200 rounded-3xl w-full max-w-lg max-h-[90vh] flex flex-col shadow-2xl overflow-hidden">

                <!-- Pinned Modal Header -->
                <div class="shrink-0 px-5 sm:px-6 py-4 border-b border-slate-100 flex items-start justify-between gap-4 bg-slate-50/70">
                    <div>
                        <span class="inline-block text-[10px] font-black uppercase tracking-widest text-emerald-700">
                            Instant Digital Ticket
                        </span>
                        <h2 class="text-base sm:text-lg font-black text-slate-900 leading-snug mt-0.5">
                            {{ $event->title }}
                        </h2>
                        <p class="text-[11px] text-slate-500 mt-0.5">
                            {{ $event->starts_at->timezone('Africa/Nairobi')->format('D, M j, Y · g:i A') }} EAT &bull; {{ $event->venue }}
                        </p>
                    </div>
                    <button type="button" @click="ticketModalOpen = false"
                        class="text-slate-400 hover:text-slate-900 p-1.5 rounded-full hover:bg-slate-200/70 transition cursor-pointer shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>

                <!-- Scrollable Modal Checkout Form with Pinned Submit Footer -->
                <form method="POST" action="{{ route('events.purchase', $event->slug) }}" class="flex flex-col flex-1 min-h-0 text-xs">
                    @csrf

                    <div class="flex-1 overflow-y-auto overscroll-contain p-5 sm:p-6 space-y-5">

                    @if(session('error'))
                        <div class="p-3.5 rounded-xl bg-red-50 border border-red-200 text-red-700 text-xs font-semibold">
                            {{ session('error') }}
                        </div>
                    @endif

                    @if($errors->any())
                        <div class="p-3.5 rounded-xl bg-red-50 border border-red-200 text-red-700 text-xs space-y-1">
                            <div class="font-bold uppercase">Please check your details:</div>
                            <ul class="list-disc list-inside">
                                @foreach($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <!-- Compact Selected Ticket Summary (Expandable via "Change") -->
                    <div class="rounded-2xl border border-slate-200 bg-slate-50/80 p-3.5 space-y-3">
                        <div class="flex items-center justify-between gap-3">
                            <div class="min-w-0">
                                <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-400">Selected Ticket</span>
                                <div class="text-sm font-black text-slate-900 truncate">
                                    <span x-text="activeTier.name"></span>
                                    <span class="text-slate-500 font-semibold">&times; <span x-text="quantity"></span></span>
                                </div>
                            </div>
                            <div class="flex items-center gap-2.5 shrink-0">
                                <span class="font-mono font-black text-sm text-slate-900">
                                    <span x-show="totalAmount > 0">{{ $event->currency }} <span x-text="totalAmount.toLocaleString()"></span></span>
                                    <span x-show="totalAmount <= 0" x-cloak class="text-emerald-600">FREE</span>
                                </span>
                                <button type="button" @click="changeTierInModal = !changeTierInModal"
                                    class="px-2.5 py-1 rounded-full bg-white border border-slate-200 hover:border-slate-400 text-[11px] font-bold text-slate-700 transition cursor-pointer"
                                    x-text="changeTierInModal ? 'Done' : 'Change'">
                                    Change
                                </button>
                            </div>
                        </div>

                        <!-- Collapsible Tier & Quantity Picker -->
                        <div x-show="changeTierInModal" x-cloak class="pt-3 border-t border-slate-200/80 space-y-3">
                            <div class="space-y-1.5">
                                @foreach($event->activeTicketTypes as $tier)
                                    @php $soldOut = $tier->isSoldOut(); @endphp
                                    <label @if(! $soldOut) @click="selectedTierId = {{ $tier->id }}" @endif
                                        :class="selectedTierId == {{ $tier->id }} ? 'border-[#0151d6] bg-blue-50/70' : 'border-slate-200 bg-white hover:border-slate-400'"
                                        class="flex items-center justify-between gap-3 px-3 py-2.5 rounded-xl border transition {{ $soldOut ? 'opacity-50 cursor-not-allowed' : 'cursor-pointer' }}">
                                        <div class="flex items-center gap-2 min-w-0">
                                            <input type="radio" name="event_ticket_type_id" value="{{ $tier->id }}"
                                                x-model="selectedTierId" {{ $soldOut ? 'disabled' : '' }}
                                                class="text-slate-900 border-slate-300">
                                            <span class="font-bold text-slate-900 text-xs truncate">{{ $tier->name }}</span>
                                        </div>
                                        <span class="font-mono font-black text-xs text-slate-900 shrink-0">
                                            {{ (float) $tier->price > 0 ? $event->currency.' '.number_format((float) $tier->price, 0) : 'FREE' }}
                                        </span>
                                    </label>
                                @endforeach
                            </div>

                            <div class="flex items-center justify-between bg-white border border-slate-200 rounded-xl px-3 py-2">
                                <span class="text-[11px] font-bold uppercase tracking-wider text-slate-600">Quantity</span>
                                <div class="flex items-center gap-2.5">
                                    <button type="button" @click="if (quantity > 1) quantity--"
                                        class="w-7 h-7 rounded-full bg-slate-100 hover:bg-slate-200 text-slate-900 font-black text-sm cursor-pointer">&minus;</button>
                                    <input type="number" name="quantity" x-model.number="quantity" min="1" max="20" readonly
                                        class="w-8 text-center bg-transparent text-slate-900 font-mono font-black text-sm focus:outline-none">
                                    <button type="button" @click="if (quantity < 20) quantity++"
                                        class="w-7 h-7 rounded-full bg-slate-100 hover:bg-slate-200 text-slate-900 font-black text-sm cursor-pointer">+</button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- 1. Payment Gateway (Only when Total > 0) -->
                    <div x-show="totalAmount > 0" x-cloak class="space-y-2">
                        <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-500">
                            1. Choose Payment Method
                        </label>
                        <div class="grid gap-2.5 {{ $activeGateways->count() === 1 ? 'grid-cols-1 max-w-[240px] mx-auto' : 'grid-cols-2' }}">
                            @foreach($activeGateways as $gw)
                                @php
                                    $label = match ($gw->code) {
                                        'mpesa', 'payhero' => 'Instant STK Prompt',
                                        'paystack' => 'M-Pesa, Card & Apple Pay',
                                        default => $gw->currency,
                                    };
                                @endphp
                                <label @click="gateway = '{{ $gw->code }}'"
                                    :class="gateway === '{{ $gw->code }}' ? 'border-slate-900 ring-2 ring-slate-900/15' : 'border-slate-200 opacity-85 hover:opacity-100'"
                                    class="relative border-2 rounded-xl overflow-hidden cursor-pointer transition bg-white flex flex-col">
                                    <input type="radio" name="gateway_code" value="{{ $gw->code }}" x-model="gateway" class="sr-only">
                                    <div class="h-14 w-full flex items-center justify-center overflow-hidden {{ $gw->code === 'paystack' ? 'bg-white px-3 py-2 gap-2' : '' }}">
                                        @if($gw->code === 'paystack')
                                            @if(strtoupper($event->currency ?: 'KES') === 'KES')
                                                <img src="{{ asset('images/gateways/mpesa.jpg') }}" alt="M-Pesa" class="h-8 w-auto object-contain">
                                            @endif
                                            @if($gwLogo = $gw->logoUrl())
                                                <img src="{{ $gwLogo }}" alt="{{ $gw->name }}" class="h-7 w-auto object-contain">
                                            @endif
                                        @elseif($gwLogo = $gw->logoUrl())
                                            <img src="{{ $gwLogo }}" alt="{{ $gw->name }}" class="w-full h-full object-cover">
                                        @else
                                            <span class="font-black text-slate-900 uppercase">{{ ucfirst($gw->code) }}</span>
                                        @endif
                                    </div>
                                    <div class="px-2 py-1.5 text-center border-t border-slate-100 bg-slate-50">
                                        <span class="text-[10px] font-semibold text-slate-700 block truncate">{{ $label }}</span>
                                    </div>
                                </label>
                            @endforeach
                        </div>
                    </div>

                    <!-- 2A. M-Pesa / PayHero Paid Ticket: Single phone field for STK Push + SMS ticket -->
                    <div x-show="totalAmount > 0 && (gateway === 'mpesa' || gateway === 'payhero')" x-cloak class="space-y-2.5 p-3.5 bg-emerald-50/60 border border-emerald-200 rounded-xl">
                        <label class="block text-[11px] font-bold uppercase tracking-wider text-emerald-900">
                            M-Pesa Phone Number (STK + SMS Ticket) *
                        </label>
                        <input type="tel" name="buyer_phone" x-model="buyerPhone" @input="scheduleLookup()"
                            :disabled="totalAmount <= 0 || (gateway !== 'mpesa' && gateway !== 'payhero')"
                            :required="totalAmount > 0 && (gateway === 'mpesa' || gateway === 'payhero')"
                            placeholder="e.g. 0712345678"
                            class="w-full bg-white border border-slate-300 focus:border-slate-900 rounded-xl px-3.5 py-2.5 text-sm font-mono text-slate-900 focus:outline-none">
                        <p x-show="recognizedName" x-cloak class="text-[11px] text-emerald-700 font-semibold">
                            Welcome back, <span x-text="recognizedName"></span>! Your details are remembered.
                        </p>
                    </div>

                    <!-- 2B. Hosted Paid Gateways (Paystack / Flutterwave / PayPal): No duplicate phone prompt -->
                    <div x-show="totalAmount > 0 && gateway !== 'mpesa' && gateway !== 'payhero'" x-cloak class="space-y-2.5">
                        <button type="button" @click="showOptionalDetails = !showOptionalDetails"
                            class="text-xs font-semibold text-slate-600 hover:text-slate-900 transition flex items-center gap-1.5 cursor-pointer">
                            <span x-text="showOptionalDetails ? '− Hide optional delivery details' : '+ Add email, SMS phone, or name (optional)'"></span>
                        </button>
                        <div x-show="showOptionalDetails" x-cloak class="space-y-2.5 p-3.5 bg-slate-50 border border-slate-200 rounded-xl">
                            <input type="email" name="buyer_email" x-model="buyerEmail"
                                :disabled="totalAmount <= 0 || gateway === 'mpesa' || gateway === 'payhero'"
                                placeholder="Email Address for Ticket Copy (Optional)"
                                class="w-full bg-white border border-slate-300 focus:border-slate-900 rounded-xl px-3.5 py-2 text-xs text-slate-900 focus:outline-none">
                            <input type="tel" name="buyer_phone" x-model="buyerPhone" @input="scheduleLookup()"
                                :disabled="totalAmount <= 0 || gateway === 'mpesa' || gateway === 'payhero'"
                                placeholder="Phone for SMS Ticket Copy (Optional)"
                                class="w-full bg-white border border-slate-300 focus:border-slate-900 rounded-xl px-3.5 py-2 text-xs font-mono text-slate-900 focus:outline-none">
                            <input type="text" name="buyer_name" x-model="buyerName"
                                :disabled="totalAmount <= 0 || gateway === 'mpesa' || gateway === 'payhero'"
                                placeholder="Your Name (Optional — printed on pass)"
                                class="w-full bg-white border border-slate-300 focus:border-slate-900 rounded-xl px-3.5 py-2 text-xs text-slate-900 focus:outline-none">
                        </div>
                    </div>

                    <!-- Optional Email/Name for M-Pesa / PayHero Paid Ticket -->
                    <div x-show="totalAmount > 0 && (gateway === 'mpesa' || gateway === 'payhero')" x-cloak>
                        <button type="button" @click="showOptionalDetails = !showOptionalDetails"
                            class="text-xs font-semibold text-slate-600 hover:text-slate-900 transition flex items-center gap-1.5 cursor-pointer">
                            <span x-text="showOptionalDetails ? '− Hide optional email/name' : '+ Add email or name for pass (optional)'"></span>
                        </button>
                        <div x-show="showOptionalDetails" x-cloak class="mt-2 space-y-2.5 p-3.5 bg-slate-50 border border-slate-200 rounded-xl">
                            <input type="email" name="buyer_email" x-model="buyerEmail"
                                :disabled="totalAmount <= 0 || (gateway !== 'mpesa' && gateway !== 'payhero')"
                                placeholder="Email Address (Optional)"
                                class="w-full bg-white border border-slate-300 focus:border-slate-900 rounded-xl px-3.5 py-2 text-xs text-slate-900 focus:outline-none">
                            <input type="text" name="buyer_name" x-model="buyerName"
                                :disabled="totalAmount <= 0 || (gateway !== 'mpesa' && gateway !== 'payhero')"
                                placeholder="Your Name (Optional — printed on pass)"
                                class="w-full bg-white border border-slate-300 focus:border-slate-900 rounded-xl px-3.5 py-2 text-xs text-slate-900 focus:outline-none">
                        </div>
                    </div>

                    <!-- 2C. Free Ticket Delivery Selector (Only when Total == 0) -->
                    <div x-show="totalAmount <= 0" x-cloak class="space-y-2.5">
                        <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-500">
                            1. Where Should We Send Your Free Ticket?
                        </label>

                        <div class="grid grid-cols-3 gap-1.5 bg-slate-100 p-1 rounded-full">
                            <button type="button" @click="deliveryMode = 'phone'"
                                :class="deliveryMode === 'phone' ? 'bg-slate-900 text-white font-bold shadow-sm' : 'text-slate-600 hover:text-slate-900 font-semibold'"
                                class="py-1.5 rounded-full text-[11px] transition cursor-pointer">
                                SMS (Phone)
                            </button>
                            <button type="button" @click="deliveryMode = 'email'"
                                :class="deliveryMode === 'email' ? 'bg-slate-900 text-white font-bold shadow-sm' : 'text-slate-600 hover:text-slate-900 font-semibold'"
                                class="py-1.5 rounded-full text-[11px] transition cursor-pointer">
                                Email Only
                            </button>
                            <button type="button" @click="deliveryMode = 'both'"
                                :class="deliveryMode === 'both' ? 'bg-slate-900 text-white font-bold shadow-sm' : 'text-slate-600 hover:text-slate-900 font-semibold'"
                                class="py-1.5 rounded-full text-[11px] transition cursor-pointer">
                                Both
                            </button>
                        </div>

                        <div x-show="deliveryMode === 'phone' || deliveryMode === 'both'">
                            <input type="tel" name="buyer_phone" x-model="buyerPhone" @input="scheduleLookup()"
                                :disabled="totalAmount > 0"
                                :required="totalAmount <= 0 && (deliveryMode === 'phone' || deliveryMode === 'both')"
                                placeholder="Phone Number for SMS (e.g. 0712345678)"
                                class="w-full bg-white border border-slate-300 focus:border-slate-900 rounded-xl px-3.5 py-2.5 text-sm font-mono text-slate-900 focus:outline-none">
                            <p x-show="recognizedName" x-cloak class="text-[11px] text-emerald-700 font-semibold mt-1">
                                Welcome back, <span x-text="recognizedName"></span>! Your details are remembered.
                            </p>
                        </div>

                        <div x-show="deliveryMode === 'email' || deliveryMode === 'both'" x-cloak>
                            <input type="email" name="buyer_email" x-model="buyerEmail"
                                :disabled="totalAmount > 0"
                                :required="totalAmount <= 0 && (deliveryMode === 'email' || deliveryMode === 'both')"
                                placeholder="Email Address (e.g. you@example.com)"
                                class="w-full bg-white border border-slate-300 focus:border-slate-900 rounded-xl px-3.5 py-2.5 text-sm text-slate-900 focus:outline-none">
                        </div>

                        <div>
                            <input type="text" name="buyer_name" x-model="buyerName"
                                :disabled="totalAmount > 0"
                                placeholder="Your Name (Optional — printed on pass)"
                                class="w-full bg-white border border-slate-300 focus:border-slate-900 rounded-xl px-3.5 py-2.5 text-sm text-slate-900 focus:outline-none">
                        </div>
                    </div>

                    </div>

                    <!-- Pinned Total & Submit Footer -->
                    <div class="shrink-0 px-5 sm:px-6 py-4 border-t border-slate-100 bg-slate-50/90 space-y-3">
                        <div class="flex items-center justify-between text-sm">
                            <span class="text-slate-500 font-semibold">Total Payable</span>
                            <span class="font-mono font-black text-lg text-slate-950">
                                <span x-show="totalAmount > 0">{{ $event->currency }} <span x-text="totalAmount.toLocaleString()"></span></span>
                                <span x-show="totalAmount <= 0" x-cloak class="text-emerald-600">FREE</span>
                            </span>
                        </div>

                        <button type="submit"
                            class="w-full py-3.5 px-5 bg-[#0151d6] hover:bg-[#0040ad] text-white font-black text-xs uppercase tracking-wider rounded-full shadow-md shadow-amber-400/25 transition cursor-pointer">
                            <span x-show="totalAmount <= 0" x-cloak>Confirm Free Ticket &rarr;</span>
                            <span x-show="totalAmount > 0">Pay &amp; Get Ticket Link &rarr;</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
@endsection
