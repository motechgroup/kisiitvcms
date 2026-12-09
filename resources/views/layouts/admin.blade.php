<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full bg-[#f7f7f7]">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', 'Newsroom Management System') - Kisii TV</title>

    <!-- Favicon & Mobile Touch Icons -->
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">
    <link rel="shortcut icon" href="{{ asset('favicon.ico') }}">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ \App\Models\SiteSetting::get('site_favicon') ?: asset('favicon-32x32.png') }}">
    <link rel="icon" type="image/png" sizes="16x16" href="{{ \App\Models\SiteSetting::get('site_favicon') ?: asset('favicon-16x16.png') }}">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ \App\Models\SiteSetting::get('site_favicon') ?: asset('apple-touch-icon.png') }}">
    <link rel="manifest" href="{{ asset('site.webmanifest') }}">
    <meta name="theme-color" content="#141414">

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Instrument+Sans:ital,wght@0,400..700;1,400..700&family=Playfair+Display:ital,wght@0,600;0,700;0,900;1,600&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        [x-cloak] {
            display: none !important;
        }
    </style>
</head>
<body class="h-full font-sans antialiased text-[#141414] bg-[#f7f7f7]" x-data="{ sidebarOpen: false }">

    <div class="min-h-full flex flex-col lg:flex-row">

        <!-- ========================================== -->
        <!-- SIDEBAR (MINIMALIST CORPORATE CHARCOAL)    -->
        <!-- ========================================== -->
        <aside class="lg:w-64 bg-[#141414] text-white flex-shrink-0 flex flex-col justify-between border-r border-neutral-800">
            <div>
                <!-- Brand Header -->
                <div class="h-16 px-5 bg-[#0d0d0d] flex items-center justify-between border-b border-neutral-800">
                    <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-3">
                        <img src="{{ asset('images/kisii-tv-logo.png') }}" alt="Kisii TV" class="h-8 w-auto object-contain">
                        <div class="flex flex-col leading-none">
                            <span class="text-base font-black tracking-tight text-white font-headline">KISII<span class="text-[#fa9000]">TV</span></span>
                            <span class="text-[9px] font-semibold text-neutral-400 tracking-[0.16em] uppercase mt-1">Newsroom CMS</span>
                        </div>
                    </a>
                    <button type="button" @click="sidebarOpen = !sidebarOpen" class="lg:hidden text-neutral-400 hover:text-white transition">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>

                @php
                    $isMonetizationTab = request()->routeIs('admin.settings.*') && request('tab') === 'monetization';
                    $isGeneralSettings = request()->routeIs('admin.settings.*') && request('tab') !== 'monetization';
                @endphp

                <!-- Navigation Links -->
                <nav class="py-4 px-3 space-y-0.5 text-[13px]" :class="{ 'block': sidebarOpen, 'hidden lg:block': !sidebarOpen }">
                    <div class="text-[10px] uppercase font-bold text-neutral-500 tracking-[0.16em] px-3 pt-2 pb-1.5">
                        Executive Desk
                    </div>

                    <a href="{{ route('admin.dashboard') }}"
                        class="group flex items-center gap-3 px-3 py-2.5 border-l-2 transition {{ request()->routeIs('admin.dashboard') ? 'border-[#fa9000] bg-white/[0.08] text-white font-semibold' : 'border-transparent text-neutral-300 hover:bg-white/[0.04] hover:text-white' }}">
                        <svg class="w-[18px] h-[18px] shrink-0 transition {{ request()->routeIs('admin.dashboard') ? 'text-[#fa9000]' : 'text-neutral-400 group-hover:text-[#fa9000]' }}" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6A2.25 2.25 0 0 1 6 3.75h2.25A2.25 2.25 0 0 1 10.5 6v2.25a2.25 2.25 0 0 1-2.25 2.25H6a2.25 2.25 0 0 1-2.25-2.25V6ZM3.75 15.75A2.25 2.25 0 0 1 6 13.5h2.25a2.25 2.25 0 0 1 2.25 2.25V18a2.25 2.25 0 0 1-2.25 2.25H6A2.25 2.25 0 0 1 3.75 18v-2.25ZM13.5 6a2.25 2.25 0 0 1 2.25-2.25H18A2.25 2.25 0 0 1 20.25 6v2.25A2.25 2.25 0 0 1 18 10.5h-2.25a2.25 2.25 0 0 1-2.25-2.25V6ZM13.5 15.75a2.25 2.25 0 0 1 2.25-2.25H18a2.25 2.25 0 0 1 2.25 2.25V18A2.25 2.25 0 0 1 18 20.25h-2.25A2.25 2.25 0 0 1 13.5 18v-2.25Z"/>
                        </svg>
                        <span class="truncate">Super Admin Overview</span>
                    </a>

                    <div class="text-[10px] uppercase font-bold text-neutral-500 tracking-[0.16em] px-3 pt-5 pb-1.5">
                        Editorial &amp; Publishing
                    </div>

                    <a href="{{ route('admin.articles.index') }}"
                        class="group flex items-center gap-3 px-3 py-2.5 border-l-2 transition {{ request()->routeIs('admin.articles.*') ? 'border-[#fa9000] bg-white/[0.08] text-white font-semibold' : 'border-transparent text-neutral-300 hover:bg-white/[0.04] hover:text-white' }}">
                        <svg class="w-[18px] h-[18px] shrink-0 transition {{ request()->routeIs('admin.articles.*') ? 'text-[#fa9000]' : 'text-neutral-400 group-hover:text-[#fa9000]' }}" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 7.5h1.5m-1.5 3h1.5m-7.5 3h7.5m-7.5 3h7.5m3-9h3.375c.621 0 1.125.504 1.125 1.125V18a2.25 2.25 0 0 1-2.25 2.25M16.5 7.5V18a2.25 2.25 0 0 0 2.25 2.25M16.5 7.5V4.875c0-.621-.504-1.125-1.125-1.125H4.125C3.504 3.75 3 4.254 3 4.875V18a2.25 2.25 0 0 0 2.25 2.25h13.5M6 7.5h3v3H6v-3Z"/>
                        </svg>
                        <span class="truncate">Articles &amp; Stories</span>
                    </a>

                    <a href="{{ route('admin.categories.index') }}"
                        class="group flex items-center gap-3 px-3 py-2.5 border-l-2 transition {{ request()->routeIs('admin.categories.*') ? 'border-[#fa9000] bg-white/[0.08] text-white font-semibold' : 'border-transparent text-neutral-300 hover:bg-white/[0.04] hover:text-white' }}">
                        <svg class="w-[18px] h-[18px] shrink-0 transition {{ request()->routeIs('admin.categories.*') ? 'text-[#fa9000]' : 'text-neutral-400 group-hover:text-[#fa9000]' }}" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 12h16.5m-16.5 3.75h16.5M3.75 19.5h16.5M5.625 4.5h12.75a1.875 1.875 0 0 1 0 3.75H5.625a1.875 1.875 0 0 1 0-3.75Z"/>
                        </svg>
                        <span class="truncate">Categories &amp; Menu</span>
                    </a>

                    <div class="text-[10px] uppercase font-bold text-neutral-500 tracking-[0.16em] px-3 pt-5 pb-1.5">
                        Live Broadcast &amp; Monetization
                    </div>

                    <a href="{{ route('admin.streams.index') }}"
                        class="group flex items-center gap-3 px-3 py-2.5 border-l-2 transition {{ request()->routeIs('admin.streams.*') ? 'border-[#fa9000] bg-white/[0.08] text-white font-semibold' : 'border-transparent text-neutral-300 hover:bg-white/[0.04] hover:text-white' }}">
                        <svg class="w-[18px] h-[18px] shrink-0 transition {{ request()->routeIs('admin.streams.*') ? 'text-[#fa9000]' : 'text-neutral-400 group-hover:text-[#fa9000]' }}" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m15.75 10.5 4.72-4.72a.75.75 0 0 1 1.28.53v11.38a.75.75 0 0 1-1.28.53l-4.72-4.72M4.5 18.75h9a2.25 2.25 0 0 0 2.25-2.25v-9a2.25 2.25 0 0 0-2.25-2.25h-9A2.25 2.25 0 0 0 2.25 7.5v9a2.25 2.25 0 0 0 2.25 2.25Z"/>
                        </svg>
                        <span class="truncate">Live Stream Studio</span>
                    </a>

                    <a href="{{ route('admin.campaigns.index') }}"
                        class="group flex items-center gap-3 px-3 py-2.5 border-l-2 transition {{ request()->routeIs('admin.campaigns.*') ? 'border-[#fa9000] bg-white/[0.08] text-white font-semibold' : 'border-transparent text-neutral-300 hover:bg-white/[0.04] hover:text-white' }}">
                        <svg class="w-[18px] h-[18px] shrink-0 transition {{ request()->routeIs('admin.campaigns.*') ? 'text-[#fa9000]' : 'text-neutral-400 group-hover:text-[#fa9000]' }}" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M10.34 15.84c-.688-.06-1.386-.09-2.09-.09H7.5a4.5 4.5 0 1 1 0-9h.75c.704 0 1.402-.03 2.09-.09m0 9.18c.253.962.584 1.892.985 2.783.247.55.06 1.21-.463 1.511l-.657.38c-.551.318-1.26.117-1.527-.461a20.845 20.845 0 0 1-1.44-4.282m3.102.069a18.03 18.03 0 0 1-.59-4.59c0-1.586.205-3.124.59-4.59m0 9.18a23.848 23.848 0 0 1 8.855 2.863 23.895 23.895 0 0 0 0-14.906 23.848 23.848 0 0 1-8.855 2.863m8.855 9.18a8.967 8.967 0 0 0 0-9.18"/>
                        </svg>
                        <span class="truncate">Donation Campaigns</span>
                    </a>

                    <a href="{{ route('admin.events.index') }}"
                        class="group flex items-center gap-3 px-3 py-2.5 border-l-2 transition {{ request()->routeIs('admin.events.*') ? 'border-[#fa9000] bg-white/[0.08] text-white font-semibold' : 'border-transparent text-neutral-300 hover:bg-white/[0.04] hover:text-white' }}">
                        <svg class="w-[18px] h-[18px] shrink-0 transition {{ request()->routeIs('admin.events.*') ? 'text-[#fa9000]' : 'text-neutral-400 group-hover:text-[#fa9000]' }}" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 6v.75m0 3v.75m0 3v.75m0 3V18m-9-5.25h5.25M7.5 15h3M3.375 5.25c-.621 0-1.125.504-1.125 1.125v3.026a2.999 2.999 0 0 1 0 5.198v3.026c0 .621.504 1.125 1.125 1.125h17.25c.621 0 1.125-.504 1.125-1.125v-3.026a2.999 2.999 0 0 1 0-5.198V6.375c0-.621-.504-1.125-1.125-1.125H3.375Z"/>
                        </svg>
                        <span class="truncate">Events &amp; Tickets</span>
                    </a>

                    <a href="{{ route('admin.donations.index') }}"
                        class="group flex items-center gap-3 px-3 py-2.5 border-l-2 transition {{ request()->routeIs('admin.donations.*') ? 'border-[#fa9000] bg-white/[0.08] text-white font-semibold' : 'border-transparent text-neutral-300 hover:bg-white/[0.04] hover:text-white' }}">
                        <svg class="w-[18px] h-[18px] shrink-0 transition {{ request()->routeIs('admin.donations.*') ? 'text-[#fa9000]' : 'text-neutral-400 group-hover:text-[#fa9000]' }}" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 12a2.25 2.25 0 0 0-2.25-2.25H15a3 3 0 1 1-6 0H5.25A2.25 2.25 0 0 0 3 12m18 0v6a2.25 2.25 0 0 1-2.25 2.25H5.25A2.25 2.25 0 0 1 3 18v-6m18 0V9M3 12V9m18 0a2.25 2.25 0 0 0-2.25-2.25H5.25A2.25 2.25 0 0 0 3 9m18 0V6a2.25 2.25 0 0 0-2.25-2.25H5.25A2.25 2.25 0 0 0 3 6v3"/>
                        </svg>
                        <span class="truncate">Donations &amp; Support</span>
                    </a>

                    <a href="{{ route('admin.payment-gateways.index') }}"
                        class="group flex items-center gap-3 px-3 py-2.5 border-l-2 transition {{ request()->routeIs('admin.payment-gateways.*') ? 'border-[#fa9000] bg-white/[0.08] text-white font-semibold' : 'border-transparent text-neutral-300 hover:bg-white/[0.04] hover:text-white' }}">
                        <svg class="w-[18px] h-[18px] shrink-0 transition {{ request()->routeIs('admin.payment-gateways.*') ? 'text-[#fa9000]' : 'text-neutral-400 group-hover:text-[#fa9000]' }}" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 8.25h19.5M2.25 9h19.5m-16.5 5.25h6m-6 2.25h3m-3.75 3h15a2.25 2.25 0 0 0 2.25-2.25V6.75A2.25 2.25 0 0 0 19.5 4.5h-15a2.25 2.25 0 0 0-2.25 2.25v10.5A2.25 2.25 0 0 0 4.5 19.5Z"/>
                        </svg>
                        <span class="truncate">Payment Gateways</span>
                    </a>

                    <a href="{{ route('admin.settings.index', ['tab' => 'monetization']) }}"
                        class="group flex items-center gap-3 px-3 py-2.5 border-l-2 transition {{ $isMonetizationTab ? 'border-[#fa9000] bg-white/[0.08] text-white font-semibold' : 'border-transparent text-neutral-300 hover:bg-white/[0.04] hover:text-white' }}">
                        <svg class="w-[18px] h-[18px] shrink-0 transition {{ $isMonetizationTab ? 'text-[#fa9000]' : 'text-neutral-400 group-hover:text-[#fa9000]' }}" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 0 1 3 19.875v-6.75ZM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 0 1-1.125-1.125V8.625ZM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 0 1-1.125-1.125V4.125Z"/>
                        </svg>
                        <span class="truncate">AdSense &amp; Analytics</span>
                    </a>

                    <div class="text-[10px] uppercase font-bold text-neutral-500 tracking-[0.16em] px-3 pt-5 pb-1.5">
                        Administration &amp; System
                    </div>

                    <a href="{{ route('admin.users.index') }}"
                        class="group flex items-center gap-3 px-3 py-2.5 border-l-2 transition {{ request()->routeIs('admin.users.*') ? 'border-[#fa9000] bg-white/[0.08] text-white font-semibold' : 'border-transparent text-neutral-300 hover:bg-white/[0.04] hover:text-white' }}">
                        <svg class="w-[18px] h-[18px] shrink-0 transition {{ request()->routeIs('admin.users.*') ? 'text-[#fa9000]' : 'text-neutral-400 group-hover:text-[#fa9000]' }}" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 0 0 2.625.372 9.337 9.337 0 0 0 4.121-.952 4.125 4.125 0 0 0-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 0 1 8.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0 1 11.964-3.07M12 6.375a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0Zm8.25 2.25a2.625 2.625 0 1 1-5.25 0 2.625 2.625 0 0 1 5.25 0Z"/>
                        </svg>
                        <span class="truncate">Newsroom Staff &amp; Users</span>
                    </a>

                    <a href="{{ route('admin.security.index') }}"
                        class="group flex items-center gap-3 px-3 py-2.5 border-l-2 transition {{ request()->routeIs('admin.security.*') ? 'border-[#fa9000] bg-white/[0.08] text-white font-semibold' : 'border-transparent text-neutral-300 hover:bg-white/[0.04] hover:text-white' }}">
                        <svg class="w-[18px] h-[18px] shrink-0 transition {{ request()->routeIs('admin.security.*') ? 'text-[#fa9000]' : 'text-neutral-400 group-hover:text-[#fa9000]' }}" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75m-3-7.036A11.959 11.959 0 0 1 3.598 6 11.99 11.99 0 0 0 3 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285Z"/>
                        </svg>
                        <span class="truncate">Security &amp; Firewall</span>
                    </a>

                    <a href="{{ route('admin.node.index') }}"
                        class="group flex items-center gap-3 px-3 py-2.5 border-l-2 transition {{ request()->routeIs('admin.node.*') ? 'border-[#fa9000] bg-white/[0.08] text-white font-semibold' : 'border-transparent text-neutral-300 hover:bg-white/[0.04] hover:text-white' }}">
                        <svg class="w-[18px] h-[18px] shrink-0 transition {{ request()->routeIs('admin.node.*') ? 'text-[#fa9000]' : 'text-neutral-400 group-hover:text-[#fa9000]' }}" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m6.75 7.5 3 2.25-3 2.25m4.5 0h3m-9 8.25h13.5A2.25 2.25 0 0 0 21 18V6a2.25 2.25 0 0 0-2.25-2.25H5.25A2.25 2.25 0 0 0 3 6v12a2.25 2.25 0 0 0 2.25 2.25Z"/>
                        </svg>
                        <span class="truncate">Server Node</span>
                    </a>

                    <a href="{{ route('admin.settings.index') }}"
                        class="group flex items-center gap-3 px-3 py-2.5 border-l-2 transition {{ $isGeneralSettings ? 'border-[#fa9000] bg-white/[0.08] text-white font-semibold' : 'border-transparent text-neutral-300 hover:bg-white/[0.04] hover:text-white' }}">
                        <svg class="w-[18px] h-[18px] shrink-0 transition {{ $isGeneralSettings ? 'text-[#fa9000]' : 'text-neutral-400 group-hover:text-[#fa9000]' }}" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 6h9.75M10.5 6a1.5 1.5 0 1 1-3 0m3 0a1.5 1.5 0 1 0-3 0M3.75 6H7.5m3 12h9.75m-9.75 0a1.5 1.5 0 0 1-3 0m3 0a1.5 1.5 0 0 0-3 0m-3.75 0H7.5m9-6h3.75m-3.75 0a1.5 1.5 0 0 1-3 0m3 0a1.5 1.5 0 0 0-3 0m-9.75 0h9.75"/>
                        </svg>
                        <span class="truncate">Site Settings &amp; Theme</span>
                    </a>

                    <a href="{{ route('admin.profile.edit') }}"
                        class="group flex items-center gap-3 px-3 py-2.5 border-l-2 transition {{ request()->routeIs('admin.profile.*') ? 'border-[#fa9000] bg-white/[0.08] text-white font-semibold' : 'border-transparent text-neutral-300 hover:bg-white/[0.04] hover:text-white' }}">
                        <svg class="w-[18px] h-[18px] shrink-0 transition {{ request()->routeIs('admin.profile.*') ? 'text-[#fa9000]' : 'text-neutral-400 group-hover:text-[#fa9000]' }}" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M17.982 18.725A7.488 7.488 0 0 0 12 15.75a7.488 7.488 0 0 0-5.982 2.975m11.963 0a9 9 0 1 0-11.963 0m11.963 0A8.966 8.966 0 0 1 12 21a8.966 8.966 0 0 1-5.982-2.275M15 9.75a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z"/>
                        </svg>
                        <span class="truncate">My Profile &amp; Account</span>
                    </a>

                    <div class="text-[10px] uppercase font-bold text-neutral-500 tracking-[0.16em] px-3 pt-5 pb-1.5">
                        Public Portal
                    </div>

                    <a href="{{ route('home') }}" target="_blank"
                        class="group flex items-center gap-3 px-3 py-2.5 border-l-2 border-transparent text-neutral-300 hover:bg-white/[0.04] hover:text-white transition">
                        <svg class="w-[18px] h-[18px] shrink-0 text-neutral-400 group-hover:text-[#fa9000] transition" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 6H5.25A2.25 2.25 0 0 0 3 8.25v10.5A2.25 2.25 0 0 0 5.25 21h10.5A2.25 2.25 0 0 0 18 18.75V10.5m-10.5 6L21 3m0 0h-5.25M21 3v5.25"/>
                        </svg>
                        <span class="truncate">View Live Broadcast</span>
                    </a>
                </nav>
            </div>

            <!-- User Status in Sidebar Footer -->
            <div class="p-4 bg-[#0d0d0d] border-t border-neutral-800 flex items-center justify-between text-xs">
                <a href="{{ route('admin.profile.edit') }}" class="flex items-center gap-2.5 min-w-0 hover:opacity-85 transition group" title="Open Profile Settings">
                    <img src="{{ auth()->user()->avatar_url }}" alt="{{ auth()->user()->username }}"
                        class="w-8 h-8 rounded-full object-cover border border-neutral-700 shrink-0">
                    <div class="min-w-0">
                        <div class="font-bold text-white group-hover:text-[#fa9000] transition truncate">{{ auth()->user()->name }}</div>
                        <div class="text-[10px] text-neutral-400 font-mono truncate">{{ '@' . auth()->user()->username }}</div>
                    </div>
                </a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" title="Log Out" class="text-neutral-400 hover:text-[#d9252a] p-1.5 transition cursor-pointer">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0 0 13.5 3h-6a2.25 2.25 0 0 0-2.25 2.25v13.5A2.25 2.25 0 0 0 7.5 21h6a2.25 2.25 0 0 0 2.25-2.25V15m3 0 3-3m0 0-3-3m3 3H9"/></svg>
                    </button>
                </form>
            </div>
        </aside>

        <!-- ========================================== -->
        <!-- MAIN CONTENT WORKSPACE                     -->
        <!-- ========================================== -->
        <div class="flex-grow flex flex-col min-w-0">
            <!-- Top Navbar -->
            <header class="h-16 bg-white border-b border-neutral-200 px-6 flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <button type="button" @click="sidebarOpen = !sidebarOpen" class="lg:hidden text-[#141414]">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5"/></svg>
                    </button>
                    <h1 class="text-lg font-extrabold text-[#141414] font-headline tracking-tight">
                        @yield('page_title', 'Editorial Newsroom')
                    </h1>
                </div>

                <div class="flex items-center gap-3 text-xs">
                    <a href="{{ route('home') }}" target="_blank" class="px-3.5 py-2 bg-[#141414] hover:bg-[#fa9000] text-white hover:text-[#141414] font-bold text-[11px] uppercase tracking-[0.12em] transition">
                        Live Preview &rarr;
                    </a>
                </div>
            </header>

            <!-- Main Body -->
            <main class="flex-grow p-6 lg:p-8 max-w-7xl w-full mx-auto">
                <!-- Flash Alerts -->
                @if(session('success'))
                    <div class="mb-6 p-4 bg-emerald-50 border-l-4 border-emerald-500 text-emerald-900 text-xs flex items-center justify-between">
                        <div class="flex items-center space-x-2">
                            <svg class="w-4 h-4 text-emerald-600" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>
                            <span>{{ session('success') }}</span>
                        </div>
                    </div>
                @endif

                @if(session('error'))
                    <div class="mb-6 p-4 bg-red-50 border-l-4 border-[#d9252a] text-red-900 text-xs flex items-center justify-between">
                        <div class="flex items-center space-x-2">
                            <svg class="w-4 h-4 text-[#d9252a]" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"/></svg>
                            <span>{{ session('error') }}</span>
                        </div>
                    </div>
                @endif

                @if($errors->any())
                    <div class="mb-6 p-4 bg-red-50 border-l-4 border-[#d9252a] text-red-900 text-xs">
                        <div class="font-bold mb-1">Please correct the following errors:</div>
                        <ul class="list-disc list-inside space-y-0.5">
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @yield('content')
            </main>
        </div>

    </div>

</body>
</html>
