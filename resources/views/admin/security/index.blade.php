@extends('layouts.admin')

@section('title', 'Security & Penetration Firewall')
@section('page_title', 'Security & Intrusion Prevention Center')

@section('content')
<div class="space-y-6">

    <!-- Minimalist Security KPI Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white border border-neutral-200 border-t-2 border-t-[#d9252a] p-5">
            <div class="text-[10px] font-bold uppercase tracking-[0.14em] text-neutral-500">Attack Instances</div>
            <div class="text-2xl font-mono font-black text-[#d9252a] mt-1.5">{{ number_format($stats['total_attacks']) }}</div>
            <div class="text-[11px] text-neutral-500 mt-1">{{ number_format($stats['last_24h_attacks']) }} in last 24h</div>
        </div>

        <div class="bg-white border border-neutral-200 border-t-2 border-t-[#141414] p-5">
            <div class="text-[10px] font-bold uppercase tracking-[0.14em] text-neutral-500">Blocked Attacker IPs</div>
            <div class="text-2xl font-mono font-black text-[#141414] mt-1.5">{{ number_format($stats['blocked_ips_count']) }}</div>
            <div class="text-[11px] text-neutral-500 mt-1">Active on firewall blocklist</div>
        </div>

        <div class="bg-white border border-neutral-200 border-t-2 border-t-emerald-600 p-5">
            <div class="text-[10px] font-bold uppercase tracking-[0.14em] text-neutral-500">Repeat Hits Stopped</div>
            <div class="text-2xl font-mono font-black text-emerald-700 mt-1.5">{{ number_format($stats['firewall_hits_stopped']) }}</div>
            <div class="text-[11px] text-neutral-500 mt-1">Blocked before app controllers</div>
        </div>

        <div class="bg-white border border-neutral-200 border-t-2 border-t-[#0151d6] p-5">
            <div class="text-[10px] font-bold uppercase tracking-[0.14em] text-neutral-500">Unique Targets Attacked</div>
            <div class="text-2xl font-mono font-black text-[#141414] mt-1.5">{{ number_format($stats['unique_targets']) }}</div>
            <div class="text-[11px] text-neutral-500 mt-1">Distinct endpoints probed</div>
        </div>
    </div>

    <!-- Action Controls -->
    <div class="flex flex-wrap items-center justify-end gap-2">
        @if ($stats['blocked_ips_count'] > 0)
            <form method="POST" action="{{ route('admin.security.unban-all') }}"
                onsubmit="return confirm('Unblock ALL active IPs on the firewall blocklist?');">
                @csrf
                @method('DELETE')
                <button type="submit"
                    class="px-4 py-2.5 bg-emerald-700 hover:bg-emerald-800 text-white text-[11px] font-bold uppercase tracking-[0.12em] transition cursor-pointer">
                    Unban All IPs ({{ $stats['blocked_ips_count'] }})
                </button>
            </form>
        @endif
        @if ($stats['unblocked_attackers'] > 0)
            <form method="POST" action="{{ route('admin.security.block-all-attackers') }}">
                @csrf
                <button type="submit"
                    class="px-4 py-2.5 bg-[#d9252a] hover:bg-red-700 text-white text-[11px] font-bold uppercase tracking-[0.12em] transition cursor-pointer">
                    Sweep Legacy Attacker IPs ({{ $stats['unblocked_attackers'] }})
                </button>
            </form>
        @endif
        <a href="{{ route('admin.security.export') }}"
            class="px-4 py-2.5 bg-[#141414] hover:bg-[#0151d6] text-white hover:text-white text-[11px] font-bold uppercase tracking-[0.12em] transition">
            Export CSV &darr;
        </a>
        <form method="POST" action="{{ route('admin.security.clear-logs') }}"
            onsubmit="return confirm('Clear all recorded attack logs? Active blocked IPs remain blocked.');">
            @csrf
            @method('DELETE')
            <button type="submit"
                class="px-4 py-2.5 bg-white border border-neutral-300 hover:border-[#d9252a] hover:text-[#d9252a] text-[#141414] text-[11px] font-bold uppercase tracking-[0.12em] transition cursor-pointer">
                Clear Logs
            </button>
        </form>
    </div>

    <!-- Top Targeted URLs & Manual IP Blocker -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <!-- Most Targeted Endpoints -->
        <div class="lg:col-span-7 bg-white border border-neutral-200 border-t-2 border-t-[#141414] overflow-hidden">
            <div class="px-5 py-3.5 bg-[#f7f7f7] border-b border-neutral-200 flex items-center justify-between">
                <h3 class="text-xs font-bold uppercase tracking-[0.12em] text-[#141414]">Most Targeted URLs &amp; Endpoints</h3>
                <span class="text-[10px] text-neutral-500 font-semibold uppercase tracking-wider">Click target to filter</span>
            </div>

            @if($targetBreakdown->isEmpty())
                <div class="p-8 text-center text-xs text-neutral-500">No attack targets recorded yet.</div>
            @else
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-neutral-200 text-xs">
                        <thead class="bg-white text-[10px] font-bold uppercase tracking-[0.1em] text-neutral-500 border-b border-neutral-200">
                            <tr>
                                <th class="px-4 py-3 text-left">Target Endpoint / URL</th>
                                <th class="px-4 py-3 text-right">Hits</th>
                                <th class="px-4 py-3 text-right">Attacker IPs</th>
                                <th class="px-4 py-3 text-left">Last Attack (EAT)</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-neutral-200">
                            @foreach($targetBreakdown as $target)
                                <tr class="hover:bg-[#f7f7f7]/70">
                                    <td class="px-4 py-3 font-mono text-[11px]">
                                        <a href="{{ route('admin.security.index', ['q' => $target->target_url]) }}"
                                            class="font-bold text-[#141414] hover:text-[#0151d6] underline decoration-neutral-300 underline-offset-2 break-all">
                                            {{ $target->target_url }}
                                        </a>
                                    </td>
                                    <td class="px-4 py-3 text-right font-mono font-black text-[#d9252a]">
                                        {{ number_format((int) $target->hits_count) }}
                                    </td>
                                    <td class="px-4 py-3 text-right font-mono font-bold text-neutral-700">
                                        {{ number_format((int) $target->unique_ips) }}
                                    </td>
                                    <td class="px-4 py-3 text-[11px] text-neutral-500 whitespace-nowrap">
                                        {{ $target->last_attacked_at ? \Illuminate\Support\Carbon::parse($target->last_attacked_at)->timezone('Africa/Nairobi')->format('M j, g:i A') : '—' }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        <!-- Manual IP Firewall Blocker -->
        <div class="lg:col-span-5 bg-white border border-neutral-200 border-t-2 border-t-[#d9252a] overflow-hidden">
            <div class="px-5 py-3.5 bg-[#f7f7f7] border-b border-neutral-200">
                <h3 class="text-xs font-bold uppercase tracking-[0.12em] text-[#141414]">Block IP Address Manually</h3>
            </div>
            <form method="POST" action="{{ route('admin.security.block-ip') }}" class="p-5 space-y-4 text-xs">
                @csrf
                <div>
                    <label class="block text-[10px] font-bold uppercase tracking-[0.12em] text-neutral-500 mb-1.5">IPv4 / IPv6 Address *</label>
                    <input type="text" name="ip_address" required placeholder="e.g. 198.51.100.42"
                        class="w-full bg-[#f7f7f7] border border-neutral-300 px-3 py-2.5 font-mono text-xs text-[#141414] focus:bg-white focus:outline-none focus:border-[#141414]">
                </div>

                <div>
                    <label class="block text-[10px] font-bold uppercase tracking-[0.12em] text-neutral-500 mb-1.5">Severity</label>
                    <select name="severity" class="w-full bg-[#f7f7f7] border border-neutral-300 px-3 py-2.5 text-xs text-[#141414] focus:bg-white focus:outline-none focus:border-[#141414]">
                        <option value="critical">Critical Threat</option>
                        <option value="high" selected>High Threat</option>
                        <option value="medium">Medium Threat</option>
                    </select>
                </div>

                <div>
                    <label class="block text-[10px] font-bold uppercase tracking-[0.12em] text-neutral-500 mb-1.5">Reason</label>
                    <input type="text" name="reason" placeholder="e.g. Repeated penetration scanning / brute force"
                        class="w-full bg-[#f7f7f7] border border-neutral-300 px-3 py-2.5 text-xs text-[#141414] focus:bg-white focus:outline-none focus:border-[#141414]">
                </div>

                <button type="submit"
                    class="w-full py-3 bg-[#141414] hover:bg-[#0151d6] text-white hover:text-white font-bold uppercase tracking-[0.14em] text-[11px] transition cursor-pointer">
                    Ban IP Immediately &rarr;
                </button>
            </form>
        </div>
    </div>

    <!-- Attack Instances Telemetry Table -->
    <div class="bg-white border border-neutral-200 border-t-2 border-t-[#0151d6] overflow-hidden">
        <div class="px-5 py-4 bg-[#f7f7f7] border-b border-neutral-200 flex flex-col lg:flex-row lg:items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-1.5">
                @php
                    $types = [
                        '' => 'All Attacks ('.$stats['total_attacks'].')',
                        'sql_injection' => 'SQLi ('.($attackTypeCounts['sql_injection'] ?? 0).')',
                        'xss' => 'XSS ('.($attackTypeCounts['xss'] ?? 0).')',
                        'path_traversal' => 'Traversal ('.($attackTypeCounts['path_traversal'] ?? 0).')',
                        'scanner_probe' => 'Probes ('.($attackTypeCounts['scanner_probe'] ?? 0).')',
                        'rce_command_injection' => 'RCE ('.($attackTypeCounts['rce_command_injection'] ?? 0).')',
                        'brute_force' => 'Brute Force ('.($attackTypeCounts['brute_force'] ?? 0).')',
                        'bad_bot' => 'Bots ('.($attackTypeCounts['bad_bot'] ?? 0).')',
                    ];
                @endphp
                @foreach($types as $key => $label)
                    <a href="{{ route('admin.security.index', array_filter(['type' => $key, 'q' => $search])) }}"
                        class="px-2.5 py-1.5 text-[11px] font-bold uppercase tracking-wider transition {{ $attackType === $key ? 'bg-[#141414] text-white' : 'bg-white border border-neutral-300 text-neutral-700 hover:border-[#141414] hover:text-[#141414]' }}">
                        {{ $label }}
                    </a>
                @endforeach
            </div>

            <form method="GET" action="{{ route('admin.security.index') }}" class="flex items-center gap-2">
                @if($attackType !== '')
                    <input type="hidden" name="type" value="{{ $attackType }}">
                @endif
                <input type="text" name="q" value="{{ $search }}" placeholder="Filter IP, target URL, payload..."
                    class="border border-neutral-300 px-3 py-1.5 text-xs w-56 bg-white text-[#141414] placeholder-neutral-400 focus:outline-none focus:border-[#141414]">
                <button type="submit" class="px-4 py-1.5 bg-[#141414] hover:bg-[#0151d6] text-white hover:text-white text-[11px] font-bold uppercase tracking-[0.12em] transition cursor-pointer">
                    Filter
                </button>
            </form>
        </div>

        @if($events->isEmpty())
            <div class="p-10 text-center text-xs text-neutral-500">No attack instances match this filter yet.</div>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-neutral-200 text-xs">
                    <thead class="bg-white text-[10px] font-bold uppercase tracking-[0.12em] text-neutral-500 border-b border-neutral-200">
                        <tr>
                            <th class="px-4 py-3 text-left">Time (EAT)</th>
                            <th class="px-4 py-3 text-left">Attacker IP</th>
                            <th class="px-4 py-3 text-left">Attack Type &amp; Severity</th>
                            <th class="px-4 py-3 text-left">Target URL &amp; Method</th>
                            <th class="px-4 py-3 text-left">Payload / Evidence</th>
                            <th class="px-4 py-3 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-neutral-200">
                        @foreach($events as $event)
                            @php $isIpCurrentlyBanned = array_key_exists($event->ip_address, $activeBlockedIpSet); @endphp
                            <tr class="hover:bg-[#f7f7f7]/70 align-top">
                                <td class="px-4 py-3.5 font-mono text-[11px] text-neutral-600 whitespace-nowrap">
                                    {{ $event->occurred_at?->timezone('Africa/Nairobi')->format('M j, g:i:s A') }}
                                </td>
                                <td class="px-4 py-3.5 whitespace-nowrap">
                                    <div class="font-mono font-bold text-[#141414]">{{ $event->ip_address }}</div>
                                    <span class="inline-block mt-1 px-2 py-0.5 text-[9px] font-bold uppercase tracking-wider {{ $isIpCurrentlyBanned ? 'bg-red-50 border border-red-200 text-[#d9252a]' : 'bg-amber-50 border border-amber-200 text-amber-800' }}">
                                        {{ $isIpCurrentlyBanned ? 'Banned' : 'Not Banned' }}
                                    </span>
                                </td>
                                <td class="px-4 py-3.5 whitespace-nowrap">
                                    <div class="font-bold text-[#141414]">{{ $event->attackLabel() }}</div>
                                    <span class="inline-block mt-1 px-2 py-0.5 text-[9px] font-bold uppercase tracking-wider
                                        {{ match ($event->severity) {
                                            'critical' => 'bg-[#d9252a] text-white',
                                            'high' => 'bg-amber-50 border border-amber-200 text-amber-900',
                                            default => 'bg-neutral-100 border border-neutral-200 text-neutral-700',
                                        } }}">
                                        {{ $event->severity }}
                                    </span>
                                </td>
                                <td class="px-4 py-3.5 max-w-xs">
                                    <span class="inline-block px-1.5 py-0.5 bg-[#141414] text-white font-mono text-[10px] font-bold mr-1">
                                        {{ $event->http_method }}
                                    </span>
                                    <span class="font-mono text-[11px] text-[#141414] break-all">{{ $event->target_url }}</span>
                                    @if($event->user_agent)
                                        <div class="text-[10px] text-neutral-400 truncate mt-1" title="{{ $event->user_agent }}">
                                            {{ $event->user_agent }}
                                        </div>
                                    @endif
                                </td>
                                <td class="px-4 py-3.5 max-w-sm">
                                    <code class="block bg-[#f7f7f7] border border-neutral-200 text-[#141414] px-2.5 py-1.5 font-mono text-[10px] break-all">
                                        {{ \Illuminate\Support\Str::limit($event->payload_snippet ?: '—', 160) }}
                                    </code>
                                    <div class="text-[10px] text-neutral-500 mt-1">{{ $event->actionLabel() }}</div>
                                </td>
                                <td class="px-4 py-3.5 text-right whitespace-nowrap">
                                    @if(! $isIpCurrentlyBanned)
                                        <form method="POST" action="{{ route('admin.security.block-ip') }}">
                                            @csrf
                                            <input type="hidden" name="ip_address" value="{{ $event->ip_address }}">
                                            <input type="hidden" name="reason" value="{{ $event->attackLabel().' on '.$event->target_url }}">
                                            <input type="hidden" name="severity" value="{{ $event->severity }}">
                                            <button type="submit"
                                                class="px-3 py-1.5 bg-[#d9252a] hover:bg-red-700 text-white font-bold uppercase tracking-wider text-[10px] cursor-pointer transition">
                                                Ban IP
                                            </button>
                                        </form>
                                    @else
                                        <span class="text-[10px] font-bold uppercase tracking-wider text-neutral-400">IP Banned</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="p-4 border-t border-neutral-200 bg-white">{{ $events->links() }}</div>
        @endif
    </div>

    <!-- Active IP Blocklist Table -->
    <div class="bg-white border border-neutral-200 border-t-2 border-t-[#141414] overflow-hidden">
        <div class="px-5 py-3.5 bg-[#f7f7f7] border-b border-neutral-200 flex items-center justify-between">
            <h3 class="text-xs font-bold uppercase tracking-[0.12em] text-[#141414]">Firewall Blocked IP Addresses</h3>
            <span class="text-[11px] text-neutral-500 font-semibold">{{ $blockedIps->total() }} entries</span>
        </div>

        @if($blockedIps->isEmpty())
            <div class="p-8 text-center text-xs text-neutral-500">No IPs currently blocked.</div>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-neutral-200 text-xs">
                    <thead class="bg-white text-[10px] font-bold uppercase tracking-[0.12em] text-neutral-500 border-b border-neutral-200">
                        <tr>
                            <th class="px-4 py-3 text-left">IP Address</th>
                            <th class="px-4 py-3 text-left">Reason</th>
                            <th class="px-4 py-3 text-left">Source &amp; Status</th>
                            <th class="px-4 py-3 text-right">Hits Stopped</th>
                            <th class="px-4 py-3 text-left">Blocked / Last Seen (EAT)</th>
                            <th class="px-4 py-3 text-right">Controls</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-neutral-200">
                        @foreach($blockedIps as $ipEntry)
                            <tr class="hover:bg-[#f7f7f7]/70">
                                <td class="px-4 py-3.5 font-mono font-black text-[#141414]">{{ $ipEntry->ip_address }}</td>
                                <td class="px-4 py-3.5 text-neutral-700 max-w-md">{{ $ipEntry->reason }}</td>
                                <td class="px-4 py-3.5 whitespace-nowrap">
                                    <span class="px-2 py-0.5 text-[9px] font-bold uppercase tracking-wider {{ $ipEntry->is_active ? 'bg-red-50 border border-red-200 text-[#d9252a]' : 'bg-neutral-100 border border-neutral-200 text-neutral-500' }}">
                                        {{ $ipEntry->is_active ? 'Active Ban' : 'Unblocked' }}
                                    </span>
                                    <span class="ml-1 text-[10px] text-neutral-500 uppercase font-bold">{{ $ipEntry->source }}</span>
                                </td>
                                <td class="px-4 py-3.5 text-right font-mono font-bold text-[#141414]">
                                    {{ number_format($ipEntry->hits_blocked) }}
                                </td>
                                <td class="px-4 py-3.5 font-mono text-[11px] text-neutral-500 whitespace-nowrap">
                                    <div>{{ $ipEntry->blocked_at?->timezone('Africa/Nairobi')->format('M j, g:i A') }}</div>
                                    @if($ipEntry->last_seen_at)
                                        <div class="text-[10px] text-neutral-400">Seen: {{ $ipEntry->last_seen_at->timezone('Africa/Nairobi')->format('M j, g:i A') }}</div>
                                    @endif
                                </td>
                                <td class="px-4 py-3.5 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-1.5">
                                        <form method="POST" action="{{ route('admin.security.ips.toggle', $ipEntry) }}">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit"
                                                class="px-2.5 py-1 border text-[11px] font-bold cursor-pointer transition {{ $ipEntry->is_active ? 'bg-white hover:bg-[#f7f7f7] text-[#141414] border-neutral-300' : 'bg-red-50 hover:bg-red-100 text-[#d9252a] border-red-200' }}">
                                                {{ $ipEntry->is_active ? 'Unblock' : 'Re-block' }}
                                            </button>
                                        </form>
                                        <form method="POST" action="{{ route('admin.security.ips.destroy', $ipEntry) }}"
                                            onsubmit="return confirm('Delete IP {{ $ipEntry->ip_address }} from blocklist?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit"
                                                class="px-2.5 py-1 bg-white hover:bg-red-50 text-[#d9252a] border border-neutral-300 hover:border-red-300 text-[11px] font-bold cursor-pointer transition">
                                                Delete
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="p-4 border-t border-neutral-200 bg-white">{{ $blockedIps->links() }}</div>
        @endif
    </div>

    <!-- Server Node (/node) Backend IP Whitelist -->
    @include('admin.partials.node-ip-whitelist')
</div>
@endsection
