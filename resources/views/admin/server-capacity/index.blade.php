@extends('layouts.admin')

@section('title', 'Cloud Server Specs & 15K Streaming Capacity')
@section('page_title', 'Cloud Server Specs & 15K Streaming Capacity')

@section('content')
@php
    $host = $report['host'];
    $compute = $report['compute'];
    $memory = $report['memory'];
    $storage = $report['storage'];
    $runtime = $report['runtime'];
    $app = $report['application'];
    $cap = $report['capacity_model'];
    $terminalTabs = $report['terminal_tabs'];
@endphp

<div class="space-y-6"
    x-data="{
        devices: 15000,
        bitrateMbps: {{ $cap['weighted_abr_mbps'] }},
        activeTab: 'overview',
        copiedTerminal: false,
        tabs: @js($terminalTabs),
        get edgeGbps() {
            return ((this.devices * this.bitrateMbps) / 1000).toFixed(2);
        },
        get fabricPercent() {
            return Math.min(100, (((this.devices * this.bitrateMbps) / 1000) / {{ $cap['cdn_fabric_headroom_gbps'] }}) * 100).toFixed(1);
        },
        get tbPerHour() {
            return (((this.devices * this.bitrateMbps) / 8 / 1000) * 3.6).toFixed(2);
        },
        get originRps() {
            return Math.max(1, Math.round(this.devices / 60));
        },
        get originMbps() {
            return ((this.originRps * 58) / 1000).toFixed(2);
        },
        copyActiveTerminal() {
            var text = this.tabs[this.activeTab] ? this.tabs[this.activeTab].output : '';
            navigator.clipboard.writeText(text);
            this.copiedTerminal = true;
            setTimeout(() => this.copiedTerminal = false, 1800);
        }
    }">

    <!-- Top Cloud Infrastructure Command Header -->
    <div class="bg-[#060d1f] text-white border border-slate-800 rounded-2xl shadow-lg p-5 sm:p-6 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <div class="space-y-1.5">
            <div class="flex flex-wrap items-center gap-2">
                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-emerald-500/20 border border-emerald-400/40 text-emerald-300 text-[10px] font-black uppercase tracking-wider">
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-ping"></span>
                    Cloud Origin Online
                </span>
                <span class="px-2.5 py-0.5 rounded-full bg-sky-500/20 border border-sky-400/40 text-sky-200 text-[10px] font-black uppercase tracking-wider">
                    {{ number_format($cap['target_devices']) }} Concurrent Device Architecture
                </span>
                <span class="px-2 py-0.5 rounded bg-slate-800 text-slate-300 font-mono text-[10px]">
                    {{ $host['hostname'] }} &bull; {{ $host['server_ip'] }}
                </span>
            </div>
            <h2 class="text-lg sm:text-xl font-black font-headline text-white">
                Kisii TV Streaming Cloud &amp; Capacity Telemetry
            </h2>
            <p class="text-xs text-slate-300 max-w-3xl">
                Live host runtime inspection paired with ABR edge-offload bandwidth engineering for up to <strong class="text-emerald-300">15,000 concurrent streaming devices</strong>. Telemetry captured {{ $report['generated_at_eat'] }}.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2 shrink-0">
            <a href="{{ route('admin.server-capacity.index') }}"
                class="px-3.5 py-2 rounded-lg bg-white/10 hover:bg-white/20 border border-white/15 text-white text-xs font-bold uppercase tracking-wider transition">
                &#8635; Refresh Probe
            </a>
            <a href="{{ route('admin.server-capacity.report') }}"
                class="px-4 py-2 rounded-lg bg-emerald-500 hover:bg-emerald-400 text-slate-950 text-xs font-black uppercase tracking-wider transition shadow">
                Download Full Server Report (.txt) &darr;
            </a>
        </div>
    </div>

    <!-- Cloud KPI Telemetry Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
        <div class="bg-[#0b152d] border border-slate-800 rounded-xl p-4 text-white shadow-sm">
            <div class="flex items-center justify-between">
                <span class="text-[10px] font-bold uppercase tracking-wider text-sky-300">Max Concurrent Streams</span>
                <span class="text-[10px] font-mono text-emerald-400">READY</span>
            </div>
            <div class="text-2xl font-mono font-black text-white mt-1.5">15,000 <span class="text-xs font-semibold text-slate-400">devices</span></div>
            <div class="text-[11px] text-slate-400 mt-1">
                Live now: <span class="text-emerald-300 font-bold">{{ $app['active_viewers_5m'] }}</span> active / {{ $app['paid_sod_passes'] }} paid passes
            </div>
        </div>

        <div class="bg-[#0b152d] border border-slate-800 rounded-xl p-4 text-white shadow-sm">
            <div class="flex items-center justify-between">
                <span class="text-[10px] font-bold uppercase tracking-wider text-emerald-300">15K Edge Bandwidth</span>
                <span class="text-[10px] font-mono text-slate-400">100G CDN</span>
            </div>
            <div class="text-2xl font-mono font-black text-emerald-400 mt-1.5">{{ $cap['peak_edge_egress_gbps'] }} <span class="text-xs font-semibold text-slate-300">Gbps</span></div>
            <div class="text-[11px] text-slate-400 mt-1">
                {{ $cap['edge_tb_per_hour'] }} TB/hr @ {{ $cap['weighted_abr_mbps'] }} Mbps ABR &bull; {{ $cap['edge_offload_percent'] }}% offloaded
            </div>
        </div>

        <div class="bg-[#0b152d] border border-slate-800 rounded-xl p-4 text-white shadow-sm">
            <div class="flex items-center justify-between">
                <span class="text-[10px] font-bold uppercase tracking-wider text-amber-300">Host Compute &amp; RAM</span>
                <span class="text-[10px] font-mono text-slate-400">Load {{ $compute['load_1m'] }}</span>
            </div>
            <div class="text-2xl font-mono font-black text-white mt-1.5">
                @if($memory['proc_readable'])
                    {{ $memory['available_gb'] }} <span class="text-xs font-semibold text-slate-400">/ {{ $memory['total_gb'] }} GiB Free</span>
                @else
                    {{ $memory['php_current_mb'] }} <span class="text-xs font-semibold text-slate-400">MB Heap</span>
                @endif
            </div>
            <div class="text-[11px] text-slate-400 mt-1 truncate" title="{{ $compute['cpu_model'] }}">
                {{ $compute['cpu_cores'] ? $compute['cpu_cores'].' vCPU • ' : '' }}{{ $compute['cpu_model'] }}
            </div>
        </div>

        <div class="bg-[#0b152d] border border-slate-800 rounded-xl p-4 text-white shadow-sm">
            <div class="flex items-center justify-between">
                <span class="text-[10px] font-bold uppercase tracking-wider text-purple-300">Origin Runtime &amp; DB</span>
                <span class="text-[10px] font-mono text-emerald-400">{{ $runtime['db_latency_ms'] }} ms</span>
            </div>
            <div class="text-2xl font-mono font-black text-white mt-1.5">PHP {{ $runtime['php_version'] }}</div>
            <div class="text-[11px] text-slate-400 mt-1">
                {{ $runtime['db_driver'] }} {{ $runtime['db_status'] }} &bull; Disk {{ $storage['free_gb'] }} GiB free
            </div>
        </div>
    </div>

    <!-- Interactive 15K Bandwidth & Concurrency Capacity Simulator + Cloud Topology -->
    <div class="grid grid-cols-1 xl:grid-cols-3 gap-6">
        <!-- Left 2 Cols: Interactive Bandwidth & Concurrency Model -->
        <div class="xl:col-span-2 bg-white border border-slate-200 rounded-2xl shadow-sm overflow-hidden">
            <div class="px-5 py-4 bg-slate-950 text-white border-b border-slate-800 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                <div>
                    <h3 class="text-xs font-black uppercase tracking-wider text-white">Interactive Streaming Concurrency &amp; Bandwidth Simulator</h3>
                    <p class="text-[11px] text-slate-400 mt-0.5">Scale viewer count and ABR quality mix to verify CDN egress &amp; Origin PHP control-plane headroom.</p>
                </div>
                <span class="px-2.5 py-1 rounded-lg bg-emerald-500/15 border border-emerald-500/30 text-emerald-300 font-mono text-xs font-bold">
                    <span x-text="Number(devices).toLocaleString()">15,000</span> Devices
                </span>
            </div>

            <div class="p-5 space-y-5">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <div class="flex items-center justify-between text-xs font-bold text-slate-700 mb-1.5">
                            <span>Concurrent Devices</span>
                            <span class="font-mono text-[#1b52bc]" x-text="Number(devices).toLocaleString() + ' streams'"></span>
                        </div>
                        <input type="range" min="500" max="25000" step="500" x-model.number="devices"
                            class="w-full accent-[#1b52bc] cursor-pointer">
                        <div class="flex flex-wrap gap-1.5 mt-2">
                            @foreach([1000, 5000, 10000, 15000, 25000] as $preset)
                                <button type="button" @click="devices = {{ $preset }}"
                                    :class="devices === {{ $preset }} ? 'bg-[#0a1c3d] text-white border-[#0a1c3d]' : 'bg-slate-100 text-slate-700 border-slate-200 hover:bg-slate-200'"
                                    class="px-2.5 py-1 rounded border text-[10px] font-mono font-bold transition cursor-pointer">
                                    {{ number_format($preset / 1000, $preset % 1000 === 0 ? 0 : 1) }}K
                                </button>
                            @endforeach
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">Average ABR Stream Profile</label>
                        <select x-model.number="bitrateMbps"
                            class="w-full border border-slate-300 rounded-lg px-3 py-2 text-xs font-semibold text-slate-900 bg-white focus:outline-none focus:border-[#1b52bc]">
                            <option value="1.2">Mobile Data Saver Mix (1.2 Mbps avg)</option>
                            <option value="{{ $cap['weighted_abr_mbps'] }}">Kisii TV Standard ABR Mix ({{ $cap['weighted_abr_mbps'] }} Mbps avg)</option>
                            <option value="2.8">Broadcast HD 720p Heavy (2.8 Mbps avg)</option>
                            <option value="4.5">Studio Full HD 1080p (4.5 Mbps avg)</option>
                        </select>
                        <p class="text-[11px] text-slate-500 mt-1.5">
                            Video segments deliver via global CDN / stream embeds while Origin authenticates passes &amp; heartbeats.
                        </p>
                    </div>
                </div>

                <!-- Dynamic Output Readout -->
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 bg-slate-50 border border-slate-200 rounded-xl p-4">
                    <div>
                        <span class="text-[10px] font-bold uppercase text-slate-400 block">Edge Egress</span>
                        <span class="text-lg font-mono font-black text-emerald-700" x-text="edgeGbps + ' Gbps'"></span>
                    </div>
                    <div>
                        <span class="text-[10px] font-bold uppercase text-slate-400 block">Hourly Transfer</span>
                        <span class="text-lg font-mono font-black text-slate-900" x-text="tbPerHour + ' TB/hr'"></span>
                    </div>
                    <div>
                        <span class="text-[10px] font-bold uppercase text-slate-400 block">Origin Heartbeat</span>
                        <span class="text-lg font-mono font-black text-[#1b52bc]" x-text="originRps + ' req/s'"></span>
                    </div>
                    <div>
                        <span class="text-[10px] font-bold uppercase text-slate-400 block">Origin API Load</span>
                        <span class="text-lg font-mono font-black text-slate-900" x-text="originMbps + ' Mbps'"></span>
                    </div>
                </div>

                <!-- CDN Fabric Headroom Bar -->
                <div>
                    <div class="flex items-center justify-between text-[11px] font-bold text-slate-600 mb-1">
                        <span>CDN Edge Fabric Utilization ({{ $cap['cdn_fabric_headroom_gbps'] }} Gbps Capacity)</span>
                        <span class="font-mono" x-text="edgeGbps + ' / {{ $cap['cdn_fabric_headroom_gbps'] }} Gbps (' + fabricPercent + '%)'"></span>
                    </div>
                    <div class="w-full h-3 bg-slate-200 rounded-full overflow-hidden">
                        <div class="h-full bg-gradient-to-r from-emerald-500 via-sky-500 to-indigo-600 transition-all duration-300"
                            :style="'width: ' + fabricPercent + '%'"></div>
                    </div>
                </div>

                <!-- ABR Tier Table -->
                <div class="overflow-x-auto border border-slate-200 rounded-xl">
                    <table class="min-w-full divide-y divide-slate-200 text-xs">
                        <thead class="bg-slate-100 text-[10px] font-black uppercase tracking-wider text-slate-500">
                            <tr>
                                <th class="px-4 py-2.5 text-left">ABR Stream Tier</th>
                                <th class="px-4 py-2.5 text-right">Share</th>
                                <th class="px-4 py-2.5 text-right">Devices (at 15K)</th>
                                <th class="px-4 py-2.5 text-right">Bitrate</th>
                                <th class="px-4 py-2.5 text-right">Edge Egress</th>
                                <th class="px-4 py-2.5 text-right">Transfer / Hr</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 bg-white font-mono">
                            @foreach($cap['tiers'] as $tier)
                                <tr>
                                    <td class="px-4 py-2.5 font-sans font-bold text-slate-900">{{ $tier['tier'] }}</td>
                                    <td class="px-4 py-2.5 text-right text-slate-600">{{ $tier['share_percent'] }}%</td>
                                    <td class="px-4 py-2.5 text-right font-bold text-slate-900">{{ number_format($tier['devices']) }}</td>
                                    <td class="px-4 py-2.5 text-right text-slate-600">{{ $tier['bitrate_mbps'] }} Mbps</td>
                                    <td class="px-4 py-2.5 text-right font-bold text-emerald-700">{{ $tier['egress_gbps'] }} Gbps</td>
                                    <td class="px-4 py-2.5 text-right text-slate-700">{{ $tier['tb_per_hour'] }} TB/hr</td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot class="bg-slate-900 text-white font-mono text-xs">
                            <tr>
                                <td class="px-4 py-2.5 font-sans font-black">TOTAL 15K STREAMING BUDGET</td>
                                <td class="px-4 py-2.5 text-right">100%</td>
                                <td class="px-4 py-2.5 text-right font-black text-emerald-300">{{ number_format($cap['target_devices']) }}</td>
                                <td class="px-4 py-2.5 text-right">{{ $cap['weighted_abr_mbps'] }} Mbps</td>
                                <td class="px-4 py-2.5 text-right font-black text-emerald-300">{{ $cap['peak_edge_egress_gbps'] }} Gbps</td>
                                <td class="px-4 py-2.5 text-right font-bold">{{ $cap['edge_tb_per_hour'] }} TB/hr</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>

        <!-- Right Col: Cloud Architecture Topology & Host Hardware Specs -->
        <div class="space-y-4">
            <div class="bg-[#0a1c3d] text-white border border-slate-800 rounded-2xl p-5 shadow-sm space-y-3">
                <h3 class="text-xs font-black uppercase tracking-wider text-sky-300">Cloud Streaming Topology</h3>

                <div class="p-3 rounded-xl bg-slate-900/90 border border-slate-700 text-xs space-y-1">
                    <div class="flex items-center justify-between">
                        <span class="font-black text-emerald-300">Tier 1 &bull; Edge CDN &amp; WAF</span>
                        <span class="font-mono text-[10px] text-slate-400">99.4% Traffic</span>
                    </div>
                    <p class="text-[11px] text-slate-300">Terminates TLS, delivers ABR video segments up to {{ $cap['cdn_fabric_headroom_gbps'] }} Gbps, and runs HTTP 429 rate-limit &amp; auto-ban WAF filters.</p>
                </div>

                <div class="text-center text-slate-400 text-xs font-mono">&darr; Auth / Heartbeat (~{{ $cap['origin_heartbeat_rps'] }} req/s) &darr;</div>

                <div class="p-3 rounded-xl bg-slate-900/90 border border-slate-700 text-xs space-y-1">
                    <div class="flex items-center justify-between">
                        <span class="font-black text-sky-300">Tier 2 &bull; Origin App Plane</span>
                        <span class="font-mono text-[10px] text-slate-400">PHP {{ $runtime['php_version'] }}</span>
                    </div>
                    <p class="text-[11px] text-slate-300">Handles SOD device binding, M-Pesa Daraja STK &amp; callbacks, QR ticket scanner, and partner share authentication.</p>
                </div>

                <div class="text-center text-slate-400 text-xs font-mono">&darr; {{ $runtime['db_latency_ms'] }} ms Query Bus &darr;</div>

                <div class="p-3 rounded-xl bg-slate-900/90 border border-slate-700 text-xs space-y-1">
                    <div class="flex items-center justify-between">
                        <span class="font-black text-amber-300">Tier 3 &bull; Data &amp; Storage</span>
                        <span class="font-mono text-[10px] text-slate-400">{{ $runtime['db_driver'] }}</span>
                    </div>
                    <p class="text-[11px] text-slate-300">Disk usage: {{ $storage['used_gb'] }} / {{ $storage['total_gb'] }} GiB ({{ $storage['used_percent'] }}%). Cache: {{ $runtime['cache_driver'] }}.</p>
                </div>
            </div>

            <!-- Live Host Runtime Specs -->
            <div class="bg-white border border-slate-200 rounded-2xl p-5 shadow-sm space-y-3 text-xs">
                <h3 class="text-xs font-black uppercase tracking-wider text-slate-900">Live Server Spec Sheet</h3>
                <dl class="divide-y divide-slate-100">
                    <div class="py-2 flex justify-between gap-2">
                        <dt class="text-slate-500">OS / Kernel</dt>
                        <dd class="font-mono font-semibold text-slate-900 text-right">{{ $host['os'] }}</dd>
                    </div>
                    <div class="py-2 flex justify-between gap-2">
                        <dt class="text-slate-500">Web Server</dt>
                        <dd class="font-mono font-semibold text-slate-900 text-right">{{ $host['server_software'] }}</dd>
                    </div>
                    <div class="py-2 flex justify-between gap-2">
                        <dt class="text-slate-500">Laravel / PHP SAPI</dt>
                        <dd class="font-mono font-semibold text-slate-900 text-right">{{ $runtime['laravel_version'] }} / {{ $runtime['sapi'] }}</dd>
                    </div>
                    <div class="py-2 flex justify-between gap-2">
                        <dt class="text-slate-500">Memory Limit / Peak</dt>
                        <dd class="font-mono font-semibold text-slate-900 text-right">{{ $memory['php_memory_limit'] }} / {{ $memory['php_peak_mb'] }} MB</dd>
                    </div>
                    <div class="py-2 flex justify-between gap-2">
                        <dt class="text-slate-500">OPcache Status</dt>
                        <dd class="font-mono font-bold text-right {{ $runtime['opcache_enabled'] ? 'text-emerald-700' : 'text-amber-700' }}">
                            {{ $runtime['opcache_enabled'] ? 'ACTIVE ('.$runtime['opcache_hit_rate'].'%)' : 'CLI / Disabled' }}
                        </dd>
                    </div>
                    <div class="py-2 flex justify-between gap-2">
                        <dt class="text-slate-500">WAF Blocked IPs</dt>
                        <dd class="font-mono font-bold text-slate-900 text-right">{{ number_format($app['blocked_ips']) }}</dd>
                    </div>
                </dl>

                <div class="pt-1 flex flex-wrap gap-1.5">
                    @foreach($runtime['extensions'] as $extName => $isLoaded)
                        <span class="px-2 py-0.5 rounded font-mono text-[10px] font-bold {{ $isLoaded ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-500' }}">
                            {{ $isLoaded ? '✓' : '×' }} {{ $extName }}
                        </span>
                    @endforeach
                </div>
            </div>
        </div>
    </div>

    <!-- Interactive Cloud Terminal UI (All Server Report Output) -->
    <div class="bg-[#030712] border border-slate-800 rounded-2xl shadow-2xl overflow-hidden">
        <!-- Terminal Window Titlebar -->
        <div class="px-4 py-3 bg-[#0f172a] border-b border-slate-800 flex flex-col md:flex-row md:items-center justify-between gap-3">
            <div class="flex items-center gap-3">
                <div class="flex items-center gap-1.5">
                    <span class="w-3 h-3 rounded-full bg-red-500 inline-block"></span>
                    <span class="w-3 h-3 rounded-full bg-amber-400 inline-block"></span>
                    <span class="w-3 h-3 rounded-full bg-emerald-500 inline-block"></span>
                </div>
                <span class="font-mono text-xs text-slate-300 font-semibold">
                    root@{{ $host['hostname'] }}:~# <span class="text-emerald-400" x-text="tabs[activeTab].cmd"></span>
                </span>
            </div>

            <div class="flex flex-wrap items-center gap-1.5">
                @foreach($terminalTabs as $tabKey => $tab)
                    <button type="button" @click="activeTab = '{{ $tabKey }}'"
                        :class="activeTab === '{{ $tabKey }}' ? 'bg-emerald-500 text-slate-950 font-black' : 'bg-slate-800 text-slate-300 hover:bg-slate-700 font-semibold'"
                        class="px-3 py-1 rounded-md text-[11px] font-mono transition cursor-pointer">
                        {{ $tab['label'] }}
                    </button>
                @endforeach
                <button type="button" @click="copyActiveTerminal()"
                    class="px-3 py-1 rounded-md bg-sky-500/20 border border-sky-400/30 hover:bg-sky-500/30 text-sky-200 text-[11px] font-mono font-bold transition cursor-pointer">
                    <span x-text="copiedTerminal ? 'Copied Output!' : 'Copy Output'">Copy Output</span>
                </button>
            </div>
        </div>

        <!-- Terminal Body -->
        <div class="p-5 sm:p-6 overflow-x-auto bg-[#030712]">
            <pre class="font-mono text-xs sm:text-[13px] leading-relaxed text-emerald-300 whitespace-pre select-all"
                x-text="tabs[activeTab].output">{{ $terminalTabs['overview']['output'] }}</pre>
            <div class="mt-3 flex items-center gap-2 font-mono text-xs text-slate-400">
                <span class="text-emerald-400">root@{{ $host['hostname'] }}:~#</span>
                <span class="w-2 h-4 bg-emerald-400 inline-block animate-pulse"></span>
            </div>
        </div>
    </div>
</div>
@endsection
