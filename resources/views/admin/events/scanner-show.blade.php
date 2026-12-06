@extends('layouts.admin')

@section('title', 'Scanner Details — '.$scanner->name)
@section('page_title', 'Gate Scanner Details — '.$scanner->name)

@php
    $scanUrl = $scanner->scannerUrl();
    $waText = "Kisii TV Gate Scanner for {$event->title}\nScanner: {$scanner->name}\nLink: {$scanUrl}\n4-Digit Activation Code: {$scanner->activation_code}";
@endphp

@section('content')
<div class="space-y-6" x-data="{ copied: false }">

    <!-- Top Navigation & Scanner Header -->
    <div class="bg-white border border-slate-200 rounded-xl shadow-2xs overflow-hidden">
        <div class="bg-[#0a1c3d] text-white px-6 py-5 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            <div class="space-y-1">
                <a href="{{ route('admin.events.tickets', $event) }}" class="text-[11px] font-bold text-blue-300 hover:text-white transition">
                    &larr; Back to {{ $event->title }} Tickets &amp; Scanners
                </a>
                <div class="flex flex-wrap items-center gap-2.5 pt-1">
                    <h2 class="text-xl font-black font-headline text-white">{{ $scanner->name }}</h2>
                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase {{ $scanner->is_active ? 'bg-emerald-500 text-slate-950' : 'bg-red-500 text-white' }}">
                        {{ $scanner->is_active ? 'Active' : 'Disabled' }}
                    </span>
                </div>
                <p class="text-xs text-slate-300">
                    Assigned Event: <strong class="text-white">{{ $event->title }}</strong>
                    &bull; {{ $event->starts_at->timezone('Africa/Nairobi')->format('D, M j, Y · g:i A') }} EAT
                    &bull; {{ $event->venue }}
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2 shrink-0">
                <a href="{{ $scanUrl }}" target="_blank"
                    class="px-3.5 py-2 rounded-lg bg-white/10 hover:bg-white/20 text-white text-xs font-bold transition">
                    Open Live Scanner &nearr;
                </a>
                <button type="button"
                    @click="navigator.clipboard.writeText(@js($scanUrl)); copied = true; setTimeout(() => copied = false, 2000)"
                    class="px-3.5 py-2 rounded-lg bg-white/10 hover:bg-white/20 text-white text-xs font-bold transition cursor-pointer">
                    <span x-text="copied ? 'Link Copied!' : 'Copy Link'">Copy Link</span>
                </button>
                <a href="https://api.whatsapp.com/send?text={{ urlencode($waText) }}" target="_blank" rel="noopener"
                    class="px-3.5 py-2 rounded-lg bg-emerald-500 hover:bg-emerald-400 text-slate-950 text-xs font-black transition">
                    Share via WhatsApp
                </a>
                <a href="{{ route('admin.events.scanners.export', [$event, $scanner]) }}"
                    class="px-3.5 py-2 rounded-lg bg-blue-600 hover:bg-blue-500 text-white text-xs font-bold transition">
                    Export CSV &darr;
                </a>
            </div>
        </div>

        <!-- Scanner Credentials, Rename & Security Controls -->
        <div class="p-5 grid grid-cols-1 lg:grid-cols-12 gap-5 items-center bg-slate-50/70">
            <div class="lg:col-span-4 flex items-center gap-4 bg-white border border-slate-200 rounded-xl p-4">
                <div class="shrink-0">
                    <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">4-Digit Code</span>
                    <span class="inline-block px-3.5 py-1.5 rounded-lg bg-slate-900 text-emerald-400 font-mono font-black text-lg tracking-[0.3em]">
                        {{ $scanner->activation_code }}
                    </span>
                </div>
                <div class="text-[11px] text-slate-500 space-y-1 min-w-0">
                    <div>Created: <strong class="text-slate-700">{{ $scanner->created_at?->timezone('Africa/Nairobi')->format('M j, g:i A') }}</strong></div>
                    <div>Activated: <strong class="text-slate-700">{{ $scanner->activated_at ? $scanner->activated_at->timezone('Africa/Nairobi')->format('M j, g:i A') : 'Not yet' }}</strong></div>
                    <div>Last Scan: <strong class="text-slate-700">{{ $scanner->last_scanned_at ? $scanner->last_scanned_at->timezone('Africa/Nairobi')->format('M j, g:i A') : 'None yet' }}</strong></div>
                </div>
            </div>

            <!-- Rename Scanner -->
            <form method="POST" action="{{ route('admin.events.scanners.update', [$event, $scanner]) }}"
                class="lg:col-span-4 flex items-center gap-2">
                @csrf
                @method('PUT')
                <input type="text" name="name" value="{{ $scanner->name }}" required
                    class="flex-1 bg-white border border-slate-300 rounded-lg px-3 py-2 text-xs font-semibold text-slate-900 focus:outline-none focus:border-[#1b52bc]">
                <button type="submit"
                    class="px-3.5 py-2 rounded-lg bg-[#0a1c3d] hover:bg-slate-800 text-white text-xs font-bold uppercase tracking-wider cursor-pointer shrink-0">
                    Rename
                </button>
            </form>

            <!-- Security Toggles -->
            <div class="lg:col-span-4 flex flex-wrap items-center lg:justify-end gap-2">
                <form method="POST" action="{{ route('admin.events.scanners.regenerate-code', [$event, $scanner]) }}">
                    @csrf
                    @method('PATCH')
                    <button type="submit"
                        class="px-3 py-2 rounded-lg bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-200 text-xs font-bold cursor-pointer">
                        Rotate 4-Digit Code
                    </button>
                </form>
                <form method="POST" action="{{ route('admin.events.scanners.toggle', [$event, $scanner]) }}">
                    @csrf
                    @method('PATCH')
                    <button type="submit"
                        class="px-3 py-2 rounded-lg border text-xs font-bold cursor-pointer {{ $scanner->is_active ? 'bg-white hover:bg-red-50 text-slate-700 hover:text-red-700 border-slate-300' : 'bg-emerald-600 hover:bg-emerald-700 text-white border-emerald-600' }}">
                        {{ $scanner->is_active ? 'Disable Scanner' : 'Enable Scanner' }}
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- KPI Metrics Strip -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-2xs">
            <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Admitted Guests</div>
            <div class="text-2xl font-mono font-black text-emerald-600 mt-1">{{ $summary['admitted'] }}</div>
        </div>
        <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-2xs">
            <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Total Scan Events</div>
            <div class="text-2xl font-mono font-black text-slate-900 mt-1">{{ $summary['total_scans'] }}</div>
        </div>
        <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-2xs">
            <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Duplicate Attempts Blocked</div>
            <div class="text-2xl font-mono font-black text-amber-600 mt-1">{{ $summary['duplicates'] }}</div>
        </div>
        <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-2xs">
            <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Wrong Event / Invalid</div>
            <div class="text-2xl font-mono font-black text-red-600 mt-1">{{ $summary['blocked'] }}</div>
        </div>
    </div>

    <!-- Ticket Tier Breakdown -->
    @if($tierBreakdown->isNotEmpty())
        <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-2xs flex flex-wrap items-center gap-3">
            <span class="text-[10px] font-black uppercase tracking-wider text-slate-500">Admitted by Ticket Tier:</span>
            @foreach($tierBreakdown as $tierName => $count)
                <span class="px-3 py-1 rounded-full bg-slate-100 border border-slate-200 text-xs font-bold text-slate-800">
                    {{ $tierName }}: <span class="font-mono text-emerald-700">{{ $count }}</span>
                </span>
            @endforeach
        </div>
    @endif

    <!-- Filterable & Searchable Scan History Table -->
    <div class="bg-white border border-slate-200 rounded-xl shadow-2xs overflow-hidden">
        <div class="px-5 py-4 bg-slate-50 border-b border-slate-200 flex flex-col md:flex-row md:items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-1.5">
                @php
                    $filters = [
                        '' => 'All ('.$summary['total_scans'].')',
                        'admitted' => 'Admitted ('.$summary['admitted'].')',
                        'already_checked_in' => 'Duplicates ('.$summary['duplicates'].')',
                        'wrong_event' => 'Wrong Event',
                        'invalid' => 'Invalid',
                    ];
                @endphp
                @foreach($filters as $key => $label)
                    <a href="{{ route('admin.events.scanners.show', array_filter(['event' => $event, 'scanner' => $scanner, 'result' => $key, 'q' => $search])) }}"
                        class="px-3 py-1.5 rounded-lg text-[11px] font-bold transition {{ $resultFilter === $key ? 'bg-[#0a1c3d] text-white' : 'bg-white border border-slate-200 text-slate-600 hover:border-slate-400' }}">
                        {{ $label }}
                    </a>
                @endforeach
            </div>

            <form method="GET" action="{{ route('admin.events.scanners.show', [$event, $scanner]) }}" class="flex items-center gap-2">
                @if($resultFilter !== '')
                    <input type="hidden" name="result" value="{{ $resultFilter }}">
                @endif
                <input type="text" name="q" value="{{ $search }}" placeholder="Search code, attendee, phone..."
                    class="border border-slate-300 rounded-lg px-3 py-1.5 text-xs w-56 bg-white focus:outline-none focus:border-[#1b52bc]">
                <button type="submit" class="px-3.5 py-1.5 bg-[#0a1c3d] text-white text-xs font-bold uppercase rounded-lg cursor-pointer">
                    Filter
                </button>
            </form>
        </div>

        @if($scans->isEmpty())
            <div class="p-10 text-center text-xs text-slate-500">
                No scan records match this filter yet.
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-xs">
                    <thead class="bg-slate-50 text-[10px] font-bold uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-4 py-2.5 text-left">Scanned At (EAT)</th>
                            <th class="px-4 py-2.5 text-left">Ticket Code</th>
                            <th class="px-4 py-2.5 text-left">Attendee</th>
                            <th class="px-4 py-2.5 text-left">Tier</th>
                            <th class="px-4 py-2.5 text-left">Result</th>
                            <th class="px-4 py-2.5 text-left">Audit Notes</th>
                            <th class="px-4 py-2.5 text-left">IP</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($scans as $scan)
                            <tr class="hover:bg-slate-50">
                                <td class="px-4 py-3 font-mono text-[11px] text-slate-600 whitespace-nowrap">
                                    {{ $scan->scanned_at?->timezone('Africa/Nairobi')->format('M j, Y g:i:s A') }}
                                </td>
                                <td class="px-4 py-3 font-mono font-bold text-slate-900 whitespace-nowrap">
                                    {{ $scan->scanned_code }}
                                    @if($scan->ticket)
                                        <div>
                                            <a href="{{ $scan->ticket->passUrl() }}" target="_blank" class="text-[10px] font-sans font-semibold text-[#1b52bc] hover:underline">
                                                Open Pass &nearr;
                                            </a>
                                        </div>
                                    @endif
                                </td>
                                <td class="px-4 py-3">
                                    @if($scan->ticket)
                                        <div class="font-bold text-slate-900">{{ $scan->ticket->attendee_name }}</div>
                                        <div class="text-[11px] text-slate-500">{{ $scan->ticket->attendee_phone }}</div>
                                    @else
                                        <span class="text-slate-400">&mdash;</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 font-semibold text-slate-700">
                                    {{ $scan->ticket?->ticketType?->name ?? '—' }}
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap">
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-black uppercase
                                        {{ match ($scan->result) {
                                            'admitted' => 'bg-emerald-100 text-emerald-800',
                                            'already_checked_in' => 'bg-amber-100 text-amber-800',
                                            default => 'bg-red-100 text-red-700',
                                        } }}">
                                        {{ str_replace('_', ' ', $scan->result) }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-[11px] text-slate-600">
                                    {{ $scan->notes }}
                                </td>
                                <td class="px-4 py-3 font-mono text-[10px] text-slate-400">
                                    {{ $scan->ip_address ?: '—' }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="p-4 border-t border-slate-100">{{ $scans->links() }}</div>
        @endif
    </div>
</div>
@endsection
