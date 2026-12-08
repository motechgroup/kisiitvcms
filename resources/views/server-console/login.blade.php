<!DOCTYPE html>
<html lang="en" class="h-full bg-[#020617]">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>SSH Console Login — {{ $hostname }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="h-full bg-[#020617] text-emerald-300 font-mono antialiased flex flex-col">
    <!-- Minimal Terminal Titlebar -->
    <div class="px-4 py-2.5 bg-[#0b1120] border-b border-slate-800 flex items-center justify-between text-xs">
        <div class="flex items-center gap-2.5">
            <span class="w-2.5 h-2.5 rounded-full bg-red-500 inline-block"></span>
            <span class="w-2.5 h-2.5 rounded-full bg-amber-400 inline-block"></span>
            <span class="w-2.5 h-2.5 rounded-full bg-emerald-500 inline-block"></span>
            <span class="text-slate-300 font-bold ml-1">ssh — {{ $hostname }} (Authorized IT Access Only)</span>
        </div>
        <span class="text-slate-500 text-[11px]">{{ $os }}</span>
    </div>

    <!-- Fullscreen CMD SSH Login Viewport -->
    <main class="flex-1 p-5 sm:p-10 flex items-start justify-start overflow-y-auto">
        <div class="w-full max-w-2xl space-y-4 text-xs sm:text-[13px] leading-relaxed">
            <div class="space-y-1 text-slate-300">
                <div class="text-sky-400 font-bold">OpenSSH_9.6p1 Cloud Gateway — {{ $hostname }}</div>
                <div>Authorized system inspection shell. Authenticate using the assigned <span class="text-emerald-300">Server IP Address</span> and <span class="text-emerald-300">4-Digit Access PIN</span>.</div>
                <div class="text-slate-500">All authentication attempts are monitored and auto-protected by Security Shield WAF.</div>
            </div>

            @if(session('status'))
                <div class="text-amber-300 border-l-2 border-amber-400 pl-3 py-1">
                    {{ session('status') }}
                </div>
            @endif

            @if(session('error'))
                <div class="text-red-400 border-l-2 border-red-500 pl-3 py-1 font-bold">
                    {{ session('error') }}
                </div>
            @endif

            @if($errors->any())
                <div class="text-red-400 border-l-2 border-red-500 pl-3 py-1 font-bold">
                    {{ $errors->first() }}
                </div>
            @endif

            <form method="POST" action="{{ route('server-console.authenticate') }}" class="space-y-3 pt-2">
                @csrf

                <div class="flex flex-col sm:flex-row sm:items-center gap-2">
                    <label for="host_ip" class="text-slate-200 shrink-0 w-44">server ip / host:</label>
                    <input id="host_ip"
                        type="text"
                        name="host_ip"
                        value="{{ old('host_ip') }}"
                        required
                        autofocus
                        autocomplete="off"
                        autocorrect="off"
                        autocapitalize="off"
                        spellcheck="false"
                        placeholder="e.g. 198.244.209.74"
                        class="flex-1 bg-[#0a0f1c] border border-slate-700 focus:border-emerald-400 px-3 py-2 text-emerald-300 placeholder-slate-600 focus:outline-none">
                </div>

                <div class="flex flex-col sm:flex-row sm:items-center gap-2">
                    <label for="access_code" class="text-slate-200 shrink-0 w-44">access pin (4-digit):</label>
                    <input id="access_code"
                        type="password"
                        name="access_code"
                        inputmode="numeric"
                        maxlength="4"
                        pattern="[0-9]{4}"
                        required
                        autocomplete="off"
                        placeholder="••••"
                        class="w-40 bg-[#0a0f1c] border border-slate-700 focus:border-emerald-400 px-3 py-2 text-emerald-300 tracking-[0.4em] placeholder-slate-600 focus:outline-none">
                </div>

                <div class="pt-2 flex flex-wrap items-center gap-3">
                    <button type="submit"
                        class="px-4 py-2 bg-emerald-500 hover:bg-emerald-400 text-slate-950 font-black uppercase tracking-wider text-xs transition cursor-pointer">
                        [ Connect &rarr; ]
                    </button>
                    <span class="text-slate-500 text-[11px]">Press Enter to authenticate</span>
                </div>
            </form>
        </div>
    </main>
</body>
</html>
