<div class="bg-white border border-slate-200 rounded-xl shadow-sm overflow-hidden">
    <div class="px-5 py-3.5 bg-[#0a1c3d] text-white flex flex-col lg:flex-row lg:items-center justify-between gap-3">
        <div>
            <div class="flex flex-wrap items-center gap-2">
                <h2 class="text-xs font-black uppercase tracking-wider text-white">Server Node (/node) IP Whitelist &amp; Access</h2>
                <span class="px-2 py-0.5 rounded-full bg-emerald-500 text-slate-950 text-[9px] font-black uppercase">
                    {{ $nodeAllowedIps->where('is_active', true)->count() }} Whitelisted IP{{ $nodeAllowedIps->where('is_active', true)->count() === 1 ? '' : 's' }}
                </span>
            </div>
            <p class="text-[11px] text-blue-200 mt-0.5">
                Enter the visitor&apos;s IP address below to authorize access to <code class="text-emerald-300">{{ $nodeCredentials['url'] }}</code>. Unlisted IPs are blocked before the login prompt opens.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2 text-xs shrink-0">
            <span class="px-2.5 py-1 rounded bg-slate-900 border border-slate-700 font-mono text-slate-200">
                User: <strong class="text-emerald-300">{{ $nodeCredentials['username'] }}</strong> &bull; Pass: <strong class="text-amber-300">{{ $nodeCredentials['password'] }}</strong>
            </span>
            <a href="{{ route('admin.node.index') }}"
                class="px-3 py-1.5 rounded bg-emerald-500 hover:bg-emerald-400 text-slate-950 font-black uppercase tracking-wider text-[11px] transition">
                Open Node Terminal &rarr;
            </a>
        </div>
    </div>

    <div class="p-4 sm:p-5 bg-slate-50 border-b border-slate-200 flex flex-col lg:flex-row lg:items-center justify-between gap-3">
        <form method="POST" action="{{ route('admin.node.ips.store') }}" class="flex flex-wrap items-center gap-2">
            @csrf
            <input type="text" name="ip_address" required placeholder="Enter visitor IP (e.g. 41.139.181.57)"
                class="w-56 sm:w-64 bg-white border border-slate-300 focus:border-[#1b52bc] rounded-lg px-3 py-1.5 text-xs font-mono text-slate-900 focus:outline-none">
            <input type="text" name="label" maxlength="100" placeholder="Label / User name (optional)"
                class="w-44 sm:w-52 bg-white border border-slate-300 focus:border-[#1b52bc] rounded-lg px-3 py-1.5 text-xs text-slate-900 focus:outline-none">
            <button type="submit"
                class="px-4 py-1.5 rounded-lg bg-[#1b52bc] hover:bg-blue-700 text-white text-xs font-black uppercase tracking-wider transition cursor-pointer">
                + Whitelist IP
            </button>
        </form>

        <form method="POST" action="{{ route('admin.node.ips.store') }}">
            @csrf
            <input type="hidden" name="ip_address" value="{{ request()->ip() }}">
            <input type="hidden" name="label" value="Admin Current IP">
            <button type="submit"
                class="px-3 py-1.5 rounded-lg bg-slate-900 hover:bg-slate-800 text-emerald-300 text-xs font-bold font-mono transition cursor-pointer">
                + Whitelist My IP ({{ request()->ip() }})
            </button>
        </form>
    </div>

    <div class="overflow-x-auto">
        @if($nodeAllowedIps->isEmpty())
            <div class="p-6 text-center text-xs text-slate-500">
                No IPs are whitelisted for <code class="text-slate-700 font-mono">/node</code> yet. Enter an IP address above so the backend allows that device to open the node login page.
            </div>
        @else
            <table class="min-w-full divide-y divide-slate-200 text-xs">
                <thead class="bg-slate-50 text-[10px] font-black uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-5 py-2.5 text-left">Authorized IP</th>
                        <th class="px-4 py-2.5 text-left">User / Label</th>
                        <th class="px-4 py-2.5 text-left">Status</th>
                        <th class="px-4 py-2.5 text-left">Last Node Access (EAT)</th>
                        <th class="px-5 py-2.5 text-right">Controls</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 bg-white">
                    @foreach($nodeAllowedIps as $allowedIp)
                        <tr class="hover:bg-slate-50">
                            <td class="px-5 py-2.5 font-mono font-black text-slate-900">{{ $allowedIp->ip_address }}</td>
                            <td class="px-4 py-2.5 text-slate-700">{{ $allowedIp->label ?: 'Authorized Client' }}</td>
                            <td class="px-4 py-2.5">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-black uppercase {{ $allowedIp->is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-200 text-slate-600' }}">
                                    {{ $allowedIp->is_active ? 'Allowed' : 'Disabled' }}
                                </span>
                            </td>
                            <td class="px-4 py-2.5 font-mono text-[11px] text-slate-500">
                                {{ $allowedIp->last_seen_at?->timezone('Africa/Nairobi')->format('M j, g:i A') ?? 'Never connected yet' }}
                            </td>
                            <td class="px-5 py-2.5 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-1.5">
                                    <form method="POST" action="{{ route('admin.node.ips.toggle', $allowedIp) }}">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit"
                                            class="px-2.5 py-1 rounded border text-[11px] font-bold cursor-pointer {{ $allowedIp->is_active ? 'bg-slate-50 hover:bg-amber-50 text-slate-700 border-slate-200' : 'bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border-emerald-200' }}">
                                            {{ $allowedIp->is_active ? 'Disable' : 'Enable' }}
                                        </button>
                                    </form>
                                    <form method="POST" action="{{ route('admin.node.ips.destroy', $allowedIp) }}"
                                        onsubmit="return confirm('Remove {{ $allowedIp->ip_address }} from /node whitelist?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit"
                                            class="px-2.5 py-1 rounded bg-red-50 hover:bg-red-100 text-red-700 border border-red-200 text-[11px] font-bold cursor-pointer">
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
</div>
