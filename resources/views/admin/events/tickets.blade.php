@extends('layouts.admin')

@section('title', 'Event Tickets & Check-In')
@section('page_title', 'Tickets & Gate Check-In — '.$event->title)

@section('content')
<div class="space-y-6">

    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 bg-white p-5 border border-slate-200 rounded-xl shadow-2xs">
        <div>
            <a href="{{ route('admin.events.index') }}" class="text-[11px] font-bold text-[#1b52bc] hover:underline">&larr; Back to Events</a>
            <h2 class="text-base font-bold text-slate-950 font-headline mt-1">{{ $event->title }}</h2>
            <p class="text-xs text-slate-500">
                {{ $event->starts_at->timezone('Africa/Nairobi')->format('D, M j, Y · g:i A') }} &bull; {{ $event->venue }}
            </p>
        </div>

        <form method="GET" action="{{ route('admin.events.tickets', $event) }}" class="flex items-center gap-2">
            <input type="text" name="q" value="{{ $search }}" placeholder="Search code, name, phone, email..."
                class="border border-slate-300 rounded-lg px-3 py-2 text-xs w-60 focus:outline-none focus:border-[#1b52bc]">
            <button type="submit" class="px-4 py-2 bg-[#0a1c3d] text-white text-xs font-bold uppercase rounded-lg cursor-pointer">
                Search
            </button>
        </form>
    </div>

    <!-- Event Gate Scanners (Multiple Scanners per Event + 4-Digit Activation Codes) -->
    <div class="bg-white border border-slate-200 rounded-xl shadow-2xs overflow-hidden">
        <div class="px-5 py-4 bg-[#0a1c3d] text-white flex flex-col md:flex-row md:items-center justify-between gap-3">
            <div>
                <h3 class="text-xs font-black uppercase tracking-wider text-white">Event Gate Scanners (4-Digit Code Protected)</h3>
                <p class="text-[11px] text-blue-200 mt-0.5">
                    Create dedicated scanners locked strictly to <strong>{{ $event->title }}</strong>. Share each public link with its 4-digit activation code to track every gate check-in.
                </p>
            </div>
            <form method="POST" action="{{ route('admin.events.scanners.store', $event) }}" class="flex items-center gap-2 shrink-0">
                @csrf
                <input type="text" name="name" required placeholder="e.g. Main Gate A (John)"
                    class="bg-white text-slate-900 rounded-lg px-3 py-2 text-xs w-52 focus:outline-none">
                <button type="submit"
                    class="px-4 py-2 rounded-lg bg-emerald-500 hover:bg-emerald-400 text-slate-950 font-black text-xs uppercase tracking-wider transition cursor-pointer whitespace-nowrap">
                    + Add Scanner
                </button>
            </form>
        </div>

        @if($scanners->isEmpty())
            <div class="p-6 text-center text-xs text-slate-500">
                No gate scanners created for this event yet. Add a scanner above to generate a public link and 4-digit activation code.
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-xs">
                    <thead class="bg-slate-50 text-[10px] font-bold uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-4 py-2.5 text-left">Scanner Name</th>
                            <th class="px-4 py-2.5 text-left">4-Digit Code</th>
                            <th class="px-4 py-2.5 text-left">Scanner Link</th>
                            <th class="px-4 py-2.5 text-left">Admitted / Last Scan</th>
                            <th class="px-4 py-2.5 text-right">Controls</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($scanners as $scanner)
                            @php
                                $scanUrl = $scanner->scannerUrl();
                                $waText = "Kisii TV Gate Scanner for {$event->title}\nScanner: {$scanner->name}\nLink: {$scanUrl}\n4-Digit Activation Code: {$scanner->activation_code}";
                            @endphp
                            <tr class="hover:bg-slate-50" x-data="{ copied: false }">
                                <td class="px-4 py-3">
                                    <a href="{{ route('admin.events.scanners.show', [$event, $scanner]) }}"
                                        class="font-bold text-slate-900 hover:text-[#1b52bc] hover:underline transition">
                                        {{ $scanner->name }}
                                    </a>
                                    <div>
                                        <span class="inline-block mt-0.5 px-2 py-0.5 rounded-full text-[9px] font-black uppercase {{ $scanner->is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-red-100 text-red-700' }}">
                                            {{ $scanner->is_active ? 'Active' : 'Disabled' }}
                                        </span>
                                    </div>
                                </td>
                                <td class="px-4 py-3">
                                    <span class="inline-block px-3 py-1 rounded-lg bg-slate-900 text-emerald-400 font-mono font-black text-sm tracking-[0.25em]">
                                        {{ $scanner->activation_code }}
                                    </span>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <a href="{{ $scanUrl }}" target="_blank"
                                            class="px-2.5 py-1 rounded bg-slate-100 hover:bg-slate-200 text-[#1b52bc] font-bold text-[11px] transition">
                                            Open &nearr;
                                        </a>
                                        <button type="button"
                                            @click="navigator.clipboard.writeText(@js($scanUrl)); copied = true; setTimeout(() => copied = false, 2000)"
                                            class="px-2.5 py-1 rounded bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-[11px] transition cursor-pointer">
                                            <span x-text="copied ? 'Copied!' : 'Copy Link'">Copy Link</span>
                                        </button>
                                        <a href="https://api.whatsapp.com/send?text={{ urlencode($waText) }}" target="_blank" rel="noopener"
                                            class="px-2.5 py-1 rounded bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-200 font-bold text-[11px] transition">
                                            WhatsApp Code
                                        </a>
                                    </div>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="font-mono font-black text-slate-900">{{ $scanner->admitted_tickets_count }} admitted</div>
                                    <div class="text-[10px] text-slate-500">
                                        {{ $scanner->last_scanned_at ? 'Last: '.$scanner->last_scanned_at->timezone('Africa/Nairobi')->format('M j, g:i A') : 'No scans yet' }}
                                    </div>
                                </td>
                                <td class="px-4 py-3 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-1.5">
                                        <a href="{{ route('admin.events.scanners.show', [$event, $scanner]) }}"
                                            class="px-2.5 py-1 rounded bg-[#0a1c3d] hover:bg-slate-800 text-white font-bold text-[11px] transition">
                                            View Details
                                        </a>
                                        <form method="POST" action="{{ route('admin.events.scanners.regenerate-code', [$event, $scanner]) }}">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" title="Generate a new 4-digit PIN and lock out active devices"
                                                class="px-2.5 py-1 rounded bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-200 font-bold text-[11px] cursor-pointer">
                                                New Code
                                            </button>
                                        </form>
                                        <form method="POST" action="{{ route('admin.events.scanners.toggle', [$event, $scanner]) }}">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit"
                                                class="px-2.5 py-1 rounded border font-bold text-[11px] cursor-pointer {{ $scanner->is_active ? 'bg-slate-50 hover:bg-red-50 text-slate-700 hover:text-red-700 border-slate-200' : 'bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border-emerald-200' }}">
                                                {{ $scanner->is_active ? 'Disable' : 'Enable' }}
                                            </button>
                                        </form>
                                        <form method="POST" action="{{ route('admin.events.scanners.destroy', [$event, $scanner]) }}"
                                            onsubmit="return confirm('Delete scanner {{ addslashes($scanner->name) }}?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit"
                                                class="px-2.5 py-1 rounded bg-red-50 hover:bg-red-100 text-red-700 border border-red-200 font-bold text-[11px] cursor-pointer">
                                                Delete
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    <!-- Issued Digital Tickets (Gate Check-In) -->
    <div class="bg-white border border-slate-200 rounded-xl shadow-2xs overflow-hidden">
        <div class="px-5 py-3.5 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
            <h3 class="text-xs font-black uppercase tracking-wider text-slate-800">Issued Digital Tickets (Gate Check-In)</h3>
            <span class="text-[11px] text-slate-500 font-semibold">{{ $tickets->total() }} total passes</span>
        </div>

        @if($tickets->isEmpty())
            <div class="p-8 text-center text-xs text-slate-500">No issued tickets match your filter yet.</div>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-xs">
                    <thead class="bg-slate-50 text-[10px] font-bold uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-4 py-2.5 text-left">Ticket Code</th>
                            <th class="px-4 py-2.5 text-left">Attendee</th>
                            <th class="px-4 py-2.5 text-left">Tier</th>
                            <th class="px-4 py-2.5 text-left">Status</th>
                            <th class="px-4 py-2.5 text-right">Gate Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($tickets as $ticket)
                            <tr class="hover:bg-slate-50">
                                <td class="px-4 py-3 font-mono font-bold text-slate-950">
                                    {{ $ticket->ticket_code }}
                                    <div>
                                        <a href="{{ $ticket->passUrl() }}" target="_blank" class="text-[10px] text-[#1b52bc] hover:underline font-sans font-semibold">
                                            Open Pass &nearr;
                                        </a>
                                    </div>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="font-bold text-slate-900">{{ $ticket->attendee_name }}</div>
                                    <div class="text-[11px] text-slate-500">{{ $ticket->attendee_phone }} &bull; {{ $ticket->attendee_email }}</div>
                                </td>
                                <td class="px-4 py-3 font-semibold text-slate-700">{{ $ticket->ticketType->name }}</td>
                                <td class="px-4 py-3">
                                    @if($ticket->status === 'checked_in')
                                        <span class="px-2 py-0.5 rounded-full bg-blue-100 text-blue-800 text-[10px] font-bold uppercase">
                                            Checked In · {{ $ticket->checked_in_at?->timezone('Africa/Nairobi')->format('M j, g:i:s A') }}
                                        </span>
                                        <div class="text-[10px] text-slate-500 mt-1">
                                            @if($ticket->checkedInScanner)
                                                Scanner: <strong class="text-slate-800">{{ $ticket->checkedInScanner->name }}</strong>
                                            @elseif($ticket->checkedInBy)
                                                Admin: <strong class="text-slate-800">{{ $ticket->checkedInBy->name }}</strong>
                                            @endif
                                        </div>
                                    @else
                                        <span class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 text-[10px] font-bold uppercase">
                                            Valid Pass
                                        </span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-right">
                                    @if($ticket->status !== 'checked_in')
                                        <form method="POST" action="{{ route('admin.events.tickets.check-in', $ticket) }}">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit"
                                                class="px-3 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-[11px] cursor-pointer">
                                                Check In Guest
                                            </button>
                                        </form>
                                    @else
                                        <span class="text-[11px] text-slate-400 font-semibold">Admitted</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="p-4 border-t border-slate-100">{{ $tickets->links() }}</div>
        @endif
    </div>

    <!-- Orders & Delivery Status -->
    <div class="bg-white border border-slate-200 rounded-xl shadow-2xs overflow-hidden">
        <div class="px-5 py-3.5 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
            <h3 class="text-xs font-black uppercase tracking-wider text-slate-800">Ticket Orders &amp; SMS / Email Delivery</h3>
            <span class="text-[11px] text-slate-500 font-semibold">{{ $orders->total() }} orders</span>
        </div>

        @if($orders->isEmpty())
            <div class="p-8 text-center text-xs text-slate-500">No orders placed for this event yet.</div>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-xs">
                    <thead class="bg-slate-50 text-[10px] font-bold uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-4 py-2.5 text-left">Order Ref</th>
                            <th class="px-4 py-2.5 text-left">Buyer</th>
                            <th class="px-4 py-2.5 text-left">Tickets &amp; Total</th>
                            <th class="px-4 py-2.5 text-left">Payment</th>
                            <th class="px-4 py-2.5 text-left">SMS &amp; Email</th>
                            <th class="px-4 py-2.5 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($orders as $order)
                            <tr class="hover:bg-slate-50">
                                <td class="px-4 py-3 font-mono font-bold text-slate-900">{{ $order->order_reference }}</td>
                                <td class="px-4 py-3">
                                    <div class="font-bold text-slate-900">{{ $order->buyer_name }}</div>
                                    <div class="text-[11px] text-slate-500">{{ $order->buyer_phone }} &bull; {{ $order->buyer_email }}</div>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="font-bold">{{ $order->quantity }} &times; {{ $order->ticketType->name }}</div>
                                    <div class="text-[11px] text-emerald-700 font-semibold">{{ $order->currency }} {{ number_format((float) $order->total_amount, 0) }}</div>
                                </td>
                                <td class="px-4 py-3">
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase {{ $order->status === 'paid' ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">
                                        {{ $order->status }} ({{ $order->gateway_code }})
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-[11px]">
                                    <div>Email: <span class="font-bold {{ $order->email_sent_at ? 'text-emerald-700' : 'text-slate-400' }}">{{ $order->email_sent_at ? 'Sent' : 'Pending' }}</span></div>
                                    <div>SMS: <span class="font-bold {{ $order->sms_sent_at ? 'text-emerald-700' : 'text-slate-400' }}">{{ $order->sms_sent_at ? 'Sent' : 'Pending' }}</span></div>
                                </td>
                                <td class="px-4 py-3 text-right whitespace-nowrap">
                                    @if($order->status === 'paid')
                                        <form method="POST" action="{{ route('admin.events.orders.resend', $order) }}" class="inline">
                                            @csrf
                                            <button type="submit"
                                                class="px-3 py-1.5 rounded-lg bg-[#1b52bc] hover:bg-blue-800 text-white font-bold text-[11px] cursor-pointer">
                                                Resend SMS &amp; Email
                                            </button>
                                        </form>
                                    @else
                                        <form method="POST" action="{{ route('admin.events.orders.mark-paid', $order) }}" class="inline">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit"
                                                class="px-3 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-[11px] cursor-pointer">
                                                Mark Paid &amp; Send Ticket
                                            </button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="p-4 border-t border-slate-100">{{ $orders->links() }}</div>
        @endif
    </div>

    <!-- Scanner Audit Trail -->
    <div class="bg-white border border-slate-200 rounded-xl shadow-2xs overflow-hidden">
        <div class="px-5 py-3.5 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
            <h3 class="text-xs font-black uppercase tracking-wider text-slate-800">Gate Scanner Audit Trail</h3>
            <span class="text-[11px] text-slate-500 font-semibold">Latest {{ $scanAuditLogs->count() }} scans</span>
        </div>

        @if($scanAuditLogs->isEmpty())
            <div class="p-8 text-center text-xs text-slate-500">No gate scan activity recorded for this event yet.</div>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-xs">
                    <thead class="bg-slate-50 text-[10px] font-bold uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-4 py-2.5 text-left">Time (EAT)</th>
                            <th class="px-4 py-2.5 text-left">Scanner</th>
                            <th class="px-4 py-2.5 text-left">Ticket / Code</th>
                            <th class="px-4 py-2.5 text-left">Attendee</th>
                            <th class="px-4 py-2.5 text-left">Result</th>
                            <th class="px-4 py-2.5 text-left">Audit Notes</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($scanAuditLogs as $log)
                            <tr class="hover:bg-slate-50">
                                <td class="px-4 py-2.5 font-mono text-[11px] text-slate-600 whitespace-nowrap">
                                    {{ $log->scanned_at?->timezone('Africa/Nairobi')->format('M j, g:i:s A') }}
                                </td>
                                <td class="px-4 py-2.5 font-bold text-slate-900">
                                    {{ $log->scanner?->name ?? 'Deleted Scanner' }}
                                </td>
                                <td class="px-4 py-2.5 font-mono font-bold text-slate-800">
                                    {{ $log->scanned_code }}
                                </td>
                                <td class="px-4 py-2.5">
                                    @if($log->ticket)
                                        <div class="font-semibold text-slate-900">{{ $log->ticket->attendee_name }}</div>
                                        <div class="text-[10px] text-slate-500">{{ $log->ticket->ticketType?->name }}</div>
                                    @else
                                        <span class="text-slate-400">&mdash;</span>
                                    @endif
                                </td>
                                <td class="px-4 py-2.5">
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-black uppercase
                                        {{ match ($log->result) {
                                            'admitted' => 'bg-emerald-100 text-emerald-800',
                                            'already_checked_in' => 'bg-amber-100 text-amber-800',
                                            default => 'bg-red-100 text-red-700',
                                        } }}">
                                        {{ str_replace('_', ' ', $log->result) }}
                                    </span>
                                </td>
                                <td class="px-4 py-2.5 text-[11px] text-slate-500">
                                    {{ $log->notes }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>
@endsection
