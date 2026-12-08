<!DOCTYPE html>
<html lang="en" class="h-full bg-[#020617]">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>tty — access denied</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="h-full bg-[#020617] text-red-400 font-mono antialiased flex flex-col">
    <header class="px-4 py-2 bg-[#0b1120] border-b border-slate-800 flex items-center justify-between text-[11px] shrink-0">
        <div class="flex items-center gap-2">
            <span class="w-2.5 h-2.5 rounded-full bg-red-500 inline-block"></span>
            <span class="w-2.5 h-2.5 rounded-full bg-amber-400 inline-block"></span>
            <span class="w-2.5 h-2.5 rounded-full bg-emerald-500 inline-block"></span>
            <span class="text-slate-300 font-bold ml-1">ssh — remote node</span>
        </div>
        <span class="text-red-400 font-bold">CONNECTION CLOSED</span>
    </header>

    <main class="flex-1 p-5 sm:p-8 text-xs sm:text-[13px] leading-relaxed space-y-1.5">
        <div class="text-red-400">kex_exchange_identification: Connection closed by remote host</div>
        <div class="text-slate-300">Access denied: you are not authorized to access this server.</div>
    </main>
</body>
</html>
