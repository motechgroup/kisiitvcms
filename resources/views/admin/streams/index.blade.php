@extends('layouts.admin')

@section('title', 'Live Stream Studio & Broadcast Management')
@section('page_title', 'Live Stream Broadcast Studio (YouTube, Twitch & Facebook)')

@section('content')
<div class="space-y-8" x-data="{
    createModalOpen: false,
    editModalOpen: false,
    createPlatform: 'youtube',
    createStatus: 'live',
    createIsSod: false,
    createDate: '',
    createHour: '6',
    createMinute: '00',
    createPeriod: 'PM',
    editDate: '',
    editHour: '6',
    editMinute: '00',
    editPeriod: 'PM',
    activeStream: null,
    to24h(dateStr, hour12, minute, period) {
        if (!dateStr) return '';
        let h = parseInt(hour12, 10) || 12;
        if (period === 'PM' && h < 12) h += 12;
        if (period === 'AM' && h === 12) h = 0;
        const hh = String(h).padStart(2, '0');
        const mm = String(minute || '00').padStart(2, '0');
        return `${dateStr} ${hh}:${mm}:00`;
    },
    openEditStream(stream, localScheduled) {
        this.activeStream = stream;
        if (localScheduled) {
            const parts = localScheduled.split(' ');
            this.editDate = parts[0] || '';
            const t = (parts[1] || '18:00').split(':');
            let h24 = parseInt(t[0], 10) || 0;
            this.editPeriod = h24 >= 12 ? 'PM' : 'AM';
            let h12 = h24 % 12;
            if (h12 === 0) h12 = 12;
            this.editHour = String(h12);
            this.editMinute = String(t[1] || '00').padStart(2, '0');
        } else {
            this.editDate = '';
            this.editHour = '6';
            this.editMinute = '00';
            this.editPeriod = 'PM';
        }
        this.editModalOpen = true;
    }
}">

    <!-- Header & Action Bar -->
    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 bg-white p-5 border border-slate-200 shadow-sm">
        <div>
            <h2 class="text-base font-bold text-slate-900 font-headline">Live Streaming &amp; Public Broadcast Selector</h2>
            <p class="text-xs text-slate-500 mt-0.5">
                Configure <strong>YouTube</strong>, <strong>Facebook Live</strong>, or <strong>Twitch (JavaScript Video Player Embed)</strong> streams. Only <strong>one stream at a time</strong> is served to the public.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5 shrink-0">
            <!-- Global Live Donations Master Switch -->
            <form method="POST" action="{{ route('admin.streams.toggle-global-donations') }}">
                @csrf
                @method('PATCH')
                <button type="submit"
                    class="px-3.5 py-2 text-xs font-bold uppercase tracking-wider rounded border transition cursor-pointer flex items-center space-x-1.5 {{ $globalDonationsEnabled ? 'bg-emerald-50 border-emerald-300 text-emerald-800 hover:bg-emerald-100' : 'bg-slate-100 border-slate-300 text-slate-600 hover:bg-slate-200' }}">
                    <span class="w-2 h-2 rounded-full {{ $globalDonationsEnabled ? 'bg-emerald-600' : 'bg-slate-400' }}"></span>
                    <span>Global Live Donations: {{ $globalDonationsEnabled ? 'ACTIVE' : 'DISABLED' }}</span>
                </button>
            </form>

            <a href="{{ route('admin.payment-gateways.index') }}"
                class="px-3.5 py-2 bg-slate-800 hover:bg-slate-900 text-white text-xs font-bold uppercase tracking-wider rounded transition">
                Payment Gateways ({{ $activeGateways->count() }})
            </a>

            <button type="button" @click="createModalOpen = true"
                class="px-4 py-2 bg-[#d9252a] hover:bg-red-700 text-white text-xs font-bold uppercase tracking-wider rounded transition flex items-center space-x-1.5 shadow cursor-pointer">
                <span>+</span>
                <span>New Live Stream</span>
            </button>
        </div>
    </div>

    <!-- Stats Overview -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white p-4 border border-slate-200 shadow-sm">
            <span class="text-[10px] font-bold uppercase text-slate-400 block">Public Stream On Air</span>
            <span class="text-xl font-black text-[#d9252a] mt-1 block font-headline">{{ $liveCount }} ACTIVE</span>
        </div>
        <div class="bg-white p-4 border border-slate-200 shadow-sm">
            <span class="text-[10px] font-bold uppercase text-slate-400 block">SOD Pay-Per-View Revenue</span>
            <span class="text-xl font-black text-amber-600 mt-1 block font-headline">KES {{ number_format($totalSodRevenue, 0) }}</span>
        </div>
        <div class="bg-white p-4 border border-slate-200 shadow-sm">
            <span class="text-[10px] font-bold uppercase text-slate-400 block">Total Viewer Donations Raised</span>
            <span class="text-xl font-black text-emerald-600 mt-1 block font-headline">KES {{ number_format($totalDonationsRaised, 2) }}</span>
        </div>
        <div class="bg-white p-4 border border-slate-200 shadow-sm">
            <span class="text-[10px] font-bold uppercase text-slate-400 block">Enabled Payment Methods</span>
            <span class="text-xs font-bold text-[#1b52bc] mt-2 block uppercase">
                {{ $activeGateways->pluck('code')->map(fn($c) => strtoupper($c))->join(' • ') ?: 'None Active' }}
            </span>
        </div>
    </div>

    <!-- Configured Streams Table -->
    <div class="bg-white border border-slate-200 shadow-sm overflow-hidden">
        <div class="p-4 bg-slate-50 border-b border-slate-200 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
            <div>
                <h3 class="text-xs font-bold uppercase tracking-wider text-slate-700 font-headline">
                    Configured Live Streams — Select Which Single Stream Is Served to the Public
                </h3>
                <p class="text-[11px] text-slate-500">Clicking "Serve to Public" on any stream automatically makes it the exclusive public broadcast.</p>
            </div>
            <a href="{{ route('live.index') }}" target="_blank" class="text-xs font-bold text-[#1b52bc] hover:underline shrink-0">
                Open Public Live Studio &rarr;
            </a>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-100 text-slate-600 uppercase text-[10px] font-bold tracking-wider border-b border-slate-200">
                    <tr>
                        <th class="py-3 px-4">Broadcast Title</th>
                        <th class="py-3 px-4">Platform</th>
                        <th class="py-3 px-4 text-center">Public Broadcast Selection</th>
                        <th class="py-3 px-4 text-center">Live Donations</th>
                        <th class="py-3 px-4">Donations Raised</th>
                        <th class="py-3 px-4 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($streams as $stream)
                        @php
                            $isPublicStream = $stream->is_active && $stream->status === 'live';
                            $isStreamInHero = (string) \App\Models\SiteSetting::get('hero_spotlight_type', '') === 'stream'
                                && (int) \App\Models\SiteSetting::get('hero_spotlight_id', 0) === $stream->id;
                        @endphp
                        <tr class="{{ $isPublicStream ? 'bg-red-50/40' : 'hover:bg-slate-50' }} transition">
                            <td class="py-3.5 px-4">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    @if($stream->is_sod)
                                        <span class="bg-amber-400 text-slate-950 text-[9px] font-black uppercase px-2 py-0.5 rounded">
                                            SOD · {{ $stream->sod_currency }} {{ number_format((float) $stream->sod_price, 0) }}
                                        </span>
                                        <span class="bg-slate-800 text-slate-200 text-[9px] font-bold uppercase px-1.5 py-0.5 rounded">
                                            {{ $stream->serve_on_main_live ? 'On /live' : 'Direct Link Only' }}
                                        </span>
                                    @elseif($isPublicStream)
                                        <span class="bg-[#d9252a] text-white text-[9px] font-black uppercase px-2 py-0.5 rounded flex items-center space-x-1">
                                            <span class="w-1.5 h-1.5 rounded-full bg-white animate-ping"></span>
                                            <span>PUBLIC STREAM</span>
                                        </span>
                                    @endif
                                    <span class="font-bold text-slate-900 text-sm">
                                        {{ $stream->title }}
                                    </span>
                                </div>
                                @if($stream->is_sod)
                                    @php
                                        $adminSodShareUrl = $stream->sodShareUrl();
                                        $adminSodShareText = 'Watch "'.$stream->title.'" live on Kisii TV Streaming On Demand';
                                    @endphp
                                    <div class="flex flex-wrap items-center gap-1.5 mt-1.5">
                                        <code class="text-[10px] text-[#1b52bc] bg-blue-50 px-1.5 py-0.5 rounded font-mono truncate max-w-xs">{{ $stream->sodUrl() }}</code>
                                        <button type="button"
                                            onclick="navigator.clipboard.writeText('{{ $adminSodShareUrl }}'); this.innerText='Copied!'; setTimeout(() => this.innerText='Copy Link', 1800);"
                                            class="px-2 py-0.5 rounded bg-slate-900 hover:bg-slate-700 text-white text-[10px] font-bold cursor-pointer">
                                            Copy Link
                                        </button>
                                        <a href="https://api.whatsapp.com/send?text={{ urlencode($adminSodShareText.' - '.$adminSodShareUrl) }}"
                                            target="_blank" rel="noopener" title="Share on WhatsApp"
                                            class="px-2 py-0.5 rounded bg-emerald-600 hover:bg-emerald-700 text-white text-[10px] font-bold">
                                            WhatsApp
                                        </a>
                                        <a href="https://www.facebook.com/sharer/sharer.php?u={{ urlencode($adminSodShareUrl) }}"
                                            target="_blank" rel="noopener" title="Share on Facebook"
                                            class="px-2 py-0.5 rounded bg-blue-600 hover:bg-blue-700 text-white text-[10px] font-bold">
                                            Facebook
                                        </a>
                                        <a href="https://twitter.com/intent/tweet?text={{ urlencode($adminSodShareText) }}&url={{ urlencode($adminSodShareUrl) }}&via=kisiitv"
                                            target="_blank" rel="noopener" title="Share on X"
                                            class="px-2 py-0.5 rounded bg-slate-800 hover:bg-black text-white text-[10px] font-bold">
                                            X
                                        </a>
                                    </div>
                                @else
                                    <div class="text-[11px] text-slate-400 font-mono truncate max-w-md mt-0.5">
                                        {{ Str::limit($stream->embed_url ?: $stream->stream_url, 80) }}
                                    </div>
                                @endif
                            </td>

                            <td class="py-3.5 px-4">
                                <span class="px-2.5 py-1 rounded text-[10px] font-black uppercase tracking-wider
                                    {{ $stream->platform === 'youtube' ? 'bg-red-100 text-red-800' : '' }}
                                    {{ $stream->platform === 'facebook' ? 'bg-blue-100 text-blue-800' : '' }}
                                    {{ $stream->platform === 'twitch' ? 'bg-purple-100 text-purple-800' : '' }}
                                    {{ $stream->platform === 'blank' ? 'bg-amber-100 text-amber-900' : '' }}
                                    {{ $stream->platform === 'custom' ? 'bg-slate-100 text-slate-700' : '' }}">
                                    {{ $stream->platform === 'blank' ? 'Blank Feed' : ucfirst($stream->platform) }}
                                </span>
                            </td>

                            <td class="py-3.5 px-4 text-center">
                                @php
                                    $isDefaultLive = $stream->is_active && $stream->serve_on_main_live && in_array($stream->status, ['live', 'scheduled'], true);
                                @endphp
                                <div class="inline-flex flex-col items-center gap-1.5">
                                    @if($isDefaultLive)
                                        <span class="inline-flex items-center space-x-1.5 px-3 py-1 rounded bg-emerald-600 text-white text-[10px] font-black uppercase tracking-wider shadow-sm">
                                            <span class="w-1.5 h-1.5 rounded-full bg-white animate-ping"></span>
                                            <span>Default /live Stream</span>
                                        </span>
                                    @elseif($stream->is_sod && $stream->is_active)
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded bg-indigo-100 text-indigo-900 text-[10px] font-black uppercase">
                                            Paid Event Link Only
                                        </span>
                                    @endif

                                    @if($stream->status === 'scheduled' && $stream->is_active)
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded bg-amber-100 text-amber-900 text-[10px] font-black uppercase">
                                            Scheduled{{ $stream->scheduled_at ? ' · '.$stream->scheduled_at->timezone('Africa/Nairobi')->format('M j, g:i A') : '' }}
                                        </span>
                                        <form method="POST" action="{{ route('admin.streams.go-live', $stream) }}" class="inline">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit"
                                                class="px-2.5 py-1 rounded bg-[#d9252a] hover:bg-red-700 text-white text-[10px] font-black uppercase tracking-wider transition cursor-pointer">
                                                Go Live Now
                                            </button>
                                        </form>
                                    @endif

                                    @if($isDefaultLive)
                                        @if($stream->is_sod)
                                            <form method="POST" action="{{ route('admin.streams.set-event-link-only', $stream) }}" class="inline">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" title="Keep /sod link active for paid events, but stop serving it as default /live"
                                                    class="px-2.5 py-1 rounded bg-slate-200 hover:bg-slate-800 text-slate-700 hover:text-white text-[10px] font-bold uppercase transition cursor-pointer">
                                                    Event Link Only
                                                </button>
                                            </form>
                                        @else
                                            <form method="POST" action="{{ route('admin.streams.toggle-status', $stream) }}" class="inline">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" title="Take this stream off the public site"
                                                    class="px-2.5 py-1 rounded bg-slate-200 hover:bg-red-600 text-slate-700 hover:text-white text-[10px] font-bold uppercase transition cursor-pointer">
                                                    Stop
                                                </button>
                                            </form>
                                        @endif
                                    @else
                                        <form method="POST" action="{{ route('admin.streams.activate-public', $stream) }}" class="inline">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" title="Make this the primary default stream served on /live"
                                                class="inline-flex items-center space-x-1 px-3 py-1 rounded bg-[#1b52bc] hover:bg-blue-800 text-white text-[10px] font-black uppercase tracking-wider transition shadow-sm cursor-pointer">
                                                <span>Set as Default /live</span>
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>

                            <td class="py-3.5 px-4 text-center">
                                @if($stream->is_sod)
                                    <div class="flex flex-col items-center gap-1.5">
                                        <a href="{{ route('admin.streams.sod', $stream) }}"
                                            class="inline-flex items-center px-2.5 py-1 rounded bg-amber-100 hover:bg-amber-200 text-amber-900 text-[10px] font-black uppercase transition">
                                            Paywall ({{ $stream->paid_access_passes_count ?? 0 }} paid)
                                        </a>
                                        <form method="POST" action="{{ route('admin.streams.toggle-header-promo', $stream) }}" class="inline">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit"
                                                class="px-2 py-0.5 rounded text-[9px] font-black uppercase tracking-wider transition cursor-pointer {{ $stream->promote_in_header ? 'bg-[#d9252a] text-white hover:bg-red-700' : 'bg-slate-100 text-slate-600 hover:bg-amber-100 hover:text-amber-900' }}">
                                                {{ $stream->promote_in_header ? '★ In Header Banner' : 'Promote in Header' }}
                                            </button>
                                        </form>
                                        <form method="POST" action="{{ route('admin.streams.toggle-hero', $stream) }}" class="inline">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit"
                                                class="px-2 py-0.5 rounded text-[9px] font-black uppercase tracking-wider transition cursor-pointer {{ $isStreamInHero ? 'bg-[#1b52bc] text-white hover:bg-blue-800' : 'bg-slate-100 text-slate-600 hover:bg-blue-100 hover:text-[#1b52bc]' }}">
                                                {{ $isStreamInHero ? '★ In Home Hero' : 'Show in Hero' }}
                                            </button>
                                        </form>
                                    </div>
                                @else
                                    <div class="flex flex-col items-center gap-1.5">
                                        <form method="POST" action="{{ route('admin.streams.toggle-donations', $stream) }}" class="inline">
                                            @csrf
                                            @method('PATCH')
                                            @if($stream->donations_enabled)
                                                <button type="submit" title="Click to disable donations for this stream"
                                                    class="inline-flex items-center space-x-1 px-2.5 py-1 rounded bg-emerald-100 text-emerald-800 text-[10px] font-black uppercase hover:bg-red-100 hover:text-red-800 transition cursor-pointer">
                                                    <span>✓ Donate Active</span>
                                                </button>
                                            @else
                                                <button type="submit" title="Click to enable donations for this stream"
                                                    class="inline-flex items-center space-x-1 px-2.5 py-1 rounded bg-slate-100 text-slate-500 text-[10px] font-black uppercase hover:bg-emerald-100 hover:text-emerald-800 transition cursor-pointer">
                                                    <span>Donate Disabled</span>
                                                </button>
                                            @endif
                                        </form>
                                        <form method="POST" action="{{ route('admin.streams.toggle-hero', $stream) }}" class="inline">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit"
                                                class="px-2 py-0.5 rounded text-[9px] font-black uppercase tracking-wider transition cursor-pointer {{ $isStreamInHero ? 'bg-[#1b52bc] text-white hover:bg-blue-800' : 'bg-slate-100 text-slate-600 hover:bg-blue-100 hover:text-[#1b52bc]' }}">
                                                {{ $isStreamInHero ? '★ In Home Hero' : 'Show in Hero' }}
                                            </button>
                                        </form>
                                    </div>
                                @endif
                            </td>

                            <td class="py-3.5 px-4 font-mono">
                                @if($stream->is_sod)
                                    <div class="font-bold text-amber-700">
                                        {{ $stream->sod_currency }} {{ number_format((float) ($stream->paid_access_passes_sum_amount ?? 0), 0) }}
                                    </div>
                                @else
                                    <div class="font-bold text-emerald-700">
                                        KES {{ number_format((float) ($stream->completed_donations_sum_amount ?? 0), 0) }}
                                    </div>
                                @endif
                            </td>

                            <td class="py-3.5 px-4 text-right space-x-2 whitespace-nowrap">
                                @if($stream->is_sod)
                                    <a href="{{ route('admin.streams.sod', $stream) }}" class="text-amber-700 hover:underline font-bold">
                                        Subscribers &amp; Finance
                                    </a>
                                @endif
                                <a href="{{ $stream->is_sod ? $stream->sodUrl() : route('live.index') }}" target="_blank" class="text-emerald-700 hover:underline font-semibold">
                                    Preview
                                </a>
                                <button type="button"
                                    @click="openEditStream({{ Js::from($stream) }}, {{ Js::from($stream->scheduled_at?->timezone('Africa/Nairobi')->format('Y-m-d H:i')) }})"
                                    class="text-blue-600 hover:underline font-semibold cursor-pointer">
                                    Edit
                                </button>
                                <form method="POST" action="{{ route('admin.streams.destroy', $stream) }}" class="inline" onsubmit="return confirm('Delete this live stream?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-red-600 hover:underline font-semibold cursor-pointer">Delete</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-8 text-center text-slate-400">
                                No live streams configured yet. Click "+ New Live Stream" to add a YouTube, Facebook, or Twitch broadcast.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- CREATE LIVE STREAM MODAL -->
    <div x-show="createModalOpen" x-cloak style="display: none;"
        class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4"
        x-transition>
        <div @click.outside="createModalOpen = false" class="bg-white w-full max-w-xl rounded-lg shadow-2xl border border-slate-200 overflow-hidden">
            <div class="bg-[#0a1c3d] text-white px-6 py-4 flex items-center justify-between">
                <h3 class="text-sm font-bold uppercase tracking-wider font-headline">Add New Live Stream Broadcast</h3>
                <button type="button" @click="createModalOpen = false" class="text-slate-400 hover:text-white text-lg cursor-pointer">&times;</button>
            </div>

            <form method="POST" action="{{ route('admin.streams.store') }}" enctype="multipart/form-data" class="p-6 space-y-4 text-xs">
                @csrf

                <div>
                    <label class="block font-bold uppercase text-slate-700 mb-1">Stream / Event Title *</label>
                    <input type="text" name="title" required placeholder="e.g. Kisii Mega Concert Live Stream"
                        class="w-full border border-slate-300 rounded px-3 py-2 focus:outline-none focus:border-[#1b52bc]">
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block font-bold uppercase text-slate-700 mb-1">Broadcast Status *</label>
                        <select name="status" x-model="createStatus" class="w-full border border-slate-300 rounded px-3 py-2 bg-white focus:outline-none focus:border-[#1b52bc]">
                            <option value="live">Live Now</option>
                            <option value="scheduled">Scheduled (Upcoming Event + Countdown)</option>
                            <option value="ended">Ended / Archive</option>
                        </select>
                    </div>
                    <div>
                        <label class="block font-bold uppercase text-slate-700 mb-1">Scheduled Date <span x-show="createStatus === 'scheduled'">*</span></label>
                        <input type="date" x-model="createDate" :required="createStatus === 'scheduled'"
                            class="w-full border border-slate-300 rounded px-3 py-2 focus:outline-none focus:border-[#1b52bc]">
                    </div>
                </div>

                <div>
                    <label class="block font-bold uppercase text-slate-700 mb-1">Scheduled Time (12-Hour Clock · AM/PM)</label>
                    <div class="grid grid-cols-3 gap-2">
                        <select x-model="createHour" class="border border-slate-300 rounded px-2.5 py-2 bg-white focus:outline-none focus:border-[#1b52bc]">
                            @for($h = 1; $h <= 12; $h++)
                                <option value="{{ $h }}">{{ $h }}</option>
                            @endfor
                        </select>
                        <select x-model="createMinute" class="border border-slate-300 rounded px-2.5 py-2 bg-white focus:outline-none focus:border-[#1b52bc]">
                            @foreach(['00','05','10','15','20','25','30','35','40','45','50','55'] as $m)
                                <option value="{{ $m }}">:{{ $m }}</option>
                            @endforeach
                        </select>
                        <select x-model="createPeriod" class="border border-slate-300 rounded px-2.5 py-2 bg-white font-bold focus:outline-none focus:border-[#1b52bc]">
                            <option value="AM">AM</option>
                            <option value="PM">PM</option>
                        </select>
                    </div>
                    <input type="hidden" name="scheduled_at" :value="to24h(createDate, createHour, createMinute, createPeriod)">
                </div>

                <div>
                    <label class="block font-bold uppercase text-slate-700 mb-1">Event / Stream Poster Image (Shown on Page &amp; Shared Links)</label>
                    <input type="file" name="poster" accept="image/*"
                        class="w-full border border-slate-300 rounded px-3 py-1.5 bg-white text-xs">
                    <p class="text-[11px] text-slate-400 mt-1">Upload the concert/event poster (JPG/PNG/WebP, max 5MB). When the link is shared on WhatsApp/Facebook/X, this poster appears as the preview image.</p>
                </div>

                <div>
                    <label class="block font-bold uppercase text-slate-700 mb-1">Stream Source / Platform *</label>
                    <select name="platform" x-model="createPlatform" required class="w-full border border-slate-300 rounded px-3 py-2 bg-white focus:outline-none focus:border-[#1b52bc]">
                        <option value="blank">Blank Feed (Countdown / Waiting Screen — No Video Yet)</option>
                        <option value="youtube">YouTube Live</option>
                        <option value="twitch">Twitch (JavaScript or Iframe Embed)</option>
                        <option value="facebook">Facebook Live</option>
                        <option value="custom">Custom Embed URL</option>
                    </select>
                </div>

                <!-- BLANK FEED INFO -->
                <template x-if="createPlatform === 'blank'">
                    <div class="bg-amber-50 border border-amber-200 rounded-lg p-3.5 text-[11px] text-amber-900">
                        <strong>Blank Feed Selected:</strong> No video player will be shown yet. Both unpaid visitors and already-paid subscribers will see your <strong>Event Poster</strong> and live <strong>Event Starts In</strong> countdown until you switch the source to YouTube, Twitch, Facebook, or Custom.
                    </div>
                </template>

                <!-- TWITCH SETTINGS: JAVASCRIPT OR IFRAME EMBED CODE (NO CHANNEL URL REQUIRED) -->
                <template x-if="createPlatform === 'twitch'">
                    <div class="bg-purple-50/60 border border-purple-200 rounded-lg p-4 space-y-2">
                        <label class="block font-bold uppercase text-purple-900">Twitch Embed Code (JavaScript or Iframe) <span x-show="createStatus !== 'scheduled'">*</span></label>
                        <textarea name="embed_url" rows="5" :required="createStatus !== 'scheduled'"
                            placeholder='Paste either Twitch Iframe code or Twitch JavaScript embed snippet (optional while scheduled)...'
                            class="w-full border border-purple-300 rounded px-3 py-2 font-mono text-[11px] bg-white focus:outline-none focus:border-purple-600"></textarea>
                    </div>
                </template>

                <!-- YOUTUBE / FACEBOOK / CUSTOM SETTINGS -->
                <template x-if="createPlatform !== 'twitch' && createPlatform !== 'blank'">
                    <div class="space-y-4">
                        <div>
                            <label class="block font-bold uppercase text-slate-700 mb-1">Stream URL or Embed Code (Public or Unlisted YouTube / Facebook) <span x-show="createStatus !== 'scheduled'">*</span></label>
                            <input type="text" name="stream_url" :required="createStatus !== 'scheduled'"
                                placeholder="Paste Public or Unlisted YouTube / Facebook link (optional while scheduled — add before going live)"
                                class="w-full border border-slate-300 rounded px-3 py-2 focus:outline-none focus:border-[#1b52bc]">
                            <p class="text-[11px] text-slate-400 mt-1">For scheduled events, you can leave this blank now and paste the live stream URL right before clicking <strong>Go Live Now</strong>.</p>
                        </div>
                    </div>
                </template>

                <div>
                    <label class="block font-bold uppercase text-slate-700 mb-1">Broadcast Description (Optional)</label>
                    <textarea name="description" rows="2" placeholder="Summary of the live broadcast..."
                        class="w-full border border-slate-300 rounded px-3 py-2 focus:outline-none focus:border-[#1b52bc]"></textarea>
                </div>

                <!-- SOD (Streaming On Demand — Paid Pay-Per-View) Configuration -->
                <div class="p-4 rounded-xl bg-amber-50 border border-amber-200 space-y-3">
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="checkbox" name="is_sod" value="1" x-model="createIsSod" class="rounded text-amber-600">
                        <span class="font-black uppercase text-amber-950">SOD (Streaming On Demand — Paid Pay-Per-View)</span>
                    </label>
                    <p class="text-[11px] text-amber-800">
                        Viewers must pay to unlock playback. Access is locked to the buyer's device (sharing the link will not work), and no Donate button is shown.
                    </p>

                    <div x-show="createIsSod" x-cloak class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-1">
                        <div>
                            <label class="block font-bold uppercase text-amber-900 mb-1">Stream Price (KES) *</label>
                            <input type="number" name="sod_price" min="0" step="any" value="300" :required="createIsSod"
                                class="w-full border border-amber-300 bg-white rounded px-3 py-2 font-mono font-bold">
                        </div>
                        <div class="flex items-end pb-1.5">
                            <label class="flex items-center gap-2 cursor-pointer">
                                <input type="checkbox" name="serve_on_main_live" value="1" class="rounded text-[#1b52bc]">
                                <span class="font-bold text-slate-800">Also serve on main <code>/live</code> page (leave unchecked for direct link only)</span>
                            </label>
                        </div>
                        <div class="sm:col-span-2">
                            <input type="hidden" name="promote_in_header" value="0">
                            <label class="flex items-center gap-2 cursor-pointer">
                                <input type="checkbox" name="promote_in_header" value="1" checked class="rounded text-[#d9252a]">
                                <span class="font-bold text-amber-950">Promote this SOD stream in the public site header banner (like upcoming events)</span>
                            </label>
                        </div>
                    </div>
                </div>

                <div x-show="!createIsSod" class="pt-2 border-t border-slate-100">
                    <label class="block font-bold uppercase text-slate-700 mb-1">Donation Modal Heading</label>
                    <input type="text" name="donation_call_to_action" value="Support Kisii TV Live Coverage"
                        class="w-full border border-slate-300 rounded px-3 py-2 focus:outline-none focus:border-[#1b52bc]">
                </div>

                <div class="flex flex-col sm:flex-row sm:items-center gap-4 pt-2">
                    <label class="flex items-center space-x-2 cursor-pointer">
                        <input type="checkbox" name="is_active" value="1" checked class="rounded text-[#d9252a]">
                        <span class="font-bold text-slate-800" x-text="createIsSod ? 'Activate SOD Stream Link Now' : 'Serve this stream to Public now (replaces current public stream)'"></span>
                    </label>
                    <label x-show="!createIsSod" class="flex items-center space-x-2 cursor-pointer">
                        <input type="checkbox" name="donations_enabled" value="1" checked class="rounded text-emerald-600">
                        <span class="font-bold text-slate-800">Activate Donations</span>
                    </label>
                </div>

                <div class="flex items-center justify-end space-x-3 pt-4 border-t border-slate-200">
                    <button type="button" @click="createModalOpen = false" class="px-4 py-2 rounded bg-slate-100 text-slate-700 font-bold cursor-pointer">Cancel</button>
                    <button type="submit" class="px-5 py-2 rounded bg-[#d9252a] hover:bg-red-700 text-white font-bold uppercase tracking-wider cursor-pointer">
                        Save &amp; Launch Stream
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- EDIT LIVE STREAM MODAL -->
    <div x-show="editModalOpen" x-cloak style="display: none;"
        class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4"
        x-transition>
        <div @click.outside="editModalOpen = false" class="bg-white w-full max-w-xl rounded-lg shadow-2xl border border-slate-200 overflow-hidden">
            <div class="bg-[#0a1c3d] text-white px-6 py-4 flex items-center justify-between">
                <h3 class="text-sm font-bold uppercase tracking-wider font-headline">Edit Live Stream Broadcast</h3>
                <button type="button" @click="editModalOpen = false" class="text-slate-400 hover:text-white text-lg cursor-pointer">&times;</button>
            </div>

            <template x-if="activeStream">
                <form method="POST" :action="'/admin/streams/' + activeStream.slug" enctype="multipart/form-data" class="p-6 space-y-4 text-xs">
                    @csrf
                    @method('PUT')

                    <div>
                        <label class="block font-bold uppercase text-slate-700 mb-1">Stream / Event Title *</label>
                        <input type="text" name="title" x-model="activeStream.title" required
                            class="w-full border border-slate-300 rounded px-3 py-2 focus:outline-none focus:border-[#1b52bc]">
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block font-bold uppercase text-slate-700 mb-1">Broadcast Status *</label>
                            <select name="status" x-model="activeStream.status" class="w-full border border-slate-300 rounded px-3 py-2 bg-white focus:outline-none focus:border-[#1b52bc]">
                                <option value="live">Live Now</option>
                                <option value="scheduled">Scheduled (Upcoming Event + Countdown)</option>
                                <option value="ended">Ended / Archive</option>
                            </select>
                        </div>
                        <div>
                            <label class="block font-bold uppercase text-slate-700 mb-1">Scheduled Date</label>
                            <input type="date" x-model="editDate"
                                class="w-full border border-slate-300 rounded px-3 py-2 focus:outline-none focus:border-[#1b52bc]">
                        </div>
                    </div>

                    <div>
                        <label class="block font-bold uppercase text-slate-700 mb-1">Scheduled Time (12-Hour Clock · AM/PM)</label>
                        <div class="grid grid-cols-3 gap-2">
                            <select x-model="editHour" class="border border-slate-300 rounded px-2.5 py-2 bg-white focus:outline-none focus:border-[#1b52bc]">
                                @for($h = 1; $h <= 12; $h++)
                                    <option value="{{ $h }}">{{ $h }}</option>
                                @endfor
                            </select>
                            <select x-model="editMinute" class="border border-slate-300 rounded px-2.5 py-2 bg-white focus:outline-none focus:border-[#1b52bc]">
                                @foreach(['00','05','10','15','20','25','30','35','40','45','50','55'] as $m)
                                    <option value="{{ $m }}">:{{ $m }}</option>
                                @endforeach
                            </select>
                            <select x-model="editPeriod" class="border border-slate-300 rounded px-2.5 py-2 bg-white font-bold focus:outline-none focus:border-[#1b52bc]">
                                <option value="AM">AM</option>
                                <option value="PM">PM</option>
                            </select>
                        </div>
                        <input type="hidden" name="scheduled_at" :value="to24h(editDate, editHour, editMinute, editPeriod)">
                    </div>

                    <div>
                        <label class="block font-bold uppercase text-slate-700 mb-1">Replace Event / Stream Poster Image (Optional)</label>
                        <input type="file" name="poster" accept="image/*"
                            class="w-full border border-slate-300 rounded px-3 py-1.5 bg-white text-xs">
                        <template x-if="activeStream.thumbnail">
                            <p class="text-[11px] text-emerald-700 mt-1">Current poster uploaded: <span class="font-mono" x-text="activeStream.thumbnail"></span></p>
                        </template>
                    </div>

                    <div>
                        <label class="block font-bold uppercase text-slate-700 mb-1">Stream Source / Platform *</label>
                        <select name="platform" x-model="activeStream.platform" required class="w-full border border-slate-300 rounded px-3 py-2 bg-white focus:outline-none focus:border-[#1b52bc]">
                            <option value="blank">Blank Feed (Countdown / Waiting Screen — No Video Yet)</option>
                            <option value="youtube">YouTube Live</option>
                            <option value="twitch">Twitch (JavaScript or Iframe Embed)</option>
                            <option value="facebook">Facebook Live</option>
                            <option value="custom">Custom Embed URL</option>
                        </select>
                    </div>

                    <!-- BLANK FEED INFO -->
                    <template x-if="activeStream.platform === 'blank'">
                        <div class="bg-amber-50 border border-amber-200 rounded-lg p-3.5 text-[11px] text-amber-900">
                            <strong>Blank Feed Mode:</strong> Viewers (including paid subscribers) will see the <strong>Event Poster</strong> and live <strong>Event Starts In</strong> countdown until you switch the source to YouTube, Twitch, Facebook, or Custom.
                        </div>
                    </template>

                    <!-- TWITCH SETTINGS: JAVASCRIPT OR IFRAME EMBED CODE -->
                    <template x-if="activeStream.platform === 'twitch'">
                        <div class="bg-purple-50/60 border border-purple-200 rounded-lg p-4 space-y-2">
                            <label class="block font-bold uppercase text-purple-900">Twitch Embed Code (JavaScript or Iframe)</label>
                            <textarea name="embed_url" x-model="activeStream.embed_url" rows="5" :required="activeStream.status !== 'scheduled'"
                                class="w-full border border-purple-300 rounded px-3 py-2 font-mono text-[11px] bg-white focus:outline-none focus:border-purple-600"></textarea>
                        </div>
                    </template>

                    <!-- YOUTUBE / FACEBOOK / CUSTOM SETTINGS -->
                    <template x-if="activeStream.platform !== 'twitch' && activeStream.platform !== 'blank'">
                        <div>
                            <label class="block font-bold uppercase text-slate-700 mb-1">Stream Watch / Video URL</label>
                            <input type="text" name="stream_url" x-model="activeStream.stream_url" :required="activeStream.status !== 'scheduled'"
                                class="w-full border border-slate-300 rounded px-3 py-2 focus:outline-none focus:border-[#1b52bc]">
                        </div>
                    </template>

                    <div>
                        <label class="block font-bold uppercase text-slate-700 mb-1">Broadcast Description (Optional)</label>
                        <textarea name="description" x-model="activeStream.description" rows="2"
                            class="w-full border border-slate-300 rounded px-3 py-2 focus:outline-none focus:border-[#1b52bc]"></textarea>
                    </div>

                    <!-- SOD Configuration in Edit Modal -->
                    <div class="p-4 rounded-xl bg-amber-50 border border-amber-200 space-y-3">
                        <label class="flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" name="is_sod" value="1" x-model="activeStream.is_sod" class="rounded text-amber-600">
                            <span class="font-black uppercase text-amber-950">SOD (Streaming On Demand — Paid)</span>
                        </label>
                        <div x-show="activeStream.is_sod" class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-1">
                            <div>
                                <label class="block font-bold uppercase text-amber-900 mb-1">Stream Price (KES)</label>
                                <input type="number" name="sod_price" min="0" step="any" x-model="activeStream.sod_price"
                                    class="w-full border border-amber-300 bg-white rounded px-3 py-2 font-mono font-bold">
                            </div>
                            <div class="flex items-end pb-1.5">
                                <label class="flex items-center gap-2 cursor-pointer">
                                    <input type="checkbox" name="serve_on_main_live" value="1" :checked="activeStream.serve_on_main_live" class="rounded text-[#1b52bc]">
                                    <span class="font-bold text-slate-800">Serve on main <code>/live</code> page</span>
                                </label>
                            </div>
                            <div class="sm:col-span-2">
                                <input type="hidden" name="promote_in_header" value="0">
                                <label class="flex items-center gap-2 cursor-pointer">
                                    <input type="checkbox" name="promote_in_header" value="1" :checked="activeStream.promote_in_header" class="rounded text-[#d9252a]">
                                    <span class="font-bold text-amber-950">Promote this SOD stream in the public site header banner</span>
                                </label>
                            </div>
                        </div>
                    </div>

                    <div x-show="!activeStream.is_sod" class="pt-2 border-t border-slate-100">
                        <label class="block font-bold uppercase text-slate-700 mb-1">Donation Modal Heading</label>
                        <input type="text" name="donation_call_to_action" x-model="activeStream.donation_call_to_action"
                            class="w-full border border-slate-300 rounded px-3 py-2 focus:outline-none focus:border-[#1b52bc]">
                    </div>

                    <div class="flex flex-col sm:flex-row sm:items-center gap-4 pt-2">
                        <label class="flex items-center space-x-2 cursor-pointer">
                            <input type="checkbox" name="is_active" value="1" :checked="activeStream.is_active" class="rounded text-[#d9252a]">
                            <span class="font-bold text-slate-800">Stream Active</span>
                        </label>
                        <label x-show="!activeStream.is_sod" class="flex items-center space-x-2 cursor-pointer">
                            <input type="checkbox" name="donations_enabled" value="1" :checked="activeStream.donations_enabled" class="rounded text-emerald-600">
                            <span class="font-bold text-slate-800">Activate Donations</span>
                        </label>
                    </div>

                    <div class="flex items-center justify-end space-x-3 pt-4 border-t border-slate-200">
                        <button type="button" @click="editModalOpen = false" class="px-4 py-2 rounded bg-slate-100 text-slate-700 font-bold cursor-pointer">Cancel</button>
                        <button type="submit" class="px-5 py-2 rounded bg-[#1b52bc] hover:bg-blue-800 text-white font-bold uppercase tracking-wider cursor-pointer">
                            Save Changes
                        </button>
                    </div>
                </form>
            </template>
        </div>
    </div>

</div>
@endsection
