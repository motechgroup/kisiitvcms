@extends('layouts.admin')

@section('title', 'Donation Campaigns Management — Kisii TV Newsroom')
@section('page_title', 'Donation Campaigns & Special Funds')

@section('content')
<div class="space-y-6" x-data="{ copiedId: null }">

    <!-- Header & Action Bar -->
    <div class="bg-white border border-neutral-200 border-t-2 border-t-[#fa9000] p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-lg sm:text-xl font-black font-headline text-[#141414] tracking-tight">
                Donation Campaigns &amp; Special Funds
            </h1>
            <p class="text-xs text-neutral-600 mt-1">
                Create targeted fundraising campaigns, copy direct shareable links, and track contributions in real time.
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2 shrink-0">
            <a href="{{ route('campaigns.index') }}" target="_blank"
                class="px-3.5 py-2 bg-white border border-neutral-300 hover:border-[#141414] text-[#141414] text-[11px] font-bold uppercase tracking-[0.12em] transition inline-flex items-center gap-1.5">
                <svg class="w-3.5 h-3.5 text-neutral-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                <span>View Public Portal</span>
            </a>
            <a href="{{ route('admin.campaigns.create') }}"
                class="px-4 py-2 bg-[#141414] hover:bg-[#fa9000] text-white hover:text-[#141414] text-[11px] font-bold uppercase tracking-[0.12em] transition inline-flex items-center gap-1.5 cursor-pointer">
                <span>+ Create Campaign</span>
            </a>
        </div>
    </div>

    <!-- Campaigns Table -->
    <div class="bg-white border border-neutral-200 border-t-2 border-t-[#141414] overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-[#141414]">
                <thead class="bg-[#f7f7f7] text-neutral-500 uppercase text-[10px] font-bold tracking-[0.12em] border-b border-neutral-200">
                    <tr>
                        <th class="px-4 py-3.5">Campaign</th>
                        <th class="px-4 py-3.5">Target &amp; Progress</th>
                        <th class="px-3 py-3.5">Backers</th>
                        <th class="px-3 py-3.5">Status</th>
                        <th class="px-4 py-3.5">Shareable Link</th>
                        <th class="px-4 py-3.5 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-neutral-200">
                    @forelse($campaigns as $camp)
                        <tr class="hover:bg-[#f7f7f7]/70 transition">
                            <!-- Title & Image -->
                            <td class="px-4 py-4">
                                <div class="flex items-center gap-3">
                                    @if($camp->cover_image)
                                        <img src="{{ $camp->cover_image }}" alt="{{ $camp->title }}"
                                            class="w-11 h-11 object-cover border border-neutral-200 shrink-0">
                                    @else
                                        <div class="w-11 h-11 bg-[#f7f7f7] border border-neutral-200 flex items-center justify-center shrink-0 text-neutral-500 font-bold text-xs">
                                            KTV
                                        </div>
                                    @endif
                                    <div class="min-w-0 max-w-[230px] xl:max-w-xs">
                                        <a href="{{ route('admin.campaigns.show', $camp) }}"
                                            class="font-bold text-[#141414] hover:text-[#92400e] text-sm block truncate">
                                            {{ $camp->title }}
                                        </a>
                                        <div class="text-[11px] text-neutral-500 font-mono truncate">/campaigns/{{ $camp->slug }}</div>
                                        @if($camp->is_featured)
                                            <span class="inline-block mt-1 bg-amber-50 border border-amber-200 text-[#92400e] text-[9px] font-bold uppercase tracking-wider px-1.5 py-0.5">
                                                Featured
                                            </span>
                                        @endif
                                    </div>
                                </div>
                            </td>

                            <!-- Target & Raised -->
                            <td class="px-4 py-4 whitespace-nowrap">
                                <div class="space-y-1.5 w-36">
                                    <div class="flex items-center justify-between text-[11px] font-bold">
                                        <span class="text-emerald-700 font-mono">{{ $camp->currency }} {{ number_format($camp->total_raised ?? 0) }}</span>
                                        <span class="text-neutral-600 font-mono">{{ $camp->progressPercentage() }}%</span>
                                    </div>
                                    <div class="w-full bg-neutral-200 h-1.5 overflow-hidden">
                                        <div class="bg-[#fa9000] h-1.5"
                                            style="width: {{ $camp->progressPercentage() }}%"></div>
                                    </div>
                                    <div class="text-[10px] text-neutral-500 font-mono">
                                        Goal: {{ $camp->currency }} {{ number_format((float) $camp->target_amount) }}
                                    </div>
                                </div>
                            </td>

                            <!-- Backers -->
                            <td class="px-3 py-4 whitespace-nowrap">
                                <span class="font-bold text-[#141414] font-mono text-sm">{{ $camp->total_donors ?? 0 }}</span>
                                <span class="text-[10px] text-neutral-500 block">donations</span>
                            </td>

                            <!-- Status Toggle -->
                            <td class="px-3 py-4 whitespace-nowrap">
                                <form method="POST" action="{{ route('admin.campaigns.toggle-active', $camp) }}">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit"
                                        class="px-2.5 py-1 text-[10px] font-bold uppercase tracking-wider transition cursor-pointer {{ $camp->is_active ? 'bg-emerald-50 text-emerald-800 border border-emerald-200 hover:bg-emerald-100' : 'bg-neutral-100 text-neutral-600 border border-neutral-300 hover:bg-neutral-200' }}">
                                        {{ $camp->is_active ? 'Active' : 'Closed' }}
                                    </button>
                                </form>
                            </td>

                            <!-- Shareable Direct Link -->
                            <td class="px-4 py-4 whitespace-nowrap">
                                <div class="flex items-center gap-1.5">
                                    <input type="text" readonly value="{{ $camp->shareUrl() }}"
                                        id="share_input_{{ $camp->id }}"
                                        class="bg-[#f7f7f7] border border-neutral-300 text-[#141414] px-2.5 py-1.5 text-[11px] font-mono w-36 xl:w-44 truncate select-all focus:outline-none focus:border-[#141414]">
                                    <button type="button"
                                        @click="
                                            navigator.clipboard.writeText('{{ $camp->shareUrl() }}');
                                            copiedId = {{ $camp->id }};
                                            setTimeout(() => { copiedId = null; }, 2000);
                                        "
                                        title="Copy link to clipboard"
                                        class="px-2.5 py-1.5 bg-[#141414] hover:bg-[#fa9000] text-white hover:text-[#141414] font-bold text-[10px] uppercase tracking-wider transition cursor-pointer inline-flex items-center gap-1 shrink-0">
                                        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"/></svg>
                                        <span x-text="copiedId === {{ $camp->id }} ? 'Copied' : 'Copy'"></span>
                                    </button>
                                </div>
                            </td>

                            <!-- Actions -->
                            <td class="px-4 py-4 whitespace-nowrap text-right">
                                <div class="inline-flex items-center gap-2">
                                    <a href="{{ route('admin.campaigns.show', $camp) }}"
                                        class="px-2 py-1 border border-neutral-300 bg-white hover:border-[#141414] text-[#141414] text-[11px] font-bold transition" title="View Donors & Stats">
                                        Donors
                                    </a>
                                    <a href="{{ route('admin.campaigns.edit', $camp) }}"
                                        class="px-2 py-1 border border-neutral-300 bg-white hover:border-[#fa9000] text-[#92400e] text-[11px] font-bold transition" title="Edit Campaign">
                                        Edit
                                    </a>
                                    <form method="POST" action="{{ route('admin.campaigns.destroy', $camp) }}" class="inline-block"
                                        onsubmit="return confirm('Are you sure you want to delete this campaign?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="px-2 py-1 border border-neutral-300 bg-white hover:bg-red-50 hover:border-red-300 text-[#d9252a] text-[11px] font-bold cursor-pointer transition">
                                            Delete
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-10 text-center text-neutral-500">
                                No donation campaigns created yet. Click &ldquo;+ Create Campaign&rdquo; above to launch your first fundraising campaign.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($campaigns->hasPages())
            <div class="p-4 border-t border-neutral-200 bg-white">
                {{ $campaigns->links() }}
            </div>
        @endif
    </div>

</div>
@endsection
