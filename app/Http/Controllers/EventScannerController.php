<?php

namespace App\Http\Controllers;

use App\Models\EventScanner;
use App\Models\EventTicket;
use App\Models\EventTicketScan;
use App\Services\SecurityShieldService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class EventScannerController extends Controller
{
    /**
     * Public gate scanner portal — locked behind a 4-digit activation code.
     */
    public function show(Request $request, EventScanner $scanner): View
    {
        $scanner->load('event');
        $isActivated = $scanner->is_active && $this->isActivated($request, $scanner);

        $stats = $isActivated ? $this->buildStats($scanner) : null;
        $recentScans = $isActivated
            ? $scanner->scans()
                ->with(['ticket.ticketType'])
                ->latest('scanned_at')
                ->take(15)
                ->get()
            : collect();

        return view('scanner.show', compact('scanner', 'isActivated', 'stats', 'recentScans'));
    }

    /**
     * Activate a public scanner link using its system-generated 4-digit code.
     */
    public function activate(Request $request, EventScanner $scanner): RedirectResponse
    {
        if (! $scanner->is_active) {
            return back()->with('error', 'This scanner has been disabled by the event administrator.');
        }

        $validated = $request->validate([
            'activation_code' => ['required', 'digits:4'],
        ], [
            'activation_code.required' => 'Enter the 4-digit activation code provided by the administrator.',
            'activation_code.digits' => 'Activation code must be exactly 4 digits.',
        ]);

        if (! hash_equals((string) $scanner->activation_code, (string) $validated['activation_code'])) {
            app(SecurityShieldService::class)->recordBruteForceAttempt(
                request: $request,
                targetLabel: "Gate Scanner ({$scanner->name})",
                detail: 'Invalid 4-digit activation code attempt'
            );

            return back()->withInput()->with('error', 'Incorrect 4-digit activation code. Access denied.');
        }

        $request->session()->put(
            EventScanner::sessionKey($scanner->id),
            $scanner->expectedSessionHash()
        );

        $scanner->update(['activated_at' => now()]);

        return redirect()->route('scanner.show', $scanner->scanner_token)
            ->with('success', "Scanner '{$scanner->name}' activated for {$scanner->event->title}.");
    }

    /**
     * Lock the scanner session on this device.
     */
    public function lock(Request $request, EventScanner $scanner): RedirectResponse
    {
        $request->session()->forget(EventScanner::sessionKey($scanner->id));

        return redirect()->route('scanner.show', $scanner->scanner_token)
            ->with('success', 'Scanner locked. Enter the 4-digit code to reactivate.');
    }

    /**
     * Validate a scanned QR code or manually entered ticket code and admit the guest atomically.
     */
    public function scan(Request $request, EventScanner $scanner): JsonResponse
    {
        $scanner->loadMissing('event');

        if (! $scanner->is_active) {
            return response()->json([
                'status' => 'unauthorized',
                'title' => 'Scanner Disabled',
                'message' => 'This scanner has been disabled by the administrator.',
            ], 403);
        }

        if (! $this->isActivated($request, $scanner)) {
            return response()->json([
                'status' => 'unauthorized',
                'title' => 'Activation Required',
                'message' => 'Your scanner session expired or the 4-digit code was rotated. Please re-enter the 4-digit code.',
            ], 403);
        }

        $validated = $request->validate([
            'code' => ['required', 'string', 'max:500'],
        ]);

        $rawInput = trim($validated['code']);
        $parsed = $this->extractTicketIdentifier($rawInput);

        $ticket = null;
        if ($parsed['ticket_code']) {
            $ticket = EventTicket::with(['event', 'ticketType', 'checkedInScanner', 'checkedInBy'])
                ->where('ticket_code', $parsed['ticket_code'])
                ->first();
        }
        if (! $ticket && $parsed['access_token']) {
            $ticket = EventTicket::with(['event', 'ticketType', 'checkedInScanner', 'checkedInBy'])
                ->where('access_token', $parsed['access_token'])
                ->first();
        }

        $loggedCode = substr($parsed['ticket_code'] ?: $rawInput, 0, 150);

        // 1. Ticket does not exist
        if (! $ticket) {
            EventTicketScan::create([
                'event_id' => $scanner->event_id,
                'event_scanner_id' => $scanner->id,
                'event_ticket_id' => null,
                'scanned_code' => $loggedCode,
                'result' => 'invalid',
                'notes' => 'Ticket code not found in system.',
                'scanned_at' => now(),
                'ip_address' => $request->ip(),
            ]);

            return response()->json([
                'status' => 'invalid',
                'title' => 'Invalid Ticket',
                'message' => "No ticket found matching '{$loggedCode}'.",
                'stats' => $this->buildStats($scanner),
            ], 404);
        }

        // 2. Fraud prevention: ticket belongs to a DIFFERENT event
        if ($ticket->event_id !== $scanner->event_id) {
            $otherEventTitle = $ticket->event?->title ?? 'another event';

            EventTicketScan::create([
                'event_id' => $scanner->event_id,
                'event_scanner_id' => $scanner->id,
                'event_ticket_id' => $ticket->id,
                'scanned_code' => $ticket->ticket_code,
                'result' => 'wrong_event',
                'notes' => "Ticket belongs to '{$otherEventTitle}', not '{$scanner->event->title}'.",
                'scanned_at' => now(),
                'ip_address' => $request->ip(),
            ]);

            return response()->json([
                'status' => 'wrong_event',
                'title' => 'Wrong Event!',
                'message' => "Denied: This ticket is for \"{$otherEventTitle}\", not \"{$scanner->event->title}\".",
                'ticket' => $this->formatTicketSummary($ticket),
                'stats' => $this->buildStats($scanner),
            ], 422);
        }

        // 3. Atomic check-in (prevents two gate scanners admitting the same QR simultaneously)
        $outcome = DB::transaction(function () use ($ticket, $scanner, $request): array {
            /** @var EventTicket $locked */
            $locked = EventTicket::with(['ticketType', 'checkedInScanner', 'checkedInBy'])
                ->whereKey($ticket->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status === 'checked_in') {
                $admittedAt = $locked->checked_in_at?->timezone('Africa/Nairobi')->format('M j, g:i:s A') ?? 'earlier';
                $admittedBy = $locked->checkedInScanner?->name
                    ?? ($locked->checkedInBy ? 'Admin ('.$locked->checkedInBy->name.')' : 'Gate Staff');

                EventTicketScan::create([
                    'event_id' => $scanner->event_id,
                    'event_scanner_id' => $scanner->id,
                    'event_ticket_id' => $locked->id,
                    'scanned_code' => $locked->ticket_code,
                    'result' => 'already_checked_in',
                    'notes' => "Already admitted at {$admittedAt} by {$admittedBy}.",
                    'scanned_at' => now(),
                    'ip_address' => $request->ip(),
                ]);

                return [
                    'http_status' => 409,
                    'status' => 'already_checked_in',
                    'title' => 'Already Admitted!',
                    'message' => "Ticket already used at {$admittedAt} via {$admittedBy}.",
                    'ticket' => $this->formatTicketSummary($locked),
                ];
            }

            if ($locked->status !== 'valid') {
                EventTicketScan::create([
                    'event_id' => $scanner->event_id,
                    'event_scanner_id' => $scanner->id,
                    'event_ticket_id' => $locked->id,
                    'scanned_code' => $locked->ticket_code,
                    'result' => 'cancelled',
                    'notes' => "Ticket status is '{$locked->status}'.",
                    'scanned_at' => now(),
                    'ip_address' => $request->ip(),
                ]);

                return [
                    'http_status' => 422,
                    'status' => 'cancelled',
                    'title' => 'Ticket Not Valid',
                    'message' => "This ticket is marked as {$locked->status} and cannot be admitted.",
                    'ticket' => $this->formatTicketSummary($locked),
                ];
            }

            $now = now();
            $locked->update([
                'status' => 'checked_in',
                'checked_in_at' => $now,
                'checked_in_scanner_id' => $scanner->id,
            ]);

            $scanner->increment('scans_count');
            $scanner->update(['last_scanned_at' => $now]);

            EventTicketScan::create([
                'event_id' => $scanner->event_id,
                'event_scanner_id' => $scanner->id,
                'event_ticket_id' => $locked->id,
                'scanned_code' => $locked->ticket_code,
                'result' => 'admitted',
                'notes' => "Admitted via {$scanner->name}.",
                'scanned_at' => $now,
                'ip_address' => $request->ip(),
            ]);

            $locked->refresh()->load(['ticketType', 'checkedInScanner']);

            return [
                'http_status' => 200,
                'status' => 'admitted',
                'title' => 'Admitted!',
                'message' => "{$locked->attendee_name} ({$locked->ticketType?->name}) admitted at {$now->timezone('Africa/Nairobi')->format('g:i:s A')}.",
                'ticket' => $this->formatTicketSummary($locked),
            ];
        });

        $scanner->refresh();

        return response()->json([
            'status' => $outcome['status'],
            'title' => $outcome['title'],
            'message' => $outcome['message'],
            'ticket' => $outcome['ticket'],
            'stats' => $this->buildStats($scanner),
        ], $outcome['http_status']);
    }

    protected function isActivated(Request $request, EventScanner $scanner): bool
    {
        $stored = $request->session()->get(EventScanner::sessionKey($scanner->id));

        return is_string($stored) && hash_equals($scanner->expectedSessionHash(), $stored);
    }

    /**
     * Extract either a KTV-XXXX-XXXX ticket code or /tickets/{access_token} from QR content or manual input.
     *
     * @return array{ticket_code: ?string, access_token: ?string}
     */
    protected function extractTicketIdentifier(string $raw): array
    {
        $ticketCode = null;
        $accessToken = null;

        if (preg_match('/(KTV-[A-Z0-9]{4}-[A-Z0-9]{4})/i', $raw, $m)) {
            $ticketCode = strtoupper($m[1]);
        }

        if (preg_match('#/tickets/([A-Za-z0-9]{24,64})#', $raw, $m)) {
            $accessToken = $m[1];
        } elseif (! $ticketCode && preg_match('/^[A-Za-z0-9]{24,64}$/', $raw)) {
            $accessToken = $raw;
        } elseif (! $ticketCode) {
            $ticketCode = strtoupper(trim($raw));
        }

        return [
            'ticket_code' => $ticketCode,
            'access_token' => $accessToken,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function formatTicketSummary(EventTicket $ticket): array
    {
        return [
            'ticket_code' => $ticket->ticket_code,
            'attendee_name' => $ticket->attendee_name,
            'attendee_phone' => $ticket->attendee_phone,
            'tier' => $ticket->ticketType?->name ?? 'General',
            'status' => $ticket->status,
            'checked_in_at' => $ticket->checked_in_at?->timezone('Africa/Nairobi')->format('M j, g:i:s A'),
            'checked_in_scanner' => $ticket->checkedInScanner?->name,
        ];
    }

    /**
     * @return array{my_scans: int, event_admitted: int, event_total: int}
     */
    protected function buildStats(EventScanner $scanner): array
    {
        return [
            'my_scans' => (int) $scanner->scans_count,
            'event_admitted' => EventTicket::where('event_id', $scanner->event_id)->where('status', 'checked_in')->count(),
            'event_total' => EventTicket::where('event_id', $scanner->event_id)->count(),
        ];
    }
}
