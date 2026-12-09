<!DOCTYPE html>
<html lang="en" class="h-full bg-[#f7f7f7]">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#141414">
    <title>SOD Sales &amp; Finance Report — {{ $liveStream->title }} | Kisii TV</title>
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Instrument+Sans:ital,wght@0,400..700;1,400..700&family=Playfair+Display:ital,wght@0,600;0,700;0,900;1,600&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>[x-cloak] { display: none !important; }</style>
</head>
<body class="min-h-full bg-[#f7f7f7] text-[#141414] font-sans antialiased">
@php
    $currency = $liveStream->sod_currency ?: 'KES';
@endphp

@if(! $isEnabled)
    <div class="min-h-screen flex items-center justify-center p-4 sm:p-6 bg-[#f7f7f7] text-[#141414]">
        <div class="max-w-md w-full bg-white border border-neutral-200 border-t-4 border-t-[#141414] p-8 sm:p-10 text-center space-y-5">
            <div class="flex items-center justify-center gap-2.5">
                <img src="{{ asset('images/kisii-tv-logo.png') }}" alt="Kisii TV" class="h-9 w-auto object-contain">
                <span class="text-lg font-black font-headline tracking-tight text-[#141414]">
                    KISII<span class="text-[#fa9000]">TV</span>
                </span>
            </div>
            <div class="border-t border-neutral-200 pt-5 space-y-2">
                <span class="block text-[10px] font-bold uppercase tracking-[0.16em] text-[#92400e]">
                    Partner Portal Unavailable
                </span>
                <h1 class="text-xl font-black text-[#141414] tracking-tight">Report Link Disabled</h1>
                <p class="text-xs text-neutral-600 leading-relaxed">
                    This shared SOD sales &amp; finance report link is currently disabled by the administrator.
                </p>
            </div>
        </div>
    </div>
@elseif(! $isAuthenticated)
    <div class="min-h-screen flex items-center justify-center p-4 sm:p-6 bg-[#f7f7f7] text-[#141414]">
        <div class="max-w-md w-full bg-white border border-neutral-200 border-t-4 border-t-[#fa9000] p-6 sm:p-8 space-y-6">
            <div class="text-center space-y-3">
                <div class="flex items-center justify-center gap-2.5">
                    <img src="{{ asset('images/kisii-tv-logo.png') }}" alt="Kisii TV" class="h-9 w-auto object-contain">
                    <span class="text-lg font-black font-headline tracking-tight text-[#141414]">
                        KISII<span class="text-[#fa9000]">TV</span>
                    </span>
                </div>

                <div class="border-t border-neutral-200 pt-4 space-y-2">
                    <span class="inline-block px-2.5 py-1 bg-[#f7f7f7] border border-neutral-200 text-[#92400e] text-[10px] font-bold uppercase tracking-[0.16em]">
                        Partner Sales &amp; Finance Report
                    </span>
                    <h1 class="text-xl font-black text-[#141414] tracking-tight leading-snug">{{ $liveStream->title }}</h1>
                    <p class="text-xs text-neutral-600 leading-relaxed">
                        Enter the <strong class="text-[#141414]">4-digit authentication code</strong> shared by Kisii TV to unlock live SOD purchases, sales analytics, and CSV export.
                    </p>
                </div>
            </div>

            @if($isLockedToOtherDevice)
                <div class="p-4 bg-red-50 border border-red-200 border-l-4 border-l-[#d9252a] text-[#141414] text-xs space-y-1 text-left">
                    <div class="font-black uppercase tracking-wider text-[#d9252a]">Locked to Original Device</div>
                    <p class="text-neutral-700 leading-relaxed">
                        This shared report link has already been activated on another device. The same 4-digit code cannot be used on a new device.
                    </p>
                </div>
            @endif

            @if(session('error'))
                <div class="p-3.5 bg-red-50 border border-red-200 border-l-4 border-l-[#d9252a] text-red-900 text-xs font-semibold text-center">
                    {{ session('error') }}
                </div>
            @endif

            @if(session('success'))
                <div class="p-3.5 bg-emerald-50 border border-emerald-200 border-l-4 border-l-emerald-600 text-emerald-900 text-xs font-semibold text-center">
                    {{ session('success') }}
                </div>
            @endif

            @if($errors->any())
                <div class="p-3.5 bg-red-50 border border-red-200 border-l-4 border-l-[#d9252a] text-red-900 text-xs font-semibold text-center">
                    {{ $errors->first() }}
                </div>
            @endif

            <form method="POST" action="{{ route('sod-report.authenticate', $liveStream->report_share_token) }}" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-[11px] font-bold uppercase tracking-[0.14em] text-neutral-500 text-center mb-2">
                        4-Digit Authentication Code
                    </label>
                    <input type="text" name="auth_code" inputmode="numeric" pattern="[0-9]{4}" maxlength="4"
                        autocomplete="one-time-code" autofocus required placeholder="• • • •"
                        class="w-full text-center text-3xl font-mono font-black tracking-[0.55em] bg-[#f7f7f7] border border-neutral-300 focus:bg-white focus:border-[#141414] py-4 px-4 text-[#141414] placeholder-neutral-400 focus:outline-none transition">
                </div>

                <button type="submit"
                    class="w-full py-3.5 bg-[#141414] hover:bg-[#fa9000] text-white hover:text-[#141414] font-bold uppercase tracking-[0.14em] text-xs transition cursor-pointer">
                    Unlock Sales &amp; Finance Report &rarr;
                </button>
            </form>

            <div class="border-t border-neutral-200 pt-4 text-center text-[11px] text-neutral-500 leading-relaxed">
                Single-device protected &bull; Read-only partner access &bull; No admin login required.
            </div>
        </div>
    </div>
@else
    <!-- Authenticated Partner Read-Only Sales, Purchases & Finance Dashboard -->
    <div class="min-h-screen flex flex-col bg-[#f7f7f7]">
        <!-- Top Corporate Header -->
        <header class="bg-white text-[#141414] border-t-2 border-t-[#fa9000] border-b border-neutral-200">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-4 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                <div class="flex items-center gap-4 min-w-0">
                    <div class="flex items-center gap-2 shrink-0 pr-4 border-r border-neutral-200">
                        <img src="{{ asset('images/kisii-tv-logo.png') }}" alt="Kisii TV" class="h-8 sm:h-9 w-auto object-contain shrink-0">
                        <span class="hidden sm:inline text-base font-black font-headline tracking-tight text-[#141414]">
                            KISII<span class="text-[#fa9000]">TV</span>
                        </span>
                    </div>
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2 text-[10px] font-bold uppercase tracking-[0.14em] text-neutral-500">
                            <span class="text-[#92400e]">Partner Sales &amp; Finance Report</span>
                            <span>&bull;</span>
                            <span>{{ strtoupper($liveStream->platformLabel()) }} &bull; {{ strtoupper($liveStream->status) }}</span>
                        </div>
                        <h1 class="text-lg sm:text-xl font-black text-[#141414] tracking-tight mt-0.5 truncate">{{ $liveStream->title }}</h1>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2 shrink-0">
                    <a href="{{ route('sod-report.export', $liveStream->report_share_token) }}"
                        class="px-4 py-2.5 bg-[#141414] hover:bg-[#fa9000] text-white hover:text-[#141414] text-[11px] font-bold uppercase tracking-[0.12em] transition">
                        Export Full CSV &darr;
                    </a>
                    <form method="POST" action="{{ route('sod-report.lock', $liveStream->report_share_token) }}">
                        @csrf
                        <button type="submit"
                            class="px-4 py-2.5 bg-white border border-neutral-300 hover:border-[#d9252a] hover:text-[#d9252a] text-[#141414] text-[11px] font-bold uppercase tracking-[0.12em] transition cursor-pointer">
                            Lock View
                        </button>
                    </form>
                </div>
            </div>
        </header>

        <main class="flex-1 max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-8 space-y-6">
            <!-- Stream & Broadcast Context Bar -->
            <div class="bg-white border border-neutral-200 border-t-2 border-t-[#141414] grid grid-cols-2 lg:grid-cols-4 divide-y sm:divide-y-0 sm:divide-x divide-neutral-200 text-xs">
                <div class="p-4">
                    <span class="text-[10px] font-bold uppercase tracking-[0.12em] text-neutral-500 block">Stream Status</span>
                    <span class="font-bold text-[#141414] uppercase mt-1 block">
                        {{ $liveStream->status }} {{ $liveStream->is_active ? '(Active)' : '(Inactive)' }}
                    </span>
                </div>
                <div class="p-4">
                    <span class="text-[10px] font-bold uppercase tracking-[0.12em] text-neutral-500 block">Pass Price</span>
                    <span class="font-mono font-black text-emerald-700 mt-1 block">
                        {{ $currency }} {{ number_format((float) $liveStream->sod_price, 2) }}
                    </span>
                </div>
                <div class="p-4">
                    <span class="text-[10px] font-bold uppercase tracking-[0.12em] text-neutral-500 block">Stream Views Recorded</span>
                    <span class="font-mono font-black text-[#141414] mt-1 block">
                        {{ number_format((int) $liveStream->viewer_count) }}
                    </span>
                </div>
                <div class="p-4">
                    <span class="text-[10px] font-bold uppercase tracking-[0.12em] text-neutral-500 block">Schedule / Started (EAT)</span>
                    <span class="font-semibold text-[#141414] mt-1 block">
                        {{ ($liveStream->started_at ?? $liveStream->scheduled_at)?->timezone('Africa/Nairobi')->format('M j, Y · g:i A') ?? 'On Demand' }}
                    </span>
                </div>
            </div>

            <!-- Financial & Sales KPI Cards -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-4">
                <div class="bg-white p-4 border border-neutral-200 border-t-2 border-t-emerald-600">
                    <span class="text-[10px] font-bold uppercase tracking-[0.12em] text-neutral-500 block">Gross Paid Revenue</span>
                    <span class="text-xl font-black text-emerald-700 mt-1.5 block font-mono">
                        {{ $currency }} {{ number_format($grossPaidRevenue, 2) }}
                    </span>
                    <span class="text-[11px] text-neutral-500 mt-1 block">{{ $paidPasses->count() }} paid pass{{ $paidPasses->count() === 1 ? '' : 'es' }}</span>
                </div>

                <div class="bg-white p-4 border border-neutral-200 border-t-2 border-t-[#141414]">
                    <span class="text-[10px] font-bold uppercase tracking-[0.12em] text-neutral-500 block">Avg. Order Value</span>
                    <span class="text-xl font-black text-[#141414] mt-1.5 block font-mono">
                        {{ $currency }} {{ number_format($averageOrderValue, 2) }}
                    </span>
                    <span class="text-[11px] text-neutral-500 mt-1 block">Per paid pass</span>
                </div>

                <div class="bg-white p-4 border border-neutral-200 border-t-2 border-t-[#fa9000]">
                    <span class="text-[10px] font-bold uppercase tracking-[0.12em] text-neutral-500 block">Active Subscribers</span>
                    <span class="text-xl font-black text-[#141414] mt-1.5 block font-mono">{{ $activeSubscribersCount }}</span>
                    <span class="text-[11px] text-neutral-500 mt-1 block">{{ $deviceBoundCount }} bound &bull; {{ $watchedCount }} watched</span>
                </div>

                <div class="bg-white p-4 border border-neutral-200 border-t-2 border-t-amber-500">
                    <span class="text-[10px] font-bold uppercase tracking-[0.12em] text-neutral-500 block">Pending Payments</span>
                    <span class="text-xl font-black text-amber-700 mt-1.5 block font-mono">
                        {{ $currency }} {{ number_format($pendingAmount, 2) }}
                    </span>
                    <span class="text-[11px] text-neutral-500 mt-1 block">{{ $pendingPasses->count() }} awaiting payment</span>
                </div>

                <div class="bg-white p-4 border border-neutral-200 border-t-2 border-t-[#d9252a]">
                    <span class="text-[10px] font-bold uppercase tracking-[0.12em] text-neutral-500 block">Revoked Access</span>
                    <span class="text-xl font-black text-[#d9252a] mt-1.5 block font-mono">{{ $revokedPasses->count() }}</span>
                    <span class="text-[11px] text-neutral-500 mt-1 block">{{ $currency }} {{ number_format($revokedAmount, 2) }}</span>
                </div>

                <div class="bg-white p-4 border border-neutral-200 border-t-2 border-t-[#141414]">
                    <span class="text-[10px] font-bold uppercase tracking-[0.12em] text-neutral-500 block">Conversion Rate</span>
                    <span class="text-xl font-black text-[#141414] mt-1.5 block font-mono">{{ $conversionRate }}%</span>
                    <span class="text-[11px] text-neutral-500 mt-1 block">{{ $paidPasses->count() }} of {{ $totalAttempts }} orders</span>
                </div>
            </div>

            <!-- Gateway Breakdown & Daily Revenue -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <div class="bg-white border border-neutral-200 border-t-2 border-t-[#141414] overflow-hidden">
                    <div class="px-5 py-3.5 bg-[#f7f7f7] border-b border-neutral-200 flex items-center justify-between">
                        <h2 class="text-xs font-bold uppercase tracking-[0.12em] text-[#141414]">Sales by Payment Gateway</h2>
                        <span class="text-[10px] font-semibold uppercase tracking-[0.12em] text-neutral-500">Breakdown</span>
                    </div>
                    @if($gatewayBreakdown->isEmpty())
                        <div class="p-8 text-center text-xs text-neutral-500">No transactions yet.</div>
                    @else
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-neutral-200 text-xs">
                                <thead class="bg-white text-[10px] font-bold uppercase tracking-[0.1em] text-neutral-500 border-b border-neutral-200">
                                    <tr>
                                        <th class="px-4 py-3 text-left">Gateway</th>
                                        <th class="px-4 py-3 text-right">Paid</th>
                                        <th class="px-4 py-3 text-right">Pending</th>
                                        <th class="px-4 py-3 text-right">Share</th>
                                        <th class="px-4 py-3 text-right">Paid Revenue</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-neutral-200">
                                    @foreach($gatewayBreakdown as $row)
                                        <tr class="hover:bg-[#f7f7f7]/70">
                                            <td class="px-4 py-3 font-bold text-[#141414]">{{ $row['gateway'] }}</td>
                                            <td class="px-4 py-3 text-right font-mono text-emerald-700 font-bold">{{ $row['paid_count'] }}</td>
                                            <td class="px-4 py-3 text-right font-mono text-amber-700">{{ $row['pending_count'] }}</td>
                                            <td class="px-4 py-3 text-right font-mono text-neutral-600">{{ $row['share_percent'] }}%</td>
                                            <td class="px-4 py-3 text-right font-mono font-black text-[#141414]">
                                                {{ $currency }} {{ number_format($row['paid_revenue'], 2) }}
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>

                <div class="bg-white border border-neutral-200 border-t-2 border-t-[#141414] overflow-hidden">
                    <div class="px-5 py-3.5 bg-[#f7f7f7] border-b border-neutral-200 flex items-center justify-between">
                        <h2 class="text-xs font-bold uppercase tracking-[0.12em] text-[#141414]">Daily Revenue Breakdown (EAT)</h2>
                        <span class="text-[10px] font-semibold uppercase tracking-[0.12em] text-neutral-500">By Date</span>
                    </div>
                    @if($dailyRevenue->isEmpty())
                        <div class="p-8 text-center text-xs text-neutral-500">No paid revenue recorded yet.</div>
                    @else
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-neutral-200 text-xs">
                                <thead class="bg-white text-[10px] font-bold uppercase tracking-[0.1em] text-neutral-500 border-b border-neutral-200">
                                    <tr>
                                        <th class="px-4 py-3 text-left">Date</th>
                                        <th class="px-4 py-3 text-right">Paid Passes</th>
                                        <th class="px-4 py-3 text-right">Revenue</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-neutral-200">
                                    @foreach($dailyRevenue as $day)
                                        <tr class="hover:bg-[#f7f7f7]/70">
                                            <td class="px-4 py-3 font-mono font-bold text-[#141414]">{{ $day['date'] }}</td>
                                            <td class="px-4 py-3 text-right font-mono text-neutral-700">{{ $day['passes_count'] }}</td>
                                            <td class="px-4 py-3 text-right font-mono font-black text-emerald-700">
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

            <!-- Detailed Purchases & Sales Ledger -->
            <div class="bg-white border border-neutral-200 border-t-2 border-t-[#fa9000] overflow-hidden">
                <div class="px-5 py-4 bg-[#f7f7f7] border-b border-neutral-200 flex flex-col md:flex-row md:items-center justify-between gap-3">
                    <div class="flex flex-wrap items-center gap-1.5">
                        @foreach(['all' => 'All', 'paid' => 'Paid', 'pending' => 'Pending', 'revoked' => 'Revoked', 'expired' => 'Expired'] as $key => $label)
                            <a href="{{ route('sod-report.show', array_filter(['token' => $liveStream->report_share_token, 'status' => $key, 'search' => $search])) }}"
                                class="px-3 py-1.5 text-[11px] font-bold uppercase tracking-wider transition {{ $statusFilter === $key ? 'bg-[#141414] text-white' : 'bg-white border border-neutral-300 text-neutral-700 hover:border-[#141414] hover:text-[#141414]' }}">
                                {{ $label }}
                            </a>
                        @endforeach
                    </div>

                    <form method="GET" action="{{ route('sod-report.show', $liveStream->report_share_token) }}" class="flex items-center gap-2">
                        <input type="hidden" name="status" value="{{ $statusFilter }}">
                        <input type="text" name="search" value="{{ $search }}" placeholder="Search buyer, phone, receipt..."
                            class="border border-neutral-300 px-3 py-1.5 text-xs w-56 bg-white text-[#141414] placeholder-neutral-400 focus:outline-none focus:border-[#141414]">
                        <button type="submit" class="px-4 py-1.5 bg-[#141414] hover:bg-[#fa9000] text-white hover:text-[#141414] text-[11px] font-bold uppercase tracking-[0.12em] transition cursor-pointer">
                            Search
                        </button>
                    </form>
                </div>

                @if($passes->isEmpty())
                    <div class="p-10 text-center text-xs text-neutral-500">No SOD purchases match this filter yet.</div>
                @else
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-neutral-200 text-xs">
                            <thead class="bg-white text-[10px] font-bold uppercase tracking-[0.12em] text-neutral-500 border-b border-neutral-200">
                                <tr>
                                    <th class="px-4 py-3 text-left">Order / Receipt</th>
                                    <th class="px-4 py-3 text-left">Subscriber</th>
                                    <th class="px-4 py-3 text-left">Gateway</th>
                                    <th class="px-4 py-3 text-right">Amount</th>
                                    <th class="px-4 py-3 text-left">Status &amp; Device</th>
                                    <th class="px-4 py-3 text-left">Paid / Watched (EAT)</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-neutral-200">
                                @foreach($passes as $pass)
                                    <tr class="hover:bg-[#f7f7f7]/70">
                                        <td class="px-4 py-3.5 font-mono">
                                            <div class="font-bold text-[#141414]">{{ $pass->order_reference }}</div>
                                            @if($pass->external_reference)
                                                <div class="text-[10px] text-emerald-700 font-semibold mt-0.5">{{ $pass->external_reference }}</div>
                                            @endif
                                        </td>
                                        <td class="px-4 py-3.5">
                                            <div class="font-bold text-[#141414]">{{ $pass->buyer_name ?: 'SOD Viewer' }}</div>
                                            <div class="text-[11px] text-neutral-500 mt-0.5">
                                                {{ collect([$pass->buyer_phone, $pass->buyer_email])->filter()->implode(' · ') ?: '—' }}
                                            </div>
                                        </td>
                                        <td class="px-4 py-3.5 uppercase font-bold text-neutral-700">
                                            {{ $pass->gateway_code ?: 'DIRECT' }}
                                        </td>
                                        <td class="px-4 py-3.5 text-right font-mono font-black text-[#141414]">
                                            {{ $pass->currency ?: $currency }} {{ number_format((float) $pass->amount, 2) }}
                                        </td>
                                        <td class="px-4 py-3.5 space-y-1">
                                            <span class="inline-block px-2 py-0.5 text-[10px] font-bold uppercase tracking-wider
                                                {{ match ($pass->status) {
                                                    'paid' => 'bg-emerald-50 border border-emerald-200 text-emerald-800',
                                                    'pending' => 'bg-amber-50 border border-amber-200 text-amber-800',
                                                    default => 'bg-red-50 border border-red-200 text-[#d9252a]',
                                                } }}">
                                                {{ $pass->status }}
                                            </span>
                                            <div class="text-[10px] text-neutral-500">
                                                {{ $pass->device_fingerprint_hash ? 'Device Locked' : 'Not Bound' }}
                                            </div>
                                        </td>
                                        <td class="px-4 py-3.5 font-mono text-[11px] text-neutral-600 whitespace-nowrap space-y-0.5">
                                            <div>Paid: {{ $pass->paid_at ? $pass->paid_at->timezone('Africa/Nairobi')->format('M j, g:i A') : '—' }}</div>
                                            @if($pass->last_watched_at)
                                                <div class="text-[10px] text-[#92400e] font-semibold">Watched: {{ $pass->last_watched_at->timezone('Africa/Nairobi')->format('M j, g:i A') }}</div>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                            @php
                                $pageTotal = (float) $passes->getCollection()->sum(fn ($p) => (float) $p->amount);
                            @endphp
                            <tfoot class="bg-[#f7f7f7] border-t-2 border-neutral-200 text-xs">
                                <tr>
                                    <td colspan="3" class="px-4 py-3 font-bold uppercase tracking-wider text-neutral-600">
                                        Gross Paid Total ({{ $paidPasses->count() }} paid)
                                    </td>
                                    <td class="px-4 py-3 text-right font-mono font-black text-emerald-700">
                                        {{ $currency }} {{ number_format($grossPaidRevenue, 2) }}
                                    </td>
                                    <td colspan="2" class="px-4 py-3 text-[11px] text-neutral-500">
                                        Showing {{ $passes->count() }} of {{ $passes->total() }} rows (Page sum: {{ $currency }} {{ number_format($pageTotal, 2) }})
                                    </td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                    <div class="p-4 border-t border-neutral-200 bg-white">{{ $passes->links() }}</div>
                @endif
            </div>
        </main>

        <footer class="bg-white border-t border-neutral-200 py-4 text-center text-[11px] text-neutral-500">
            Kisii TV Partner Sales &amp; Finance Portal &bull; Read-Only Verified Ledger
        </footer>
    </div>
@endif

@if($isEnabled)
<script>
    (function () {
        var storageKey = @json('kisiitv_sod_report_device_'.$liveStream->id);
        @if(session('sod_report_device_key'))
            try {
                localStorage.setItem(storageKey, @json(session('sod_report_device_key')));
            } catch (e) {}
        @endif

        @if(! $isAuthenticated && ! ($hasMatchingDeviceCookie ?? false))
            try {
                var savedKey = localStorage.getItem(storageKey);
                if (savedKey) {
                    var csrfMeta = document.querySelector('meta[name="csrf-token"]');
                    fetch(@json(route('sod-report.sync-device', $liveStream->report_share_token)), {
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
@endif
</body>
</html>
