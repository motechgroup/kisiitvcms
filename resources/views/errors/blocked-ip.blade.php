<!DOCTYPE html>
<html lang="en" class="h-full bg-slate-950">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>403 Access Blocked — Kisii TV Security Firewall</title>
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-full bg-slate-950 text-white flex items-center justify-center p-4 antialiased">
    <div class="max-w-md w-full bg-slate-900 border-2 border-red-500/50 rounded-3xl p-8 text-center space-y-4 shadow-2xl">
        <div class="w-16 h-16 mx-auto rounded-2xl bg-red-500/15 border border-red-500/40 flex items-center justify-center text-red-400">
            <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
            </svg>
        </div>
        <span class="inline-block px-3 py-0.5 rounded-full bg-red-500/20 text-red-300 text-[10px] font-black uppercase tracking-widest">
            HTTP 403 &bull; Security Firewall
        </span>
        <h1 class="text-xl font-black text-white">Access Denied</h1>
        <p class="text-xs text-slate-300 leading-relaxed">
            {{ $message ?? 'Your request was blocked by the Kisii TV Security Firewall due to suspicious activity.' }}
        </p>
        <div class="pt-2 border-t border-slate-800 text-[11px] font-mono text-slate-500">
            Client IP: {{ request()->ip() }}
        </div>
    </div>
</body>
</html>
