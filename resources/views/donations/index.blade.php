@extends('layouts.news')

@section('title', 'Support Kisii TV — Power Independent Journalism in Kenya')

@section('content')
<div class="bg-[#f7f7f7] text-[#141414] min-h-screen py-10 sm:py-14">
    <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8">

        <!-- Flash Success Notification -->
        @if(session('success'))
            <div class="mb-8 p-4 bg-white border border-neutral-200 border-l-4 border-l-emerald-600 text-emerald-950 flex items-start gap-3 shadow-xs">
                <svg class="w-5 h-5 text-emerald-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <div class="text-xs sm:text-sm font-semibold leading-relaxed">
                    {{ session('success') }}
                </div>
            </div>
        @endif

        @if(session('error'))
            <div class="mb-8 p-4 bg-white border border-neutral-200 border-l-4 border-l-[#d9252a] text-red-950 flex items-start gap-3 shadow-xs">
                <svg class="w-5 h-5 text-[#d9252a] shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <div class="text-xs sm:text-sm font-semibold leading-relaxed">
                    {{ session('error') }}
                </div>
            </div>
        @endif

        <!-- Portal Header -->
        <div class="max-w-2xl mb-10 border-t-4 border-[#141414] pt-5">
            <span class="text-[11px] font-bold uppercase tracking-widest text-[#b45309] block mb-2">Independent Journalism Patronage</span>
            <h1 class="text-3xl sm:text-4xl lg:text-5xl font-extrabold font-headline tracking-tight text-[#141414] leading-tight">
                Support Kisii TV Newsroom
            </h1>
            <p class="mt-3 text-sm sm:text-base text-neutral-600 leading-relaxed">
                Your contribution directly funds fearless investigative reports, live broadcasts, and community-centered stories across Kisii, Nyamira, and Kenya.
            </p>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start"
            x-data="{
                amount: '{{ old('amount', '500') }}',
                gateway: '{{ old('gateway_code', $activeGateways->first()?->code ?? 'mpesa') }}'
            }">

            <!-- Left Form Column (7 Cols) -->
            <div class="lg:col-span-7 bg-white border border-neutral-200 border-t-4 border-t-[#0151d6] overflow-hidden shadow-xs">
                <div class="bg-[#f7f7f7] px-6 py-4 border-b border-neutral-200 flex items-center justify-between">
                    <span class="font-bold text-sm tracking-wide text-[#141414]">Make Your Contribution</span>
                    <span class="text-[11px] font-bold text-[#b45309] uppercase tracking-wider">
                        Secure Checkout
                    </span>
                </div>

                <div class="p-6 sm:p-7 space-y-6">
                    @if($errors->any())
                        <div class="bg-red-50 border-l-4 border-[#d9252a] text-red-900 p-3.5 text-xs space-y-1">
                            <div class="font-bold uppercase tracking-wider text-[#d9252a]">Please review your submission:</div>
                            <ul class="list-disc list-inside text-red-800">
                                @foreach($errors->all() as $err)
                                    <li>{{ $err }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    @if($activeGateways->isNotEmpty())
                        <x-donation-form :gateways="$activeGateways" />
                    @else
                        <div class="p-6 bg-[#f7f7f7] border border-neutral-200 text-center text-xs text-neutral-600">
                            Donation gateways are temporarily undergoing scheduled maintenance. Please check back shortly.
                        </div>
                    @endif
                </div>
            </div>

            <div class="lg:col-span-5 space-y-6">
                <div class="bg-white border border-neutral-200 border-t-2 border-t-[#141414] p-6 space-y-5">
                    <h3 class="text-xs font-bold uppercase tracking-wider text-[#141414] border-b border-neutral-200 pb-2.5">
                        Why Your Support Matters
                    </h3>

                    <div class="space-y-4 text-xs">
                        <div class="flex items-start gap-3">
                            <span class="font-mono font-bold text-[#b45309] pt-0.5">01</span>
                            <div>
                                <h4 class="font-bold text-[#141414] text-sm">Fearless County Investigations</h4>
                                <p class="text-neutral-600 mt-0.5 leading-relaxed">
                                    Holding county leadership and public institutions accountable through non-partisan, evidence-backed investigative reporting.
                                </p>
                            </div>
                        </div>

                        <div class="flex items-start gap-3">
                            <span class="font-mono font-bold text-[#b45309] pt-0.5">02</span>
                            <div>
                                <h4 class="font-bold text-[#141414] text-sm">Live Broadcasts Everywhere</h4>
                                <p class="text-neutral-600 mt-0.5 leading-relaxed">
                                    Powering live stream broadcasts of community events, public barazas, elections, and cultural festivals direct to your phone.
                                </p>
                            </div>
                        </div>

                        <div class="flex items-start gap-3">
                            <span class="font-mono font-bold text-[#b45309] pt-0.5">03</span>
                            <div>
                                <h4 class="font-bold text-[#141414] text-sm">100% Free Public News Access</h4>
                                <p class="text-neutral-600 mt-0.5 leading-relaxed">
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
                <div class="p-5 bg-white border border-neutral-200 border-l-2 border-l-[#0151d6] text-xs text-neutral-600 space-y-1.5">
                    <div class="font-bold text-[#141414] uppercase tracking-wider text-[10px]">Newsroom Administration Desk</div>
                    <div>{{ $officeAddress }}</div>
                    <div>Desk Email: <a href="mailto:{{ $officeEmail }}" class="text-[#141414] hover:text-[#b45309] underline font-semibold">{{ $officeEmail }}</a></div>
                    <div>Hotline / WhatsApp: <a href="{{ $whatsappHref }}" target="_blank" rel="noopener" class="text-emerald-700 hover:underline font-bold">{{ $officePhone }}</a></div>
                </div>
            </div>

        </div>

    </div>
</div>
@endsection
