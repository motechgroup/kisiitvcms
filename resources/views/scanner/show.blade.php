<!DOCTYPE html>
<html lang="en" class="h-full bg-slate-950">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $scanner->name }} — Gate Scanner | {{ $scanner->event->title }}</title>
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        [x-cloak] { display: none !important; }
        #kisiitv-qr-reader {
            width: 100% !important;
            height: 100% !important;
            border: 0 !important;
            padding: 0 !important;
        }
        #kisiitv-qr-reader video {
            width: 100% !important;
            height: 100% !important;
            object-fit: cover !important;
            display: block !important;
        }
        #kisiitv-qr-reader img,
        #kisiitv-qr-reader__dashboard,
        #kisiitv-qr-reader__scan_region img {
            display: none !important;
        }
        #kisiitv-qr-reader__scan_region {
            width: 100% !important;
            height: 100% !important;
            min-height: 100% !important;
        }
    </style>
</head>
<body class="min-h-full bg-slate-950 text-white antialiased">
    <div class="max-w-lg mx-auto min-h-screen flex flex-col px-4 py-5 space-y-5">

        <!-- Top Brand & Assigned Event Header -->
        <header class="flex items-center justify-between gap-3 bg-slate-900 border border-slate-800 rounded-2xl px-4 py-3 shadow-lg">
            <div class="flex items-center gap-3 min-w-0">
                <img src="{{ asset('images/kisii-tv-logo.png') }}" alt="Kisii TV" class="h-8 w-auto shrink-0">
                <div class="min-w-0">
                    <div class="text-[10px] font-black uppercase tracking-widest text-emerald-400 truncate">
                        Gate Scanner &bull; {{ $scanner->name }}
                    </div>
                    <h1 class="text-sm font-black text-white truncate">{{ $scanner->event->title }}</h1>
                </div>
            </div>

            @if($isActivated)
                <form method="POST" action="{{ route('scanner.lock', $scanner->scanner_token) }}">
                    @csrf
                    <button type="submit"
                        class="px-3 py-1.5 rounded-xl bg-slate-800 hover:bg-red-600/90 text-slate-200 hover:text-white text-[10px] font-bold uppercase tracking-wider transition cursor-pointer shrink-0">
                        Lock
                    </button>
                </form>
            @endif
        </header>

        @if(! $scanner->is_active)
            <!-- Scanner Disabled State -->
            <div class="flex-1 flex items-center justify-center">
                <div class="w-full bg-slate-900 border border-red-500/40 rounded-3xl p-8 text-center space-y-3 shadow-2xl">
                    <div class="w-14 h-14 mx-auto rounded-full bg-red-500/15 border border-red-500/40 flex items-center justify-center text-red-400">
                        <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                    </div>
                    <h2 class="text-lg font-black text-white">Scanner Disabled</h2>
                    <p class="text-xs text-slate-400 leading-relaxed">
                        This gate scanner has been deactivated by the event administrator. Contact your supervisor to re-enable access.
                    </p>
                </div>
            </div>
        @elseif(! $isActivated)
            <!-- 4-Digit Activation Code Gate -->
            <div class="flex-1 flex items-center justify-center">
                <div class="w-full bg-slate-900 border border-slate-800 rounded-3xl p-6 sm:p-8 shadow-2xl space-y-6">
                    <div class="text-center space-y-2">
                        <div class="w-14 h-14 mx-auto rounded-2xl bg-emerald-500/15 border border-emerald-500/30 flex items-center justify-center text-emerald-400">
                            <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                        </div>
                        <span class="inline-block px-2.5 py-0.5 rounded-full bg-slate-800 text-slate-300 text-[10px] font-bold uppercase tracking-widest">
                            Authorized Gate Staff Only
                        </span>
                        <h2 class="text-xl font-black text-white">Activate Scanner</h2>
                        <p class="text-xs text-slate-400">
                            Enter the <strong>4-digit activation code</strong> for <strong class="text-white">{{ $scanner->name }}</strong> to start scanning tickets for <strong class="text-emerald-400">{{ $scanner->event->title }}</strong>.
                        </p>
                    </div>

                    @if(session('error'))
                        <div class="p-3.5 rounded-xl bg-red-950/90 border border-red-500/50 text-red-100 text-xs font-semibold text-center">
                            {{ session('error') }}
                        </div>
                    @endif

                    @if(session('success'))
                        <div class="p-3.5 rounded-xl bg-emerald-950/90 border border-emerald-500/50 text-emerald-100 text-xs font-semibold text-center">
                            {{ session('success') }}
                        </div>
                    @endif

                    @if($errors->any())
                        <div class="p-3.5 rounded-xl bg-red-950/90 border border-red-500/50 text-red-100 text-xs font-semibold text-center">
                            {{ $errors->first() }}
                        </div>
                    @endif

                    <form method="POST" action="{{ route('scanner.activate', $scanner->scanner_token) }}" class="space-y-4">
                        @csrf
                        <div>
                            <label class="block text-[11px] font-bold uppercase tracking-widest text-slate-400 text-center mb-2">
                                4-Digit Activation Code
                            </label>
                            <input type="text" name="activation_code" inputmode="numeric" pattern="[0-9]{4}" maxlength="4"
                                autocomplete="one-time-code" autofocus required placeholder="• • • •"
                                class="w-full text-center text-3xl font-mono font-black tracking-[0.6em] bg-slate-950 border-2 border-slate-700 focus:border-emerald-400 rounded-2xl py-4 px-4 text-white focus:outline-none">
                        </div>

                        <button type="submit"
                            class="w-full py-3.5 rounded-2xl bg-emerald-500 hover:bg-emerald-400 text-slate-950 font-black uppercase tracking-wider text-xs sm:text-sm shadow-lg shadow-emerald-500/20 transition cursor-pointer">
                            Unlock Gate Scanner &rarr;
                        </button>
                    </form>

                    <div class="text-center text-[11px] text-slate-500">
                        Event Locked: Only tickets for <span class="text-slate-300 font-semibold">{{ $scanner->event->title }}</span> can be admitted on this scanner.
                    </div>
                </div>
            </div>
        @else
            <!-- ================================================== -->
            <!-- ACTIVE GATE SCANNER INTERFACE                      -->
            <!-- ================================================== -->
            <div class="flex-1 space-y-4"
                x-data="{
                    manualCode: '',
                    cameraActive: false,
                    cameraError: '',
                    armed: false,
                    armTimer: null,
                    processing: false,
                    lastResult: null,
                    liveDetectedCode: '',
                    liveDetectedAt: 0,
                    stats: @js($stats),
                    recentScans: @js($recentScans->map(fn ($s) => [
                        'code' => $s->scanned_code,
                        'result' => $s->result,
                        'attendee' => $s->ticket?->attendee_name ?? 'Unknown',
                        'tier' => $s->ticket?->ticketType?->name ?? '',
                        'time' => $s->scanned_at?->timezone('Africa/Nairobi')->format('g:i:s A'),
                        'notes' => $s->notes,
                    ])->values()->all()),
                    html5QrCode: null,
                    init() {
                        this.$nextTick(() => this.startCamera());
                    },
                    beep(success) {
                        try {
                            const ctx = new (window.AudioContext || window.webkitAudioContext)();
                            const osc = ctx.createOscillator();
                            const gain = ctx.createGain();
                            osc.connect(gain);
                            gain.connect(ctx.destination);
                            osc.type = success ? 'sine' : 'sawtooth';
                            osc.frequency.value = success ? 880 : 240;
                            gain.gain.setValueAtTime(0.18, ctx.currentTime);
                            osc.start();
                            osc.stop(ctx.currentTime + (success ? 0.16 : 0.35));
                        } catch (e) {}
                    },
                    async startCamera() {
                        if (typeof Html5Qrcode === 'undefined') {
                            this.cameraError = 'Camera library loading — you can also type ticket codes below.';
                            return;
                        }
                        try {
                            this.cameraError = '';
                            if (!this.html5QrCode) {
                                this.html5QrCode = new Html5Qrcode('kisiitv-qr-reader');
                            }
                            await this.html5QrCode.start(
                                { facingMode: 'environment' },
                                { fps: 12 },
                                (decodedText) => this.handleQrFrame(decodedText),
                                () => {}
                            );
                            this.cameraActive = true;
                        } catch (e) {
                            this.cameraActive = false;
                            this.cameraError = 'Camera access unavailable. Allow camera permission or enter ticket code manually below.';
                        }
                    },
                    async stopCamera() {
                        this.disarmScanner();
                        if (this.html5QrCode && this.cameraActive) {
                            try {
                                await this.html5QrCode.stop();
                            } catch (e) {}
                            this.cameraActive = false;
                        }
                    },
                    triggerScan() {
                        if (!this.cameraActive) {
                            this.startCamera().then(() => {
                                if (this.cameraActive) {
                                    this.armScanner();
                                }
                            });
                            return;
                        }
                        if (this.armed) {
                            this.disarmScanner();
                            return;
                        }
                        // If a QR code is already visible in the camera right now, verify it immediately!
                        if (this.liveDetectedCode && (Date.now() - this.liveDetectedAt) < 900) {
                            const code = this.liveDetectedCode;
                            this.liveDetectedCode = '';
                            this.verifyCode(code);
                            return;
                        }
                        this.armScanner();
                    },
                    armScanner() {
                        this.armed = true;
                        clearTimeout(this.armTimer);
                        this.armTimer = setTimeout(() => {
                            this.armed = false;
                        }, 15000);
                    },
                    disarmScanner() {
                        this.armed = false;
                        clearTimeout(this.armTimer);
                    },
                    handleQrFrame(decodedText) {
                        const cleaned = (decodedText || '').trim();
                        if (!cleaned) return;
                        // Keep freshest seen QR for instant trigger response, but NEVER auto-scan unless armed
                        this.liveDetectedCode = cleaned;
                        this.liveDetectedAt = Date.now();
                        if (!this.armed || this.processing) {
                            return;
                        }
                        this.disarmScanner();
                        this.liveDetectedCode = '';
                        this.verifyCode(cleaned);
                    },
                    async verifyCode(code) {
                        const trimmed = (code || '').trim();
                        if (!trimmed || this.processing) return;
                        this.processing = true;
                        try {
                            const csrf = document.querySelector('meta[name=csrf-token]')?.getAttribute('content') || '';
                            const res = await fetch(@js(route('scanner.verify', $scanner->scanner_token)), {
                                method: 'POST',
                                headers: {
                                    'Content-Type': 'application/json',
                                    'Accept': 'application/json',
                                    'X-CSRF-TOKEN': csrf
                                },
                                body: JSON.stringify({ code: trimmed })
                            });
                            const data = await res.json();
                            if (res.status === 403) {
                                window.location.reload();
                                return;
                            }
                            this.lastResult = data;
                            if (data.stats) {
                                this.stats = data.stats;
                            }
                            this.beep(data.status === 'admitted');
                            this.recentScans.unshift({
                                code: data.ticket?.ticket_code || trimmed,
                                result: data.status,
                                attendee: data.ticket?.attendee_name || 'Unknown',
                                tier: data.ticket?.tier || '',
                                time: new Date().toLocaleTimeString([], { hour: 'numeric', minute: '2-digit', second: '2-digit' }),
                                notes: data.message
                            });
                            if (this.recentScans.length > 15) {
                                this.recentScans.pop();
                            }
                            this.manualCode = '';
                        } catch (e) {
                            this.lastResult = {
                                status: 'invalid',
                                title: 'Connection Error',
                                message: 'Could not reach server. Check internet connection and try again.'
                            };
                            this.beep(false);
                        } finally {
                            this.processing = false;
                        }
                    }
                }">

                <!-- Live Stats Bar -->
                <div class="grid grid-cols-3 gap-2.5 text-center">
                    <div class="bg-slate-900 border border-slate-800 rounded-2xl p-3">
                        <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">My Scans</div>
                        <div class="text-xl font-mono font-black text-emerald-400 mt-0.5" x-text="stats.my_scans">0</div>
                    </div>
                    <div class="bg-slate-900 border border-slate-800 rounded-2xl p-3">
                        <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Admitted</div>
                        <div class="text-xl font-mono font-black text-white mt-0.5" x-text="stats.event_admitted">0</div>
                    </div>
                    <div class="bg-slate-900 border border-slate-800 rounded-2xl p-3">
                        <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Total Passes</div>
                        <div class="text-xl font-mono font-black text-slate-300 mt-0.5" x-text="stats.event_total">0</div>
                    </div>
                </div>

                <!-- Instant Scan Result Banner -->
                <template x-if="lastResult">
                    <div class="rounded-2xl p-4 border-2 shadow-xl transition"
                        :class="{
                            'bg-emerald-950/90 border-emerald-400 text-emerald-50': lastResult.status === 'admitted',
                            'bg-amber-950/90 border-amber-400 text-amber-50': lastResult.status === 'already_checked_in',
                            'bg-red-950/90 border-red-500 text-red-50': lastResult.status !== 'admitted' && lastResult.status !== 'already_checked_in'
                        }">
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <div class="text-base font-black uppercase tracking-wider" x-text="lastResult.title"></div>
                                <p class="text-xs mt-1 opacity-95" x-text="lastResult.message"></p>
                                <template x-if="lastResult.ticket">
                                    <div class="mt-2 pt-2 border-t border-white/15 flex flex-wrap gap-x-4 gap-y-1 text-[11px] font-mono">
                                        <span><strong x-text="lastResult.ticket.ticket_code"></strong></span>
                                        <span x-text="lastResult.ticket.attendee_name"></span>
                                        <span class="uppercase font-bold" x-text="lastResult.ticket.tier"></span>
                                    </div>
                                </template>
                            </div>
                            <button type="button" @click="lastResult = null" class="text-white/60 hover:text-white text-lg font-bold leading-none cursor-pointer">&times;</button>
                        </div>
                    </div>
                </template>

                <!-- Full-Width Edge-to-Edge Camera QR Scanner with Manual Trigger Button -->
                <div class="bg-slate-900 border border-slate-800 rounded-3xl overflow-hidden shadow-2xl">
                    <div class="px-4 py-3 border-b border-slate-800 flex items-center justify-between">
                        <div class="flex items-center gap-2">
                            <span class="w-2.5 h-2.5 rounded-full"
                                :class="armed ? 'bg-emerald-400 animate-ping' : (cameraActive ? 'bg-emerald-400' : 'bg-slate-500')"></span>
                            <span class="text-xs font-bold uppercase tracking-wider text-slate-200"
                                x-text="armed ? 'Scanning Active — Hold Steady' : (cameraActive ? 'Camera Ready (Standby)' : 'QR Camera Scanner')">
                                QR Camera Scanner
                            </span>
                        </div>
                        <button type="button" @click="cameraActive ? stopCamera() : startCamera()"
                            class="px-3 py-1 rounded-lg bg-slate-800 hover:bg-slate-700 text-[11px] font-bold text-white transition cursor-pointer"
                            x-text="cameraActive ? 'Pause Camera' : 'Start Camera'">
                            Start Camera
                        </button>
                    </div>

                    <!-- Edge-to-Edge Full-Fit Camera Viewport -->
                    <div class="relative w-full h-[300px] sm:h-[340px] bg-black overflow-hidden">
                        <div id="kisiitv-qr-reader" class="absolute inset-0 w-full h-full"></div>

                        <!-- Viewfinder Overlay (Lights Up Green Only When Armed) -->
                        <div x-show="cameraActive" class="pointer-events-none absolute inset-0 flex items-center justify-center">
                            <div class="w-52 h-52 sm:w-56 sm:h-56 rounded-2xl border-2 transition-all duration-200 relative"
                                :class="armed ? 'border-emerald-400 shadow-[0_0_0_9999px_rgba(0,0,0,0.45)]' : 'border-white/40 shadow-[0_0_0_9999px_rgba(0,0,0,0.28)]'">
                                <span class="absolute -top-0.5 -left-0.5 w-6 h-6 border-t-4 border-l-4 rounded-tl-xl"
                                    :class="armed ? 'border-emerald-400' : 'border-white/80'"></span>
                                <span class="absolute -top-0.5 -right-0.5 w-6 h-6 border-t-4 border-r-4 rounded-tr-xl"
                                    :class="armed ? 'border-emerald-400' : 'border-white/80'"></span>
                                <span class="absolute -bottom-0.5 -left-0.5 w-6 h-6 border-b-4 border-l-4 rounded-bl-xl"
                                    :class="armed ? 'border-emerald-400' : 'border-white/80'"></span>
                                <span class="absolute -bottom-0.5 -right-0.5 w-6 h-6 border-b-4 border-r-4 rounded-br-xl"
                                    :class="armed ? 'border-emerald-400' : 'border-white/80'"></span>
                                <div x-show="armed" class="absolute inset-x-3 top-1/2 -translate-y-1/2 h-0.5 bg-emerald-400 shadow-[0_0_12px_#34d399] animate-pulse"></div>
                            </div>
                        </div>

                        <div x-show="!cameraActive" class="absolute inset-0 flex items-center justify-center p-6 text-center">
                            <p class="text-xs text-slate-400" x-text="cameraError || 'Tap Start Camera to open the rear scanner.'"></p>
                        </div>
                    </div>

                    <!-- Dedicated Push-to-Scan Trigger Button -->
                    <div class="p-3.5 bg-slate-950/90 border-t border-slate-800">
                        <button type="button" @click="triggerScan()" :disabled="processing"
                            :class="armed
                                ? 'bg-amber-400 hover:bg-amber-300 text-slate-950'
                                : 'bg-emerald-500 hover:bg-emerald-400 text-slate-950 shadow-lg shadow-emerald-500/20'"
                            class="w-full py-4 px-5 rounded-2xl font-black uppercase tracking-wider text-sm transition flex items-center justify-center gap-2.5 cursor-pointer disabled:opacity-60">
                            <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z"/>
                            </svg>
                            <span x-show="processing">Verifying Ticket...</span>
                            <span x-show="!processing && armed">Scanning... Point at QR (Tap to Cancel)</span>
                            <span x-show="!processing && !armed">Tap to Scan Ticket</span>
                        </button>
                    </div>
                </div>

                <!-- Manual Ticket Code Verification -->
                <form @submit.prevent="verifyCode(manualCode)" class="bg-slate-900 border border-slate-800 rounded-2xl p-4 space-y-3">
                    <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-400">
                        Manual Ticket Code Entry
                    </label>
                    <div class="flex items-center gap-2">
                        <input type="text" x-model="manualCode" placeholder="e.g. KTV-AB12-CD34"
                            class="flex-1 bg-slate-950 border border-slate-700 focus:border-emerald-400 rounded-xl px-3.5 py-2.5 text-sm font-mono uppercase text-white focus:outline-none">
                        <button type="submit" :disabled="processing"
                            class="px-4 py-2.5 rounded-xl bg-emerald-500 hover:bg-emerald-400 disabled:opacity-60 text-slate-950 font-black text-xs uppercase tracking-wider transition cursor-pointer shrink-0">
                            <span x-show="!processing">Admit</span>
                            <span x-show="processing">...</span>
                        </button>
                    </div>
                </form>

                <!-- Recent Scans Log on This Scanner -->
                <div class="bg-slate-900 border border-slate-800 rounded-2xl overflow-hidden">
                    <div class="px-4 py-3 border-b border-slate-800 flex items-center justify-between">
                        <h3 class="text-xs font-black uppercase tracking-wider text-slate-300">Recent Scans ({{ $scanner->name }})</h3>
                        <span class="text-[10px] text-slate-500" x-text="recentScans.length + ' latest'"></span>
                    </div>
                    <div class="divide-y divide-slate-800/80 max-h-72 overflow-y-auto">
                        <template x-if="recentScans.length === 0">
                            <div class="p-5 text-center text-xs text-slate-500">No tickets scanned yet on this device.</div>
                        </template>
                        <template x-for="(scan, idx) in recentScans" :key="idx">
                            <div class="px-4 py-3 flex items-center justify-between gap-3 text-xs">
                                <div class="min-w-0">
                                    <div class="font-bold text-white truncate" x-text="scan.attendee"></div>
                                    <div class="text-[11px] font-mono text-slate-400 truncate">
                                        <span x-text="scan.code"></span>
                                        <span x-show="scan.tier"> &bull; <span x-text="scan.tier"></span></span>
                                    </div>
                                </div>
                                <div class="text-right shrink-0">
                                    <span class="inline-block px-2 py-0.5 rounded-full text-[9px] font-black uppercase"
                                        :class="{
                                            'bg-emerald-500/20 text-emerald-300': scan.result === 'admitted',
                                            'bg-amber-500/20 text-amber-300': scan.result === 'already_checked_in',
                                            'bg-red-500/20 text-red-300': scan.result !== 'admitted' && scan.result !== 'already_checked_in'
                                        }"
                                        x-text="scan.result.replace(/_/g, ' ')"></span>
                                    <div class="text-[10px] text-slate-500 mt-0.5" x-text="scan.time"></div>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>
            </div>

            <script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>
        @endif
    </div>
</body>
</html>
