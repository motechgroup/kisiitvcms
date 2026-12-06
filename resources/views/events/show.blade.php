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
    $lowestPrice = $event->activeTicketTypes->min(fn ($t) => (float) $t->price);
    $posterUrl = $event->flyerImageUrl() ?: $event->coverImageUrl();
    $defaultGateway = $activeGateways->first()?->code ?? 'paystack';
    $isPastEvent = $event->isPast();
@endphp

@section('content')
<div class="bg-slate-950 text-white min-h-screen py-6 sm:py-10"
    x-data="{
        ticketModalOpen: {{ ($errors->any() || session('error')) ? 'true' : 'false' }},
        detailsModalOpen: false,
        tiers: @js($tiersJson),
        selectedTierId: {{ (int) old('event_ticket_type_id', $firstAvailableTier?->id ?? 0) }},
        quantity: {{ (int) old('quantity', 1) }},
        gateway: '{{ old('gateway_code', $defaultGateway) }}',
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
    <div class="max-w-6xl mx-auto px-3 sm:px-6 lg:px-8">

        <div class="mb-5 flex items-center justify-between">
            <a href="{{ route('events.index') }}" class="inline-flex items-center gap-1.5 text-xs font-bold text-slate-400 hover:text-white transition">
                <span>&larr;</span>
                <span>Back to Events</span>
            </a>
            @if($isPastEvent)
                <span class="px-3 py-1 rounded-full bg-slate-800 text-slate-300 text-[10px] font-black uppercase tracking-wider">
                    Past Event
                </span>
            @endif
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 lg:gap-8 items-start">

            <!-- Left Column: Clean Event Poster & Compact Summary Card (7 cols) -->
            <div class="lg:col-span-7">
                <div class="rounded-3xl overflow-hidden border border-slate-800 bg-slate-900 shadow-2xl">
                    <!-- Event Poster Showcase -->
                    <div class="relative bg-slate-950">
                        <a href="{{ $posterUrl }}" target="_blank" rel="noopener" class="block">
                            <img src="{{ $posterUrl }}" alt="{{ $event->title }}"
                                class="w-full max-h-[520px] object-contain mx-auto bg-slate-950">
                        </a>
                        <div class="absolute top-4 left-4">
                            <span class="inline-flex items-center gap-1.5 bg-emerald-500 text-slate-950 text-[10px] font-black uppercase tracking-wider px-3 py-1 rounded-full shadow-lg">
                                {{ $event->starts_at->timezone('Africa/Nairobi')->format('D, M j, Y · g:i A') }} EAT
                            </span>
                        </div>
                        <a href="{{ $posterUrl }}" target="_blank" rel="noopener"
                            class="absolute top-4 right-4 px-2.5 py-1 rounded-full bg-slate-950/80 hover:bg-slate-900 border border-white/15 text-[10px] font-bold text-slate-200 backdrop-blur-sm transition">
                            Full Poster &nearr;
                        </a>
                    </div>

                    <!-- Compact Title, Date/Venue & More Details Trigger -->
                    <div class="p-5 sm:p-6 space-y-4 border-t border-slate-800">
                        <div>
                            <h1 class="text-xl sm:text-3xl font-black font-headline text-white leading-tight">
                                {{ $event->title }}
                            </h1>
                            <div class="mt-2.5 flex flex-wrap items-center gap-x-4 gap-y-1.5 text-xs text-slate-300">
                                <span class="inline-flex items-center gap-1.5">
                                    <svg class="w-3.5 h-3.5 text-emerald-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                                    <span>{{ $event->starts_at->timezone('Africa/Nairobi')->format('l, F j, Y · g:i A') }} EAT</span>
                                </span>
                                <span class="inline-flex items-center gap-1.5">
                                    <svg class="w-3.5 h-3.5 text-emerald-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                                    <span>{{ $event->venue }}@if($event->city), {{ $event->city }}@endif</span>
                                </span>
                            </div>
                        </div>

                        @if($event->summary)
                            <p class="text-xs sm:text-sm text-slate-400 leading-relaxed line-clamp-2">
                                {{ $event->summary }}
                            </p>
                        @endif

                        <div class="pt-1 flex flex-wrap items-center justify-between gap-3">
                            <button type="button" @click="detailsModalOpen = true"
                                class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-slate-800/90 hover:bg-slate-700 border border-slate-700 text-xs font-bold text-white transition cursor-pointer">
                                <svg class="w-4 h-4 text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                <span>More Event Details</span>
                                <span class="text-slate-400">&rarr;</span>
                            </button>

                            <span class="text-[11px] text-slate-500">
                                Official Kisii TV Event
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Right Column: Compact Ticket Preview Card (Opens Modal on Click) -->
            <div class="lg:col-span-5 lg:sticky lg:top-6 bg-slate-900 border border-slate-800 rounded-3xl shadow-2xl overflow-hidden">
                <div class="bg-gradient-to-r from-[#0a1c3d] to-slate-950 px-6 py-5 border-b border-slate-800">
                    <div class="flex items-center justify-between gap-3">
                        <div>
                            <h2 class="text-lg font-black font-headline text-white">Event Tickets</h2>
                            <p class="text-[11px] text-emerald-400 mt-0.5">
                                No signup needed &bull; Instant SMS &amp; Email QR pass
                            </p>
                        </div>
                        @if(! $isPastEvent && $event->activeTicketTypes->isNotEmpty())
                            <div class="text-right shrink-0">
                                <span class="block text-[9px] font-bold uppercase tracking-wider text-slate-400">Starting From</span>
                                <span class="font-mono font-black text-base text-emerald-400">
                                    {{ $lowestPrice > 0 ? $event->currency.' '.number_format($lowestPrice, 0) : 'FREE' }}
                                </span>
                            </div>
                        @endif
                    </div>
                </div>

                @if($isPastEvent)
                    <div class="p-6 text-center space-y-2">
                        <div class="text-sm font-bold text-white">This event has ended</div>
                        <p class="text-xs text-slate-400">Ticket sales are closed. Browse upcoming Kisii TV events instead.</p>
                        <a href="{{ route('events.index') }}"
                            class="inline-block mt-2 px-4 py-2 rounded-xl bg-emerald-500 text-slate-950 text-xs font-black uppercase">
                            View Upcoming Events &rarr;
                        </a>
                    </div>
                @elseif($event->activeTicketTypes->isEmpty())
                    <div class="p-6 text-center text-xs text-slate-400">
                        Ticket sales are not open for this event yet.
                    </div>
                @else
                    <div class="p-5 sm:p-6 space-y-4">
                        <!-- Quick Clickable Ticket Tiers (Click any tier to launch checkout modal pre-selected) -->
                        <div class="space-y-2.5">
                            @foreach($event->activeTicketTypes as $tier)
                                @php $soldOut = $tier->isSoldOut(); @endphp
                                <button type="button"
                                    @if(! $soldOut) @click="openTicketModal({{ $tier->id }})" @endif
                                    {{ $soldOut ? 'disabled' : '' }}
                                    class="w-full text-left flex items-center justify-between gap-3 p-3.5 rounded-2xl border border-slate-800 bg-slate-950/75 transition {{ $soldOut ? 'opacity-50 cursor-not-allowed' : 'hover:border-emerald-400/70 hover:bg-emerald-950/15 cursor-pointer group' }}">
                                    <div class="min-w-0">
                                        <div class="font-bold text-white text-sm group-hover:text-emerald-300 transition">{{ $tier->name }}</div>
                                        @if($tier->description)
                                            <div class="text-[11px] text-slate-400 mt-0.5 line-clamp-1">{{ $tier->description }}</div>
                                        @endif
                                        @if($tier->remaining() !== null)
                                            <div class="text-[10px] font-semibold mt-1 {{ $soldOut ? 'text-red-400' : 'text-slate-500' }}">
                                                {{ $soldOut ? 'Sold Out' : $tier->remaining().' tickets remaining' }}
                                            </div>
                                        @endif
                                    </div>
                                    <div class="text-right shrink-0 flex items-center gap-2">
                                        <span class="font-mono font-black text-sm text-emerald-400">
                                            {{ (float) $tier->price > 0 ? $event->currency.' '.number_format((float) $tier->price, 0) : 'FREE' }}
                                        </span>
                                        @if(! $soldOut)
                                            <span class="w-6 h-6 rounded-full bg-slate-800 group-hover:bg-emerald-500 group-hover:text-slate-950 text-slate-300 flex items-center justify-center text-xs font-black transition">&rarr;</span>
                                        @endif
                                    </div>
                                </button>
                            @endforeach
                        </div>

                        <!-- Primary Get Tickets CTA -->
                        <button type="button" @click="openTicketModal()"
                            class="w-full py-3.5 px-5 bg-emerald-500 hover:bg-emerald-400 text-slate-950 font-black text-xs sm:text-sm uppercase tracking-wider rounded-2xl shadow-lg shadow-emerald-500/20 transition cursor-pointer flex items-center justify-center gap-2">
                            <span>Select Tickets &amp; Checkout</span>
                            <span>&rarr;</span>
                        </button>

                        <!-- Accepted Payment Methods Preview -->
                        @if($activeGateways->isNotEmpty())
                            <div class="pt-3 border-t border-slate-800/80 flex items-center justify-between gap-3">
                                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-500">Accepted Payments</span>
                                <div class="flex items-center gap-2">
                                    @foreach($activeGateways as $gw)
                                        @if($gwLogo = $gw->logoUrl())
                                            <div class="h-6 w-12 rounded overflow-hidden border border-slate-800 flex items-center justify-center {{ $gw->code === 'paystack' ? 'bg-white px-1 py-0.5' : 'bg-slate-950' }}">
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

    <!-- ========================================================== -->
    <!-- EVENT DETAILS MODAL (OPENS FROM "MORE EVENT DETAILS")      -->
    <!-- ========================================================== -->
    <div x-show="detailsModalOpen" x-cloak style="display: none;"
        class="fixed inset-0 z-50 overflow-y-auto bg-slate-950/85 backdrop-blur-sm flex items-start sm:items-center justify-center p-3 sm:p-4"
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0">

        <div @click.outside="detailsModalOpen = false"
            class="bg-slate-900 border border-slate-700/80 rounded-3xl w-full max-w-2xl shadow-2xl overflow-hidden my-4 sm:my-8">

            <div class="bg-gradient-to-r from-[#0a1c3d] to-slate-950 px-5 sm:px-6 py-4 border-b border-slate-800 flex items-start justify-between gap-4">
                <div>
                    <span class="inline-block text-[10px] font-black uppercase tracking-widest text-emerald-400">
                        Event Information
                    </span>
                    <h2 class="text-base sm:text-xl font-black font-headline text-white leading-snug mt-0.5">
                        {{ $event->title }}
                    </h2>
                </div>
                <button type="button" @click="detailsModalOpen = false"
                    class="text-slate-400 hover:text-white p-1.5 rounded-xl hover:bg-slate-800 transition cursor-pointer shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>

            <div class="p-5 sm:p-6 space-y-5">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                    <div class="bg-slate-950/80 border border-slate-800 rounded-2xl p-4">
                        <div class="text-[10px] font-bold uppercase tracking-wider text-emerald-400">Date &amp; Time</div>
                        <div class="font-bold text-white text-sm mt-1">{{ $event->starts_at->timezone('Africa/Nairobi')->format('l, F j, Y') }}</div>
                        <div class="text-slate-400 mt-0.5">
                            {{ $event->starts_at->timezone('Africa/Nairobi')->format('g:i A') }}
                            @if($event->ends_at)
                                &ndash; {{ $event->ends_at->timezone('Africa/Nairobi')->format('g:i A') }}
                            @endif
                            EAT
                        </div>
                    </div>
                    <div class="bg-slate-950/80 border border-slate-800 rounded-2xl p-4">
                        <div class="text-[10px] font-bold uppercase tracking-wider text-emerald-400">Location</div>
                        <div class="font-bold text-white text-sm mt-1">{{ $event->venue }}</div>
                        @if($event->city)
                            <div class="text-slate-400 mt-0.5">{{ $event->city }}</div>
                        @endif
                    </div>
                </div>

                @if($event->summary)
                    <p class="text-sm sm:text-base text-slate-200 font-medium leading-relaxed">
                        {{ $event->summary }}
                    </p>
                @endif

                @if($event->description)
                    <div class="text-xs sm:text-sm text-slate-300 leading-relaxed whitespace-pre-line pt-4 border-t border-slate-800">
                        {{ $event->description }}
                    </div>
                @endif

                <div class="pt-4 border-t border-slate-800 flex flex-wrap items-center justify-between gap-3">
                    <a href="{{ $posterUrl }}" target="_blank" rel="noopener"
                        class="text-xs font-bold text-emerald-400 hover:underline">
                        Open Full-Size Poster &nearr;
                    </a>
                    <div class="flex items-center gap-2">
                        <button type="button" @click="detailsModalOpen = false"
                            class="px-4 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-200 text-xs font-bold transition cursor-pointer">
                            Close
                        </button>
                        @if(! $isPastEvent && $event->activeTicketTypes->isNotEmpty())
                            <button type="button" @click="detailsModalOpen = false; openTicketModal()"
                                class="px-4 py-2 rounded-xl bg-emerald-500 hover:bg-emerald-400 text-slate-950 text-xs font-black uppercase tracking-wider transition cursor-pointer">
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
            class="fixed inset-0 z-50 overflow-y-auto bg-slate-950/85 backdrop-blur-sm flex items-start sm:items-center justify-center p-3 sm:p-4"
            x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="opacity-0"
            x-transition:enter-end="opacity-100"
            x-transition:leave="transition ease-in duration-150"
            x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0">

            <div @click.outside="ticketModalOpen = false"
                class="bg-slate-900 border border-slate-700/80 rounded-3xl w-full max-w-lg shadow-2xl overflow-hidden my-4 sm:my-8">

                <!-- Modal Header -->
                <div class="bg-gradient-to-r from-[#0a1c3d] to-slate-950 px-5 sm:px-6 py-4 border-b border-slate-800 flex items-start justify-between gap-4">
                    <div>
                        <span class="inline-block text-[10px] font-black uppercase tracking-widest text-emerald-400">
                            Instant Digital Ticket
                        </span>
                        <h2 class="text-base sm:text-lg font-black font-headline text-white leading-snug mt-0.5">
                            {{ $event->title }}
                        </h2>
                        <p class="text-[11px] text-slate-400 mt-0.5">
                            {{ $event->starts_at->timezone('Africa/Nairobi')->format('D, M j, Y · g:i A') }} EAT &bull; {{ $event->venue }}
                        </p>
                    </div>
                    <button type="button" @click="ticketModalOpen = false"
                        class="text-slate-400 hover:text-white p-1.5 rounded-xl hover:bg-slate-800 transition cursor-pointer shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>

                <!-- Modal Checkout Form -->
                <form method="POST" action="{{ route('events.purchase', $event->slug) }}" class="p-5 sm:p-6 space-y-5 text-xs">
                    @csrf

                    @if(session('error'))
                        <div class="p-3.5 rounded-xl bg-red-950/80 border border-red-500/40 text-red-100 text-xs font-semibold">
                            {{ session('error') }}
                        </div>
                    @endif

                    @if($errors->any())
                        <div class="p-3.5 rounded-xl bg-red-950/80 border border-red-500/40 text-red-100 text-xs space-y-1">
                            <div class="font-bold uppercase">Please check your details:</div>
                            <ul class="list-disc list-inside">
                                @foreach($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <!-- 1. Ticket Tier -->
                    <div class="space-y-2">
                        <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-400">
                            1. Choose Ticket Tier
                        </label>
                        <div class="space-y-2">
                            @foreach($event->activeTicketTypes as $tier)
                                @php $soldOut = $tier->isSoldOut(); @endphp
                                <label @if(! $soldOut) @click="selectedTierId = {{ $tier->id }}" @endif
                                    :class="selectedTierId == {{ $tier->id }} ? 'border-emerald-400 bg-emerald-950/20 ring-1 ring-emerald-400/50' : 'border-slate-800 bg-slate-950/70 hover:border-slate-600'"
                                    class="flex items-center justify-between gap-3 p-3.5 rounded-2xl border-2 transition {{ $soldOut ? 'opacity-50 cursor-not-allowed' : 'cursor-pointer' }}">
                                    <div class="flex items-start gap-2.5 min-w-0">
                                        <input type="radio" name="event_ticket_type_id" value="{{ $tier->id }}"
                                            x-model="selectedTierId" {{ $soldOut ? 'disabled' : '' }}
                                            class="mt-1 text-emerald-500 bg-slate-900 border-slate-700">
                                        <div class="min-w-0">
                                            <div class="font-bold text-white text-sm">{{ $tier->name }}</div>
                                            @if($tier->description)
                                                <div class="text-[11px] text-slate-400 mt-0.5">{{ $tier->description }}</div>
                                            @endif
                                            @if($tier->remaining() !== null)
                                                <div class="text-[10px] font-semibold mt-1 {{ $soldOut ? 'text-red-400' : 'text-slate-400' }}">
                                                    {{ $soldOut ? 'Sold Out' : $tier->remaining().' tickets remaining' }}
                                                </div>
                                            @endif
                                        </div>
                                    </div>
                                    <div class="text-right shrink-0">
                                        <span class="font-mono font-black text-sm text-emerald-400">
                                            {{ (float) $tier->price > 0 ? $event->currency.' '.number_format((float) $tier->price, 0) : 'FREE' }}
                                        </span>
                                    </div>
                                </label>
                            @endforeach
                        </div>
                    </div>

                    <!-- 2. Quantity -->
                    <div class="flex items-center justify-between bg-slate-950/80 border border-slate-800 rounded-2xl px-4 py-3">
                        <div>
                            <div class="text-[11px] font-bold uppercase tracking-wider text-slate-300">Quantity</div>
                            <div class="text-[11px] text-slate-500">Number of passes</div>
                        </div>
                        <div class="flex items-center gap-3">
                            <button type="button" @click="if (quantity > 1) quantity--"
                                class="w-8 h-8 rounded-lg bg-slate-800 hover:bg-slate-700 text-white font-black text-base cursor-pointer">&minus;</button>
                            <input type="number" name="quantity" x-model.number="quantity" min="1" max="20" readonly
                                class="w-10 text-center bg-transparent text-white font-mono font-black text-base focus:outline-none">
                            <button type="button" @click="if (quantity < 20) quantity++"
                                class="w-8 h-8 rounded-lg bg-slate-800 hover:bg-slate-700 text-white font-black text-base cursor-pointer">+</button>
                        </div>
                    </div>

                    <!-- 3. Where to Send Ticket -->
                    <div class="space-y-3">
                        <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-400">
                            2. Where Should We Send Your Ticket?
                        </label>

                        <div class="grid grid-cols-3 gap-1.5 bg-slate-950 p-1 rounded-xl border border-slate-800">
                            <button type="button" @click="deliveryMode = 'phone'"
                                :class="deliveryMode === 'phone' ? 'bg-emerald-500 text-slate-950 font-black' : 'text-slate-400 hover:text-white font-semibold'"
                                class="py-1.5 rounded-lg text-[11px] transition cursor-pointer">
                                SMS (Phone)
                            </button>
                            <button type="button" @click="deliveryMode = 'email'"
                                :class="deliveryMode === 'email' ? 'bg-emerald-500 text-slate-950 font-black' : 'text-slate-400 hover:text-white font-semibold'"
                                class="py-1.5 rounded-lg text-[11px] transition cursor-pointer">
                                Email Only
                            </button>
                            <button type="button" @click="deliveryMode = 'both'"
                                :class="deliveryMode === 'both' ? 'bg-emerald-500 text-slate-950 font-black' : 'text-slate-400 hover:text-white font-semibold'"
                                class="py-1.5 rounded-lg text-[11px] transition cursor-pointer">
                                Both
                            </button>
                        </div>

                        <div x-show="deliveryMode === 'phone' || deliveryMode === 'both'">
                            <input type="tel" name="buyer_phone" x-model="buyerPhone" @input="scheduleLookup()"
                                :required="deliveryMode === 'phone' || deliveryMode === 'both'"
                                placeholder="Phone Number for SMS (e.g. 0712345678)"
                                class="w-full bg-slate-950 border border-slate-800 focus:border-emerald-500 rounded-xl px-3.5 py-2.5 text-sm font-mono text-white focus:outline-none">
                            <p x-show="recognizedName" x-cloak class="text-[11px] text-emerald-400 font-semibold mt-1">
                                Welcome back, <span x-text="recognizedName"></span>! Your details are remembered.
                            </p>
                        </div>

                        <div x-show="deliveryMode === 'email' || deliveryMode === 'both'" x-cloak>
                            <input type="email" name="buyer_email" x-model="buyerEmail"
                                :required="deliveryMode === 'email' || deliveryMode === 'both'"
                                placeholder="Email Address (e.g. you@example.com)"
                                class="w-full bg-slate-950 border border-slate-800 focus:border-emerald-500 rounded-xl px-3.5 py-2.5 text-sm text-white focus:outline-none">
                        </div>

                        <div>
                            <input type="text" name="buyer_name" x-model="buyerName"
                                placeholder="Your Name (Optional — printed on pass)"
                                class="w-full bg-slate-950 border border-slate-800 focus:border-emerald-500 rounded-xl px-3.5 py-2.5 text-sm text-white focus:outline-none">
                        </div>
                    </div>

                    <!-- 4. Payment Gateway (Only when Total > 0) -->
                    <div x-show="totalAmount > 0" x-cloak class="space-y-2">
                        <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-400">
                            3. Payment Method
                        </label>
                        <div class="grid gap-2.5 {{ $activeGateways->count() === 1 ? 'grid-cols-1 max-w-[240px] mx-auto' : 'grid-cols-2' }}">
                            @foreach($activeGateways as $gw)
                                @php
                                    $label = match ($gw->code) {
                                        'mpesa' => 'Mobile Money',
                                        'paystack' => 'Card, Apple Pay & More',
                                        default => $gw->currency,
                                    };
                                @endphp
                                <label @click="gateway = '{{ $gw->code }}'"
                                    :class="gateway === '{{ $gw->code }}' ? 'border-emerald-400 ring-2 ring-emerald-400/40' : 'border-slate-800 opacity-80 hover:opacity-100'"
                                    class="relative border-2 rounded-xl overflow-hidden cursor-pointer transition bg-slate-950 flex flex-col">
                                    <input type="radio" name="gateway_code" value="{{ $gw->code }}" x-model="gateway" class="sr-only">
                                    <div class="h-14 w-full flex items-center justify-center overflow-hidden {{ $gw->code === 'paystack' ? 'bg-white px-3 py-2' : '' }}">
                                        @if($gwLogo = $gw->logoUrl())
                                            <img src="{{ $gwLogo }}" alt="{{ $gw->name }}" class="w-full h-full {{ $gw->code === 'paystack' ? 'object-contain' : 'object-cover' }}">
                                        @else
                                            <span class="font-black text-white uppercase">{{ ucfirst($gw->code) }}</span>
                                        @endif
                                    </div>
                                    <div class="px-2 py-1.5 text-center border-t border-slate-800">
                                        <span class="text-[10px] font-semibold text-slate-200 block truncate">{{ $label }}</span>
                                    </div>
                                </label>
                            @endforeach
                        </div>
                    </div>

                    <!-- Total & Submit -->
                    <div class="pt-3 border-t border-slate-800 space-y-3">
                        <div class="flex items-center justify-between text-sm">
                            <span class="text-slate-400 font-semibold">Total Payable</span>
                            <span class="font-mono font-black text-lg text-white">
                                <span x-show="totalAmount > 0">{{ $event->currency }} <span x-text="totalAmount.toLocaleString()"></span></span>
                                <span x-show="totalAmount <= 0" x-cloak class="text-emerald-400">FREE</span>
                            </span>
                        </div>

                        <button type="submit"
                            class="w-full py-3.5 px-5 bg-emerald-500 hover:bg-emerald-400 text-slate-950 font-black text-xs uppercase tracking-wider rounded-xl shadow-lg shadow-emerald-500/20 transition cursor-pointer">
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
