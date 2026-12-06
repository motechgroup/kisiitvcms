<!DOCTYPE html>
<html lang="en" class="h-full bg-slate-100">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>SOD Finance Report — {{ $liveStream->title }} | Kisii TV</title>
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>[x-cloak] { display: none !important; }</style>
</head>
<body class="min-h-full bg-slate-100 text-slate-900 antialiased">
@php
    $currency = $liveStream->sod_currency ?: 'KES';
@endphp

@if(! $isEnabled)
    <div class="min-h-screen flex items-center justify-center p-4 bg-slate-950 text-white">
        <div class="max-w-md w-full bg-slate-900 border border-slate-800 rounded-3xl p-8 text-center space-y-3 shadow-2xl">
            <img src="{{ asset('images/kisii-tv-logo.png') }}" alt="Kisii TV" class="h-10 mx-auto mb-2">
            <h1 class="text-xl font-black text-white">Report Link Disabled</h1>
            <p class="text-xs text-slate-400 leading-relaxed">
                This shared SOD finance report link is currently disabled by the administrator.
            </p>
        </div>
    </div>
@elseif(! $isAuthenticated)
    <div class="min-h-screen flex items-center justify-center p-4 bg-slate-950 text-white">
        <div class="max-w-md w-full bg-slate-900 border border-slate-800 rounded-3xl p-6 sm:p-8 shadow-2xl space-y-6">
            <div class="text-center space-y-2">
                <img src="{{ asset('images/kisii-tv-logo.png') }}" alt="Kisii TV" class="h-10 mx-auto mb-1">
                <span class="inline-block px-2.5 py-0.5 rounded-full bg-emerald-500/15 border border-emerald-500/30 text-emerald-300 text-[10px] font-black uppercase tracking-widest">
                    Partner Finance Report
                </span>
                <h1 class="text-xl font-black text-white leading-snug">{{ $liveStream->title }}</h1>
                <p class="text-xs text-slate-400">
                    Enter the <strong>4-digit authentication code</strong> shared by Kisii TV to view live SOD purchases and financial reports.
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

            <form method="POST" action="{{ route('sod-report.authenticate', $liveStream->report_share_token) }}" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-[11px] font-bold uppercase tracking-widest text-slate-400 text-center mb-2">
                        4-Digit Authentication Code
                    </label>
                    <input type="text" name="auth_code" inputmode="numeric" pattern="[0-9]{4}" maxlength="4"
                        autocomplete="one-time-code" autofocus required placeholder="• • • •"
                        class="w-full text-center text-3xl font-mono font-black tracking-[0.6em] bg-slate-950 border-2 border-slate-700 focus:border-emerald-400 rounded-2xl py-4 px-4 text-white focus:outline-none">
                </div>

                <button type="submit"
                    class="w-full py-3.5 rounded-2xl bg-emerald-500 hover:bg-emerald-400 text-slate-950 font-black uppercase tracking-wider text-xs sm:text-sm shadow-lg shadow-emerald-500/20 transition cursor-pointer">
                    View Finance Report &rarr;
                </button>
            </form>

            <div class="text-center text-[11px] text-slate-500">
                Read-only partner view &bull; No admin dashboard access required.
            </div>
        </div>
    </div>
@else
    <!-- Authenticated Partner Read-Only Finance & Purchases Dashboard -->
    <div class="min-h-screen flex flex-col">
        <!-- Top Brand Header -->
        <header class="bg-[#0a1c3d] text-white border-b-4 border-[#d9252a] shadow">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-4 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div class="flex items-center gap-3.5">
                    <img src="{{ asset('images/kisii-tv-logo.png') }}" alt="Kisii TV" class="h-10 w-auto shrink-0">
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="bg-amber-400 text-slate-950 text-[10px] font-black uppercase px-2 py-0.5 rounded">
                                SOD · {{ $currency }} {{ number_format((float) $liveStream->sod_price, 0) }}
                            </span>
                            <span class="text-[10px] font-bold uppercase tracking-widest text-emerald-300">
                                Live Partner Finance Report
                            </span>
                        </div>
                        <h1 class="text-lg sm:text-xl font-black text-white mt-0.5">{{ $liveStream->title }}</h1>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2 shrink-0">
                    <a href="{{ route('sod-report.export', $liveStream->report_share_token) }}"
                        class="px-4 py-2 rounded-lg bg-emerald-500 hover:bg-emerald-400 text-slate-950 text-xs font-black uppercase tracking-wider transition">
                        Export CSV &darr;
                    </a>
                    <form method="POST" action="{{ route('sod-report.lock', $liveStream->report_share_token) }}">
                        @csrf
                        <button type="submit"
                            class="px-3.5 py-2 rounded-lg bg-white/10 hover:bg-red-600 text-white text-xs font-bold uppercase tracking-wider transition cursor-pointer">
                            Lock Report
                        </button>
                    </form>
                </div>
            </div>
        </header>

        <main class="flex-1 max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-8 space-y-6">
            <!-- KPI Cards -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
                <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-2xs">
                    <span class="text-[10px] font-bold uppercase text-slate-400 block">Gross Paid Revenue</span>
                    <span class="text-xl font-black text-emerald-600 mt-1 block font-mono">
                        {{ $currency }} {{ number_format($grossPaidRevenue, 2) }}
                    </span>
                    <span class="text-[11px] text-slate-500 mt-0.5 block">{{ $paidPasses->count() }} paid pass{{ $paidPasses->count() === 1 ? '' : 'es' }}</span>
                </div>

                <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-2xs">
                    <span class="text-[10px] font-bold uppercase text-slate-400 block">Active Subscribers</span>
                    <span class="text-xl font-black text-[#1b52bc] mt-1 block font-mono">{{ $activeSubscribersCount }}</span>
                    <span class="text-[11px] text-slate-500 mt-0.5 block">Currently authorized</span>
                </div>

                <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-2xs">
                    <span class="text-[10px] font-bold uppercase text-slate-400 block">Pending Payments</span>
                    <span class="text-xl font-black text-amber-600 mt-1 block font-mono">
                        {{ $currency }} {{ number_format($pendingAmount, 2) }}
                    </span>
                    <span class="text-[11px] text-slate-500 mt-0.5 block">{{ $pendingPasses->count() }} awaiting payment</span>
                </div>

                <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-2xs">
                    <span class="text-[10px] font-bold uppercase text-slate-400 block">Revoked Access</span>
                    <span class="text-xl font-black text-red-600 mt-1 block font-mono">{{ $revokedPasses->count() }}</span>
                    <span class="text-[11px] text-slate-500 mt-0.5 block">{{ $currency }} {{ number_format($revokedAmount, 2) }}</span>
                </div>

                <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-2xs">
                    <span class="text-[10px] font-bold uppercase text-slate-400 block">Conversion Rate</span>
                    <span class="text-xl font-black text-slate-900 mt-1 block font-mono">{{ $conversionRate }}%</span>
                    <span class="text-[11px] text-slate-500 mt-0.5 block">{{ $paidPasses->count() }} of {{ $totalAttempts }} orders</span>
                </div>
            </div>

            <!-- Gateway Breakdown & Daily Revenue -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <div class="bg-white border border-slate-200 rounded-xl shadow-2xs overflow-hidden">
                    <div class="px-5 py-3.5 bg-slate-50 border-b border-slate-200">
                        <h2 class="text-xs font-black uppercase tracking-wider text-slate-800">Revenue by Payment Gateway</h2>
                    </div>
                    @if($gatewayBreakdown->isEmpty())
                        <div class="p-6 text-center text-xs text-slate-400">No transactions yet.</div>
                    @else
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-slate-200 text-xs">
                                <thead class="bg-slate-50 text-[10px] font-bold uppercase text-slate-500">
                                    <tr>
                                        <th class="px-4 py-2.5 text-left">Gateway</th>
                                        <th class="px-4 py-2.5 text-right">Paid</th>
                                        <th class="px-4 py-2.5 text-right">Pending</th>
                                        <th class="px-4 py-2.5 text-right">Paid Revenue</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    @foreach($gatewayBreakdown as $row)
                                        <tr>
                                            <td class="px-4 py-2.5 font-bold text-slate-900">{{ $row['gateway'] }}</td>
                                            <td class="px-4 py-2.5 text-right font-mono text-emerald-700 font-bold">{{ $row['paid_count'] }}</td>
                                            <td class="px-4 py-2.5 text-right font-mono text-amber-600">{{ $row['pending_count'] }}</td>
                                            <td class="px-4 py-2.5 text-right font-mono font-black text-slate-900">
                                                {{ $currency }} {{ number_format($row['paid_revenue'], 2) }}
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>

                <div class="bg-white border border-slate-200 rounded-xl shadow-2xs overflow-hidden">
                    <div class="px-5 py-3.5 bg-slate-50 border-b border-slate-200">
                        <h2 class="text-xs font-black uppercase tracking-wider text-slate-800">Daily Revenue Breakdown</h2>
                    </div>
                    @if($dailyRevenue->isEmpty())
                        <div class="p-6 text-center text-xs text-slate-400">No paid revenue recorded yet.</div>
                    @else
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-slate-200 text-xs">
                                <thead class="bg-slate-50 text-[10px] font-bold uppercase text-slate-500">
                                    <tr>
                                        <th class="px-4 py-2.5 text-left">Date</th>
                                        <th class="px-4 py-2.5 text-right">Paid Passes</th>
                                        <th class="px-4 py-2.5 text-right">Revenue</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    @foreach($dailyRevenue as $day)
                                        <tr>
                                            <td class="px-4 py-2.5 font-mono font-bold text-slate-800">{{ $day['date'] }}</td>
                                            <td class="px-4 py-2.5 text-right font-mono text-slate-700">{{ $day['passes_count'] }}</td>
                                            <td class="px-4 py-2.5 text-right font-mono font-black text-emerald-700">
                                                {{ $currency }} {{ number_format($day['revenue'], 2) }}
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </div>

            <!-- Purchases Ledger -->
            <div class="bg-white border border-slate-200 rounded-xl shadow-2xs overflow-hidden">
                <div class="px-5 py-4 bg-slate-50 border-b border-slate-200 flex flex-col md:flex-row md:items-center justify-between gap-3">
                    <div class="flex flex-wrap items-center gap-1.5">
                        @foreach(['all' => 'All', 'paid' => 'Paid', 'pending' => 'Pending', 'revoked' => 'Revoked', 'expired' => 'Expired'] as $key => $label)
                            <a href="{{ route('sod-report.show', array_filter(['token' => $liveStream->report_share_token, 'status' => $key, 'search' => $search])) }}"
                                class="px-3 py-1.5 rounded-lg text-[11px] font-bold transition {{ $statusFilter === $key ? 'bg-[#0a1c3d] text-white' : 'bg-white border border-slate-200 text-slate-600 hover:border-slate-400' }}">
                                {{ $label }}
                            </a>
                        @endforeach
                    </div>

                    <form method="GET" action="{{ route('sod-report.show', $liveStream->report_share_token) }}" class="flex items-center gap-2">
                        <input type="hidden" name="status" value="{{ $statusFilter }}">
                        <input type="text" name="search" value="{{ $search }}" placeholder="Search buyer, phone, ref..."
                            class="border border-slate-300 rounded-lg px-3 py-1.5 text-xs w-56 bg-white focus:outline-none focus:border-[#1b52bc]">
                        <button type="submit" class="px-3.5 py-1.5 bg-[#0a1c3d] text-white text-xs font-bold uppercase rounded-lg cursor-pointer">
                            Search
                        </button>
                    </form>
                </div>

                @if($passes->isEmpty())
                    <div class="p-10 text-center text-xs text-slate-500">No SOD purchases match this filter yet.</div>
                @else
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-200 text-xs">
                            <thead class="bg-slate-50 text-[10px] font-bold uppercase tracking-wider text-slate-500">
                                <tr>
                                    <th class="px-4 py-2.5 text-left">Order / Receipt</th>
                                    <th class="px-4 py-2.5 text-left">Subscriber</th>
                                    <th class="px-4 py-2.5 text-left">Gateway</th>
                                    <th class="px-4 py-2.5 text-right">Amount</th>
                                    <th class="px-4 py-2.5 text-left">Status</th>
                                    <th class="px-4 py-2.5 text-left">Paid At (EAT)</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach($passes as $pass)
                                    <tr class="hover:bg-slate-50">
                                        <td class="px-4 py-3 font-mono">
                                            <div class="font-bold text-slate-900">{{ $pass->order_reference }}</div>
                                            @if($pass->external_reference)
                                                <div class="text-[10px] text-emerald-700 font-semibold">{{ $pass->external_reference }}</div>
                                            @endif
                                        </td>
                                        <td class="px-4 py-3">
                                            <div class="font-bold text-slate-900">{{ $pass->buyer_name ?: 'SOD Viewer' }}</div>
                                            <div class="text-[11px] text-slate-500">
                                                {{ collect([$pass->buyer_phone, $pass->buyer_email])->filter()->implode(' · ') ?: '—' }}
                                            </div>
                                        </td>
                                        <td class="px-4 py-3 uppercase font-bold text-slate-700">
                                            {{ $pass->gateway_code ?: 'DIRECT' }}
                                        </td>
                                        <td class="px-4 py-3 text-right font-mono font-black text-slate-900">
                                            {{ $pass->currency ?: $currency }} {{ number_format((float) $pass->amount, 2) }}
                                        </td>
                                        <td class="px-4 py-3">
                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-black uppercase
                                                {{ match ($pass->status) {
                                                    'paid' => 'bg-emerald-100 text-emerald-800',
                                                    'pending' => 'bg-amber-100 text-amber-800',
                                                    default => 'bg-red-100 text-red-700',
                                                } }}">
                                                {{ $pass->status }}
                                            </span>
                                        </td>
                                        <td class="px-4 py-3 font-mono text-[11px] text-slate-600 whitespace-nowrap">
                                            {{ $pass->paid_at ? $pass->paid_at->timezone('Africa/Nairobi')->format('M j, Y g:i A') : '—' }}
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <div class="p-4 border-t border-slate-100">{{ $passes->links() }}</div>
                @endif
            </div>
        </main>
    </div>
@endif
</body>
</html>
