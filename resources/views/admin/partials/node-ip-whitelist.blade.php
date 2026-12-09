<div class="bg-white border border-neutral-200 border-t-2 border-t-[#141414] overflow-hidden">
    <div class="px-5 py-4 bg-[#f7f7f7] border-b border-neutral-200 flex flex-col lg:flex-row lg:items-center justify-between gap-3">
        <div>
            <div class="flex flex-wrap items-center gap-2">
                <h2 class="text-xs font-bold uppercase tracking-[0.12em] text-[#141414]">Server Node (/node) IP Whitelist &amp; Access</h2>
                <span class="px-2 py-0.5 bg-white border border-neutral-300 text-[#141414] text-[10px] font-bold uppercase tracking-wider">
                    {{ $nodeAllowedIps->where('is_active', true)->count() }} Whitelisted IP{{ $nodeAllowedIps->where('is_active', true)->count() === 1 ? '' : 's' }}
                </span>
            </div>
            <p class="text-[11px] text-neutral-500 mt-1">
                Enter the visitor&apos;s IP address below to authorize access to <code class="font-mono text-[#141414]">{{ $nodeCredentials['url'] }}</code>. Unlisted IPs are blocked before the login prompt opens.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2 text-xs shrink-0">
            <span class="px-2.5 py-1.5 bg-white border border-neutral-300 font-mono text-[11px] text-neutral-600">
                User: <strong class="text-[#141414]">{{ $nodeCredentials['username'] }}</strong> &bull; Pass: <strong class="text-[#92400e]">{{ $nodeCredentials['password'] }}</strong>
            </span>
            <a href="{{ route('admin.node.index') }}"
                class="px-3.5 py-2 bg-[#141414] hover:bg-[#fa9000] text-white hover:text-[#141414] font-bold uppercase tracking-[0.12em] text-[10px] transition">
                Open Node Terminal &rarr;
            </a>
        </div>
    </div>

    <div class="p-4 sm:p-5 bg-white border-b border-neutral-200 flex flex-col lg:flex-row lg:items-center justify-between gap-3">
        <form method="POST" action="{{ route('admin.node.ips.store') }}" class="flex flex-wrap items-center gap-2">
            @csrf
            <input type="text" name="ip_address" required placeholder="Enter visitor IP (e.g. 41.139.181.57)"
                class="w-56 sm:w-64 bg-[#f7f7f7] border border-neutral-300 focus:bg-white focus:border-[#141414] px-3 py-2 text-xs font-mono text-[#141414] focus:outline-none">
            <input type="text" name="label" maxlength="100" placeholder="Label / User name (optional)"
                class="w-44 sm:w-52 bg-[#f7f7f7] border border-neutral-300 focus:bg-white focus:border-[#141414] px-3 py-2 text-xs text-[#141414] focus:outline-none">
            <button type="submit"
                class="px-4 py-2 bg-[#141414] hover:bg-[#fa9000] text-white hover:text-[#141414] text-[11px] font-bold uppercase tracking-[0.12em] transition cursor-pointer">
                + Whitelist IP
            </button>
        </form>

        <form method="POST" action="{{ route('admin.node.ips.store') }}">
            @csrf
            <input type="hidden" name="ip_address" value="{{ request()->ip() }}">
            <input type="hidden" name="label" value="Admin Current IP">
            <button type="submit"
                class="px-3 py-2 bg-white border border-neutral-300 hover:border-[#141414] text-[#141414] text-xs font-bold font-mono transition cursor-pointer">
                + Whitelist My IP ({{ request()->ip() }})
            </button>
        </form>
    </div>

    <div class="overflow-x-auto">
        @if($nodeAllowedIps->isEmpty())
            <div class="p-6 text-center text-xs text-neutral-500">
                No IPs are whitelisted for <code class="text-[#141414] font-mono">/node</code> yet. Enter an IP address above so the backend allows that device to open the node login page.
            </div>
        @else
            <table class="min-w-full divide-y divide-neutral-200 text-xs">
                <thead class="bg-[#f7f7f7] text-[10px] font-bold uppercase tracking-[0.12em] text-neutral-500">
                    <tr>
                        <th class="px-5 py-2.5 text-left">Authorized IP</th>
                        <th class="px-4 py-2.5 text-left">User / Label</th>
                        <th class="px-4 py-2.5 text-left">Status</th>
                        <th class="px-4 py-2.5 text-left">Last Node Access (EAT)</th>
                        <th class="px-5 py-2.5 text-right">Controls</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-neutral-200 bg-white">
                    @foreach($nodeAllowedIps as $allowedIp)
                        <tr class="hover:bg-[#f7f7f7]/70">
                            <td class="px-5 py-3 font-mono font-black text-[#141414]">{{ $allowedIp->ip_address }}</td>
                            <td class="px-4 py-3 text-neutral-700">{{ $allowedIp->label ?: 'Authorized Client' }}</td>
                            <td class="px-4 py-3">
                                <span class="px-2 py-0.5 text-[10px] font-bold uppercase tracking-wider {{ $allowedIp->is_active ? 'bg-emerald-50 border border-emerald-200 text-emerald-800' : 'bg-neutral-100 border border-neutral-200 text-neutral-500' }}">
                                    {{ $allowedIp->is_active ? 'Allowed' : 'Disabled' }}
                                </span>
                            </td>
                            <td class="px-4 py-3 font-mono text-[11px] text-neutral-500">
                                {{ $allowedIp->last_seen_at?->timezone('Africa/Nairobi')->format('M j, g:i A') ?? 'Never connected yet' }}
                            </td>
                            <td class="px-5 py-3 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-1.5">
                                    <form method="POST" action="{{ route('admin.node.ips.toggle', $allowedIp) }}">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit"
                                            class="px-2.5 py-1 border text-[11px] font-bold cursor-pointer transition {{ $allowedIp->is_active ? 'bg-white hover:bg-[#f7f7f7] text-[#141414] border-neutral-300' : 'bg-emerald-50 hover:bg-emerald-100 text-emerald-800 border-emerald-200' }}">
                                            {{ $allowedIp->is_active ? 'Disable' : 'Enable' }}
                                        </button>
                                    </form>
                                    <form method="POST" action="{{ route('admin.node.ips.destroy', $allowedIp) }}"
                                        onsubmit="return confirm('Remove {{ $allowedIp->ip_address }} from /node whitelist?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit"
                                            class="px-2.5 py-1 bg-white hover:bg-red-50 text-[#d9252a] border border-neutral-300 hover:border-red-300 text-[11px] font-bold cursor-pointer transition">
                                            Remove
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>

    <!-- External /node User Activity Audit Trail -->
    <div class="border-t border-neutral-200 bg-white">
        <div class="px-5 py-3 flex flex-wrap items-center justify-between gap-2 border-b border-neutral-200 bg-[#f7f7f7]">
            <div class="flex items-center gap-2">
                <span class="w-2 h-2 bg-[#fa9000]"></span>
                <span class="text-xs font-bold uppercase tracking-[0.12em] text-[#141414]">/node User Activity Log</span>
                <span class="px-2 py-0.5 bg-white border border-neutral-300 text-neutral-600 text-[10px] font-bold">
                    {{ isset($recentNodeActivities) ? $recentNodeActivities->count() : 0 }} recent
                </span>
            </div>

            @if(isset($recentNodeActivities) && $recentNodeActivities->isNotEmpty())
                <form method="POST" action="{{ route('admin.node.activities.clear') }}"
                    onsubmit="return confirm('Clear recorded /node user activity logs?');">
                    @csrf
                    @method('DELETE')
                    <button type="submit"
                        class="px-2.5 py-1 bg-white hover:bg-red-50 text-neutral-700 hover:text-[#d9252a] border border-neutral-300 text-[11px] font-bold cursor-pointer transition">
                        Clear Logs
                    </button>
                </form>
            @endif
        </div>

        <div class="overflow-x-auto max-h-80 overflow-y-auto">
            @if(!isset($recentNodeActivities) || $recentNodeActivities->isEmpty())
                <div class="px-5 py-4 text-xs text-neutral-500">
                    No external <code class="font-mono font-bold text-[#141414]">/node</code> visitor activity recorded yet. Logins, failed attempts, blocked IPs, terminal commands, and report exports will appear here automatically.
                </div>
            @else
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="border-b border-neutral-200 bg-white text-[10px] font-bold uppercase tracking-[0.12em] text-neutral-500 sticky top-0">
                            <th class="px-5 py-2.5">Time (EAT)</th>
                            <th class="px-4 py-2.5">Client IP &amp; Label</th>
                            <th class="px-4 py-2.5">Event</th>
                            <th class="px-4 py-2.5">Command / Detail</th>
                            <th class="px-5 py-2.5 text-right">Result</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-neutral-200 bg-white">
                        @foreach($recentNodeActivities as $activity)
                            @php
                                $badgeClass = match ($activity->event_type) {
                                    'login_success' => 'bg-emerald-50 border border-emerald-200 text-emerald-800',
                                    'login_failed', 'blocked_unlisted_ip' => 'bg-red-50 border border-red-200 text-[#d9252a]',
                                    'command' => 'bg-neutral-100 border border-neutral-300 text-[#141414]',
                                    'report_export' => 'bg-amber-50 border border-amber-200 text-amber-900',
                                    'logout' => 'bg-neutral-100 border border-neutral-200 text-neutral-600',
                                    default => 'bg-neutral-50 border border-neutral-200 text-neutral-700',
                                };
                            @endphp
                            <tr class="hover:bg-[#f7f7f7]/70">
                                <td class="px-5 py-2.5 font-mono text-[11px] text-neutral-500 whitespace-nowrap">
                                    {{ $activity->occurred_at?->timezone('Africa/Nairobi')->format('M j, g:i:s A') ?? '—' }}
                                </td>
                                <td class="px-4 py-2.5 whitespace-nowrap">
                                    <span class="font-mono font-bold text-[#141414]">{{ $activity->ip_address }}</span>
                                    @if($activity->client_label)
                                        <span class="text-neutral-500 ml-1">({{ $activity->client_label }})</span>
                                    @endif
                                </td>
                                <td class="px-4 py-2.5 whitespace-nowrap">
                                    <span class="px-2 py-0.5 text-[10px] font-bold uppercase tracking-wider {{ $badgeClass }}">
                                        {{ $activity->eventLabel() }}
                                    </span>
                                </td>
                                <td class="px-4 py-2.5 font-mono text-[11px] text-[#141414] max-w-md truncate" title="{{ $activity->command }}">
                                    {{ $activity->command ?? '—' }}
                                </td>
                                <td class="px-5 py-2.5 text-right font-mono text-[11px] whitespace-nowrap {{ $activity->command_status === 'denied' ? 'text-[#d9252a] font-bold' : ($activity->command_status === 'unknown_cmd' ? 'text-amber-700 font-bold' : 'text-neutral-500') }}">
                                    {{ $activity->command_status ?? 'ok' }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </div>
    </div>
</div>
