<?php

namespace App\Http\Controllers;

use App\Models\LiveStream;
use App\Models\SodReportPin;
use App\Models\StreamAccessPass;
use App\Services\SecurityShieldService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SodReportShareController extends Controller
{
    /**
     * Public code-protected & device-locked SOD Sales, Purchases & Finance Report.
     */
    public function show(Request $request, string $token): View
    {
        $liveStream = LiveStream::where('report_share_token', $token)->firstOrFail();
        $isEnabled = (bool) $liveStream->report_share_enabled && $liveStream->hasActiveReportPins();
        $isAuthenticated = $isEnabled && $this->isAuthenticated($request, $liveStream);

        $cookieKey = $request->cookie(LiveStream::reportDeviceCookieName($liveStream->id));
        $plainCookieKey = is_string($cookieKey) ? $cookieKey : null;
        $hasMatchingDeviceCookie = $liveStream->matchesReportDeviceKey($plainCookieKey);
        $isLockedToOtherDevice = $isEnabled
            && $liveStream->allActiveReportPinsBoundToOtherDevices($plainCookieKey);

        if (! $isAuthenticated) {
            return view('live.sod-report-share', [
                'liveStream' => $liveStream,
                'isEnabled' => $isEnabled,
                'isAuthenticated' => false,
                'hasMatchingDeviceCookie' => $hasMatchingDeviceCookie,
                'isLockedToOtherDevice' => $isLockedToOtherDevice,
            ]);
        }

        $validated = $request->validate([
            'status' => ['nullable', 'in:all,paid,pending,revoked'],
            'search' => ['nullable', 'string', 'max:100'],
        ]);

        $statusFilter = (string) ($validated['status'] ?? 'all');
        $search = trim((string) ($validated['search'] ?? ''));

        $allPasses = $liveStream->accessPasses()->get();
        $paidPasses = $allPasses->where('status', 'paid');
        $pendingPasses = $allPasses->where('status', 'pending');
        $revokedPasses = $allPasses->where('status', 'revoked');

        $grossPaidRevenue = (float) $paidPasses->sum('amount');
        $pendingAmount = (float) $pendingPasses->sum('amount');
        $revokedAmount = (float) $revokedPasses->sum('amount');
        $activeSubscribersCount = $paidPasses->filter(fn (StreamAccessPass $pass): bool => $pass->isPaidAndActive())->count();
        $totalAttempts = $allPasses->count();
        $conversionRate = $totalAttempts > 0 ? round(($paidPasses->count() / $totalAttempts) * 100, 1) : 0.0;
        $averageOrderValue = $paidPasses->count() > 0 ? round($grossPaidRevenue / $paidPasses->count(), 2) : 0.0;
        $deviceBoundCount = $paidPasses->filter(fn (StreamAccessPass $pass): bool => filled($pass->device_fingerprint_hash))->count();
        $watchedCount = $paidPasses->filter(fn (StreamAccessPass $pass): bool => $pass->last_watched_at !== null)->count();

        $gatewayBreakdown = $allPasses
            ->groupBy(fn (StreamAccessPass $pass): string => strtoupper((string) ($pass->gateway_code ?: 'DIRECT')))
            ->map(function ($group, string $gateway) use ($grossPaidRevenue): array {
                $paid = $group->where('status', 'paid');
                $revenue = (float) $paid->sum('amount');

                return [
                    'gateway' => $gateway,
                    'total_count' => $group->count(),
                    'paid_count' => $paid->count(),
                    'pending_count' => $group->where('status', 'pending')->count(),
                    'revoked_count' => $group->where('status', 'revoked')->count(),
                    'paid_revenue' => $revenue,
                    'share_percent' => $grossPaidRevenue > 0 ? round(($revenue / $grossPaidRevenue) * 100, 1) : 0.0,
                ];
            })
            ->sortByDesc('paid_revenue')
            ->values();

        $dailyRevenue = $paidPasses
            ->groupBy(fn (StreamAccessPass $pass): string => ($pass->paid_at ?? $pass->created_at)?->timezone('Africa/Nairobi')->format('Y-m-d') ?? 'Unknown')
            ->map(fn ($group, string $date): array => [
                'date' => $date,
                'passes_count' => $group->count(),
                'revenue' => (float) $group->sum('amount'),
            ])
            ->sortByDesc('date')
            ->values();

        $passesQuery = $liveStream->accessPasses()
            ->with('paymentGateway')
            ->latest('id');

        if ($statusFilter === 'paid') {
            $passesQuery->where('status', 'paid');
        } elseif ($statusFilter === 'pending') {
            $passesQuery->where('status', 'pending');
        } elseif ($statusFilter === 'revoked') {
            $passesQuery->where('status', 'revoked');
        } elseif ($statusFilter === 'expired') {
            $passesQuery->where('status', 'paid')->whereNotNull('expires_at')->where('expires_at', '<', now());
        }

        if ($search !== '') {
            $passesQuery->where(function ($query) use ($search): void {
                $query->where('buyer_name', 'like', "%{$search}%")
                    ->orWhere('buyer_phone', 'like', "%{$search}%")
                    ->orWhere('buyer_email', 'like', "%{$search}%")
                    ->orWhere('order_reference', 'like', "%{$search}%")
                    ->orWhere('external_reference', 'like', "%{$search}%");
            });
        }

        $passes = $passesQuery->paginate(25)->withQueryString();

        return view('live.sod-report-share', compact(
            'liveStream',
            'isEnabled',
            'isAuthenticated',
            'isLockedToOtherDevice',
            'passes',
            'statusFilter',
            'search',
            'grossPaidRevenue',
            'pendingAmount',
            'revokedAmount',
            'activeSubscribersCount',
            'totalAttempts',
            'conversionRate',
            'averageOrderValue',
            'deviceBoundCount',
            'watchedCount',
            'paidPasses',
            'pendingPasses',
            'revokedPasses',
            'gatewayBreakdown',
            'dailyRevenue'
        ));
    }

    /**
     * Authenticate access to a shared SOD finance report using its 4-digit code
     * and strictly lock the report to the first activating browser/device.
     */
    public function authenticate(Request $request, string $token): RedirectResponse
    {
        $liveStream = LiveStream::where('report_share_token', $token)->firstOrFail();

        if (! $liveStream->report_share_enabled || ! $liveStream->hasActiveReportPins()) {
            return back()->with('error', 'This shared report link is currently disabled.');
        }

        $validated = $request->validate([
            'auth_code' => ['required', 'digits:4'],
        ], [
            'auth_code.required' => 'Please enter the 4-digit authentication code.',
            'auth_code.digits' => 'Authentication code must be exactly 4 digits.',
        ]);

        // Backfill legacy single code into sod_report_pins if needed
        if ($liveStream->reportPins()->count() === 0 && filled($liveStream->report_auth_code)) {
            SodReportPin::create([
                'live_stream_id' => $liveStream->id,
                'label' => 'Primary PIN',
                'pin_code' => (string) $liveStream->report_auth_code,
                'is_active' => true,
                'device_fingerprint_hash' => $liveStream->report_device_fingerprint_hash,
                'device_bound_at' => $liveStream->report_device_bound_at,
                'device_bound_ip' => $liveStream->report_device_bound_ip,
                'device_bound_agent' => $liveStream->report_device_bound_agent,
            ]);
        }

        $matchedPin = $liveStream->activeReportPins()
            ->where('pin_code', (string) $validated['auth_code'])
            ->first();

        if (! $matchedPin) {
            app(SecurityShieldService::class)->recordBruteForceAttempt(
                request: $request,
                targetLabel: "SOD Report ({$liveStream->slug})",
                detail: 'Invalid 4-digit authentication code attempt'
            );

            return back()->withInput()->with('error', 'Incorrect or disabled 4-digit authentication code. Access denied.');
        }

        $cookieName = LiveStream::reportDeviceCookieName($liveStream->id);
        $existingCookieKey = $request->cookie($cookieName);
        $plainCookieKey = is_string($existingCookieKey) ? $existingCookieKey : null;

        // Atomic device-binding on this exact PIN so a second device cannot reuse the same 4-digit PIN
        $result = DB::transaction(function () use ($liveStream, $matchedPin, $plainCookieKey, $request): array {
            /** @var SodReportPin $lockedPin */
            $lockedPin = SodReportPin::whereKey($matchedPin->id)->lockForUpdate()->firstOrFail();

            if (! $lockedPin->is_active) {
                return [
                    'allowed' => false,
                    'device_key' => null,
                    'newly_bound' => false,
                ];
            }

            if ($lockedPin->isBoundToDevice()) {
                if ($lockedPin->matchesDeviceKey($plainCookieKey)) {
                    $lockedPin->update(['last_accessed_at' => now()]);

                    return [
                        'allowed' => true,
                        'device_key' => $plainCookieKey,
                        'newly_bound' => false,
                    ];
                }

                return [
                    'allowed' => false,
                    'device_key' => null,
                    'newly_bound' => false,
                ];
            }

            $newDeviceKey = Str::random(64);
            $hash = hash('sha256', $newDeviceKey);

            $lockedPin->update([
                'device_fingerprint_hash' => $hash,
                'device_bound_at' => now(),
                'device_bound_ip' => $request->ip(),
                'device_bound_agent' => substr((string) $request->userAgent(), 0, 255),
                'last_accessed_at' => now(),
            ]);

            if ($liveStream->report_auth_code === $lockedPin->pin_code) {
                $liveStream->update([
                    'report_device_fingerprint_hash' => $hash,
                    'report_device_bound_at' => now(),
                    'report_device_bound_ip' => $request->ip(),
                    'report_device_bound_agent' => substr((string) $request->userAgent(), 0, 255),
                ]);
            }

            return [
                'allowed' => true,
                'device_key' => $newDeviceKey,
                'newly_bound' => true,
            ];
        });

        if (! $result['allowed']) {
            $request->session()->forget(LiveStream::reportSessionKey($liveStream->id));

            return back()->with('error', 'Access denied: this 4-digit PIN is already locked to another device and cannot be opened on a new device.');
        }

        $matchedPin->refresh();
        $matchedPin->setRelation('liveStream', $liveStream);

        $deviceKey = (string) $result['device_key'];
        $cookie = Cookie::make(
            name: $cookieName,
            value: $deviceKey,
            minutes: 60 * 24 * 30,
            path: '/',
            domain: config('session.domain'),
            secure: $request->isSecure(),
            httpOnly: true,
            raw: false,
            sameSite: 'lax'
        );

        $request->session()->put(
            LiveStream::reportSessionKey($liveStream->id),
            $matchedPin->expectedSessionHash()
        );

        return redirect()->route('sod-report.show', $liveStream->report_share_token)
            ->withCookie($cookie)
            ->with('sod_report_device_key', $deviceKey);
    }

    /**
     * Restore the HttpOnly device cookie & session on the SAME browser from localStorage if needed.
     * Never works on a second device because only the bound browser has the secret key.
     */
    public function syncDevice(Request $request, string $token): JsonResponse
    {
        $liveStream = LiveStream::where('report_share_token', $token)->firstOrFail();

        if (! $liveStream->report_share_enabled || ! $liveStream->hasActiveReportPins()) {
            return response()->json(['restored' => false], 403);
        }

        $validator = Validator::make($request->all(), [
            'device_key' => ['required', 'string', 'min:16', 'max:128', 'regex:/^[A-Za-z0-9_-]+$/'],
        ]);

        if ($validator->fails()) {
            return response()->json(['restored' => false], 403);
        }

        $deviceKey = (string) $validator->validated()['device_key'];
        $pin = $liveStream->findActivePinByDeviceKey($deviceKey);

        if (! $pin && ! ($liveStream->reportPins()->count() === 0 && $liveStream->matchesReportDeviceKey($deviceKey))) {
            return response()->json(['restored' => false], 403);
        }

        $sessionHash = $liveStream->expectedReportSessionHash();
        if ($pin) {
            $pin->setRelation('liveStream', $liveStream);
            $sessionHash = $pin->expectedSessionHash();
        }

        $cookie = Cookie::make(
            name: LiveStream::reportDeviceCookieName($liveStream->id),
            value: $deviceKey,
            minutes: 60 * 24 * 30,
            path: '/',
            domain: config('session.domain'),
            secure: $request->isSecure(),
            httpOnly: true,
            raw: false,
            sameSite: 'lax'
        );

        $request->session()->put(
            LiveStream::reportSessionKey($liveStream->id),
            $sessionHash
        );

        return response()->json(['restored' => true])->withCookie($cookie);
    }

    /**
     * Lock the shared SOD report view on this browser (while preserving device binding).
     */
    public function lock(Request $request, string $token): RedirectResponse
    {
        $liveStream = LiveStream::where('report_share_token', $token)->firstOrFail();
        $request->session()->forget(LiveStream::reportSessionKey($liveStream->id));

        return redirect()->route('sod-report.show', $liveStream->report_share_token)
            ->with('success', 'Report locked on this browser. Enter your 4-digit code to view again.');
    }

    /**
     * Export shared SOD report as CSV (strictly requires device-locked 4-digit auth session).
     */
    public function export(Request $request, string $token): StreamedResponse|RedirectResponse
    {
        $liveStream = LiveStream::where('report_share_token', $token)->firstOrFail();

        if (! $liveStream->report_share_enabled || ! $this->isAuthenticated($request, $liveStream)) {
            return redirect()->route('sod-report.show', $token)
                ->with('error', 'Please enter the 4-digit authentication code on the authorized device to export this report.');
        }

        $filename = 'sod-finance-report-'.$liveStream->slug.'-'.now()->format('Ymd-His').'.csv';
        $passes = $liveStream->accessPasses()->latest('id')->get();

        return response()->streamDownload(function () use ($passes): void {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                return;
            }

            fputcsv($handle, [
                'Order Reference',
                'Receipt / External Ref',
                'Subscriber Name',
                'Phone',
                'Email',
                'Gateway',
                'Currency',
                'Amount',
                'Status',
                'Device Bound',
                'Paid At (EAT)',
                'Last Watched At (EAT)',
                'Expires At (EAT)',
                'Created At (EAT)',
            ]);

            foreach ($passes as $pass) {
                fputcsv($handle, [
                    $pass->order_reference,
                    $pass->external_reference ?? '',
                    $pass->buyer_name ?? '',
                    $pass->buyer_phone ?? '',
                    $pass->buyer_email ?? '',
                    strtoupper((string) $pass->gateway_code),
                    $pass->currency,
                    number_format((float) $pass->amount, 2, '.', ''),
                    $pass->status,
                    $pass->device_fingerprint_hash ? 'Yes' : 'No',
                    $pass->paid_at?->timezone('Africa/Nairobi')->format('Y-m-d H:i:s') ?? '',
                    $pass->last_watched_at?->timezone('Africa/Nairobi')->format('Y-m-d H:i:s') ?? '',
                    $pass->expires_at?->timezone('Africa/Nairobi')->format('Y-m-d H:i:s') ?? '',
                    $pass->created_at?->timezone('Africa/Nairobi')->format('Y-m-d H:i:s') ?? '',
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    protected function isAuthenticated(Request $request, LiveStream $liveStream): bool
    {
        $cookieKey = $request->cookie(LiveStream::reportDeviceCookieName($liveStream->id));
        $stored = $request->session()->get(LiveStream::reportSessionKey($liveStream->id));

        if (! is_string($cookieKey) || ! is_string($stored)) {
            return false;
        }

        $pin = $liveStream->findActivePinByDeviceKey($cookieKey);
        if ($pin) {
            $pin->setRelation('liveStream', $liveStream);

            return hash_equals($pin->expectedSessionHash(), $stored);
        }

        if ($liveStream->reportPins()->count() === 0 && filled($liveStream->report_device_fingerprint_hash)) {
            return $liveStream->matchesReportDeviceKey($cookieKey)
                && hash_equals($liveStream->expectedReportSessionHash(), $stored);
        }

        return false;
    }
}
