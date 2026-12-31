@extends('layouts.admin')

@section('title', 'Live Stream Studio & Broadcast Management')
@section('page_title', 'Live Stream Studio')

@section('content')
<div class="space-y-6" x-data="{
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
        if (!stream.sod_international_currency) {
            stream.sod_international_currency = 'USD';
        }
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
}"
x-effect="document.body.classList.toggle('overflow-hidden', createModalOpen || editModalOpen)"
@keydown.escape.window="createModalOpen = false; editModalOpen = false">

    <!-- Stats Overview Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white p-5 border border-neutral-200 border-t-2 border-t-[#d9252a]">
            <span class="text-[10px] font-bold uppercase tracking-[0.12em] text-neutral-500 block">Public Stream On Air</span>
            <span class="text-2xl font-black text-[#d9252a] mt-1.5 block font-mono">{{ $liveCount }} ACTIVE</span>
        </div>
        <div class="bg-white p-5 border border-neutral-200 border-t-2 border-t-[#0151d6]">
            <span class="text-[10px] font-bold uppercase tracking-[0.12em] text-neutral-500 block">SOD Pay-Per-View Revenue</span>
            <span class="text-2xl font-black text-[#141414] mt-1.5 block font-mono">KES {{ number_format($totalSodRevenue, 0) }}</span>
        </div>
        <div class="bg-white p-5 border border-neutral-200 border-t-2 border-t-emerald-600">
            <span class="text-[10px] font-bold uppercase tracking-[0.12em] text-neutral-500 block">Total Viewer Donations Raised</span>
            <span class="text-2xl font-black text-emerald-700 mt-1.5 block font-mono">KES {{ number_format($totalDonationsRaised, 2) }}</span>
        </div>
        <div class="bg-white p-5 border border-neutral-200 border-t-2 border-t-[#141414]">
            <span class="text-[10px] font-bold uppercase tracking-[0.12em] text-neutral-500 block">Enabled Payment Methods</span>
            <span class="text-xs font-bold text-[#141414] mt-2.5 block uppercase tracking-wider">
                {{ $activeGateways->pluck('code')->map(fn($c) => strtoupper($c))->join(' · ') ?: 'None Active' }}
            </span>
        </div>
    </div>

    <!-- Action Controls -->
    <div class="flex flex-wrap items-center justify-end gap-2">
        <form method="POST" action="{{ route('admin.streams.toggle-global-donations') }}">
            @csrf
            @method('PATCH')
            <button type="submit"
                class="px-3.5 py-2.5 text-[11px] font-bold uppercase tracking-[0.12em] border transition cursor-pointer inline-flex items-center gap-2 {{ $globalDonationsEnabled ? 'bg-emerald-50 border-emerald-200 text-emerald-800 hover:bg-emerald-100' : 'bg-white border-neutral-300 text-neutral-600 hover:border-[#141414]' }}">
                <span class="w-2 h-2 {{ $globalDonationsEnabled ? 'bg-emerald-600' : 'bg-neutral-400' }}"></span>
                <span>Global Live Donations: {{ $globalDonationsEnabled ? 'ACTIVE' : 'DISABLED' }}</span>
            </button>
        </form>

        <a href="{{ route('admin.payment-gateways.index') }}"
            class="px-3.5 py-2.5 bg-white border border-neutral-300 hover:border-[#141414] text-[#141414] text-[11px] font-bold uppercase tracking-[0.12em] transition">
            Payment Gateways ({{ $activeGateways->count() }})
        </a>

        <button type="button" @click="createModalOpen = true"
            class="px-4 py-2.5 bg-[#d9252a] hover:bg-red-700 text-white text-[11px] font-bold uppercase tracking-[0.12em] transition inline-flex items-center gap-1.5 cursor-pointer">
            <span>+ New Live Stream</span>
        </button>
    </div>

    <!-- Configured Streams Table -->
    <div class="bg-white border border-neutral-200 border-t-2 border-t-[#141414] overflow-hidden">
        <div class="px-5 py-3.5 bg-[#f7f7f7] border-b border-neutral-200 flex items-center justify-between gap-2">
            <h3 class="text-xs font-bold uppercase tracking-[0.12em] text-[#141414] font-headline">
                Configured Live Streams
            </h3>
            <a href="{{ route('live.index') }}" target="_blank" class="text-[11px] font-bold uppercase tracking-wider text-[#141414] hover:text-[#0151d6] underline decoration-neutral-300 shrink-0">
                Open Public Live Studio &rarr;
            </a>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-[#141414]">
                <thead class="bg-white text-neutral-500 uppercase text-[10px] font-bold tracking-[0.12em] border-b border-neutral-200">
                    <tr>
                        <th class="py-3 px-4">Broadcast Title</th>
                        <th class="py-3 px-4">Platform</th>
                        <th class="py-3 px-4 text-center">Public Broadcast Selection</th>
                        <th class="py-3 px-4 text-center">Live Donations</th>
                        <th class="py-3 px-4">Revenue</th>
                        <th class="py-3 px-4 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-neutral-200">
                    @forelse($streams as $stream)
                        @php
                            $isPublicStream = $stream->is_active && $stream->status === 'live';
                            $isStreamInHero = (string) \App\Models\SiteSetting::get('hero_spotlight_type', '') === 'stream'
                                && (int) \App\Models\SiteSetting::get('hero_spotlight_id', 0) === $stream->id;
                        @endphp
                        <tr class="{{ $isPublicStream ? 'bg-red-50/30' : 'hover:bg-[#f7f7f7]/70' }} transition">
                            <td class="py-3.5 px-4">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    @if($stream->is_sod)
                                        <span class="bg-[#0151d6] text-white text-[9px] font-bold uppercase tracking-wider px-2 py-0.5">
                                            SOD · {{ $stream->sod_currency }} {{ number_format((float) $stream->sod_price, 0) }}
                                        </span>
                                        @if($stream->sod_international_price !== null)
                                            <span class="bg-[#f7f7f7] border border-neutral-300 text-[#0151d6] text-[9px] font-bold uppercase px-1.5 py-0.5">
                                                Intl: {{ $stream->sod_international_currency ?: 'USD' }} {{ number_format((float) $stream->sod_international_price, fmod((float) $stream->sod_international_price, 1.0) !== 0.0 ? 2 : 0) }}
                                            </span>
                                        @endif
                                        <span class="bg-[#141414] text-white text-[9px] font-bold uppercase px-1.5 py-0.5">
                                            {{ $stream->serve_on_main_live ? 'On /live' : 'Direct Link Only' }}
                                        </span>
                                    @elseif($isPublicStream)
                                        <span class="bg-[#d9252a] text-white text-[9px] font-bold uppercase px-2 py-0.5 inline-flex items-center gap-1">
                                            <span>PUBLIC STREAM</span>
                                        </span>
                                    @endif
                                    <span class="font-bold text-[#141414] text-sm">
                                        {{ $stream->title }}
                                    </span>
                                </div>
                                @if($stream->is_sod)
                                    @php
                                        $adminSodShareUrl = $stream->sodShareUrl();
                                        $adminSodShareText = 'Watch "'.$stream->title.'" live on Kisii TV Streaming On Demand';
                                    @endphp
                                    <div class="flex flex-wrap items-center gap-1.5 mt-2">
                                        <code class="text-[10px] text-[#141414] bg-[#f7f7f7] border border-neutral-200 px-2 py-0.5 font-mono truncate max-w-xs">{{ $stream->sodUrl() }}</code>
                                        <button type="button"
                                            onclick="navigator.clipboard.writeText('{{ $adminSodShareUrl }}'); this.innerText='Copied!'; setTimeout(() => this.innerText='Copy Link', 1800);"
                                            class="px-2 py-0.5 bg-[#141414] hover:bg-[#0151d6] text-white hover:text-white text-[10px] font-bold uppercase cursor-pointer transition">
                                            Copy Link
                                        </button>
                                        <a href="https://api.whatsapp.com/send?text={{ urlencode($adminSodShareText.' - '.$adminSodShareUrl) }}"
                                            target="_blank" rel="noopener" title="Share on WhatsApp"
                                            class="px-2 py-0.5 bg-emerald-50 border border-emerald-200 hover:bg-emerald-100 text-emerald-800 text-[10px] font-bold">
                                            WhatsApp
                                        </a>
                                        <a href="https://www.facebook.com/sharer/sharer.php?u={{ urlencode($adminSodShareUrl) }}"
                                            target="_blank" rel="noopener" title="Share on Facebook"
                                            class="px-2 py-0.5 bg-white border border-neutral-300 hover:border-[#141414] text-[#141414] text-[10px] font-bold">
                                            Facebook
                                        </a>
                                        <a href="https://twitter.com/intent/tweet?text={{ urlencode($adminSodShareText) }}&url={{ urlencode($adminSodShareUrl) }}&via=kisiitv"
                                            target="_blank" rel="noopener" title="Share on X"
                                            class="px-2 py-0.5 bg-white border border-neutral-300 hover:border-[#141414] text-[#141414] text-[10px] font-bold">
                                            X
                                        </a>
                                    </div>
                                @else
                                    <div class="text-[11px] text-neutral-500 font-mono truncate max-w-md mt-1">
                                        {{ Str::limit($stream->embed_url ?: $stream->stream_url, 80) }}
                                    </div>
                                @endif
                            </td>

                            <td class="py-3.5 px-4 whitespace-nowrap">
                                <span class="px-2.5 py-1 border text-[10px] font-bold uppercase tracking-wider
                                    {{ $stream->platform === 'youtube' ? 'bg-red-50 border-red-200 text-[#d9252a]' : '' }}
                                    {{ $stream->platform === 'facebook' ? 'bg-[#f7f7f7] border-neutral-300 text-[#141414]' : '' }}
                                    {{ $stream->platform === 'twitch' ? 'bg-neutral-100 border-neutral-300 text-[#141414]' : '' }}
                                    {{ $stream->platform === 'blank' ? 'bg-amber-50 border-amber-200 text-amber-900' : '' }}
                                    {{ $stream->platform === 'custom' ? 'bg-[#f7f7f7] border-neutral-200 text-neutral-700' : '' }}">
                                    {{ $stream->platform === 'blank' ? 'Blank Feed' : ucfirst($stream->platform) }}
                                </span>
                            </td>

                            <td class="py-3.5 px-4 text-center">
                                @php
                                    $isDefaultLive = $stream->is_active && $stream->serve_on_main_live && in_array($stream->status, ['live', 'scheduled'], true);
                                @endphp
                                <div class="inline-flex flex-col items-center gap-1.5">
                                    @if($isDefaultLive)
                                        <span class="inline-flex items-center px-3 py-1 bg-emerald-600 text-white text-[10px] font-bold uppercase tracking-wider whitespace-nowrap">
                                            Default /live Stream
                                        </span>
                                    @elseif($stream->is_sod && $stream->is_active)
                                        <span class="inline-flex items-center px-2.5 py-0.5 bg-[#f7f7f7] border border-neutral-300 text-[#141414] text-[10px] font-bold uppercase whitespace-nowrap">
                                            Paid Event Link Only
                                        </span>
                                    @endif

                                    @if($stream->status === 'scheduled' && $stream->is_active)
                                        <span class="inline-flex items-center px-2.5 py-0.5 bg-amber-50 border border-amber-200 text-amber-900 text-[10px] font-bold uppercase whitespace-nowrap">
                                            Scheduled{{ $stream->scheduled_at ? ' · '.$stream->scheduled_at->timezone('Africa/Nairobi')->format('M j, g:i A') : '' }}
                                        </span>
                                        <form method="POST" action="{{ route('admin.streams.go-live', $stream) }}" class="inline">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit"
                                                class="px-2.5 py-1 bg-[#d9252a] hover:bg-red-700 text-white text-[10px] font-bold uppercase tracking-wider transition cursor-pointer whitespace-nowrap">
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
                                                    class="px-2.5 py-1 bg-white border border-neutral-300 hover:bg-[#141414] text-[#141414] hover:text-white text-[10px] font-bold uppercase transition cursor-pointer whitespace-nowrap">
                                                    Event Link Only
                                                </button>
                                            </form>
                                        @else
                                            <form method="POST" action="{{ route('admin.streams.toggle-status', $stream) }}" class="inline">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" title="Take this stream off the public site"
                                                    class="px-2.5 py-1 bg-white border border-neutral-300 hover:bg-[#d9252a] hover:border-[#d9252a] text-[#141414] hover:text-white text-[10px] font-bold uppercase transition cursor-pointer whitespace-nowrap">
                                                    Stop
                                                </button>
                                            </form>
                                        @endif
                                    @else
                                        <form method="POST" action="{{ route('admin.streams.activate-public', $stream) }}" class="inline">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" title="Make this the primary default stream served on /live"
                                                class="inline-flex items-center px-3 py-1.5 bg-[#141414] hover:bg-[#0151d6] text-white hover:text-white text-[10px] font-bold uppercase tracking-wider transition cursor-pointer whitespace-nowrap">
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
                                            class="inline-flex items-center px-2.5 py-1 bg-amber-50 border border-amber-200 hover:bg-amber-100 text-amber-900 text-[10px] font-bold uppercase transition whitespace-nowrap">
                                            Paywall ({{ $stream->paid_access_passes_count ?? 0 }} paid)
                                        </a>
                                        <a href="{{ route('admin.streams.sod', $stream) }}#vip-share-links"
                                            class="inline-flex items-center px-2.5 py-1 bg-[#0151d6] hover:bg-blue-700 text-white text-[10px] font-bold uppercase transition whitespace-nowrap">
                                            1-Device VIP Links
                                        </a>
                                        <form method="POST" action="{{ route('admin.streams.toggle-header-promo', $stream) }}" class="inline">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit"
                                                class="px-2 py-0.5 text-[9px] font-bold uppercase tracking-wider transition cursor-pointer whitespace-nowrap {{ $stream->promote_in_header ? 'bg-[#d9252a] text-white hover:bg-red-700' : 'bg-[#f7f7f7] border border-neutral-300 text-neutral-600 hover:border-[#141414] hover:text-[#141414]' }}">
                                                {{ $stream->promote_in_header ? '★ In Header Banner' : 'Promote in Header' }}
                                            </button>
                                        </form>
                                        <form method="POST" action="{{ route('admin.streams.toggle-hero', $stream) }}" class="inline">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit"
                                                class="px-2 py-0.5 text-[9px] font-bold uppercase tracking-wider transition cursor-pointer whitespace-nowrap {{ $isStreamInHero ? 'bg-[#0151d6] text-white' : 'bg-[#f7f7f7] border border-neutral-300 text-neutral-600 hover:border-[#141414] hover:text-[#141414]' }}">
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
                                                    class="inline-flex items-center px-2.5 py-1 bg-emerald-50 border border-emerald-200 text-emerald-800 text-[10px] font-bold uppercase hover:bg-red-50 hover:border-red-200 hover:text-[#d9252a] transition cursor-pointer whitespace-nowrap">
                                                    <span>✓ Donate Active</span>
                                                </button>
                                            @else
                                                <button type="submit" title="Click to enable donations for this stream"
                                                    class="inline-flex items-center px-2.5 py-1 bg-[#f7f7f7] border border-neutral-300 text-neutral-600 text-[10px] font-bold uppercase hover:bg-emerald-50 hover:text-emerald-800 transition cursor-pointer whitespace-nowrap">
                                                    <span>Donate Disabled</span>
                                                </button>
                                            @endif
                                        </form>
                                        <form method="POST" action="{{ route('admin.streams.toggle-hero', $stream) }}" class="inline">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit"
                                                class="px-2 py-0.5 text-[9px] font-bold uppercase tracking-wider transition cursor-pointer whitespace-nowrap {{ $isStreamInHero ? 'bg-[#0151d6] text-white' : 'bg-[#f7f7f7] border border-neutral-300 text-neutral-600 hover:border-[#141414] hover:text-[#141414]' }}">
                                                {{ $isStreamInHero ? '★ In Home Hero' : 'Show in Hero' }}
                                            </button>
                                        </form>
                                    </div>
                                @endif
                            </td>

                            <td class="py-3.5 px-4 font-mono whitespace-nowrap">
                                @if($stream->is_sod)
                                    <div class="font-bold text-amber-800">
                                        {{ $stream->sod_currency }} {{ number_format((float) ($stream->paid_access_passes_sum_amount ?? 0), 0) }}
                                    </div>
                                @else
                                    <div class="font-bold text-emerald-700">
                                        KES {{ number_format((float) ($stream->completed_donations_sum_amount ?? 0), 0) }}
                                    </div>
                                @endif
                            </td>

                            <td class="py-3.5 px-4 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-1.5">
                                    @if($stream->is_sod)
                                        <a href="{{ route('admin.streams.sod', $stream) }}#vip-share-links" class="px-2 py-1 border border-[#0151d6] bg-[#0151d6] text-white hover:bg-blue-700 text-[11px] font-bold transition">
                                            1-Device VIP Links
                                        </a>
                                        <a href="{{ route('admin.streams.sod', $stream) }}" class="px-2 py-1 border border-amber-200 bg-amber-50 text-amber-900 hover:bg-amber-100 text-[11px] font-bold transition">
                                            Subscribers &amp; Finance
                                        </a>
                                    @endif
                                    <a href="{{ $stream->is_sod ? $stream->sodUrl() : route('live.index') }}" target="_blank" class="px-2 py-1 border border-neutral-300 bg-white hover:border-[#141414] text-[#141414] text-[11px] font-bold transition">
                                        Preview
                                    </a>
                                    <button type="button"
                                        @click="openEditStream({{ Js::from($stream) }}, {{ Js::from($stream->scheduled_at?->timezone('Africa/Nairobi')->format('Y-m-d H:i')) }})"
                                        class="px-2 py-1 border border-neutral-300 bg-white hover:border-[#0151d6] text-[#0151d6] text-[11px] font-bold cursor-pointer transition">
                                        Edit
                                    </button>
                                    <form method="POST" action="{{ route('admin.streams.destroy', $stream) }}" class="inline" onsubmit="return confirm('Delete this live stream?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="px-2 py-1 border border-neutral-300 bg-white hover:bg-red-50 hover:border-red-300 text-[#d9252a] text-[11px] font-bold cursor-pointer transition">Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-10 text-center text-neutral-500">
                                No live streams configured yet. Click &ldquo;+ New Live Stream&rdquo; to add a broadcast.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- CREATE LIVE STREAM MODAL -->
    <div x-show="createModalOpen" x-cloak style="display: none;"
        role="dialog" aria-modal="true" aria-labelledby="create-stream-modal-title"
        @click.self="createModalOpen = false"
        class="fixed inset-0 z-50 bg-black/65 backdrop-blur-xs flex items-center justify-center p-3 sm:p-6"
        x-transition.opacity>
        <div class="bg-white w-full max-w-2xl max-h-[90vh] flex flex-col border border-neutral-200 border-t-4 border-t-[#d9252a] shadow-2xl overflow-hidden">
            <div class="shrink-0 bg-[#f7f7f7] text-[#141414] border-b border-neutral-200 px-5 sm:px-6 py-3.5 flex items-center justify-between gap-4">
                <h3 id="create-stream-modal-title" class="text-sm font-black uppercase tracking-tight font-headline">Add New Live Stream Broadcast</h3>
                <button type="button" @click="createModalOpen = false" aria-label="Close modal" class="w-8 h-8 flex items-center justify-center text-neutral-500 hover:text-[#141414] hover:bg-neutral-200 text-xl font-bold cursor-pointer transition">&times;</button>
            </div>

            <form method="POST" action="{{ route('admin.streams.store') }}" enctype="multipart/form-data" class="flex-1 flex flex-col min-h-0 overflow-hidden">
                @csrf

                <div class="flex-1 min-h-0 overflow-y-auto overscroll-contain p-5 sm:p-6 space-y-4 text-xs">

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
                            <label class="block font-bold uppercase text-amber-900 mb-1">Kenya Price (KES) *</label>
                            <input type="number" name="sod_price" min="0" step="any" value="300" :required="createIsSod"
                                class="w-full border border-amber-300 bg-white rounded px-3 py-2 font-mono font-bold">
                        </div>
                        <div class="grid grid-cols-3 gap-2">
                            <div class="col-span-2">
                                <label class="block font-bold uppercase text-amber-900 mb-1">International Price (Outside KE)</label>
                                <input type="number" name="sod_international_price" min="0" step="any" placeholder="Optional e.g. 10"
                                    class="w-full border border-amber-300 bg-white rounded px-3 py-2 font-mono font-bold">
                            </div>
                            <div>
                                <label class="block font-bold uppercase text-amber-900 mb-1">Currency</label>
                                <select name="sod_international_currency" class="w-full border border-amber-300 bg-white rounded px-2 py-2 font-mono font-bold">
                                    <option value="USD" selected>USD</option>
                                    <option value="KES">KES</option>
                                    <option value="GBP">GBP</option>
                                    <option value="EUR">EUR</option>
                                </select>
                            </div>
                        </div>
                        <div class="sm:col-span-2">
                            <p class="text-[10px] text-amber-900/80 mb-1">Leave International Price blank to charge everyone the Kenyan price.</p>
                        </div>
                        <div class="sm:col-span-2">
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

                </div>

                <div class="shrink-0 px-5 sm:px-6 py-3.5 bg-[#f7f7f7] border-t border-neutral-200 flex items-center justify-end gap-2">
                    <button type="button" @click="createModalOpen = false" class="px-4 py-2 border border-neutral-300 bg-white text-[#141414] text-xs font-bold uppercase cursor-pointer hover:border-[#141414] transition">Cancel</button>
                    <button type="submit" class="px-5 py-2 bg-[#141414] hover:bg-[#0151d6] text-white hover:text-white text-xs font-bold uppercase tracking-wider cursor-pointer transition">
                        Save &amp; Launch Stream
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- EDIT LIVE STREAM MODAL -->
    <div x-show="editModalOpen" x-cloak style="display: none;"
        role="dialog" aria-modal="true" aria-labelledby="edit-stream-modal-title"
        @click.self="editModalOpen = false"
        class="fixed inset-0 z-50 bg-black/65 backdrop-blur-xs flex items-center justify-center p-3 sm:p-6"
        x-transition.opacity>
        <div class="bg-white w-full max-w-2xl max-h-[90vh] flex flex-col border border-neutral-200 border-t-4 border-t-[#0151d6] shadow-2xl overflow-hidden">
            <div class="shrink-0 bg-[#f7f7f7] text-[#141414] border-b border-neutral-200 px-5 sm:px-6 py-3.5 flex items-center justify-between gap-4">
                <h3 id="edit-stream-modal-title" class="text-sm font-black uppercase tracking-tight font-headline">Edit Live Stream Broadcast</h3>
                <button type="button" @click="editModalOpen = false" aria-label="Close modal" class="w-8 h-8 flex items-center justify-center text-neutral-500 hover:text-[#141414] hover:bg-neutral-200 text-xl font-bold cursor-pointer transition">&times;</button>
            </div>

            <template x-if="activeStream">
                <form method="POST" :action="'/admin/streams/' + activeStream.slug" enctype="multipart/form-data" class="flex-1 flex flex-col min-h-0 overflow-hidden">
                    @csrf
                    @method('PUT')

                    <div class="flex-1 min-h-0 overflow-y-auto overscroll-contain p-5 sm:p-6 space-y-4 text-xs">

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
                                <label class="block font-bold uppercase text-amber-900 mb-1">Kenya Price (KES)</label>
                                <input type="number" name="sod_price" min="0" step="any" x-model="activeStream.sod_price"
                                    class="w-full border border-amber-300 bg-white rounded px-3 py-2 font-mono font-bold">
                            </div>
                            <div class="grid grid-cols-3 gap-2">
                                <div class="col-span-2">
                                    <label class="block font-bold uppercase text-amber-900 mb-1">International Price (Outside KE)</label>
                                    <input type="number" name="sod_international_price" min="0" step="any" x-model="activeStream.sod_international_price" placeholder="Optional"
                                        class="w-full border border-amber-300 bg-white rounded px-3 py-2 font-mono font-bold">
                                </div>
                                <div>
                                    <label class="block font-bold uppercase text-amber-900 mb-1">Currency</label>
                                    <select name="sod_international_currency" x-model="activeStream.sod_international_currency" class="w-full border border-amber-300 bg-white rounded px-2 py-2 font-mono font-bold">
                                        <option value="USD">USD</option>
                                        <option value="KES">KES</option>
                                        <option value="GBP">GBP</option>
                                        <option value="EUR">EUR</option>
                                    </select>
                                </div>
                            </div>
                            <div class="sm:col-span-2">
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

                    </div>

                    <div class="shrink-0 px-5 sm:px-6 py-3.5 bg-[#f7f7f7] border-t border-neutral-200 flex items-center justify-end gap-2">
                        <button type="button" @click="editModalOpen = false" class="px-4 py-2 border border-neutral-300 bg-white text-[#141414] text-xs font-bold uppercase cursor-pointer hover:border-[#141414] transition">Cancel</button>
                        <button type="submit" class="px-5 py-2 bg-[#141414] hover:bg-[#0151d6] text-white hover:text-white text-xs font-bold uppercase tracking-wider cursor-pointer transition">
                            Save Changes
                        </button>
                    </div>
                </form>
            </template>
        </div>
    </div>

</div>
@endsection
