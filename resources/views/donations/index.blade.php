@extends('layouts.news')

@section('title', 'Support Kisii TV — Power Independent Journalism in Kenya')

@section('content')
<div class="bg-[#141414] text-white min-h-screen py-10 sm:py-14 border-b-4 border-[#fa9000]">
    <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8">

        <!-- Flash Success Notification -->
        @if(session('success'))
            <div class="mb-8 p-4 bg-emerald-950 border-l-4 border-emerald-400 text-emerald-100 flex items-start gap-3">
                <svg class="w-5 h-5 text-emerald-400 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <div class="text-xs sm:text-sm font-semibold leading-relaxed">
                    {{ session('success') }}
                </div>
            </div>
        @endif

        @if(session('error'))
            <div class="mb-8 p-4 bg-red-950 border-l-4 border-[#d9252a] text-red-100 flex items-start gap-3">
                <svg class="w-5 h-5 text-red-400 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <div class="text-xs sm:text-sm font-semibold leading-relaxed">
                    {{ session('error') }}
                </div>
            </div>
        @endif

        <!-- Portal Header -->
        <div class="max-w-2xl mb-10 border-t-4 border-[#fa9000] pt-5">
            <span class="text-[11px] font-bold uppercase tracking-widest text-[#fa9000] block mb-2">Independent Journalism Patronage</span>
            <h1 class="text-3xl sm:text-4xl lg:text-5xl font-extrabold font-headline tracking-tight text-white leading-tight">
                Support Kisii TV Newsroom
            </h1>
            <p class="mt-3 text-sm sm:text-base text-neutral-400 leading-relaxed">
                Your contribution directly funds fearless investigative reports, live broadcasts, and community-centered stories across Kisii, Nyamira, and Kenya.
            </p>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start"
            x-data="{
                amount: '{{ old('amount', '500') }}',
                gateway: '{{ old('gateway_code', $activeGateways->first()?->code ?? 'mpesa') }}'
            }">

            <!-- Left Form Column (7 Cols) -->
            <div class="lg:col-span-7 bg-[#1b1b1b] border border-neutral-800 overflow-hidden">
                <div class="bg-[#111111] px-6 py-4 border-b border-neutral-800 flex items-center justify-between">
                    <span class="font-bold text-sm tracking-wide text-white">Make Your Contribution</span>
                    <span class="text-[11px] font-semibold text-[#fa9000] uppercase tracking-wider">
                        Secure Checkout
                    </span>
                </div>

                <div class="p-6 sm:p-7 space-y-6">
                    @if($errors->any())
                        <div class="bg-red-950/90 border-l-4 border-red-500 text-red-100 p-3.5 rounded text-xs space-y-1">
                            <div class="font-bold uppercase tracking-wider text-red-300">Please review your submission:</div>
                            <ul class="list-disc list-inside text-red-200">
                                @foreach($errors->all() as $err)
                                    <li>{{ $err }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    @if($activeGateways->isNotEmpty())
                        <x-donation-form :gateways="$activeGateways" />
                    @else
                        <div class="p-6 rounded-xl bg-slate-950 border border-slate-800 text-center text-xs text-slate-400">
                            Donation gateways are temporarily undergoing scheduled maintenance. Please check back shortly.
                        </div>
                    @endif
                </div>
            </div>

            <div class="lg:col-span-5 space-y-6">
                <div class="bg-[#1b1b1b] border border-neutral-800 p-6 space-y-5">
                    <h3 class="text-xs font-bold uppercase tracking-wider text-[#fa9000] border-b border-neutral-800 pb-2.5">
                        Why Your Support Matters
                    </h3>

                    <div class="space-y-4 text-xs">
                        <div class="flex items-start gap-3">
                            <span class="font-mono font-bold text-[#fa9000] pt-0.5">01</span>
                            <div>
                                <h4 class="font-bold text-white text-sm">Fearless County Investigations</h4>
                                <p class="text-neutral-400 mt-0.5 leading-relaxed">
                                    Holding county leadership and public institutions accountable through non-partisan, evidence-backed investigative reporting.
                                </p>
                            </div>
                        </div>

                        <div class="flex items-start gap-3">
                            <span class="font-mono font-bold text-[#fa9000] pt-0.5">02</span>
                            <div>
                                <h4 class="font-bold text-white text-sm">Live Broadcasts Everywhere</h4>
                                <p class="text-neutral-400 mt-0.5 leading-relaxed">
                                    Powering live stream broadcasts of community events, public barazas, elections, and cultural festivals direct to your phone.
                                </p>
                            </div>
                        </div>

                        <div class="flex items-start gap-3">
                            <span class="font-mono font-bold text-[#fa9000] pt-0.5">03</span>
                            <div>
                                <h4 class="font-bold text-white text-sm">100% Free Public News Access</h4>
                                <p class="text-neutral-400 mt-0.5 leading-relaxed">
                                    Keeping public-interest news free and open to everyone without paywalls or subscriptions.
                                </p>
                            </div>
                        </div>
                    </div>
                </div>

                @php
                    $officeAddress = \App\Models\SiteSetting::get('newsroom_address', 'Sansora Complex, Kisii Town & Nairobi Media Center');
                    $officePhone = \App\Models\SiteSetting::get('contact_phone', '+254 726 547 363');
                    $officeEmail = \App\Models\SiteSetting::get('contact_email', 'kisiitelevision@gmail.com');
                    $whatsappHref = \App\Models\SiteSetting::get('social_whatsapp', 'https://wa.me/254726547363');
                @endphp
                <div class="p-4 bg-[#1b1b1b] border border-neutral-800 text-xs text-neutral-400 space-y-1">
                    <div class="font-bold text-white uppercase tracking-wider text-[10px]">Newsroom Administration Desk</div>
                    <div>{{ $officeAddress }}</div>
                    <div>Desk Email: <a href="mailto:{{ $officeEmail }}" class="text-[#fa9000] hover:underline font-semibold">{{ $officeEmail }}</a></div>
                    <div>Hotline / WhatsApp: <a href="{{ $whatsappHref }}" target="_blank" rel="noopener" class="text-emerald-400 hover:underline font-bold">{{ $officePhone }}</a></div>
                </div>
            </div>

        </div>

    </div>
</div>
@endsection
