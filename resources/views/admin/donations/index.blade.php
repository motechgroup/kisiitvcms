@extends('layouts.admin')

@section('title', 'Viewer Donations & Contributions Ledger')
@section('page_title', 'Live Stream Donations & Payment Transactions')

@section('content')
<div class="space-y-6">

    <!-- Header Bar -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 bg-white p-5 border border-neutral-200 border-t-2 border-t-[#fa9000]">
        <div>
            <h2 class="text-base font-black text-[#141414] font-headline">Donations &amp; Live Stream Support Ledger</h2>
            <p class="text-xs text-neutral-600 mt-0.5">
                Track and verify viewer contributions processed via M-Pesa, Paystack, PayPal, and Flutterwave.
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2 shrink-0">
            <a href="{{ route('admin.streams.index') }}" class="px-3.5 py-2 bg-white border border-neutral-300 hover:border-[#141414] text-[#141414] text-[11px] font-bold uppercase tracking-[0.12em] transition">
                Live Stream Studio
            </a>
            <a href="{{ route('admin.payment-gateways.index') }}" class="px-4 py-2 bg-[#141414] hover:bg-[#fa9000] text-white hover:text-[#141414] text-[11px] font-bold uppercase tracking-[0.12em] transition">
                Manage Payment Gateways
            </a>
        </div>
    </div>

    <!-- KPI Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="bg-white p-5 border border-neutral-200 border-t-2 border-t-emerald-600">
            <span class="text-[10px] font-bold uppercase tracking-[0.12em] text-neutral-500 block">Total Completed Donations</span>
            <span class="text-2xl font-black text-emerald-700 mt-1.5 block font-mono">KES {{ number_format($totalRaised, 2) }}</span>
        </div>
        <div class="bg-white p-5 border border-neutral-200 border-t-2 border-t-[#141414]">
            <span class="text-[10px] font-bold uppercase tracking-[0.12em] text-neutral-500 block">Verified Contributions</span>
            <span class="text-2xl font-black text-[#141414] mt-1.5 block font-mono">{{ number_format($completedCount) }}</span>
        </div>
        <div class="bg-white p-5 border border-neutral-200 border-t-2 border-t-[#fa9000]">
            <span class="text-[10px] font-bold uppercase tracking-[0.12em] text-neutral-500 block">Pending Checkout Confirmation</span>
            <span class="text-2xl font-black text-amber-700 mt-1.5 block font-mono">{{ number_format($pendingCount) }}</span>
        </div>
    </div>

    <!-- Filters -->
    <form method="GET" action="{{ route('admin.donations.index') }}" class="bg-white p-4 border border-neutral-200 flex flex-wrap items-end gap-3 text-xs">
        <div>
            <label class="block text-[10px] font-bold uppercase tracking-[0.12em] text-neutral-500 mb-1">Payment Method</label>
            <select name="gateway" class="border border-neutral-300 px-3 py-2 bg-[#f7f7f7] text-[#141414] focus:bg-white focus:border-[#141414] focus:outline-none">
                <option value="">All Gateways</option>
                @foreach($gateways as $gw)
                    <option value="{{ $gw->code }}" {{ request('gateway') === $gw->code ? 'selected' : '' }}>{{ $gw->name }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label class="block text-[10px] font-bold uppercase tracking-[0.12em] text-neutral-500 mb-1">Status</label>
            <select name="status" class="border border-neutral-300 px-3 py-2 bg-[#f7f7f7] text-[#141414] focus:bg-white focus:border-[#141414] focus:outline-none">
                <option value="">All Statuses</option>
                @foreach(['completed', 'pending', 'failed', 'cancelled'] as $st)
                    <option value="{{ $st }}" {{ request('status') === $st ? 'selected' : '' }}>{{ ucfirst($st) }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label class="block text-[10px] font-bold uppercase tracking-[0.12em] text-neutral-500 mb-1">Live Stream</label>
            <select name="live_stream_id" class="border border-neutral-300 px-3 py-2 bg-[#f7f7f7] text-[#141414] focus:bg-white focus:border-[#141414] focus:outline-none">
                <option value="">All Live Streams</option>
                @foreach($streams as $st)
                    <option value="{{ $st->id }}" {{ (string) request('live_stream_id') === (string) $st->id ? 'selected' : '' }}>{{ $st->title }}</option>
                @endforeach
            </select>
        </div>

        <button type="submit" class="px-4 py-2 bg-[#141414] hover:bg-[#fa9000] text-white hover:text-[#141414] text-[11px] font-bold uppercase tracking-[0.12em] transition cursor-pointer">
            Filter
        </button>
        @if(request()->hasAny(['gateway', 'status', 'live_stream_id']))
            <a href="{{ route('admin.donations.index') }}" class="px-3 py-2 text-neutral-600 hover:text-[#141414] font-semibold">Reset</a>
        @endif
    </form>

    <!-- Donations Table -->
    <div class="bg-white border border-neutral-200 border-t-2 border-t-[#141414] overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-[#141414]">
                <thead class="bg-[#f7f7f7] text-neutral-500 uppercase text-[10px] font-bold tracking-[0.12em] border-b border-neutral-200">
                    <tr>
                        <th class="py-3 px-4">Reference</th>
                        <th class="py-3 px-4">Donor</th>
                        <th class="py-3 px-4">Live Stream</th>
                        <th class="py-3 px-4">Gateway</th>
                        <th class="py-3 px-4">Amount</th>
                        <th class="py-3 px-4">Status</th>
                        <th class="py-3 px-4 text-right">Manage</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-neutral-200">
                    @forelse($donations as $donation)
                        <tr class="hover:bg-[#f7f7f7]/70 transition">
                            <td class="py-3.5 px-4 font-mono">
                                <div class="font-bold text-[#141414]">{{ $donation->transaction_reference }}</div>
                                @if($donation->external_reference)
                                    <div class="text-[10px] text-neutral-500">Ext: {{ $donation->external_reference }}</div>
                                @endif
                            </td>
                            <td class="py-3.5 px-4">
                                <div class="font-bold text-[#141414]">
                                    {{ $donation->donor_name }}
                                    @if($donation->is_anonymous)
                                        <span class="text-[9px] bg-neutral-100 border border-neutral-200 text-neutral-600 px-1.5 py-0.5 uppercase">Anon</span>
                                    @endif
                                </div>
                                <div class="text-[11px] text-neutral-500">
                                    {{ $donation->donor_phone ?: $donation->donor_email }}
                                </div>
                                @if($donation->message)
                                    <div class="text-[11px] italic text-neutral-600 mt-0.5">&ldquo;{{ $donation->message }}&rdquo;</div>
                                @endif
                            </td>
                            <td class="py-3.5 px-4">
                                @if($donation->liveStream)
                                    <a href="{{ route('live.show', $donation->liveStream->slug) }}" target="_blank" class="font-semibold text-[#141414] hover:text-[#92400e] underline decoration-neutral-300 line-clamp-1">
                                        {{ $donation->liveStream->title }}
                                    </a>
                                @else
                                    <span class="text-neutral-500">General Broadcast Fund</span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 uppercase font-bold text-[11px] text-neutral-700">
                                {{ $donation->gateway_code }}
                            </td>
                            <td class="py-3.5 px-4 font-mono font-bold text-[#141414]">
                                {{ $donation->currency }} {{ number_format((float) $donation->amount, 2) }}
                            </td>
                            <td class="py-3.5 px-4">
                                <span class="px-2 py-0.5 text-[10px] font-bold uppercase tracking-wider
                                    {{ $donation->status === 'completed' ? 'bg-emerald-50 border border-emerald-200 text-emerald-800' : '' }}
                                    {{ $donation->status === 'pending' ? 'bg-amber-50 border border-amber-200 text-amber-800' : '' }}
                                    {{ in_array($donation->status, ['failed', 'cancelled']) ? 'bg-red-50 border border-red-200 text-[#d9252a]' : '' }}">
                                    {{ $donation->status }}
                                </span>
                            </td>
                            <td class="py-3.5 px-4 text-right whitespace-nowrap">
                                <form method="POST" action="{{ route('admin.donations.update-status', $donation) }}" class="inline-flex items-center">
                                    @csrf
                                    @method('PATCH')
                                    <select name="status" onchange="this.form.submit()" class="border border-neutral-300 px-2 py-1 text-[11px] bg-white text-[#141414] focus:border-[#141414] focus:outline-none">
                                        @foreach(['pending', 'completed', 'failed', 'cancelled'] as $statusOption)
                                            <option value="{{ $statusOption }}" {{ $donation->status === $statusOption ? 'selected' : '' }}>
                                                {{ ucfirst($statusOption) }}
                                            </option>
                                        @endforeach
                                    </select>
                                </form>

                                <form method="POST" action="{{ route('admin.donations.destroy', $donation) }}" class="inline ml-2" onsubmit="return confirm('Delete this donation entry?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="px-2 py-1 border border-neutral-300 bg-white hover:bg-red-50 hover:border-red-300 text-[#d9252a] text-[11px] font-bold cursor-pointer transition">Delete</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-10 text-center text-neutral-500">
                                No donation transactions recorded yet.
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
