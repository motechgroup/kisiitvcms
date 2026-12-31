@extends('layouts.news')

@section('title', $liveStream->title)

@section('content')
@php
    $currency = $pricing['currency'] ?? ($liveStream->sod_currency ?: 'KES');
    $price = (float) ($pricing['price'] ?? $liveStream->sod_price);
    $formattedPrice = number_format($price, fmod($price, 1.0) !== 0.0 ? 2 : 0);
    $defaultGateway = old('gateway_code', $activeGateways->first()?->code ?? 'paystack');
    $posterUrl = $liveStream->posterUrl();
    $scheduledIso = $liveStream->scheduled_at?->toIso8601String();
    $hasCountdown = $liveStream->hasUpcomingCountdown();
    $scheduledFormatted = $liveStream->scheduled_at
        ? $liveStream->scheduled_at->timezone('Africa/Nairobi')->format('D, M j, Y · g:i A').' EAT'
        : null;
@endphp

<div class="bg-slate-950 text-white border-b-4 border-[#d9252a]"
    x-data="{
        paywallOpen: {{ (! $hasAccess && ($errors->any() || session('error'))) ? 'true' : 'false' }},
        gateway: '{{ $defaultGateway }}',
        showOptionalDetails: {{ (old('buyer_email') || old('buyer_name') || ($price > 0 && old('buyer_phone') && $defaultGateway !== 'mpesa')) ? 'true' : 'false' }},
        targetIso: @js($scheduledIso),
        days: '00',
        hours: '00',
        minutes: '00',
        seconds: '00',
        countdownDone: false,
        init() {
            if (!this.targetIso) return;
            const update = () => {
                const diff = new Date(this.targetIso).getTime() - Date.now();
                if (diff <= 0) {
                    this.days = '00'; this.hours = '00'; this.minutes = '00'; this.seconds = '00';
                    this.countdownDone = true;
                    return;
                }
                const d = Math.floor(diff / 86400000);
                const h = Math.floor((diff % 86400000) / 3600000);
                const m = Math.floor((diff % 3600000) / 60000);
                const s = Math.floor((diff % 60000) / 1000);
                this.days = String(d).padStart(2, '0');
                this.hours = String(h).padStart(2, '0');
                this.minutes = String(m).padStart(2, '0');
                this.seconds = String(s).padStart(2, '0');
            };
            update();
            setInterval(update, 1000);
        }
    }">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">

        <!-- Alerts -->
        @if(session('success'))
            <div class="mb-6 bg-emerald-950/90 border-l-4 border-emerald-400 text-emerald-100 p-4 rounded shadow-lg flex items-center space-x-2.5 text-xs sm:text-sm">
                <span class="bg-emerald-500 text-slate-950 font-black px-2 py-0.5 rounded text-[10px] uppercase">Unlocked</span>
                <span class="font-semibold">{{ session('success') }}</span>
            </div>
        @endif

        @if(session('error'))
            <div class="mb-6 bg-red-950/90 border-l-4 border-red-500 text-red-100 p-4 rounded shadow-lg flex items-center space-x-2.5 text-xs sm:text-sm">
                <span class="bg-red-600 text-white font-black px-2 py-0.5 rounded text-[10px] uppercase">Access Notice</span>
                <span class="font-semibold">{{ session('error') }}</span>
            </div>
        @endif

        <!-- Studio Top Bar (No Donate Button on SOD Streams) -->
        <div class="flex flex-wrap items-center justify-between gap-4 pb-4 mb-5 border-b border-slate-800">
            <div class="flex items-center space-x-2.5">
                @php
                    $isAwaitingSchedule = $isScheduled || $hasCountdown || $isBlankFeed;
                    $isEffectivelyLive = $liveStream->status === 'live' && ! $isAwaitingSchedule;
                @endphp
                <span class="relative flex h-3 w-3 shrink-0">
                    @if($isEffectivelyLive)
                        <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-red-400 opacity-75"></span>
                        <span class="relative inline-flex rounded-full h-3 w-3 bg-[#d9252a]"></span>
                    @elseif($isAwaitingSchedule)
                        <span class="relative inline-flex rounded-full h-3 w-3 bg-amber-400"></span>
                    @else
                        <span class="relative inline-flex rounded-full h-3 w-3 bg-[#0151d6]"></span>
                    @endif
                </span>
                <span class="text-xs sm:text-sm font-black uppercase tracking-wider text-white font-headline">{{ $liveStream->title }}</span>
            </div>

            @if(! $hasAccess)
                @if($price > 0)
                    <button type="button" @click="paywallOpen = true"
                        class="px-4 py-2 rounded-lg bg-[#d9252a] hover:bg-red-600 text-white font-black uppercase tracking-wider text-xs transition shadow-lg shadow-red-600/25 flex items-center space-x-2 cursor-pointer">
                        <svg class="w-4 h-4 fill-current" viewBox="0 0 24 24"><path d="M8 5v14l11-7z"/></svg>
                        <span>{{ $isScheduled ? 'Pay & Reserve Pass' : 'Play / Stream Now' }} · {{ $currency }} {{ $formattedPrice }}</span>
                    </button>
                @else
                    <form method="POST" action="{{ route('sod.purchase', $liveStream->slug) }}">
                        @csrf
                        <button type="submit"
                            class="px-4 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-500 text-white font-black uppercase tracking-wider text-xs transition shadow-lg shadow-emerald-600/25 flex items-center space-x-2 cursor-pointer">
                            <svg class="w-4 h-4 fill-current" viewBox="0 0 24 24"><path d="M8 5v14l11-7z"/></svg>
                            <span>{{ $isScheduled ? 'Watch Free on Event Day' : 'Watch Free Stream' }}</span>
                        </button>
                    </form>
                @endif
            @elseif($activePass && $activePass->isAdminShareLink())
                <div class="inline-flex items-center space-x-2 px-3 py-1.5 rounded-lg bg-emerald-500/15 border border-emerald-500/30 text-emerald-300 text-xs font-bold">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                    <span>{{ ($isScheduled || $isBlankFeed) ? 'Stream Access Reserved · Ready for Broadcast' : 'Stream Access Active' }}</span>
                </div>
            @elseif($activePass && $activePass->isFreePass())
                <div class="inline-flex items-center space-x-2 px-3 py-1.5 rounded-lg bg-emerald-500/15 border border-emerald-500/30 text-emerald-300 text-xs font-bold">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                    <span>{{ ($isScheduled || $isBlankFeed) ? 'Free Access Reserved · Ready for Broadcast' : 'Free Access Active' }}</span>
                </div>
            @elseif($activePass && $isScheduled)
                <div class="inline-flex items-center space-x-2 px-3 py-1.5 rounded-lg bg-emerald-500/15 border border-emerald-500/30 text-emerald-300 text-xs font-bold">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                    <span>Pass Reserved · Valid Through Event Day</span>
                </div>
            @elseif($activePass)
                <div class="inline-flex items-center space-x-2 px-3 py-1.5 rounded-lg bg-emerald-500/15 border border-emerald-500/30 text-emerald-300 text-xs font-bold">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                    <span>Paid Access Active · Locked to This Device</span>
                </div>
            @elseif($isStaffPreview)
                <div class="inline-flex items-center space-x-2 px-3 py-1.5 rounded-lg bg-amber-500/15 border border-amber-500/30 text-amber-300 text-xs font-bold">
                    <span>Admin Staff Preview</span>
                </div>
            @endif
        </div>

        <!-- Main Player / Scheduled Countdown / Paywall Cinema Stage -->
        <div class="space-y-5 sm:space-y-6">
            <div class="w-full bg-black border border-slate-800 sm:border-2 shadow-2xl overflow-hidden rounded-lg">
                <div class="relative w-full {{ $canPlayStream ? 'aspect-video max-h-[80vh]' : 'min-h-[420px] sm:min-h-[480px] md:aspect-video md:max-h-[80vh]' }} mx-auto">
                    @if($canPlayStream)
                        <div id="kisiitv-sod-player-wrapper"
                            class="bg-black select-none overflow-hidden"
                            :class="isRotated ? 'fixed top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 rotate-90 z-[9999] rounded-none border-0 max-h-none' : 'relative w-full h-full'"
                            :style="isRotated ? 'width: 100dvh; height: 100dvw;' : ''"
                            @contextmenu.prevent
                            @mousemove="revealTopBadge()"
                            x-data="{
                                isPlaying: false,
                                isFullscreen: false,
                                isRotated: false,
                                showTopBadge: true,
                                hideBadgeTimer: null,
                                watchSeconds: 0,
                                init() {
                                    setInterval(() => {
                                        this.watchSeconds++;
                                    }, 1000);
                                    @if($liveStream->usesTwitchIframe())
                                        this.scheduleBadgeHide(8000);
                                    @endif
                                },
                                scheduleBadgeHide(ms = 6000) {
                                    clearTimeout(this.hideBadgeTimer);
                                    this.hideBadgeTimer = setTimeout(() => {
                                        this.showTopBadge = false;
                                    }, ms);
                                },
                                revealTopBadge() {
                                    this.showTopBadge = true;
                                    if (this.isPlaying || {{ $liveStream->usesTwitchIframe() ? 'true' : 'false' }}) {
                                        this.scheduleBadgeHide(6000);
                                    }
                                },
                                onPlaybackChange(playing) {
                                    this.isPlaying = playing;
                                    if (playing) {
                                        this.showTopBadge = true;
                                        this.scheduleBadgeHide(6000);
                                    } else {
                                        clearTimeout(this.hideBadgeTimer);
                                        this.showTopBadge = true;
                                    }
                                },
                                formattedWatchTime() {
                                    const h = Math.floor(this.watchSeconds / 3600);
                                    const m = Math.floor((this.watchSeconds % 3600) / 60);
                                    const s = this.watchSeconds % 60;
                                    return String(h).padStart(2, '0') + ':' + String(m).padStart(2, '0') + ':' + String(s).padStart(2, '0');
                                },
                                isMobileDevice() {
                                    return window.innerWidth < 768 || (window.matchMedia && window.matchMedia('(pointer: coarse)').matches);
                                },
                                lockOrientation(mode) {
                                    if (screen.orientation && screen.orientation.lock) {
                                        return screen.orientation.lock(mode).catch(() => {});
                                    }
                                    return Promise.resolve();
                                },
                                unlockOrientation() {
                                    if (screen.orientation && screen.orientation.unlock) {
                                        try { screen.orientation.unlock(); } catch (e) {}
                                    }
                                },
                                enterCssLandscape() {
                                    this.isRotated = true;
                                    this.isFullscreen = true;
                                    document.body.style.overflow = 'hidden';
                                },
                                exitCssLandscape() {
                                    this.isRotated = false;
                                    this.isFullscreen = false;
                                    document.body.style.overflow = '';
                                },
                                onFullscreenChange() {
                                    const active = Boolean(document.fullscreenElement);
                                    this.isFullscreen = active || this.isRotated;
                                    if (!active && !this.isRotated) {
                                        this.unlockOrientation();
                                    }
                                },
                                toggleFullscreen() {
                                    const wrap = document.getElementById('kisiitv-sod-player-wrapper');
                                    if (!wrap) return;
                                    if (this.isRotated) {
                                        this.exitCssLandscape();
                                        return;
                                    }
                                    if (!document.fullscreenElement) {
                                        if (wrap.requestFullscreen) {
                                            wrap.requestFullscreen().then(() => {
                                                this.isFullscreen = true;
                                                if (this.isMobileDevice()) {
                                                    this.lockOrientation('landscape');
                                                }
                                            }).catch(() => {
                                                if (this.isMobileDevice()) {
                                                    this.enterCssLandscape();
                                                }
                                            });
                                        } else if (this.isMobileDevice()) {
                                            this.enterCssLandscape();
                                        }
                                    } else {
                                        this.unlockOrientation();
                                        document.exitFullscreen().then(() => { this.isFullscreen = false; }).catch(() => {});
                                    }
                                },
                                toggleRotate() {
                                    const wrap = document.getElementById('kisiitv-sod-player-wrapper');
                                    if (!wrap) return;
                                    if (this.isRotated) {
                                        this.exitCssLandscape();
                                        return;
                                    }
                                    if (document.fullscreenElement) {
                                        const currentType = (screen.orientation && screen.orientation.type) ? screen.orientation.type : '';
                                        const nextMode = currentType.startsWith('landscape') ? 'portrait' : 'landscape';
                                        if (screen.orientation && screen.orientation.lock) {
                                            screen.orientation.lock(nextMode).catch(() => {
                                                document.exitFullscreen().catch(() => {});
                                                this.enterCssLandscape();
                                            });
                                        } else {
                                            document.exitFullscreen().catch(() => {});
                                            this.enterCssLandscape();
                                        }
                                        return;
                                    }
                                    if (wrap.requestFullscreen && screen.orientation && screen.orientation.lock) {
                                        wrap.requestFullscreen().then(() => {
                                            this.isFullscreen = true;
                                            screen.orientation.lock('landscape').catch(() => {
                                                document.exitFullscreen().catch(() => {});
                                                this.enterCssLandscape();
                                            });
                                        }).catch(() => {
                                            this.enterCssLandscape();
                                        });
                                    } else {
                                        this.enterCssLandscape();
                                    }
                                }
                            }"
                            @kisiitv-sod-twitch-playing.window="onPlaybackChange($event.detail.playing)"
                            @fullscreenchange.document="onFullscreenChange()"
                            @keydown.escape.window="if (isRotated) exitCssLandscape()">
                            @if($liveStream->usesTwitchJsPlayer())
                                <!-- Original Twitch Player with Play-First Then Lock Shield & Broadcast Graphics -->
                                <div id="kisiitv-sod-twitch-player" class="absolute inset-0 w-full h-full"></div>

                                <!-- Always Shield Top Bar (Blocks Channel Avatar, Channel Name, Title & Follow Redirects) -->
                                <div id="kisiitv-sod-click-shield" class="absolute top-0 inset-x-0 h-14 sm:h-36 z-20 bg-transparent" @contextmenu.prevent></div>

                                <!-- Full-Frame Shield: Drops Automatically Once Playback Starts (Play-First, Then Lock) -->
                                <div x-show="isPlaying" x-cloak
                                    class="absolute top-14 sm:top-36 bottom-10 sm:bottom-12 inset-x-0 z-20 bg-transparent"
                                    @contextmenu.prevent>
                                </div>

                                <!-- Shield Bottom-Right Twitch Logo & Native Fullscreen -->
                                <div class="absolute bottom-0 right-0 w-44 sm:w-60 h-10 sm:h-12 z-20 bg-transparent" @contextmenu.prevent></div>

                                <!-- Red Broadcast Graphic Bug: Compact on Mobile (Keeps Center Play Clear), Full Height on Desktop (Hides Follow Button) -->
                                <div x-show="showTopBadge" x-transition.opacity.duration.500ms
                                    class="absolute top-1.5 left-1.5 z-30 pointer-events-none w-[180px] sm:w-[305px] sm:min-h-[128px] flex flex-col justify-between rounded-md sm:rounded-lg overflow-hidden shadow-xl sm:shadow-2xl border border-red-400/50 bg-slate-950">
                                    <div class="px-2 py-1 sm:px-3.5 sm:py-2.5 flex items-center justify-between gap-1.5 sm:gap-2 border-b border-white/15 bg-gradient-to-r from-[#d9252a] via-[#b91c1c] to-[#0a1c3d]">
                                        <span class="inline-flex items-center gap-1 sm:gap-1.5 text-[9px] sm:text-[11px] font-black uppercase tracking-wider sm:tracking-widest text-white">
                                            <span class="w-1.5 h-1.5 sm:w-2 sm:h-2 rounded-full bg-white animate-ping"></span>
                                            <span>LIVE EVENT FEED</span>
                                        </span>
                                        <span class="text-[8px] sm:text-[9px] font-extrabold uppercase tracking-wider text-red-100 bg-black/35 px-1 sm:px-1.5 py-0.5 rounded">
                                            ON AIR
                                        </span>
                                    </div>
                                    <div class="px-2 py-1 sm:px-3.5 sm:py-3 bg-slate-950 flex-1 flex flex-col justify-between">
                                        <div>
                                            <div class="text-[10px] sm:text-sm font-black text-white truncate font-headline leading-tight">
                                                {{ $liveStream->title }}
                                            </div>
                                            <div class="hidden sm:block text-[10px] font-bold uppercase tracking-wider text-red-400 mt-1">
                                                Kisii TV Exclusive Stream
                                            </div>
                                        </div>
                                        <div class="hidden sm:flex mt-2.5 pt-2 border-t border-white/10 items-center justify-between text-[9px] font-bold uppercase tracking-widest text-slate-400">
                                            <span class="inline-flex items-center gap-1.5 text-emerald-400">
                                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span>
                                                Official HD Feed
                                            </span>
                                            <span>kisiitv.co.ke</span>
                                        </div>
                                    </div>
                                </div>

                                <!-- Bottom-Right Watch-Time Clock, Mobile Rotate & Kisii TV Fullscreen Bar (Covers Twitch Logo) -->
                                <div class="absolute bottom-1 sm:bottom-1.5 right-1.5 sm:right-2 z-30 flex items-center gap-1.5 sm:gap-2 bg-slate-950/95 border border-white/15 rounded-md sm:rounded-lg px-2 py-1 sm:px-2.5 sm:py-1.5 shadow-xl" @contextmenu.prevent>
                                    <div class="flex items-center gap-1 sm:gap-1.5 text-[9px] sm:text-[10px] font-mono font-bold text-slate-200 pr-1.5 sm:pr-2 border-r border-white/15" title="Time Watched">
                                        <svg class="w-3 h-3 sm:w-3.5 sm:h-3.5 text-[#d9252a] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                        <span class="tabular-nums" x-text="formattedWatchTime()">00:00:00</span>
                                    </div>
                                    <button type="button" x-show="isMobileDevice()" @click="toggleRotate()" title="Rotate Screen"
                                        class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded bg-slate-800 hover:bg-slate-700 text-slate-100 text-[9px] font-bold uppercase tracking-wider transition cursor-pointer">
                                        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                                        <span>Rotate</span>
                                    </button>
                                    <button type="button" @click="toggleFullscreen()"
                                        class="px-1.5 sm:px-2 py-0.5 rounded bg-[#d9252a] hover:bg-red-600 text-white text-[9px] sm:text-[10px] font-black uppercase tracking-wider transition cursor-pointer">
                                        <span x-text="isFullscreen ? 'Exit' : 'Fullscreen'">Fullscreen</span>
                                    </button>
                                </div>

                                <script src="https://player.twitch.tv/js/embed/v1.js"></script>
                                <script>
                                    (function () {
                                        if (window.location.hostname === '0.0.0.0' || window.location.hostname === '127.0.0.1') {
                                            window.location.replace(window.location.href.replace(window.location.hostname, 'localhost'));
                                            return;
                                        }

                                        var initTwitchPlayer = function () {
                                            if (typeof Twitch === 'undefined' || !Twitch.Player) {
                                                return;
                                            }
                                            var container = document.getElementById('kisiitv-sod-twitch-player');
                                            if (!container || container.dataset.initialized === 'true') {
                                                return;
                                            }
                                            container.dataset.initialized = 'true';

                                            var options = {{ Js::from($liveStream->getTwitchPlayerOptions(request()->getHost())) }};
                                            var currentHost = window.location.hostname || 'localhost';
                                            options.parent = [currentHost];
                                            options.width = '100%';
                                            options.height = '100%';
                                            options.autoplay = true;

                                            var player = new Twitch.Player('kisiitv-sod-twitch-player', options);
                                            player.addEventListener(Twitch.Player.READY, function () {
                                                try { player.play(); } catch (e) {}
                                            });
                                            player.addEventListener(Twitch.Player.PLAYING, function () {
                                                window.dispatchEvent(new CustomEvent('kisiitv-sod-twitch-playing', { detail: { playing: true } }));
                                            });
                                            player.addEventListener(Twitch.Player.PAUSE, function () {
                                                window.dispatchEvent(new CustomEvent('kisiitv-sod-twitch-playing', { detail: { playing: false } }));
                                            });
                                        };

                                        if (document.readyState === 'loading') {
                                            document.addEventListener('DOMContentLoaded', initTwitchPlayer);
                                        } else {
                                            initTwitchPlayer();
                                        }
                                    })();
                                </script>
                            @else
                                <iframe
                                    id="kisiitv-sod-iframe"
                                    src="{{ $liveStream->getComputedEmbedUrl(request()->getHost()) }}"
                                    title="{{ $liveStream->title }}"
                                    class="absolute inset-0 w-full h-full border-0"
                                    allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share; fullscreen"
                                    referrerpolicy="strict-origin-when-cross-origin"
                                    allowfullscreen>
                                </iframe>
                                @if($liveStream->usesTwitchIframe())
                                    <!-- Shield Twitch channel header & Watch-on-Twitch logo + Red Broadcast Bug & Watch Timer -->
                                    <div id="kisiitv-sod-click-shield" class="absolute top-0 inset-x-0 h-14 sm:h-36 z-20 bg-transparent" @contextmenu.prevent></div>
                                    <div class="absolute bottom-0 right-0 w-44 sm:w-60 h-10 sm:h-12 z-20 bg-transparent" @contextmenu.prevent></div>
                                    <div x-show="showTopBadge" x-transition.opacity.duration.500ms
                                        class="absolute top-1.5 left-1.5 z-30 pointer-events-none w-[180px] sm:w-[305px] sm:min-h-[128px] flex flex-col justify-between rounded-md sm:rounded-lg overflow-hidden shadow-xl sm:shadow-2xl border border-red-400/50 bg-slate-950">
                                        <div class="px-2 py-1 sm:px-3.5 sm:py-2.5 flex items-center justify-between gap-1.5 sm:gap-2 border-b border-white/15 bg-gradient-to-r from-[#d9252a] via-[#b91c1c] to-[#0a1c3d]">
                                            <span class="inline-flex items-center gap-1 sm:gap-1.5 text-[9px] sm:text-[11px] font-black uppercase tracking-wider sm:tracking-widest text-white">
                                                <span class="w-1.5 h-1.5 sm:w-2 sm:h-2 rounded-full bg-white animate-ping"></span>
                                                <span>LIVE EVENT FEED</span>
                                            </span>
                                            <span class="text-[8px] sm:text-[9px] font-extrabold uppercase tracking-wider text-red-100 bg-black/35 px-1 sm:px-1.5 py-0.5 rounded">
                                                ON AIR
                                            </span>
                                        </div>
                                        <div class="px-2 py-1 sm:px-3.5 sm:py-3 bg-slate-950 flex-1 flex flex-col justify-between">
                                            <div>
                                                <div class="text-[10px] sm:text-sm font-black text-white truncate font-headline leading-tight">
                                                    {{ $liveStream->title }}
                                                </div>
                                                <div class="hidden sm:block text-[10px] font-bold uppercase tracking-wider text-red-400 mt-1">
                                                    Kisii TV Exclusive Stream
                                                </div>
                                            </div>
                                            <div class="hidden sm:flex mt-2.5 pt-2 border-t border-white/10 items-center justify-between text-[9px] font-bold uppercase tracking-widest text-slate-400">
                                                <span class="inline-flex items-center gap-1.5 text-emerald-400">
                                                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span>
                                                    Official HD Feed
                                                </span>
                                                <span>kisiitv.co.ke</span>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="absolute bottom-1 sm:bottom-1.5 right-1.5 sm:right-2 z-30 flex items-center gap-1.5 sm:gap-2 bg-slate-950/95 border border-white/15 rounded-md sm:rounded-lg px-2 py-1 sm:px-2.5 sm:py-1.5 shadow-xl" @contextmenu.prevent>
                                        <div class="flex items-center gap-1 sm:gap-1.5 text-[9px] sm:text-[10px] font-mono font-bold text-slate-200 pr-1.5 sm:pr-2 border-r border-white/15" title="Time Watched">
                                            <svg class="w-3 h-3 sm:w-3.5 sm:h-3.5 text-[#d9252a] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                            <span class="tabular-nums" x-text="formattedWatchTime()">00:00:00</span>
                                        </div>
                                        <button type="button" x-show="isMobileDevice()" @click="toggleRotate()" title="Rotate Screen"
                                            class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded bg-slate-800 hover:bg-slate-700 text-slate-100 text-[9px] font-bold uppercase tracking-wider transition cursor-pointer">
                                            <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                                            <span>Rotate</span>
                                        </button>
                                        <button type="button" @click="toggleFullscreen()"
                                            class="px-1.5 sm:px-2 py-0.5 rounded bg-[#d9252a] hover:bg-red-600 text-white text-[9px] sm:text-[10px] font-black uppercase tracking-wider transition cursor-pointer">
                                            <span x-text="isFullscreen ? 'Exit' : 'Fullscreen'">Fullscreen</span>
                                        </button>
                                    </div>
                                    <script>
                                        (function () {
                                            if (window.location.hostname === '0.0.0.0' || window.location.hostname === '127.0.0.1') {
                                                window.location.replace(window.location.href.replace(window.location.hostname, 'localhost'));
                                                return;
                                            }
                                            var iframe = document.getElementById('kisiitv-sod-iframe');
                                            if (iframe && iframe.src && iframe.src.indexOf('player.twitch.tv') !== -1) {
                                                var currentHost = window.location.hostname || 'localhost';
                                                var updatedSrc = iframe.src.replace(/parent=[^&]+/, 'parent=' + encodeURIComponent(currentHost));
                                                if (updatedSrc !== iframe.src) {
                                                    iframe.src = updatedSrc;
                                                }
                                            }
                                        })();
                                    </script>
                                @else
                                    <!-- Shield top title/share strip & bottom-right platform logo to prevent clicking out -->
                                    <div id="kisiitv-sod-click-shield" class="absolute top-0 inset-x-0 h-16 z-20 bg-transparent" @contextmenu.prevent></div>
                                    <div class="absolute bottom-0 right-0 w-44 h-14 z-20 bg-transparent" @contextmenu.prevent></div>
                                @endif
                            @endif
                        </div>

                        @if($activePass)
                            <script>
                                (function () {
                                    var heartbeatUrl = @json(route('sod.heartbeat', $liveStream->slug));
                                    setInterval(function () {
                                        fetch(heartbeatUrl, {
                                            credentials: 'same-origin',
                                            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
                                        }).then(function (res) {
                                            if (res.status === 403) {
                                                window.location.reload();
                                            }
                                        }).catch(function () {});
                                    }, 30000);
                                })();
                            </script>
                        @endif
                    @else
                        <!-- Locked / Scheduled SOD Poster & Modern Countdown Stage (No Embed URL Exposed in DOM) -->
                        <div class="relative w-full min-h-[420px] sm:min-h-[460px] flex items-center justify-center overflow-hidden bg-gradient-to-br from-slate-950 via-[#0a1c3d] to-slate-950 py-8 sm:py-10 px-5 sm:px-8 lg:px-12">
                            @if($posterUrl)
                                <img src="{{ $posterUrl }}" alt="" aria-hidden="true"
                                    class="absolute inset-0 w-full h-full object-cover opacity-20 blur-xl scale-110">
                                <div class="absolute inset-0 bg-gradient-to-r from-slate-950/90 via-slate-950/80 to-slate-950/90"></div>
                            @endif

                            <div class="relative z-10 w-full {{ $posterUrl ? 'max-w-5xl grid grid-cols-1 md:grid-cols-12 gap-7 lg:gap-10 items-center' : 'max-w-2xl mx-auto text-center flex flex-col items-center' }}">
                                @if($posterUrl)
                                    <!-- Left Side: Event Flyer / Poster -->
                                    <div class="md:col-span-5 flex justify-center">
                                        <div class="w-full max-w-[300px] sm:max-w-[340px] p-2 rounded-2xl bg-white/[0.07] border border-white/15 shadow-2xl backdrop-blur-sm">
                                            <img src="{{ $posterUrl }}" alt="{{ $liveStream->title }} Poster"
                                                class="w-full max-h-[380px] object-cover rounded-xl shadow-lg">
                                        </div>
                                    </div>
                                @endif

                                <!-- Right Side (or Centered if no poster): Title, Countdown & Pay/Unlock CTA -->
                                <div class="{{ $posterUrl ? 'md:col-span-7 text-center md:text-left flex flex-col items-center md:items-start' : 'w-full flex flex-col items-center text-center' }}">
                                    <h1 class="text-2xl sm:text-3xl lg:text-4xl font-black font-headline text-white leading-tight tracking-tight mb-2.5">
                                        {{ $liveStream->title }}
                                    </h1>

                                    @if($liveStream->description)
                                        <p class="text-xs sm:text-sm text-slate-300 max-w-xl leading-relaxed mb-5 line-clamp-3">
                                            {{ $liveStream->description }}
                                        </p>
                                    @endif

                                    <!-- Modern Glassmorphic Live Countdown Clock -->
                                    @if($hasCountdown && $scheduledIso)
                                        <div class="w-full max-w-md mb-6">
                                            <div class="flex items-center {{ $posterUrl ? 'justify-center md:justify-start' : 'justify-center' }} gap-2 mb-3">
                                                <span class="h-px w-6 bg-gradient-to-r from-transparent to-[#4d94ff]/60"></span>
                                                <span class="text-[11px] font-black uppercase tracking-[0.2em] text-[#4d94ff]">
                                                    Event Starts In
                                                </span>
                                                <span class="h-px w-6 bg-gradient-to-l from-transparent to-[#4d94ff]/60"></span>
                                            </div>

                                            <div x-show="!countdownDone" class="grid grid-cols-4 gap-2.5 sm:gap-3">
                                                <div class="relative overflow-hidden rounded-2xl bg-white/[0.06] backdrop-blur-md border border-white/15 px-2.5 py-3 shadow-xl text-center">
                                                    <div class="absolute inset-x-0 top-0 h-0.5 bg-gradient-to-r from-transparent via-white/40 to-transparent"></div>
                                                    <span class="block text-2xl sm:text-3xl font-black font-mono tabular-nums text-white leading-none tracking-tight" x-text="days">00</span>
                                                    <span class="block text-[9px] font-bold uppercase tracking-widest text-slate-400 mt-1.5">Days</span>
                                                </div>
                                                <div class="relative overflow-hidden rounded-2xl bg-white/[0.06] backdrop-blur-md border border-white/15 px-2.5 py-3 shadow-xl text-center">
                                                    <div class="absolute inset-x-0 top-0 h-0.5 bg-gradient-to-r from-transparent via-white/40 to-transparent"></div>
                                                    <span class="block text-2xl sm:text-3xl font-black font-mono tabular-nums text-white leading-none tracking-tight" x-text="hours">00</span>
                                                    <span class="block text-[9px] font-bold uppercase tracking-widest text-slate-400 mt-1.5">Hours</span>
                                                </div>
                                                <div class="relative overflow-hidden rounded-2xl bg-white/[0.06] backdrop-blur-md border border-white/15 px-2.5 py-3 shadow-xl text-center">
                                                    <div class="absolute inset-x-0 top-0 h-0.5 bg-gradient-to-r from-transparent via-white/40 to-transparent"></div>
                                                    <span class="block text-2xl sm:text-3xl font-black font-mono tabular-nums text-white leading-none tracking-tight" x-text="minutes">00</span>
                                                    <span class="block text-[9px] font-bold uppercase tracking-widest text-slate-400 mt-1.5">Minutes</span>
                                                </div>
                                                <div class="relative overflow-hidden rounded-2xl bg-[#d9252a]/15 backdrop-blur-md border border-[#d9252a]/40 px-2.5 py-3 shadow-xl text-center">
                                                    <div class="absolute inset-x-0 top-0 h-0.5 bg-gradient-to-r from-transparent via-[#d9252a] to-transparent"></div>
                                                    <span class="block text-2xl sm:text-3xl font-black font-mono tabular-nums text-red-400 leading-none tracking-tight" x-text="seconds">00</span>
                                                    <span class="block text-[9px] font-bold uppercase tracking-widest text-red-200/80 mt-1.5">Seconds</span>
                                                </div>
                                            </div>

                                            <p x-show="countdownDone" x-cloak class="text-xs font-bold text-amber-300 uppercase tracking-wider py-2">
                                                Broadcast starting shortly — please stay on this page...
                                            </p>

                                            @if($scheduledFormatted)
                                                <p class="mt-3 text-[11px] font-semibold text-slate-300">
                                                    Scheduled: <span class="text-white">{{ $scheduledFormatted }}</span>
                                                </p>
                                            @endif
                                        </div>
                                    @endif

                                    @if(($isScheduled || $isBlankFeed) && $hasAccess)
                                        <!-- Waiting Room (Scheduled or Blank Feed) -->
                                        <div class="bg-emerald-950/85 border border-emerald-500/40 rounded-2xl px-5 py-4 max-w-lg space-y-1.5 shadow-xl">
                                            @if($activePass && $activePass->isAdminShareLink())
                                                <div class="text-xs sm:text-sm font-black text-emerald-300 uppercase tracking-wider">
                                                    ✓ Stream Access Confirmed &amp; Reserved
                                                </div>
                                                <p class="text-[11px] sm:text-xs text-emerald-100/90 leading-relaxed">
                                                    @if($liveStream->scheduled_at)
                                                        Scheduled: <strong class="text-white">{{ $liveStream->scheduled_at->timezone('Africa/Nairobi')->format('M j, Y g:i A') }} EAT</strong>
                                                    @else
                                                        Ready for live broadcast playback.
                                                    @endif
                                                </p>
                                            @elseif($activePass && $activePass->isFreePass())
                                                <div class="text-xs sm:text-sm font-black text-emerald-300 uppercase tracking-wider">
                                                    ✓ Free Stream Access Ready
                                                </div>
                                                <p class="text-[11px] sm:text-xs text-emerald-100/90 leading-relaxed">
                                                    Free Broadcast · No payment required
                                                    @if($scheduledFormatted)
                                                        &middot; Starts <strong class="text-white">{{ $scheduledFormatted }}</strong>
                                                    @endif
                                                </p>
                                            @else
                                                <div class="text-xs sm:text-sm font-black text-emerald-300 uppercase tracking-wider">
                                                    ✓ Pass Confirmed &amp; Reserved
                                                </div>
                                                <p class="text-[11px] sm:text-xs text-emerald-100/90 leading-relaxed">
                                                    @if($activePass)
                                                        Pass Ref: <strong class="font-mono text-white">{{ $activePass->order_reference }}</strong>
                                                        @if($activePass->expires_at)
                                                            &middot; Valid until <strong class="text-white">{{ $activePass->expires_at->timezone('Africa/Nairobi')->format('M j, Y g:i A') }} EAT</strong>
                                                        @endif
                                                    @else
                                                        Blank Feed Waiting Screen (Staff Preview)
                                                    @endif
                                                </p>
                                            @endif
                                            <p class="text-[11px] text-slate-300">
                                                Stay on this page or return when the countdown ends — the live video feed will unlock automatically as soon as the broadcast begins.
                                            </p>
                                        </div>

                                        <script>
                                            (function () {
                                                var heartbeatUrl = @json(route('sod.heartbeat', $liveStream->slug));
                                                setInterval(function () {
                                                    fetch(heartbeatUrl, {
                                                        credentials: 'same-origin',
                                                        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
                                                    }).then(function (res) {
                                                        if (res.status === 403) {
                                                            window.location.reload();
                                                            return null;
                                                        }
                                                        return res.json();
                                                    }).then(function (data) {
                                                        if (data && data.is_live) {
                                                            window.location.reload();
                                                        }
                                                    }).catch(function () {});
                                                }, 20000);
                                            })();
                                        </script>
                                    @elseif($price > 0)
                                        <!-- Primary Pay / Play CTA Button -->
                                        <button type="button" @click="paywallOpen = true"
                                            class="group relative inline-flex items-center space-x-3 px-7 py-3.5 sm:px-9 sm:py-4 rounded-full bg-[#d9252a] hover:bg-red-600 text-white font-black uppercase tracking-wider text-xs sm:text-sm shadow-2xl shadow-red-600/40 ring-4 ring-red-500/20 hover:ring-red-500/40 transition-all duration-200 cursor-pointer">
                                            <span class="w-9 h-9 rounded-full bg-white text-[#d9252a] flex items-center justify-center shadow-inner group-hover:scale-105 transition">
                                                <svg class="w-5 h-5 fill-current ml-0.5" viewBox="0 0 24 24"><path d="M8 5v14l11-7z"/></svg>
                                            </span>
                                            <span class="text-left">
                                                <span class="block leading-none">{{ ($isScheduled || $hasCountdown) ? 'Pay & Reserve Pass' : 'Play / Stream Now' }}</span>
                                                <span class="block text-[10px] font-bold text-red-100 mt-1 tracking-normal">
                                                    @if($isScheduled || $hasCountdown)
                                                        Pre-Pay {{ $currency }} {{ $formattedPrice }} · Watch on Event Day
                                                    @else
                                                        Unlock Pass for {{ $currency }} {{ $formattedPrice }}
                                                    @endif
                                                </span>
                                            </span>
                                        </button>
                                    @else
                                        <!-- Free Stream 1-Click CTA Button (No Payment Modal) -->
                                        <form method="POST" action="{{ route('sod.purchase', $liveStream->slug) }}">
                                            @csrf
                                            <button type="submit"
                                                class="group relative inline-flex items-center space-x-3 px-7 py-3.5 sm:px-9 sm:py-4 rounded-full bg-emerald-600 hover:bg-emerald-500 text-white font-black uppercase tracking-wider text-xs sm:text-sm shadow-2xl shadow-emerald-600/35 ring-4 ring-emerald-500/20 hover:ring-emerald-500/40 transition-all duration-200 cursor-pointer">
                                                <span class="w-9 h-9 rounded-full bg-white text-emerald-700 flex items-center justify-center shadow-inner group-hover:scale-105 transition">
                                                    <svg class="w-5 h-5 fill-current ml-0.5" viewBox="0 0 24 24"><path d="M8 5v14l11-7z"/></svg>
                                                </span>
                                                <span class="text-left">
                                                    <span class="block leading-none">{{ ($isScheduled || $hasCountdown) ? 'Access Free Stream' : 'Watch Free Stream' }}</span>
                                                    <span class="block text-[10px] font-bold text-emerald-100 mt-1 tracking-normal">
                                                        {{ ($isScheduled || $hasCountdown) ? 'Free Broadcast · Watch Live on Event Day' : 'Free to Watch · Play Now' }}
                                                    </span>
                                                </span>
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @endif
                </div>
            </div>

            <!-- Stream Details & Share Footer Card -->
            @php
                $sodShareUrl = $liveStream->sodShareUrl();
                $sodShareText = 'Watch "'.$liveStream->title.'" live on Kisii TV';
            @endphp
            <div class="bg-slate-900/90 border border-slate-800 p-4 sm:p-5 rounded-lg space-y-4">
                <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
                    <div class="space-y-2">
                        <div class="flex flex-wrap items-center gap-2">
                            @if($isAwaitingSchedule)
                                <span class="bg-amber-500 text-slate-950 text-[10px] font-black uppercase px-2.5 py-0.5 tracking-wider rounded">SCHEDULED</span>
                            @elseif($isEffectivelyLive)
                                <span class="bg-[#d9252a] text-white text-[10px] font-black uppercase px-2.5 py-0.5 tracking-wider rounded">LIVE NOW</span>
                            @else
                                <span class="bg-slate-700 text-slate-200 text-[10px] font-black uppercase px-2.5 py-0.5 tracking-wider rounded">ON DEMAND</span>
                            @endif

                            <span class="bg-indigo-500/20 text-indigo-300 border border-indigo-500/30 text-[10px] font-black uppercase px-2.5 py-0.5 tracking-wider rounded">
                                {{ $price > 0 ? 'SOD · '.$currency.' '.$formattedPrice : 'FREE STREAM' }}
                            </span>

                            <span class="text-xs text-slate-400">
                                @if($isAwaitingSchedule)
                                    {{ $scheduledFormatted ? 'Scheduled: '.$scheduledFormatted : 'Upcoming Broadcast · Kisii TV' }}
                                @elseif($isEffectivelyLive && ($liveStream->started_at || $liveStream->scheduled_at))
                                    @php
                                        $effectiveStart = ($liveStream->scheduled_at && (! $liveStream->started_at || $liveStream->started_at->lt($liveStream->scheduled_at)))
                                            ? $liveStream->scheduled_at
                                            : $liveStream->started_at;
                                    @endphp
                                    {{ 'Started '.$effectiveStart->diffForHumans() }}
                                @else
                                    Kisii TV Digital Broadcast
                                @endif
                            </span>
                        </div>

                        <h2 class="text-base sm:text-lg font-black text-white">{{ $liveStream->title }}</h2>

                        @if($liveStream->description)
                            <p class="text-xs sm:text-sm text-slate-300 leading-relaxed">
                                {{ $liveStream->description }}
                            </p>
                        @endif
                    </div>

                    <div class="shrink-0">
                        @if(! $hasAccess)
                            @if($price > 0)
                                <button type="button" @click="paywallOpen = true"
                                    class="w-full md:w-auto px-5 py-2.5 rounded-lg bg-[#d9252a] hover:bg-red-600 text-white font-black uppercase tracking-wider text-xs transition flex items-center justify-center space-x-2 cursor-pointer">
                                    <svg class="w-4 h-4 fill-current" viewBox="0 0 24 24"><path d="M8 5v14l11-7z"/></svg>
                                    <span>Unlock &amp; Play Stream</span>
                                </button>
                            @else
                                <form method="POST" action="{{ route('sod.purchase', $liveStream->slug) }}">
                                    @csrf
                                    <button type="submit"
                                        class="w-full md:w-auto px-5 py-2.5 rounded-lg bg-emerald-600 hover:bg-emerald-500 text-white font-black uppercase tracking-wider text-xs transition flex items-center justify-center space-x-2 cursor-pointer">
                                        <svg class="w-4 h-4 fill-current" viewBox="0 0 24 24"><path d="M8 5v14l11-7z"/></svg>
                                        <span>Watch Free Stream</span>
                                    </button>
                                </form>
                            @endif
                        @elseif($activePass && $activePass->isAdminShareLink())
                            <div class="text-xs text-slate-400 bg-slate-950/80 border border-slate-800 rounded-lg px-4 py-2.5">
                                <span class="block text-[10px] font-black uppercase tracking-wider text-emerald-400">Stream Access Active</span>
                                <span class="text-[11px] text-slate-300">Direct Stream Pass</span>
                            </div>
                        @elseif($activePass && $activePass->isFreePass())
                            <div class="text-xs text-slate-400 bg-slate-950/80 border border-slate-800 rounded-lg px-4 py-2.5">
                                <span class="block text-[10px] font-black uppercase tracking-wider text-emerald-400">Free Broadcast</span>
                                <span class="text-[11px] text-slate-300">Open Access · No Payment Required</span>
                            </div>
                        @else
                            <div class="text-xs text-slate-400 bg-slate-950/80 border border-slate-800 rounded-lg px-4 py-2.5">
                                <span class="block text-[10px] font-black uppercase tracking-wider text-emerald-400">Device-Locked Stream</span>
                                @if($activePass)
                                    <span class="text-[11px] text-slate-300">Pass Ref: <strong class="font-mono text-white">{{ $activePass->order_reference }}</strong></span>
                                @else
                                    <span class="text-[11px] text-slate-300">Newsroom Staff Preview</span>
                                @endif
                            </div>
                        @endif
                    </div>
                </div>

                <!-- Share SOD Stream Link Bar -->
                <div class="pt-3.5 border-t border-slate-800 flex flex-wrap items-center justify-end gap-3" x-data="{ copied: false }">

                    <div class="flex flex-wrap items-center gap-1.5 shrink-0">
                        <a href="https://api.whatsapp.com/send?text={{ urlencode($sodShareText.' - '.$sodShareUrl) }}"
                            target="_blank" rel="noopener" title="Share SOD link on WhatsApp"
                            class="px-2.5 h-8 rounded bg-emerald-600/20 text-emerald-400 hover:bg-emerald-600 hover:text-white border border-emerald-500/30 inline-flex items-center space-x-1.5 text-[11px] font-bold transition">
                            <svg class="w-3.5 h-3.5 fill-current" viewBox="0 0 24 24"><path d="M.057 24l1.687-6.163c-1.041-1.804-1.588-3.849-1.587-5.946.003-6.556 5.338-11.891 11.893-11.891 3.181.001 6.167 1.24 8.413 3.488 2.245 2.248 3.481 5.236 3.48 8.414-.003 6.557-5.338 11.892-11.893 11.892-1.99-.001-3.951-.5-5.688-1.448l-6.305 1.654zm6.597-3.807c1.676.995 3.276 1.591 5.392 1.592 5.448 0 9.886-4.434 9.889-9.885.002-5.462-4.415-9.89-9.881-9.892-5.452 0-9.887 4.434-9.889 9.884-.001 2.225.651 3.891 1.746 5.634l-.999 3.648 3.742-.981zm11.387-5.464c-.074-.124-.272-.198-.57-.347-.297-.149-1.758-.868-2.031-.967-.272-.099-.47-.149-.669.149-.198.297-.768.967-.941 1.165-.173.198-.347.223-.644.074-.297-.149-1.255-.462-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.297-.347.446-.521.151-.172.2-.296.3-.495.099-.198.05-.372-.025-.521-.075-.148-.669-1.611-.916-2.206-.242-.579-.487-.501-.669-.51l-.57-.01c-.198 0-.52.074-.792.372s-1.04 1.016-1.04 2.479 1.065 2.876 1.213 3.074c.149.198 2.095 3.2 5.076 4.487.709.306 1.263.489 1.694.626.712.226 1.36.194 1.872.118.571-.085 1.758-.719 2.006-1.413.248-.695.248-1.29.173-1.414z"/></svg>
                            <span>WhatsApp</span>
                        </a>

                        <a href="https://www.facebook.com/sharer/sharer.php?u={{ urlencode($sodShareUrl) }}"
                            target="_blank" rel="noopener" title="Share SOD link on Facebook"
                            class="w-8 h-8 rounded bg-blue-600/20 text-blue-400 hover:bg-blue-600 hover:text-white border border-blue-500/30 flex items-center justify-center transition">
                            <svg class="w-4 h-4 fill-current" viewBox="0 0 24 24"><path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z"/></svg>
                        </a>

                        <a href="https://twitter.com/intent/tweet?text={{ urlencode($sodShareText) }}&url={{ urlencode($sodShareUrl) }}&via=kisiitv"
                            target="_blank" rel="noopener" title="Share SOD link on X"
                            class="w-8 h-8 rounded bg-slate-800 text-slate-200 hover:bg-white hover:text-slate-950 border border-slate-700 flex items-center justify-center transition">
                            <svg class="w-3.5 h-3.5 fill-current" viewBox="0 0 24 24"><path d="M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 21.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231zm-1.161 17.52h1.833L7.084 4.126H5.117z"/></svg>
                        </a>

                        <button type="button"
                            @click="if (navigator.share) { navigator.share({ title: @js($liveStream->title), text: @js($sodShareText), url: @js($sodShareUrl) }).catch(() => {}); } else { navigator.clipboard.writeText(@js($sodShareUrl)); copied = true; setTimeout(() => copied = false, 2000); }"
                            title="Copy or Share SOD Link"
                            class="px-3 h-8 rounded bg-slate-950 hover:bg-slate-800 text-slate-200 border border-slate-700 inline-flex items-center space-x-1.5 text-[11px] font-bold transition cursor-pointer">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.684 13.342C8.886 12.938 9 12.482 9 12c0-.482-.114-.938-.316-1.342m0 2.684a3 3 0 110-2.684m0 2.684l6.632 3.316m-6.632-6l6.632-3.316m0 0a3 3 0 105.367-2.684 3 3 0 00-5.367 2.684zm0 9.316a3 3 0 105.368 2.684 3 3 0 00-5.368-2.684z"/></svg>
                            <span x-text="copied ? 'Link Copied!' : 'Copy / Share Link'"></span>
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- ==================================================== -->
        <!-- SOD CHECKOUT MODAL (OPENS WHEN USER CLICKS PLAY)     -->
        <!-- ==================================================== -->
        @if(! $hasAccess && $price > 0)
            <div x-show="paywallOpen" x-cloak style="display: none;"
                @keydown.escape.window="paywallOpen = false"
                class="fixed inset-0 z-50 overflow-y-auto bg-black/70 backdrop-blur-xs flex items-center justify-center p-4"
                x-transition:enter="transition ease-out duration-200"
                x-transition:enter-start="opacity-0"
                x-transition:enter-end="opacity-100"
                x-transition:leave="transition ease-in duration-150"
                x-transition:leave-start="opacity-100"
                x-transition:leave-end="opacity-0">

                <div @click.outside="paywallOpen = false"
                    class="bg-white text-[#141414] border border-neutral-200 border-t-4 border-t-[#0151d6] w-full max-w-lg shadow-2xl overflow-hidden my-8">

                    <!-- Modal Header -->
                    <div class="bg-[#f7f7f7] px-6 py-4 border-b border-neutral-200 flex items-start justify-between gap-4">
                        <div class="min-w-0">
                            <h2 class="text-base sm:text-lg font-black font-headline text-[#141414] leading-snug">
                                {{ $liveStream->title }}
                            </h2>
                            <p class="text-xs text-neutral-600 mt-1">
                                Stream Pass: <strong class="text-emerald-700 font-mono font-black">{{ $price > 0 ? $currency.' '.$formattedPrice : 'Free Access' }}</strong>
                            </p>
                        </div>
                        <button type="button" @click="paywallOpen = false"
                            class="text-neutral-500 hover:text-[#141414] p-1.5 hover:bg-neutral-200 transition cursor-pointer shrink-0">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                        </button>
                    </div>

                    <!-- Checkout Form -->
                    <form method="POST" action="{{ route('sod.purchase', $liveStream->slug) }}" class="p-6 space-y-4">
                        @csrf

                        @if(session('error'))
                            <div class="p-3.5 bg-red-50 border border-red-200 border-l-4 border-l-[#d9252a] text-red-900 text-xs space-y-1 font-medium">
                                <p>{{ session('error') }}</p>
                            </div>
                        @endif

                        @if($errors->any())
                            <div class="p-3.5 bg-red-50 border border-red-200 border-l-4 border-l-[#d9252a] text-red-900 text-xs space-y-1 font-medium">
                                @foreach($errors->all() as $error)
                                    <p>{{ $error }}</p>
                                @endforeach
                            </div>
                        @endif

                        @if($price > 0 && $activeGateways->isNotEmpty())
                            <div>
                                <label class="block text-[11px] font-bold uppercase tracking-[0.12em] text-neutral-600 mb-2">
                                    Choose Payment Method
                                </label>
                                <div class="{{ $activeGateways->count() === 1 ? 'flex justify-center' : 'grid grid-cols-2 gap-2.5' }}">
                                    @foreach($activeGateways as $gw)
                                        @php
                                            $gwSubtitle = match ($gw->code) {
                                                'mpesa', 'payhero' => 'Instant STK Prompt',
                                                'paystack' => $currency === 'KES' ? 'M-Pesa, Card & Apple Pay' : 'Card & Apple Pay',
                                                'flutterwave' => 'Card, Mobile Money & Bank',
                                                'paypal' => 'PayPal & Cards',
                                                default => $gw->provider_label ?: $gw->name,
                                            };
                                        @endphp
                                        <label @click="gateway = '{{ $gw->code }}'"
                                            :class="gateway === '{{ $gw->code }}' ? 'border-2 border-[#0151d6] bg-blue-50/40 ring-1 ring-[#0151d6]' : 'border border-neutral-200 bg-white hover:border-neutral-400'"
                                            class="relative flex flex-col items-center justify-center p-3 cursor-pointer transition {{ $activeGateways->count() === 1 ? 'w-full max-w-xs' : '' }}">
                                            <input type="radio" name="gateway_code" value="{{ $gw->code }}" x-model="gateway" class="sr-only">
                                            <span x-show="gateway === '{{ $gw->code }}'"
                                                class="absolute top-1.5 right-1.5 w-4 h-4 bg-[#0151d6] text-white flex items-center justify-center">
                                                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"/></svg>
                                            </span>
                                            <div class="text-center w-full">
                                                @if($gw->code === 'paystack')
                                                    <div class="h-10 mx-auto mb-1.5 overflow-hidden flex items-center justify-center gap-2.5 bg-white px-2 py-1">
                                                        @if($currency === 'KES')
                                                            <img src="{{ asset('images/gateways/mpesa.jpg') }}" alt="M-Pesa" class="h-7 w-auto object-contain">
                                                        @endif
                                                        @if($gw->logoUrl())
                                                            <img src="{{ $gw->logoUrl() }}" alt="{{ $gw->name }}" class="h-6 w-auto object-contain">
                                                        @endif
                                                    </div>
                                                @elseif($gw->logoUrl())
                                                    <div class="h-9 mx-auto mb-1.5 overflow-hidden flex items-center justify-center bg-white px-2 py-1">
                                                        <img src="{{ $gw->logoUrl() }}" alt="{{ $gw->name }}" class="h-full max-w-full object-contain">
                                                    </div>
                                                @endif
                                                <span class="block text-[11px] font-bold text-[#141414] uppercase tracking-wider">{{ $gw->provider_label ?: $gw->name }}</span>
                                                <span class="block text-[10px] text-neutral-500 mt-0.5">{{ $gwSubtitle }}</span>
                                            </div>
                                        </label>
                                    @endforeach
                                </div>
                            </div>

                            <!-- Direct M-Pesa / PayHero STK Push: Only M-Pesa phone number required -->
                            <div x-show="gateway === 'mpesa' || gateway === 'payhero'" x-cloak class="p-3.5 bg-[#f7f7f7] border border-neutral-200 border-l-4 border-l-emerald-600 space-y-1.5">
                                <label class="block text-[11px] font-bold uppercase tracking-[0.12em] text-emerald-800">
                                    M-Pesa Phone Number *
                                </label>
                                <input type="tel" name="buyer_phone" value="{{ old('buyer_phone') }}"
                                    :disabled="gateway !== 'mpesa' && gateway !== 'payhero'"
                                    :required="gateway === 'mpesa' || gateway === 'payhero'"
                                    placeholder="e.g. 0712345678"
                                    class="w-full px-3.5 py-2.5 bg-white border border-neutral-300 focus:border-[#0151d6] text-[#141414] text-sm font-mono font-bold placeholder-neutral-400 outline-none transition">
                                <p class="text-[11px] text-neutral-600">Enter your number once to receive the M-Pesa PIN prompt.</p>
                            </div>
                        @endif

                        <!-- Optional Details Accordion (Collapsed by default so checkout is 1-click) -->
                        <div>
                            <button type="button" @click="showOptionalDetails = !showOptionalDetails"
                                class="text-xs font-semibold text-neutral-600 hover:text-[#141414] transition flex items-center gap-1.5 cursor-pointer">
                                <span x-text="showOptionalDetails ? '− Hide optional receipt details' : '+ Add email or name for receipt (optional)'"></span>
                            </button>

                            <div x-show="showOptionalDetails" x-cloak class="mt-3 space-y-3 p-3.5 bg-[#f7f7f7] border border-neutral-200">
                                <div x-show="{{ $price <= 0 ? 'true' : 'false' }} || (gateway !== 'mpesa' && gateway !== 'payhero')">
                                    <label class="block text-[10px] font-bold uppercase tracking-wider text-neutral-500 mb-1">
                                        Phone Number (Optional)
                                    </label>
                                    <input type="tel" name="buyer_phone" value="{{ old('buyer_phone') }}"
                                        :disabled="{{ $price > 0 ? 'true' : 'false' }} && (gateway === 'mpesa' || gateway === 'payhero')"
                                        placeholder="{{ $currency === 'KES' ? 'e.g. 0712345678' : 'e.g. +14155550123' }}"
                                        class="w-full px-3 py-2 bg-white border border-neutral-300 focus:border-[#0151d6] text-[#141414] text-xs placeholder-neutral-400 outline-none">
                                </div>

                                <div>
                                    <label class="block text-[10px] font-bold uppercase tracking-wider text-neutral-500 mb-1">
                                        Email for Receipt (Optional)
                                    </label>
                                    <input type="email" name="buyer_email" value="{{ old('buyer_email', auth()->user()?->email) }}"
                                        placeholder="you@example.com"
                                        class="w-full px-3 py-2 bg-white border border-neutral-300 focus:border-[#0151d6] text-[#141414] text-xs placeholder-neutral-400 outline-none">
                                </div>

                                <div>
                                    <label class="block text-[10px] font-bold uppercase tracking-wider text-neutral-500 mb-1">
                                        Your Name (Optional)
                                    </label>
                                    <input type="text" name="buyer_name" value="{{ old('buyer_name', auth()->user()?->name) }}"
                                        placeholder="Full Name"
                                        class="w-full px-3 py-2 bg-white border border-neutral-300 focus:border-[#0151d6] text-[#141414] text-xs placeholder-neutral-400 outline-none">
                                </div>
                            </div>
                        </div>

                        <button type="submit"
                            class="w-full py-3.5 px-6 bg-[#141414] hover:bg-[#0151d6] text-white font-bold uppercase tracking-[0.12em] text-xs sm:text-sm transition flex items-center justify-center gap-2 cursor-pointer">
                            <svg class="w-4 h-4 fill-current" viewBox="0 0 24 24"><path d="M8 5v14l11-7z"/></svg>
                            <span>
                                @if($price > 0)
                                    <span x-show="gateway === 'mpesa' || gateway === 'payhero'" x-cloak>Pay {{ $currency }} {{ $formattedPrice }} via M-Pesa</span>
                                    <span x-show="gateway !== 'mpesa' && gateway !== 'payhero'">Pay {{ $currency }} {{ $formattedPrice }}</span>
                                @else
                                    Unlock Free Stream Now
                                @endif
                            </span>
                        </button>
                    </form>
                </div>
            </div>
        @endif
    </div>
</div>

<!-- Device-Bound Pass Persistence (survives login/logout on the same browser without allowing link sharing) -->
<script>
    (function () {
        var storageKey = @json('kisiitv_sod_device_'.$liveStream->id);
        @if(session('sod_device_key'))
            try {
                localStorage.setItem(storageKey, @json(session('sod_device_key')));
            } catch (e) {}
        @endif

        @if(! $hasAccess)
            try {
                var savedKey = localStorage.getItem(storageKey);
                if (savedKey) {
                    var csrfMeta = document.querySelector('meta[name="csrf-token"]');
                    fetch(@json(route('sod.sync-device', $liveStream->slug)), {
                        method: 'POST',
                        credentials: 'same-origin',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrfMeta ? csrfMeta.getAttribute('content') : ''
                        },
                        body: JSON.stringify({ device_key: savedKey })
                    }).then(function (res) {
                        if (res.ok) {
                            window.location.reload();
                        } else if (res.status === 403) {
                            localStorage.removeItem(storageKey);
                        }
                    }).catch(function () {});
                }
            } catch (e) {}
        @endif
    })();
</script>
@endsection
