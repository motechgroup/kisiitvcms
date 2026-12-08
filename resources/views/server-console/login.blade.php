<!DOCTYPE html>
<html lang="en" class="h-full bg-[#020617]">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>ssh — {{ $hostname }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>[x-cloak] { display: none !important; }</style>
</head>
<body class="h-full bg-[#020617] text-emerald-300 font-mono antialiased flex flex-col">
    <!-- Minimal Terminal Titlebar -->
    <header class="px-4 py-2 bg-[#0b1120] border-b border-slate-800 flex items-center justify-between text-[11px] shrink-0">
        <div class="flex items-center gap-2">
            <span class="w-2.5 h-2.5 rounded-full bg-red-500 inline-block"></span>
            <span class="w-2.5 h-2.5 rounded-full bg-amber-400 inline-block"></span>
            <span class="w-2.5 h-2.5 rounded-full bg-emerald-500 inline-block"></span>
            <span class="text-slate-300 font-bold ml-1">ssh — node</span>
        </div>
        <span class="text-slate-500">OpenSSH_9.6p1</span>
    </header>

    <!-- Fullscreen 2-Step SSH CMD Login Terminal -->
    <main class="flex-1 p-5 sm:p-8 overflow-y-auto text-xs sm:text-[13px] leading-relaxed cursor-text"
        x-data="{
            step: 1,
            hostIp: @js((string) old('host_ip', '')),
            proceedToPassword() {
                var val = this.hostIp.trim().replace(/^ssh\s+/i, '').replace(/^[a-z0-9._-]+@/i, '');
                if (!val) {
                    return;
                }
                this.hostIp = val;
                this.step = 2;
                this.$nextTick(() => this.$refs.pwInput && this.$refs.pwInput.focus());
            },
            resetIp() {
                this.step = 1;
                this.hostIp = '';
                this.$nextTick(() => this.$refs.ipInput && this.$refs.ipInput.focus());
            }
        }"
        @click="step === 1 ? ($refs.ipInput && $refs.ipInput.focus()) : ($refs.pwInput && $refs.pwInput.focus())">

        <div class="w-full max-w-2xl space-y-2">
            @if(session('status'))
                <div class="text-amber-300">{{ session('status') }}</div>
            @endif

            @if(session('error'))
                <div class="text-red-400">{{ session('error') }}</div>
            @endif

            @if($errors->any())
                <div class="text-red-400">{{ $errors->first() }}</div>
            @endif

            <!-- Step 1: Enter Server IP (198.244.209.74) -->
            <form x-show="step === 1" @submit.prevent="proceedToPassword()" class="flex items-center gap-2 pt-1">
                <span class="text-slate-300 shrink-0">ssh host/ip:</span>
                <input x-ref="ipInput"
                    type="text"
                    x-model="hostIp"
                    required
                    autofocus
                    autocomplete="off"
                    autocorrect="off"
                    autocapitalize="off"
                    spellcheck="false"
                    aria-label="Server IP address"
                    class="flex-1 min-w-0 bg-transparent border-0 text-white caret-emerald-400 font-mono text-xs sm:text-[13px] focus:outline-none focus:ring-0 p-0">
            </form>

            <!-- Step 2: After IP entered, prompt for root password -->
            <div x-show="step === 2" x-cloak class="space-y-1.5 pt-1">
                <div class="text-slate-400 flex items-center gap-3">
                    <span>ssh root@<span class="text-emerald-300" x-text="hostIp"></span></span>
                    <button type="button" @click.stop="resetIp()"
                        class="text-[10px] text-slate-500 hover:text-amber-300 underline cursor-pointer">
                        [change ip]
                    </button>
                </div>

                <form method="POST" action="{{ route('node.authenticate') }}" class="flex items-center gap-2">
                    @csrf
                    <input type="hidden" name="host_ip" :value="hostIp">
                    <label for="node_password" class="text-slate-200 shrink-0">
                        root@<span x-text="hostIp"></span>'s password:
                    </label>
                    <input id="node_password"
                        x-ref="pwInput"
                        type="password"
                        name="password"
                        required
                        autocomplete="off"
                        aria-label="Server root password"
                        class="flex-1 min-w-0 bg-transparent border-0 text-white caret-emerald-400 font-mono text-xs sm:text-[13px] focus:outline-none focus:ring-0 p-0">
                </form>
            </div>
        </div>
    </main>
</body>
</html>
