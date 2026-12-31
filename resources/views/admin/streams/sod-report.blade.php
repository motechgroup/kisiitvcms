@extends('layouts.admin')

@section('title', 'SOD Subscribers & Finance Report — '.$liveStream->title)
@section('page_title', 'SOD Subscribers & Finance Report')

@section('content')
@php
    $currency = $liveStream->sod_currency ?: 'KES';
@endphp

<div class="space-y-6">
    <!-- Top Bar & Stream Summary -->
    <div class="bg-white border border-slate-200 shadow-sm p-5 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <div class="space-y-1">
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('admin.streams.index') }}" class="text-xs font-bold text-[#1b52bc] hover:underline">
                    &larr; Back to Live Streams
                </a>
                <span class="text-slate-300">|</span>
                <span class="bg-amber-400 text-slate-950 text-[10px] font-black uppercase px-2 py-0.5 rounded">
                    SOD · {{ $currency }} {{ number_format((float) $liveStream->sod_price, 0) }}
                </span>
                <span class="bg-slate-800 text-slate-100 text-[10px] font-bold uppercase px-2 py-0.5 rounded">
                    {{ $liveStream->serve_on_main_live ? 'Served on /live' : 'Direct Link Only' }}
                </span>
            </div>
            <h2 class="text-lg font-black text-slate-900 font-headline">{{ $liveStream->title }}</h2>
            @php
                $reportShareUrl = $liveStream->sodShareUrl();
                $reportShareText = 'Watch "'.$liveStream->title.'" live on Kisii TV Streaming On Demand';
            @endphp
            <div class="flex flex-wrap items-center gap-1.5 pt-1">
                <code class="text-[11px] text-[#1b52bc] bg-blue-50 px-2 py-0.5 rounded font-mono">{{ $liveStream->sodUrl() }}</code>
                <button type="button"
                    onclick="navigator.clipboard.writeText('{{ $reportShareUrl }}'); this.innerText='Copied!'; setTimeout(() => this.innerText='Copy Link', 1800);"
                    class="px-2.5 py-0.5 rounded bg-slate-900 hover:bg-slate-700 text-white text-[10px] font-bold cursor-pointer">
                    Copy Link
                </button>
                <a href="https://api.whatsapp.com/send?text={{ urlencode($reportShareText.' - '.$reportShareUrl) }}"
                    target="_blank" rel="noopener"
                    class="px-2.5 py-0.5 rounded bg-emerald-600 hover:bg-emerald-700 text-white text-[10px] font-bold">
                    WhatsApp
                </a>
                <a href="https://www.facebook.com/sharer/sharer.php?u={{ urlencode($reportShareUrl) }}"
                    target="_blank" rel="noopener"
                    class="px-2.5 py-0.5 rounded bg-blue-600 hover:bg-blue-700 text-white text-[10px] font-bold">
                    Facebook
                </a>
                <a href="https://twitter.com/intent/tweet?text={{ urlencode($reportShareText) }}&url={{ urlencode($reportShareUrl) }}&via=kisiitv"
                    target="_blank" rel="noopener"
                    class="px-2.5 py-0.5 rounded bg-slate-800 hover:bg-black text-white text-[10px] font-bold">
                    X
                </a>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2.5 shrink-0">
            @if((float) $liveStream->sod_price > 0 || ($liveStream->sod_international_price !== null && (float) $liveStream->sod_international_price > 0))
                <form method="POST" action="{{ route('admin.streams.sod.sync-pending', $liveStream) }}">
                    @csrf
                    <button type="submit"
                        class="px-3.5 py-2 bg-[#0151d6] hover:bg-blue-700 text-white text-xs font-bold uppercase tracking-wider rounded transition cursor-pointer">
                        Sync Pending Paystack
                    </button>
                </form>
            @endif
            @if((float) $liveStream->sod_price > 0 || ($liveStream->sod_international_price !== null && (float) $liveStream->sod_international_price > 0))
                <form method="POST" action="{{ route('admin.streams.sod.flush-free-passes', $liveStream) }}"
                    onsubmit="return confirm('Flush and revoke any remaining free passes on this stream? Genuine paid passes will remain active.')">
                    @csrf
                    <button type="submit"
                        class="px-3.5 py-2 bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold uppercase tracking-wider rounded transition cursor-pointer">
                        Flush Free Passes
                    </button>
                </form>
            @endif
            <a href="{{ $liveStream->sodUrl() }}" target="_blank"
                class="px-3.5 py-2 bg-slate-100 hover:bg-slate-200 text-slate-800 border border-slate-300 text-xs font-bold uppercase tracking-wider rounded transition">
                Open SOD Link &rarr;
            </a>
            <a href="{{ route('admin.streams.sod.export', $liveStream) }}"
                class="px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold uppercase tracking-wider rounded transition shadow-sm">
                Export Finance CSV
            </a>
        </div>
    </div>

    <!-- Admin Private Shareable Stream Links -->
    @php
        $vipTotalCount = $shareLinks->count();
        $vipBoundCount = $shareLinks->filter(fn ($link) => $link->isBoundToDevice())->count();
        $vipBlockedTotal = (int) $shareLinks->sum(fn ($link) => (int) ($link->paymentDetails()['multi_device_blocked_count'] ?? 0));
    @endphp
    <div id="share-links" class="bg-white border border-slate-200 shadow-sm rounded-xl overflow-hidden" x-data="{ copiedVipId: null }">
        <div class="px-5 py-3.5 bg-[#141414] text-white flex flex-col lg:flex-row lg:items-center justify-between gap-3">
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <h3 class="text-xs font-black uppercase tracking-wider text-white">Private Stream Share Links</h3>
                    <span class="px-2 py-0.5 rounded-full text-[9px] font-bold uppercase bg-neutral-800 text-neutral-200">
                        {{ $vipTotalCount }} Link{{ $vipTotalCount === 1 ? '' : 's' }} &bull; {{ $vipBoundCount }} Bound
                    </span>
                    @if($vipBlockedTotal > 0)
                        <span class="px-2 py-0.5 rounded-full text-[9px] font-black uppercase bg-[#d9252a] text-white">
                            {{ $vipBlockedTotal }} Extra Device{{ $vipBlockedTotal === 1 ? '' : 's' }} Blocked
                        </span>
                    @endif
                </div>
                <p class="text-[11px] text-neutral-300 mt-0.5">
                    Generate a private link for one viewer. It automatically binds silently to the first device that opens it.
                </p>
            </div>
        </div>

        <div class="p-4 sm:px-5 bg-slate-50 border-b border-slate-200 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            <p class="text-[11px] text-slate-600">
                Share via <strong>Copy Link</strong> or <strong>WhatsApp</strong> — do not open the link in your own browser unless testing (or click <strong>Reset Lock</strong> afterwards).
            </p>

            <form method="POST" action="{{ route('admin.streams.sod.share-links.store', $liveStream) }}"
                class="flex flex-wrap items-end gap-2 bg-white border border-slate-200 rounded-xl p-3 shrink-0">
                @csrf
                <div>
                    <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">Recipient / Label</label>
                    <input type="text" name="label" maxlength="120" placeholder="e.g. Guest Name"
                        class="w-44 sm:w-52 bg-slate-50 border border-slate-300 focus:border-[#0151d6] rounded-lg px-2.5 py-1.5 text-xs text-slate-900 focus:outline-none">
                </div>
                <div>
                    <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">Valid For</label>
                    <select name="validity"
                        class="bg-slate-50 border border-slate-300 focus:border-[#0151d6] rounded-lg px-2.5 py-1.5 text-xs font-bold text-slate-900 focus:outline-none">
                        <option value="default">Stream Default (Event + 24h)</option>
                        <option value="24h">24 Hours</option>
                        <option value="7d">7 Days</option>
                        <option value="30d">30 Days</option>
                    </select>
                </div>
                <button type="submit"
                    class="px-3.5 py-1.5 rounded-lg bg-[#0151d6] hover:bg-blue-700 text-white text-[11px] font-black uppercase tracking-wider transition cursor-pointer">
                    + Generate Link
                </button>
            </form>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-xs">
                <thead class="bg-slate-100/80 text-[10px] font-black uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-5 py-2.5 text-left">Recipient &amp; Ref</th>
                        <th class="px-4 py-2.5 text-left">Share Link</th>
                        <th class="px-4 py-2.5 text-left">Device Status</th>
                        <th class="px-5 py-2.5 text-right">Controls</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 bg-white">
                    @forelse($shareLinks as $shareLink)
                        @php
                            $shareUrl = $shareLink->shareUrl();
                            $shareDetails = $shareLink->paymentDetails();
                            $shareMsg = "Watch \"{$liveStream->title}\" live on Kisii TV:\n{$shareUrl}";
                            $blockedCount = (int) ($shareDetails['multi_device_blocked_count'] ?? 0);
                            $isShareExpired = $shareLink->expires_at && $shareLink->expires_at->isPast();
                        @endphp
                        <tr class="{{ $shareLink->status === 'revoked' ? 'bg-slate-50/80 opacity-75' : '' }}">
                            <td class="px-5 py-3">
                                <div class="font-bold text-slate-900">{{ $shareLink->buyer_name ?: 'Private Viewer' }}</div>
                                <div class="text-[10px] font-mono text-slate-500">{{ $shareLink->order_reference }}</div>
                                <div class="text-[10px] text-slate-400 mt-0.5">
                                    Expires {{ $shareLink->expires_at?->timezone('Africa/Nairobi')->format('M j, g:i A') ?? '—' }}
                                </div>
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <code class="text-[10px] text-[#0151d6] bg-blue-50 border border-blue-100 px-2 py-1 rounded font-mono max-w-[230px] truncate" title="{{ $shareUrl }}">
                                        {{ $shareUrl }}
                                    </code>
                                    <button type="button"
                                        @click="navigator.clipboard.writeText(@js($shareUrl)); copiedVipId = {{ $shareLink->id }}; setTimeout(() => copiedVipId = null, 2000)"
                                        class="px-2.5 py-1 rounded-lg bg-slate-900 hover:bg-slate-700 text-white font-bold text-[10px] transition cursor-pointer">
                                        <span x-text="copiedVipId === {{ $shareLink->id }} ? 'Copied!' : 'Copy Link'">Copy Link</span>
                                    </button>
                                    <a href="https://api.whatsapp.com/send?text={{ urlencode($shareMsg) }}" target="_blank" rel="noopener"
                                        class="px-2.5 py-1 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-[10px] transition">
                                        WhatsApp
                                    </a>
                                </div>
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    @if($shareLink->status === 'revoked')
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-black uppercase bg-red-100 text-red-700">Revoked</span>
                                    @elseif($isShareExpired)
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-black uppercase bg-slate-200 text-slate-700">Expired</span>
                                    @elseif($shareLink->isBoundToDevice())
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800">
                                            Active (1 Device)
                                        </span>
                                    @else
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-sky-100 text-sky-800">
                                            Ready
                                        </span>
                                    @endif

                                    @if($shareLink->isWatchingNow())
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-black bg-emerald-600 text-white">
                                            <span class="w-1.5 h-1.5 rounded-full bg-white animate-pulse"></span>
                                            Watching Now
                                        </span>
                                    @endif

                                    @if($blockedCount > 0)
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-black bg-red-600 text-white"
                                            title="Last blocked IP: {{ $shareDetails['last_blocked_ip'] ?? '—' }}">
                                            {{ $blockedCount }} multi-device block{{ $blockedCount === 1 ? '' : 's' }}
                                        </span>
                                    @endif
                                </div>

                                @if($shareLink->isBoundToDevice())
                                    <div class="text-[10px] text-slate-500 mt-1">
                                        {{ $shareDetails['device_summary'] ?? 'Device' }}
                                        @if(! empty($shareDetails['device_bound_ip'])) &bull; {{ $shareDetails['device_bound_ip'] }} @endif
                                        @if($shareLink->last_watched_at) &bull; Active {{ $shareLink->last_watched_at->diffForHumans() }} @endif
                                    </div>
                                @endif
                            </td>
                            <td class="px-5 py-3">
                                <div class="flex flex-wrap items-center justify-end gap-1.5">
                                    @if($shareLink->isBoundToDevice())
                                        <form method="POST" action="{{ route('admin.streams.sod.share-links.reset-device', [$liveStream, $shareLink]) }}">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit"
                                                class="px-2.5 py-1 rounded-lg bg-amber-100 hover:bg-amber-200 text-amber-900 font-bold text-[10px] transition cursor-pointer">
                                                Reset Lock
                                            </button>
                                        </form>
                                    @endif
                                    <form method="POST" action="{{ route('admin.streams.sod.passes.status', [$liveStream, $shareLink]) }}">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="status" value="{{ $shareLink->status === 'paid' ? 'revoked' : 'paid' }}">
                                        <button type="submit"
                                            class="px-2.5 py-1 rounded-lg {{ $shareLink->status === 'paid' ? 'bg-slate-100 hover:bg-slate-200 text-slate-700' : 'bg-emerald-100 hover:bg-emerald-200 text-emerald-800' }} font-bold text-[10px] transition cursor-pointer">
                                            {{ $shareLink->status === 'paid' ? 'Revoke' : 'Restore' }}
                                        </button>
                                    </form>
                                    <form method="POST" action="{{ route('admin.streams.sod.share-links.destroy', [$liveStream, $shareLink]) }}"
                                        onsubmit="return confirm('Delete link {{ $shareLink->order_reference }}?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit"
                                            class="px-2.5 py-1 rounded-lg bg-red-50 hover:bg-red-100 text-red-700 font-bold text-[10px] transition cursor-pointer">
                                            Delete
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-5 py-4 text-center text-slate-500">
                                No share links created yet. Use <strong>+ Generate Link</strong> above to issue a private viewer link.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Shareable Partner Finance Report (Multi-PIN, Single-Device Locked Per PIN) -->
    @php
        $partnerReportUrl = $liveStream->reportShareUrl();
        $activePinCount = $reportPins->where('is_active', true)->count();
        $boundPinCount = $reportPins->filter(fn ($p) => $p->isBoundToDevice())->count();
    @endphp
    <div class="bg-white border border-slate-200 shadow-sm rounded-xl overflow-hidden" x-data="{ copiedReport: false, copiedPinId: null }">
        <div class="px-5 py-3.5 bg-[#0a1c3d] text-white flex flex-col lg:flex-row lg:items-center justify-between gap-3">
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <h3 class="text-xs font-black uppercase tracking-wider text-white">Shareable Partner Finance Report</h3>
                    <span class="px-2 py-0.5 rounded-full text-[9px] font-black uppercase {{ $liveStream->report_share_enabled ? 'bg-emerald-500 text-slate-950' : 'bg-slate-700 text-slate-300' }}">
                        {{ $liveStream->report_share_enabled ? 'Sharing Active' : 'Sharing Off' }}
                    </span>
                    @if($liveStream->report_share_enabled)
                        <span class="px-2 py-0.5 rounded-full text-[9px] font-black uppercase bg-blue-500/30 text-blue-100">
                            {{ $activePinCount }} Active PIN{{ $activePinCount === 1 ? '' : 's' }} &bull; {{ $boundPinCount }} Bound
                        </span>
                    @endif
                </div>
                <p class="text-[11px] text-blue-200 mt-0.5">
                    Share one read-only report link with multiple 4-digit access PINs. Each PIN locks to the 1st device that activates it so forwarded links cannot be reopened on new devices.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2 shrink-0">
                @if($liveStream->report_share_enabled && $partnerReportUrl)
                    @if($liveStream->isReportBoundToDevice())
                        <form method="POST" action="{{ route('admin.streams.sod.share-reset-device', $liveStream) }}">
                            @csrf
                            @method('PATCH')
                            <button type="submit"
                                class="px-3 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-700 border border-slate-600 text-white text-[11px] font-bold uppercase tracking-wider transition cursor-pointer">
                                Reset All Locks
                            </button>
                        </form>
                    @endif
                    <form method="POST" action="{{ route('admin.streams.sod.share-regenerate-code', $liveStream) }}">
                        @csrf
                        @method('PATCH')
                        <button type="submit"
                            class="px-3 py-1.5 rounded-lg bg-amber-400 hover:bg-amber-300 text-slate-950 text-[11px] font-black uppercase tracking-wider transition cursor-pointer">
                            Rotate Primary PIN
                        </button>
                    </form>
                @endif
                <form method="POST" action="{{ route('admin.streams.sod.share-toggle', $liveStream) }}">
                    @csrf
                    @method('PATCH')
                    <button type="submit"
                        class="px-3.5 py-1.5 rounded-lg text-[11px] font-black uppercase tracking-wider transition cursor-pointer {{ $liveStream->report_share_enabled ? 'bg-red-600 hover:bg-red-500 text-white' : 'bg-emerald-500 hover:bg-emerald-400 text-slate-950' }}">
                        {{ $liveStream->report_share_enabled ? 'Disable Sharing' : 'Enable Report Link' }}
                    </button>
                </form>
            </div>
        </div>

        @if($liveStream->report_share_enabled && $partnerReportUrl)
            <div class="p-4 sm:px-5 bg-slate-50 border-b border-slate-200 flex flex-col lg:flex-row lg:items-center justify-between gap-4 text-xs">
                <div class="min-w-0 flex-1">
                    <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-400">Public Report URL (Works With Any Active PIN Below)</span>
                    <div class="mt-1 flex flex-wrap items-center gap-2">
                        <code class="text-[11px] text-[#1b52bc] bg-white border border-slate-200 px-2.5 py-1.5 rounded-lg font-mono break-all">
                            {{ $partnerReportUrl }}
                        </code>
                        <button type="button"
                            @click="navigator.clipboard.writeText(@js($partnerReportUrl)); copiedReport = true; setTimeout(() => copiedReport = false, 2000)"
                            class="px-3 py-1.5 rounded-lg bg-slate-900 hover:bg-slate-700 text-white font-bold text-[11px] transition cursor-pointer">
                            <span x-text="copiedReport ? 'Link Copied!' : 'Copy Link'">Copy Link</span>
                        </button>
                        <a href="{{ $partnerReportUrl }}" target="_blank"
                            class="px-3 py-1.5 rounded-lg bg-white border border-slate-300 hover:bg-slate-100 text-slate-800 font-bold text-[11px] transition">
                            Open Report &nearr;
                        </a>
                    </div>
                </div>

                <!-- Generate Additional PIN(s) Form -->
                <form method="POST" action="{{ route('admin.streams.sod.pins.store', $liveStream) }}"
                    class="flex flex-wrap items-end gap-2 bg-white border border-slate-200 rounded-xl p-3 shrink-0">
                    @csrf
                    <div>
                        <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">Partner / Label (Optional)</label>
                        <input type="text" name="label" maxlength="80" placeholder="e.g. Venue Owner"
                            class="w-40 sm:w-44 bg-slate-50 border border-slate-300 focus:border-[#1b52bc] rounded-lg px-2.5 py-1.5 text-xs text-slate-900 focus:outline-none">
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">PINs</label>
                        <select name="quantity"
                            class="bg-slate-50 border border-slate-300 focus:border-[#1b52bc] rounded-lg px-2.5 py-1.5 text-xs font-bold text-slate-900 focus:outline-none">
                            <option value="1">1 PIN</option>
                            <option value="2">2 PINs</option>
                            <option value="3">3 PINs</option>
                            <option value="5">5 PINs</option>
                            <option value="10">10 PINs</option>
                        </select>
                    </div>
                    <button type="submit"
                        class="px-3.5 py-1.5 rounded-lg bg-[#1b52bc] hover:bg-blue-700 text-white text-[11px] font-black uppercase tracking-wider transition cursor-pointer">
                        + Generate PIN(s)
                    </button>
                </form>
            </div>

            <!-- Access PINs Table -->
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-xs">
                    <thead class="bg-slate-100/70 text-[10px] font-black uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-5 py-2.5 text-left">Partner / Label</th>
                            <th class="px-4 py-2.5 text-left">4-Digit PIN</th>
                            <th class="px-4 py-2.5 text-left">Status &amp; Device Lock</th>
                            <th class="px-4 py-2.5 text-left">Share Link + PIN</th>
                            <th class="px-5 py-2.5 text-right">Controls</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white">
                        @forelse($reportPins as $pin)
                            @php
                                $pinShareMsg = "Kisii TV SOD Finance Report — {$liveStream->title}\nReport Link: {$partnerReportUrl}\n4-Digit PIN: {$pin->pin_code}";
                            @endphp
                            <tr class="{{ $pin->is_active ? '' : 'bg-slate-50/70 opacity-75' }}">
                                <td class="px-5 py-3 font-bold text-slate-900">
                                    {{ $pin->label ?: 'Partner PIN' }}
                                    <div class="text-[10px] font-normal text-slate-400">
                                        Created {{ $pin->created_at?->timezone('Africa/Nairobi')->format('M j, g:i A') }}
                                    </div>
                                </td>
                                <td class="px-4 py-3">
                                    <span class="inline-block px-3 py-1 rounded-lg bg-slate-900 text-emerald-400 font-mono font-black text-sm tracking-[0.25em]">
                                        {{ $pin->pin_code }}
                                    </span>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-black uppercase {{ $pin->is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-200 text-slate-600' }}">
                                            {{ $pin->is_active ? 'Active' : 'Disabled' }}
                                        </span>
                                        @if($pin->isBoundToDevice())
                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800">
                                                Locked {{ $pin->device_bound_at?->timezone('Africa/Nairobi')->format('M j, g:i A') }}
                                                @if($pin->device_bound_ip) &bull; {{ $pin->device_bound_ip }} @endif
                                            </span>
                                        @else
                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-sky-100 text-sky-800">
                                                Open for 1st Device
                                            </span>
                                        @endif
                                    </div>
                                    @if($pin->last_accessed_at)
                                        <div class="text-[10px] text-slate-400 mt-0.5">
                                            Last viewed {{ $pin->last_accessed_at->timezone('Africa/Nairobi')->format('M j, g:i A') }}
                                        </div>
                                    @endif
                                </td>
                                <td class="px-4 py-3">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <button type="button"
                                            @click="navigator.clipboard.writeText(@js($pinShareMsg)); copiedPinId = {{ $pin->id }}; setTimeout(() => copiedPinId = null, 2000)"
                                            class="px-2.5 py-1 rounded-lg bg-slate-900 hover:bg-slate-700 text-white font-bold text-[10px] transition cursor-pointer">
                                            <span x-text="copiedPinId === {{ $pin->id }} ? 'Copied!' : 'Copy Link &amp; PIN'">Copy Link &amp; PIN</span>
                                        </button>
                                        <a href="https://api.whatsapp.com/send?text={{ urlencode($pinShareMsg) }}" target="_blank" rel="noopener"
                                            class="px-2.5 py-1 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-[10px] transition">
                                            WhatsApp
                                        </a>
                                    </div>
                                </td>
                                <td class="px-5 py-3">
                                    <div class="flex flex-wrap items-center justify-end gap-1.5">
                                        @if($pin->isBoundToDevice())
                                            <form method="POST" action="{{ route('admin.streams.sod.pins.reset-device', [$liveStream, $pin]) }}">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit"
                                                    class="px-2.5 py-1 rounded-lg bg-amber-100 hover:bg-amber-200 text-amber-900 font-bold text-[10px] transition cursor-pointer">
                                                    Reset Lock
                                                </button>
                                            </form>
                                        @endif
                                        <form method="POST" action="{{ route('admin.streams.sod.pins.toggle', [$liveStream, $pin]) }}">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit"
                                                class="px-2.5 py-1 rounded-lg {{ $pin->is_active ? 'bg-slate-100 hover:bg-slate-200 text-slate-700' : 'bg-emerald-100 hover:bg-emerald-200 text-emerald-800' }} font-bold text-[10px] transition cursor-pointer">
                                                {{ $pin->is_active ? 'Disable' : 'Enable' }}
                                            </button>
                                        </form>
                                        <form method="POST" action="{{ route('admin.streams.sod.pins.destroy', [$liveStream, $pin]) }}"
                                            onsubmit="return confirm('Delete PIN {{ $pin->pin_code }}? Any device using this PIN will lose access.');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit"
                                                class="px-2.5 py-1 rounded-lg bg-red-50 hover:bg-red-100 text-red-700 font-bold text-[10px] transition cursor-pointer">
                                                Delete
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-5 py-4 text-center text-slate-500">
                                    No PINs created yet. Use <strong>+ Generate PIN(s)</strong> above to create access PINs.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    <!-- Finance KPI Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
        <div class="bg-white p-4 border border-slate-200 shadow-sm">
            <span class="text-[10px] font-bold uppercase text-slate-400 block">Gross Paid Revenue</span>
            <span class="text-xl font-black text-emerald-600 mt-1 block font-headline">
                {{ $currency }} {{ number_format($grossPaidRevenue, 2) }}
            </span>
            <span class="text-[11px] text-slate-500 mt-0.5 block">{{ $paidPasses->count() }} paid pass{{ $paidPasses->count() === 1 ? '' : 'es' }}</span>
        </div>

        <div class="bg-white p-4 border border-slate-200 shadow-sm">
            <span class="text-[10px] font-bold uppercase text-slate-400 block">Active Subscribers</span>
            <span class="text-xl font-black text-[#1b52bc] mt-1 block font-headline">{{ $activeSubscribersCount }}</span>
            <span class="text-[11px] text-slate-500 mt-0.5 block">Currently authorized to watch</span>
        </div>

        <div class="bg-white p-4 border border-slate-200 shadow-sm">
            <span class="text-[10px] font-bold uppercase text-slate-400 block">Pending / Unpaid</span>
            <span class="text-xl font-black text-amber-600 mt-1 block font-headline">{{ $pendingPasses->count() }}</span>
            <span class="text-[11px] text-slate-500 mt-0.5 block">{{ $currency }} {{ number_format($pendingAmount, 0) }} initiated</span>
        </div>

        <div class="bg-white p-4 border border-slate-200 shadow-sm">
            <span class="text-[10px] font-bold uppercase text-slate-400 block">Revoked Passes</span>
            <span class="text-xl font-black text-red-600 mt-1 block font-headline">{{ $revokedPasses->count() }}</span>
            <span class="text-[11px] text-slate-500 mt-0.5 block">{{ $currency }} {{ number_format($revokedAmount, 0) }} revoked</span>
        </div>

        <div class="bg-white p-4 border border-slate-200 shadow-sm">
            <span class="text-[10px] font-bold uppercase text-slate-400 block">Checkout Conversion</span>
            <span class="text-xl font-black text-slate-900 mt-1 block font-headline">{{ $conversionRate }}%</span>
            <span class="text-[11px] text-slate-500 mt-0.5 block">{{ $paidPasses->count() }} of {{ $totalAttempts }} checkouts</span>
        </div>
    </div>

    <!-- Live Active Devices Watching vs Payment Audit Analytics -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-[#0a1c3d] text-white p-4 border border-slate-800 shadow-sm">
            <span class="flex items-center gap-2 text-[10px] font-bold uppercase tracking-wider text-sky-300">
                <span class="relative flex h-2.5 w-2.5">
                    @if($watchingNowCount > 0)
                        <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
                        <span class="relative inline-flex rounded-full h-2.5 w-2.5 bg-emerald-400"></span>
                    @else
                        <span class="relative inline-flex rounded-full h-2.5 w-2.5 bg-slate-500"></span>
                    @endif
                </span>
                Active Devices Watching Now
            </span>
            <a href="{{ route('admin.streams.sod', ['liveStream' => $liveStream, 'status' => 'watching']) }}"
                class="text-2xl font-black text-white hover:text-sky-200 mt-1.5 block font-mono transition">
                {{ $watchingNowCount }}
            </a>
            <span class="text-[11px] text-slate-300 mt-0.5 block">
                {{ $paidWatchingNowCount }} paid verified
                @if($unpaidOrFreeWatchingCount > 0)
                    &middot; <a href="{{ route('admin.streams.sod', ['liveStream' => $liveStream, 'status' => 'free_watching']) }}" class="text-rose-300 hover:underline font-bold">{{ $unpaidOrFreeWatchingCount }} free/unpaid</a>
                @elseif($recentlyRevokedWatchingCount > 0)
                    &middot; <a href="{{ route('admin.streams.sod', ['liveStream' => $liveStream, 'status' => 'recently_revoked']) }}" class="text-amber-300 hover:underline font-semibold">{{ $recentlyRevokedWatchingCount }} recently revoked (blocked)</a>
                @endif
            </span>
        </div>

        <div class="bg-white p-4 border border-slate-200 border-t-2 border-t-[#0151d6] shadow-sm">
            <span class="text-[10px] font-bold uppercase text-slate-400 block">Payment vs Device Audit</span>
            <span class="text-2xl font-black mt-1.5 block font-mono {{ $unpaidOrFreeWatchingCount > 0 ? 'text-rose-600' : 'text-emerald-700' }}">
                {{ number_format($paymentCoveragePercent, 1) }}% Paid
            </span>
            <span class="text-[11px] text-slate-500 mt-0.5 block">
                {{ $boundDevicesCount }} / {{ $activeSubscribersCount }} paid passes device-locked
                @if($locationMismatchCount > 0)
                    &middot; <span class="text-amber-700 font-bold">{{ $locationMismatchCount }} region shift</span>
                @endif
            </span>
        </div>

        <div class="bg-white p-4 border border-slate-200 shadow-sm">
            <span class="text-[10px] font-bold uppercase text-slate-400 block">Recent Watch Activity</span>
            <span class="text-2xl font-black text-slate-900 mt-1.5 block font-mono">{{ $watchedLast15mCount }}</span>
            <span class="text-[11px] text-slate-500 mt-0.5 block">Active in last 15 min &middot; {{ $watchedEverCount }} active total</span>
        </div>

        <div class="bg-white p-4 border border-slate-200 shadow-sm">
            <span class="text-[10px] font-bold uppercase text-slate-400 block">Active Countries</span>
            <span class="text-2xl font-black text-[#1b52bc] mt-1.5 block font-mono">{{ $paidLocationCount }}</span>
            <span class="text-[11px] text-slate-500 mt-0.5 block">
                Top: {{ $locationAnalytics->first()['country_label'] ?? 'None yet' }} &middot; {{ $locationAnalytics->count() }} checkout countries
            </span>
        </div>
    </div>

    <!-- Audience Locations & Device Breakdown Analytics -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Location Breakdown -->
        <div class="bg-white border border-slate-200 shadow-sm overflow-hidden">
            <div class="px-4 py-3 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
                <h3 class="text-xs font-bold uppercase tracking-wider text-slate-700 font-headline">
                    Locations &amp; Regional Audit (Watching vs Paid)
                </h3>
                <span class="text-[10px] font-bold uppercase text-slate-400">GeoIP + Checkout</span>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-100 text-slate-600 uppercase text-[10px] font-bold border-b border-slate-200">
                        <tr>
                            <th class="py-2.5 px-4">Location</th>
                            <th class="py-2.5 px-3 text-center">Live Now</th>
                            <th class="py-2.5 px-3 text-center">Paid</th>
                            <th class="py-2.5 px-3 text-center">Locked Devices</th>
                            <th class="py-2.5 px-4 text-right">Paid Revenue</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($locationAnalytics as $loc)
                            <tr>
                                <td class="py-2.5 px-4 font-bold text-slate-800">{{ $loc['country_label'] }}</td>
                                <td class="py-2.5 px-3 text-center">
                                    @if($loc['watching_now'] > 0)
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 font-black text-[10px]">
                                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-600 animate-pulse"></span>
                                            {{ $loc['watching_now'] }}
                                        </span>
                                    @else
                                        <span class="text-slate-400">0</span>
                                    @endif
                                </td>
                                <td class="py-2.5 px-3 text-center font-bold text-emerald-700">{{ $loc['paid_active'] }}</td>
                                <td class="py-2.5 px-3 text-center text-slate-700">{{ $loc['bound_devices'] }}</td>
                                <td class="py-2.5 px-4 text-right font-mono font-bold text-slate-900">{{ $loc['revenue_label'] }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="py-6 text-center text-slate-400">No viewer location telemetry recorded yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Device / Browser Breakdown -->
        <div class="bg-white border border-slate-200 shadow-sm overflow-hidden">
            <div class="px-4 py-3 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
                <h3 class="text-xs font-bold uppercase tracking-wider text-slate-700 font-headline">
                    Active Devices &amp; Playback Engagement
                </h3>
                <span class="text-[10px] font-bold uppercase text-slate-400">OS / Browser</span>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-100 text-slate-600 uppercase text-[10px] font-bold border-b border-slate-200">
                        <tr>
                            <th class="py-2.5 px-4">Device / Browser</th>
                            <th class="py-2.5 px-3 text-center">Live Now</th>
                            <th class="py-2.5 px-3 text-center">Paid Passes</th>
                            <th class="py-2.5 px-4 text-right">Heartbeats</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($deviceAnalytics as $dev)
                            <tr>
                                <td class="py-2.5 px-4 font-bold text-slate-800">{{ $dev['device'] }}</td>
                                <td class="py-2.5 px-3 text-center">
                                    @if($dev['watching_now'] > 0)
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 font-black text-[10px]">
                                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-600 animate-pulse"></span>
                                            {{ $dev['watching_now'] }}
                                        </span>
                                    @else
                                        <span class="text-slate-400">0</span>
                                    @endif
                                </td>
                                <td class="py-2.5 px-3 text-center font-bold text-emerald-700">{{ $dev['paid_count'] }}</td>
                                <td class="py-2.5 px-4 text-right font-mono text-slate-600">{{ number_format($dev['total_pings']) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="py-6 text-center text-slate-400">No active device playback sessions yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Financial Breakdown: By Gateway & By Day -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Gateway Breakdown -->
        <div class="bg-white border border-slate-200 shadow-sm overflow-hidden">
            <div class="px-4 py-3 bg-slate-50 border-b border-slate-200">
                <h3 class="text-xs font-bold uppercase tracking-wider text-slate-700 font-headline">
                    Revenue Breakdown by Payment Gateway
                </h3>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-100 text-slate-600 uppercase text-[10px] font-bold border-b border-slate-200">
                        <tr>
                            <th class="py-2.5 px-4">Gateway</th>
                            <th class="py-2.5 px-4 text-center">Paid</th>
                            <th class="py-2.5 px-4 text-center">Pending</th>
                            <th class="py-2.5 px-4 text-center">Revoked</th>
                            <th class="py-2.5 px-4 text-right">Paid Revenue</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($gatewayBreakdown as $row)
                            <tr>
                                <td class="py-2.5 px-4 font-bold text-slate-800">{{ $row['gateway'] }}</td>
                                <td class="py-2.5 px-4 text-center text-emerald-700 font-bold">{{ $row['paid_count'] }}</td>
                                <td class="py-2.5 px-4 text-center text-amber-700">{{ $row['pending_count'] }}</td>
                                <td class="py-2.5 px-4 text-center text-red-600">{{ $row['revoked_count'] }}</td>
                                <td class="py-2.5 px-4 text-right font-mono font-bold text-slate-900">
                                    {{ $currency }} {{ number_format($row['paid_revenue'], 2) }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="py-6 text-center text-slate-400">No transactions recorded yet for this SOD stream.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Daily Revenue Breakdown -->
        <div class="bg-white border border-slate-200 shadow-sm overflow-hidden">
            <div class="px-4 py-3 bg-slate-50 border-b border-slate-200">
                <h3 class="text-xs font-bold uppercase tracking-wider text-slate-700 font-headline">
                    Daily Paid Revenue Summary
                </h3>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-100 text-slate-600 uppercase text-[10px] font-bold border-b border-slate-200">
                        <tr>
                            <th class="py-2.5 px-4">Date</th>
                            <th class="py-2.5 px-4 text-center">Paid Subscribers</th>
                            <th class="py-2.5 px-4 text-right">Revenue</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($dailyRevenue as $day)
                            <tr>
                                <td class="py-2.5 px-4 font-mono font-semibold text-slate-800">{{ $day['date'] }}</td>
                                <td class="py-2.5 px-4 text-center font-bold text-slate-700">{{ $day['passes_count'] }}</td>
                                <td class="py-2.5 px-4 text-right font-mono font-bold text-emerald-700">
                                    {{ $currency }} {{ number_format($day['revenue'], 2) }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" class="py-6 text-center text-slate-400">No paid revenue yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Subscribers Ledger & Status Management -->
    @php
        $passPayloads = [];
        foreach ($passes as $pass) {
            $details = $pass->paymentDetails();
            $passPayloads[$pass->id] = [
                'id' => $pass->id,
                'order_reference' => $pass->order_reference,
                'external_reference' => $pass->external_reference,
                'status' => $pass->status,
                'buyer_name' => $pass->buyer_name ?: 'SOD Viewer',
                'buyer_phone' => $details['mobile_money_number'] ?? $pass->buyer_phone,
                'buyer_email' => $details['customer_email'] ?? $pass->buyer_email,
                'currency' => strtoupper((string) ($pass->currency ?: $currency)),
                'amount_formatted' => number_format((float) $pass->amount, 2),
                'gateway_code' => strtoupper((string) ($pass->gateway_code ?: 'DIRECT')),
                'channel_badge' => $pass->paymentChannelBadge(),
                'device_bound' => (bool) $pass->device_fingerprint_hash,
                'created_at_eat' => $pass->created_at?->timezone('Africa/Nairobi')->format('M j, Y g:i A') ?? '—',
                'paid_at_eat' => $pass->paid_at?->timezone('Africa/Nairobi')->format('M j, Y g:i A') ?? '—',
                'last_watched_eat' => $pass->last_watched_at ? $pass->last_watched_at->timezone('Africa/Nairobi')->format('M j, Y g:i A').' ('.$pass->last_watched_at->diffForHumans().')' : '—',
                'expires_at_eat' => $pass->expires_at?->timezone('Africa/Nairobi')->format('M j, Y g:i A') ?? '—',
                'synced_at_eat' => isset($details['synced_at']) ? \Illuminate\Support\Carbon::parse($details['synced_at'])->timezone('Africa/Nairobi')->format('M j, Y g:i A') : null,
                'sync_url' => route('admin.streams.sod.passes.sync', [$liveStream, $pass]),
                'can_sync' => in_array($pass->gateway_code, ['paystack', 'mpesa'], true),
                'details' => $details,
            ];
        }
    @endphp
    <div class="bg-white border border-slate-200 shadow-sm overflow-hidden"
        x-data="{
            passesById: @js($passPayloads),
            activePass: null,
            detailModalOpen: false,
            openPass(id) {
                this.activePass = this.passesById[id] || null;
                this.detailModalOpen = !!this.activePass;
            },
            init() {
                const openId = @js(session('open_pass_id'));
                if (openId && this.passesById[openId]) {
                    this.openPass(openId);
                }
            }
        }"
        x-effect="document.body.classList.toggle('overflow-hidden', detailModalOpen)"
        @keydown.escape.window="detailModalOpen = false">
        <div class="p-4 bg-slate-50 border-b border-slate-200 space-y-3">
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-3">
                <div>
                    <h3 class="text-xs font-bold uppercase tracking-wider text-slate-700 font-headline">
                        SOD Subscribers &amp; Access Control
                    </h3>
                    <p class="text-[11px] text-slate-500">
                        Confirmed/active payments appear first. Click any row or <strong>Details</strong> to audit payment channel (M-Pesa, Card, Bank), location, IP, device, and timestamps.
                    </p>
                </div>

                <form method="GET" action="{{ route('admin.streams.sod', $liveStream) }}" class="flex flex-wrap items-center gap-2">
                    <input type="text" name="search" value="{{ $search }}"
                        placeholder="Search name, phone, email, ref..."
                        class="px-3 py-1.5 text-xs border border-slate-300 rounded bg-white focus:border-[#1b52bc] outline-none w-56">
                    <select name="status" class="px-3 py-1.5 text-xs border border-slate-300 rounded bg-white focus:border-[#1b52bc] outline-none">
                        <option value="all" {{ $statusFilter === 'all' ? 'selected' : '' }}>All Statuses</option>
                        <option value="paid" {{ $statusFilter === 'paid' ? 'selected' : '' }}>Paid / Active</option>
                        <option value="watching" {{ $statusFilter === 'watching' ? 'selected' : '' }}>Watching Now (Live)</option>
                        <option value="free_watching" {{ $statusFilter === 'free_watching' ? 'selected' : '' }}>Free Watching (Audit)</option>
                        <option value="pending" {{ $statusFilter === 'pending' ? 'selected' : '' }}>Pending</option>
                        <option value="expired" {{ $statusFilter === 'expired' ? 'selected' : '' }}>Expired</option>
                        <option value="revoked" {{ $statusFilter === 'revoked' ? 'selected' : '' }}>Revoked</option>
                        <option value="recently_revoked" {{ $statusFilter === 'recently_revoked' ? 'selected' : '' }}>Recently Revoked (2m)</option>
                    </select>
                    <button type="submit"
                        class="px-3.5 py-1.5 bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold uppercase tracking-wider rounded cursor-pointer">
                        Filter
                    </button>
                    @if($search !== '' || $statusFilter !== 'all')
                        <a href="{{ route('admin.streams.sod', $liveStream) }}" class="text-xs text-slate-500 hover:underline px-1">
                            Reset
                        </a>
                    @endif
                </form>
            </div>

            <!-- 1-Click Status Tabs -->
            <div class="flex flex-wrap items-center gap-1.5 text-[11px]">
                <a href="{{ route('admin.streams.sod', ['liveStream' => $liveStream, 'status' => 'all', 'search' => $search]) }}"
                    class="px-2.5 py-1 rounded font-bold border transition {{ $statusFilter === 'all' ? 'bg-slate-900 text-white border-slate-900' : 'bg-white text-slate-600 border-slate-300 hover:border-slate-500' }}">
                    All ({{ $totalAttempts }})
                </a>
                <a href="{{ route('admin.streams.sod', ['liveStream' => $liveStream, 'status' => 'paid', 'search' => $search]) }}"
                    class="px-2.5 py-1 rounded font-bold border transition {{ $statusFilter === 'paid' ? 'bg-emerald-700 text-white border-emerald-700' : 'bg-white text-emerald-700 border-emerald-200 hover:border-emerald-400' }}">
                    Paid / Active ({{ $activeSubscribersCount }})
                </a>
                <a href="{{ route('admin.streams.sod', ['liveStream' => $liveStream, 'status' => 'watching', 'search' => $search]) }}"
                    class="px-2.5 py-1 rounded font-bold border transition {{ $statusFilter === 'watching' ? 'bg-[#0151d6] text-white border-[#0151d6]' : 'bg-white text-[#0151d6] border-blue-200 hover:border-blue-400' }}">
                    Watching Now ({{ $watchingNowCount }})
                </a>
                <a href="{{ route('admin.streams.sod', ['liveStream' => $liveStream, 'status' => 'pending', 'search' => $search]) }}"
                    class="px-2.5 py-1 rounded font-bold border transition {{ $statusFilter === 'pending' ? 'bg-amber-600 text-white border-amber-600' : 'bg-white text-amber-800 border-amber-200 hover:border-amber-400' }}">
                    Pending ({{ $pendingPasses->count() }})
                </a>
                <a href="{{ route('admin.streams.sod', ['liveStream' => $liveStream, 'status' => 'revoked', 'search' => $search]) }}"
                    class="px-2.5 py-1 rounded font-bold border transition {{ $statusFilter === 'revoked' ? 'bg-red-700 text-white border-red-700' : 'bg-white text-red-700 border-red-200 hover:border-red-400' }}">
                    Revoked ({{ $revokedPasses->count() }})
                </a>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-100 text-slate-600 uppercase text-[10px] font-bold tracking-wider border-b border-slate-200">
                    <tr>
                        <th class="py-3 px-4">Order Ref</th>
                        <th class="py-3 px-4">Subscriber</th>
                        <th class="py-3 px-4">Amount &amp; Gateway</th>
                        <th class="py-3 px-4 text-center">Access Status</th>
                        <th class="py-3 px-4">Device &amp; Activity</th>
                        <th class="py-3 px-4 text-right">Manage Access</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($passes as $pass)
                        @php
                            $isExpired = $pass->status === 'paid' && $pass->expires_at && $pass->expires_at->isPast();
                            $channelBadge = $pass->paymentChannelBadge();
                            $displayPhone = $pass->paymentDetails()['mobile_money_number'] ?? $pass->buyer_phone;
                            $displayEmail = $pass->paymentDetails()['customer_email'] ?? $pass->buyer_email;
                        @endphp
                        <tr @click="openPass({{ $pass->id }})" class="hover:bg-blue-50/40 transition cursor-pointer">
                            <td class="py-3 px-4">
                                <button type="button" @click.stop="openPass({{ $pass->id }})"
                                    class="font-mono font-bold text-[#0151d6] hover:underline text-left cursor-pointer">
                                    {{ $pass->order_reference }}
                                </button>
                                @if($pass->external_reference)
                                    <div class="text-[10px] font-mono text-slate-400">Ext: {{ $pass->external_reference }}</div>
                                @endif
                            </td>

                            <td class="py-3 px-4">
                                <div class="font-bold text-slate-900">{{ $pass->buyer_name ?: 'SOD Viewer' }}</div>
                                <div class="text-[11px] text-slate-500">
                                    {{ $displayPhone ?: 'No phone' }}
                                    @if($displayEmail)
                                        &middot; {{ $displayEmail }}
                                    @endif
                                </div>
                            </td>

                            <td class="py-3 px-4">
                                <div class="font-mono font-bold text-slate-900">
                                    {{ $pass->currency }} {{ number_format((float) $pass->amount, 2) }}
                                </div>
                                <div class="flex flex-wrap items-center gap-1 mt-0.5">
                                    <span class="text-[10px] uppercase font-bold text-slate-400">{{ strtoupper((string) $pass->gateway_code) }}</span>
                                    @if($channelBadge)
                                        <span class="px-1.5 py-0.5 rounded bg-slate-100 border border-slate-200 text-slate-700 text-[9px] font-extrabold uppercase tracking-wider">
                                            {{ $channelBadge }}
                                        </span>
                                    @endif
                                </div>
                            </td>

                            <td class="py-3 px-4 text-center">
                                @if($pass->status === 'revoked')
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded bg-red-100 text-red-800 text-[10px] font-black uppercase">
                                        Revoked
                                    </span>
                                @elseif($isExpired)
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded bg-slate-200 text-slate-700 text-[10px] font-black uppercase">
                                        Expired
                                    </span>
                                @elseif($pass->status === 'paid')
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded bg-emerald-100 text-emerald-800 text-[10px] font-black uppercase">
                                        Active / Paid
                                    </span>
                                @else
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded bg-amber-100 text-amber-800 text-[10px] font-black uppercase">
                                        Pending
                                    </span>
                                @endif
                            </td>

                            <td class="py-3 px-4 text-[11px] text-slate-600 space-y-0.5">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    @if($pass->isWatchingNow(2))
                                        <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded bg-emerald-100 text-emerald-800 text-[9px] font-black uppercase">
                                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-600 animate-pulse"></span>
                                            Watching
                                        </span>
                                    @endif
                                    @if($pass->device_fingerprint_hash)
                                        <span class="text-emerald-700 font-semibold">Device Locked</span>
                                    @else
                                        <span class="text-slate-400">Not Bound</span>
                                    @endif
                                </div>
                                <div class="text-[10px] text-slate-400">
                                    {{ $pass->paymentDetails()['country_label'] ?? 'KE' }}
                                    @if(($pass->paymentDetails()['watch_pings'] ?? 0) > 0)
                                        &middot; {{ $pass->paymentDetails()['watch_pings'] }} pings
                                    @endif
                                    &middot; Paid: {{ $pass->paid_at ? $pass->paid_at->timezone('Africa/Nairobi')->format('M d, H:i') : '—' }}
                                    @if($pass->last_watched_at)
                                        &middot; Seen: {{ $pass->last_watched_at->diffForHumans() }}
                                    @endif
                                </div>
                            </td>

                            <td @click.stop class="py-3 px-4 text-right whitespace-nowrap space-x-1.5 cursor-default">
                                <button type="button" @click="openPass({{ $pass->id }})"
                                    class="px-2.5 py-1 rounded bg-slate-900 hover:bg-slate-700 text-white text-[10px] font-bold uppercase tracking-wider transition cursor-pointer">
                                    Details
                                </button>
                                @if($pass->status === 'paid')
                                    <form method="POST" action="{{ route('admin.streams.sod.passes.resend', [$liveStream, $pass]) }}" class="inline">
                                        @csrf
                                        <button type="submit" title="Resend confirmation SMS and Email"
                                            class="px-2.5 py-1 rounded bg-[#1b52bc] hover:bg-blue-800 text-white text-[10px] font-bold uppercase tracking-wider transition cursor-pointer">
                                            Resend SMS/Email
                                        </button>
                                    </form>
                                @endif
                                @if($pass->isPaidAndActive())
                                    <form method="POST" action="{{ route('admin.streams.sod.passes.status', [$liveStream, $pass]) }}" class="inline"
                                        onsubmit="return confirm('Revoke streaming access for {{ $pass->order_reference }}? They will be blocked immediately.')">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="status" value="revoked">
                                        <button type="submit"
                                            class="px-3 py-1 rounded bg-red-600 hover:bg-red-700 text-white text-[10px] font-black uppercase tracking-wider transition cursor-pointer">
                                            Revoke Access
                                        </button>
                                    </form>
                                @else
                                    <form method="POST" action="{{ route('admin.streams.sod.passes.status', [$liveStream, $pass]) }}" class="inline">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="status" value="paid">
                                        <button type="submit"
                                            class="px-3 py-1 rounded bg-emerald-600 hover:bg-emerald-700 text-white text-[10px] font-black uppercase tracking-wider transition cursor-pointer">
                                            Enable Access
                                        </button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-8 text-center text-slate-400">
                                No SOD subscribers found matching your criteria.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($passes->hasPages())
            <div class="p-4 border-t border-slate-200 bg-slate-50">
                {{ $passes->links() }}
            </div>
        @endif

        <!-- PAYMENT DETAILS MODAL -->
        <div x-show="detailModalOpen" x-cloak style="display: none;"
            role="dialog" aria-modal="true" aria-labelledby="sod-payment-detail-title"
            @click.self="detailModalOpen = false"
            class="fixed inset-0 z-50 bg-black/65 backdrop-blur-xs flex items-center justify-center p-3 sm:p-6">
            <template x-if="activePass">
                <div class="bg-white w-full max-w-2xl max-h-[90vh] flex flex-col border border-neutral-200 border-t-4 border-t-[#0151d6] shadow-2xl overflow-hidden">
                    <div class="shrink-0 bg-[#f7f7f7] px-5 sm:px-6 py-4 border-b border-neutral-200 flex items-start justify-between gap-4">
                        <div>
                            <span class="text-[10px] font-bold uppercase tracking-widest text-[#0151d6] block">Payment &amp; Gateway Inspection</span>
                            <h3 id="sod-payment-detail-title" class="text-base font-black font-mono text-[#141414] mt-0.5" x-text="activePass.order_reference"></h3>
                        </div>
                        <button type="button" @click="detailModalOpen = false" aria-label="Close modal"
                            class="w-8 h-8 flex items-center justify-center text-neutral-500 hover:text-[#141414] hover:bg-neutral-200 text-xl font-bold cursor-pointer transition">&times;</button>
                    </div>

                    <div class="flex-1 min-h-0 overflow-y-auto overscroll-contain p-5 sm:p-6 space-y-5 text-xs">
                        <!-- Summary Highlight -->
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                            <div class="p-3.5 bg-slate-50 border border-slate-200">
                                <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-500">Amount Charged</span>
                                <span class="block text-base font-black font-mono text-emerald-700 mt-1" x-text="activePass.currency + ' ' + activePass.amount_formatted"></span>
                            </div>
                            <div class="p-3.5 bg-slate-50 border border-slate-200">
                                <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-500">Payment Channel</span>
                                <span class="block text-sm font-black text-slate-900 mt-1" x-text="activePass.details.method_label || activePass.gateway_code"></span>
                            </div>
                            <div class="p-3.5 bg-slate-50 border border-slate-200">
                                <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-500">Gateway Status</span>
                                <span class="block text-sm font-black uppercase text-slate-900 mt-1" x-text="activePass.details.gateway_status || activePass.status"></span>
                            </div>
                        </div>

                        <!-- Gateway & Instrument Breakdown -->
                        <div class="border border-slate-200 divide-y divide-slate-100">
                            <div class="px-4 py-2.5 bg-slate-100 font-bold uppercase tracking-wider text-[10px] text-slate-600">
                                Gateway Breakdown (M-Pesa / Card / Fees)
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-2 divide-y sm:divide-y-0 sm:divide-x divide-slate-100">
                                <div class="p-3.5 space-y-2">
                                    <div><span class="text-slate-400">Gateway:</span> <strong class="text-slate-900" x-text="activePass.gateway_code"></strong></div>
                                    <div><span class="text-slate-400">Channel:</span> <strong class="text-slate-900 uppercase" x-text="activePass.details.channel || '—'"></strong></div>
                                    <div><span class="text-slate-400">Bank / Provider:</span> <strong class="text-slate-900" x-text="activePass.details.bank || '—'"></strong></div>
                                    <div><span class="text-slate-400">Card / Account:</span> <strong class="text-slate-900 font-mono" x-text="(activePass.details.brand || activePass.details.card_type || '') + (activePass.details.last4 ? ' •••• ' + activePass.details.last4 : (activePass.details.account_name || '—'))"></strong></div>
                                    <div x-show="activePass.details.exp_month"><span class="text-slate-400">Card Expiry:</span> <strong class="text-slate-900 font-mono" x-text="(activePass.details.exp_month || '') + '/' + (activePass.details.exp_year || '')"></strong></div>
                                </div>
                                <div class="p-3.5 space-y-2">
                                    <div><span class="text-slate-400">Gateway TX ID:</span> <strong class="text-slate-900 font-mono" x-text="activePass.details.transaction_id || '—'"></strong></div>
                                    <div><span class="text-slate-400">Receipt / Ext Ref:</span> <strong class="text-slate-900 font-mono" x-text="activePass.details.receipt_number || activePass.external_reference || '—'"></strong></div>
                                    <div><span class="text-slate-400">Gateway Fee:</span> <strong class="text-slate-900 font-mono" x-text="activePass.details.fees !== undefined && activePass.details.fees !== null ? (activePass.currency + ' ' + Number(activePass.details.fees).toFixed(2)) : '—'"></strong></div>
                                    <div><span class="text-slate-400">Net Settlement:</span> <strong class="text-emerald-700 font-mono" x-text="activePass.details.net_amount !== undefined && activePass.details.net_amount !== null ? (activePass.currency + ' ' + Number(activePass.details.net_amount).toFixed(2)) : '—'"></strong></div>
                                    <div><span class="text-slate-400">Response Message:</span> <strong class="text-slate-800" x-text="activePass.details.gateway_response || '—'"></strong></div>
                                </div>
                            </div>
                        </div>

                        <!-- Payer, Location & Device Audit -->
                        <div class="border border-slate-200 divide-y divide-slate-100">
                            <div class="px-4 py-2.5 bg-slate-100 font-bold uppercase tracking-wider text-[10px] text-slate-600">
                                Subscriber, Location &amp; Device Audit
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-2 divide-y sm:divide-y-0 sm:divide-x divide-slate-100">
                                <div class="p-3.5 space-y-2">
                                    <div><span class="text-slate-400">Name:</span> <strong class="text-slate-900" x-text="activePass.buyer_name"></strong></div>
                                    <div><span class="text-slate-400">Phone / M-Pesa No:</span> <strong class="text-slate-900 font-mono" x-text="activePass.buyer_phone || '—'"></strong></div>
                                    <div><span class="text-slate-400">Email:</span> <strong class="text-slate-900" x-text="activePass.buyer_email || '—'"></strong></div>
                                    <div><span class="text-slate-400">Checkout Location:</span> <strong class="text-slate-900" x-text="activePass.details.country_label || 'Kenya (KE)'"></strong></div>
                                    <div><span class="text-slate-400">Watching Location:</span> <strong :class="activePass.details.location_mismatch ? 'text-amber-700' : 'text-slate-900'" x-text="(activePass.details.watch_country_label || activePass.details.country_label || 'Kenya (KE)') + (activePass.details.location_mismatch ? ' (Region Shift!)' : '')"></strong></div>
                                    <div><span class="text-slate-400">Pricing Tier:</span> <strong class="text-slate-900" x-text="activePass.details.pricing_tier || 'Standard'"></strong></div>
                                    <div><span class="text-slate-400">Checkout / Watch IP:</span> <strong class="text-slate-900 font-mono" x-text="(activePass.details.watch_ip || activePass.details.ip_address || '—')"></strong></div>
                                </div>
                                <div class="p-3.5 space-y-2">
                                    <div><span class="text-slate-400">Device Lock:</span> <strong :class="activePass.device_bound ? 'text-emerald-700' : 'text-slate-500'" x-text="activePass.device_bound ? 'Locked to Buyer Browser' : 'Not Bound Yet'"></strong></div>
                                    <div><span class="text-slate-400">Browser / OS:</span> <strong class="text-slate-900" x-text="activePass.details.device_summary || '—'"></strong></div>
                                    <div><span class="text-slate-400">Watch Heartbeats:</span> <strong class="text-slate-900 font-mono" x-text="(activePass.details.watch_pings || 0) + ' ping(s)' + (activePass.details.is_watching_now ? ' · WATCHING NOW' : '')"></strong></div>
                                    <div><span class="text-slate-400">Initiated (EAT):</span> <strong class="text-slate-900" x-text="activePass.created_at_eat"></strong></div>
                                    <div><span class="text-slate-400">Paid At (EAT):</span> <strong class="text-slate-900" x-text="activePass.paid_at_eat"></strong></div>
                                    <div><span class="text-slate-400">Last Watched (EAT):</span> <strong class="text-slate-900" x-text="activePass.last_watched_eat"></strong></div>
                                    <div><span class="text-slate-400">Expires (EAT):</span> <strong class="text-slate-900" x-text="activePass.expires_at_eat"></strong></div>
                                    <div x-show="activePass.synced_at_eat"><span class="text-slate-400">Gateway Synced:</span> <strong class="text-slate-700" x-text="activePass.synced_at_eat"></strong></div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="shrink-0 px-5 sm:px-6 py-3.5 bg-[#f7f7f7] border-t border-neutral-200 flex flex-wrap items-center justify-between gap-2">
                        <template x-if="activePass.can_sync">
                            <form method="POST" :action="activePass.sync_url">
                                @csrf
                                <button type="submit"
                                    class="px-4 py-2 bg-[#0151d6] hover:bg-[#0040ad] text-white text-xs font-bold uppercase tracking-wider cursor-pointer transition">
                                    Sync Live Details from Gateway
                                </button>
                            </form>
                        </template>
                        <button type="button" @click="detailModalOpen = false"
                            class="ml-auto px-4 py-2 border border-neutral-300 bg-white hover:border-[#141414] text-[#141414] text-xs font-bold uppercase cursor-pointer transition">
                            Close
                        </button>
                    </div>
                </div>
            </template>
        </div>
    </div>
</div>
@endsection
