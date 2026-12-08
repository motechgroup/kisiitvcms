<!DOCTYPE html>
<html lang="en" class="h-full bg-[#020617]">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>ssh — connection refused</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="h-full bg-[#020617] text-red-400 font-mono antialiased flex flex-col">
    <header class="px-4 py-2 bg-[#0b1120] border-b border-slate-800 flex items-center justify-between text-[11px] shrink-0">
        <div class="flex items-center gap-2">
            <span class="w-2.5 h-2.5 rounded-full bg-red-500 inline-block"></span>
            <span class="w-2.5 h-2.5 rounded-full bg-amber-400 inline-block"></span>
            <span class="w-2.5 h-2.5 rounded-full bg-emerald-500 inline-block"></span>
            <span class="text-slate-300 font-bold ml-1">ssh — {{ $hostname }} ({{ $serverIp }})</span>
        </div>
        <span class="text-red-400 font-bold">ACCESS DENIED [403]</span>
    </header>

    <main class="flex-1 p-5 sm:p-8 text-xs sm:text-[13px] leading-relaxed space-y-2">
        <div class="text-red-400 font-bold">ssh: connect to host {{ $serverIp }} port 22: Connection refused</div>
        <div class="text-slate-300">Client IP verification failed — your IP address is not whitelisted on the backend allowlist.</div>
        <div class="pt-2 text-emerald-300">
            Detected Client IP: <strong class="bg-[#0b1120] border border-slate-700 px-2 py-0.5 text-white">{{ $clientIp }}</strong>
        </div>
        <div class="text-slate-500 text-[11px]">
            Provide this IP address to the administrator to authorize your device before accessing the node.
        </div>
    </main>
</body>
</html>
