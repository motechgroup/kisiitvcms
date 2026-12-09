@extends('layouts.admin')

@section('title', 'Campaign Ledger: ' . $campaign->title . ' — Kisii TV Newsroom')
@section('page_title', 'Campaign Details & Ledger')

@section('content')
<div class="space-y-6" x-data="{ copied: false }">

    <!-- Top Navigation & Action -->
    <div class="bg-white border border-neutral-200 border-t-2 border-t-[#fa9000] p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div class="min-w-0">
            <div class="flex items-center gap-2 text-[11px] font-bold uppercase tracking-wider">
                <span class="text-[#92400e]">Campaign Details &amp; Ledger</span>
                <span class="text-neutral-300">&bull;</span>
                <span class="font-mono text-neutral-500 truncate">/campaigns/{{ $campaign->slug }}</span>
            </div>
            <h1 class="text-lg sm:text-xl font-black font-headline text-[#141414] tracking-tight mt-1">
                {{ $campaign->title }}
            </h1>
        </div>
        <div class="flex flex-wrap items-center gap-2 shrink-0">
            <a href="{{ route('campaigns.show', $campaign->slug) }}" target="_blank"
                class="px-3.5 py-2 bg-[#141414] hover:bg-[#fa9000] text-white hover:text-[#141414] text-[11px] font-bold uppercase tracking-[0.12em] transition inline-flex items-center gap-1.5">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                <span>View Public Page</span>
            </a>
            <a href="{{ route('admin.campaigns.edit', $campaign) }}"
                class="px-3.5 py-2 bg-white border border-neutral-300 hover:border-[#141414] text-[#141414] text-[11px] font-bold uppercase tracking-[0.12em] transition">
                Edit Campaign
            </a>
            <a href="{{ route('admin.campaigns.index') }}"
                class="px-3.5 py-2 bg-white border border-neutral-300 hover:border-[#141414] text-[#141414] text-[11px] font-bold uppercase tracking-[0.12em] transition">
                &larr; Back
            </a>
        </div>
    </div>

    <!-- Quick Stats Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white border border-neutral-200 border-t-2 border-t-emerald-600 p-4">
            <span class="text-[10px] uppercase font-bold tracking-[0.12em] text-neutral-500 block">Total Raised</span>
            <span class="text-2xl font-black text-emerald-700 font-mono mt-1 block">
                {{ $campaign->currency }} {{ number_format($campaign->totalRaised()) }}
            </span>
            <span class="text-[11px] text-neutral-500 mt-1 block">
                Goal: {{ $campaign->currency }} {{ number_format((float) $campaign->target_amount) }}
            </span>
        </div>

        <div class="bg-white border border-neutral-200 border-t-2 border-t-[#fa9000] p-4">
            <span class="text-[10px] uppercase font-bold tracking-[0.12em] text-neutral-500 block">Goal Progress</span>
            <span class="text-2xl font-black text-[#141414] font-mono mt-1 block">
                {{ $campaign->progressPercentage() }}%
            </span>
            <div class="w-full bg-neutral-200 h-1.5 overflow-hidden mt-2">
                <div class="bg-[#fa9000] h-1.5"
                    style="width: {{ $campaign->progressPercentage() }}%"></div>
            </div>
        </div>

        <div class="bg-white border border-neutral-200 border-t-2 border-t-[#141414] p-4">
            <span class="text-[10px] uppercase font-bold tracking-[0.12em] text-neutral-500 block">Verified Donors</span>
            <span class="text-2xl font-black text-[#141414] font-mono mt-1 block">
                {{ $campaign->donorCount() }}
            </span>
            <span class="text-[11px] text-neutral-500 mt-1 block">Supporters backing this cause</span>
        </div>

        <div class="bg-white border border-neutral-200 border-t-2 border-t-[#141414] p-4">
            <span class="text-[10px] uppercase font-bold tracking-[0.12em] text-neutral-500 block">Campaign Status</span>
            <span class="text-lg font-bold mt-1 block {{ $campaign->is_active ? 'text-emerald-700' : 'text-neutral-600' }}">
                {{ $campaign->is_active ? 'Active & Open' : 'Closed' }}
            </span>
            <span class="text-[11px] text-neutral-500 mt-1 block">
                {{ $campaign->end_date ? 'Ends ' . $campaign->end_date->format('M j, Y') : 'Ongoing initiative' }}
            </span>
        </div>
    </div>

    <!-- Shareable Link Card -->
    <div class="bg-white border border-neutral-200 border-l-4 border-l-[#fa9000] p-4 sm:p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div class="space-y-1">
            <span class="text-[10px] uppercase font-bold tracking-[0.14em] text-[#92400e] block">Shareable Campaign Donation URL</span>
            <p class="text-xs text-neutral-600">Share this direct link across WhatsApp, broadcast lower-thirds, social media, and newsletters:</p>
        </div>
        <div class="flex items-center gap-2 w-full sm:w-auto">
            <input type="text" readonly value="{{ $campaign->shareUrl() }}"
                class="bg-[#f7f7f7] border border-neutral-300 text-[#141414] px-3 py-2 text-xs font-mono select-all focus:outline-none focus:border-[#141414] w-full sm:w-80">
            <button type="button"
                @click="
                    navigator.clipboard.writeText('{{ $campaign->shareUrl() }}');
                    copied = true;
                    setTimeout(() => { copied = false; }, 2000);
                "
                class="px-4 py-2 bg-[#141414] hover:bg-[#fa9000] text-white hover:text-[#141414] font-bold text-xs uppercase tracking-[0.12em] transition cursor-pointer shrink-0">
                <span x-text="copied ? 'Copied!' : 'Copy Link'"></span>
            </button>
        </div>
    </div>

    <!-- Campaign Donations Table -->
    <div class="bg-white border border-neutral-200 border-t-2 border-t-[#141414] overflow-hidden">
        <div class="px-5 py-3.5 bg-[#f7f7f7] border-b border-neutral-200 flex items-center justify-between">
            <span class="text-xs font-bold uppercase tracking-[0.12em] text-[#141414]">
                Donations Received Under This Campaign
            </span>
            <span class="text-xs text-neutral-500 font-mono">
                {{ $donations->total() }} records
            </span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-[#141414]">
                <thead class="bg-white text-neutral-500 uppercase text-[10px] font-bold tracking-[0.12em] border-b border-neutral-200">
                    <tr>
                        <th class="px-5 py-3">Reference</th>
                        <th class="px-4 py-3">Supporter</th>
                        <th class="px-4 py-3">Amount</th>
                        <th class="px-4 py-3">Gateway</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-5 py-3 text-right">Date</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-neutral-200">
                    @forelse($donations as $donation)
                        <tr class="hover:bg-[#f7f7f7]/70 transition">
                            <td class="px-5 py-3.5 font-mono text-[11px] text-[#141414]">
                                <div class="font-bold">{{ $donation->transaction_reference }}</div>
                                @if($donation->external_reference)
                                    <span class="text-[10px] text-neutral-500 block font-mono">{{ $donation->external_reference }}</span>
                                @endif
                            </td>
                            <td class="px-4 py-3.5">
                                <span class="font-bold text-[#141414]">{{ $donation->displayName() }}</span>
                                @if($donation->donor_phone)
                                    <span class="text-[10px] text-neutral-500 block font-mono">{{ $donation->donor_phone }}</span>
                                @endif
                                @if($donation->message)
                                    <p class="text-[11px] text-neutral-600 italic mt-0.5 line-clamp-1">&ldquo;{{ $donation->message }}&rdquo;</p>
                                @endif
                            </td>
                            <td class="px-4 py-3.5 font-mono font-bold text-emerald-700 text-sm">
                                {{ $donation->currency }} {{ number_format((float) $donation->amount, 2) }}
                            </td>
                            <td class="px-4 py-3.5 uppercase font-mono font-bold text-[11px] text-neutral-700">
                                {{ $donation->gateway_code }}
                            </td>
                            <td class="px-4 py-3.5">
                                @if($donation->status === 'completed')
                                    <span class="px-2 py-0.5 bg-emerald-50 text-emerald-800 border border-emerald-200 text-[10px] font-bold uppercase tracking-wider">
                                        Completed
                                    </span>
                                @elseif($donation->status === 'pending')
                                    <span class="px-2 py-0.5 bg-amber-50 text-amber-800 border border-amber-200 text-[10px] font-bold uppercase tracking-wider">
                                        Pending
                                    </span>
                                @else
                                    <span class="px-2 py-0.5 bg-red-50 text-[#d9252a] border border-red-200 text-[10px] font-bold uppercase tracking-wider">
                                        {{ $donation->status }}
                                    </span>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 text-right text-neutral-500 text-[11px] font-mono">
                                {{ $donation->created_at->format('M j, Y H:i') }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-10 text-center text-neutral-500">
                                No contributions received for this campaign yet. Share the link above to start collecting donations.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($donations->hasPages())
            <div class="p-4 border-t border-neutral-200 bg-white">
                {{ $donations->links() }}
            </div>
        @endif
    </div>

</div>
@endsection
