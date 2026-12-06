<?php

namespace App\Http\Controllers;

use App\Models\LiveStream;
use App\Models\StreamAccessPass;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SodReportShareController extends Controller
{
    /**
     * Public code-protected SOD Finance & Purchases Report.
     */
    public function show(Request $request, string $token): View
    {
        $liveStream = LiveStream::where('report_share_token', $token)->firstOrFail();
        $isEnabled = (bool) $liveStream->report_share_enabled && filled($liveStream->report_auth_code);
        $isAuthenticated = $isEnabled && $this->isAuthenticated($request, $liveStream);

        if (! $isAuthenticated) {
            return view('live.sod-report-share', [
                'liveStream' => $liveStream,
                'isEnabled' => $isEnabled,
                'isAuthenticated' => false,
            ]);
        }

        $statusFilter = (string) $request->query('status', 'all');
        $search = trim((string) $request->query('search', ''));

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

        $gatewayBreakdown = $allPasses
            ->groupBy(fn (StreamAccessPass $pass): string => strtoupper((string) ($pass->gateway_code ?: 'DIRECT')))
            ->map(function ($group, string $gateway): array {
                $paid = $group->where('status', 'paid');

                return [
                    'gateway' => $gateway,
                    'total_count' => $group->count(),
                    'paid_count' => $paid->count(),
                    'pending_count' => $group->where('status', 'pending')->count(),
                    'revoked_count' => $group->where('status', 'revoked')->count(),
                    'paid_revenue' => (float) $paid->sum('amount'),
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
            'passes',
            'statusFilter',
            'search',
            'grossPaidRevenue',
            'pendingAmount',
            'revokedAmount',
            'activeSubscribersCount',
            'totalAttempts',
            'conversionRate',
            'paidPasses',
            'pendingPasses',
            'revokedPasses',
            'gatewayBreakdown',
            'dailyRevenue'
        ));
    }

    /**
     * Authenticate access to a shared SOD finance report using its 4-digit code.
     */
    public function authenticate(Request $request, string $token): RedirectResponse
    {
        $liveStream = LiveStream::where('report_share_token', $token)->firstOrFail();

        if (! $liveStream->report_share_enabled || blank($liveStream->report_auth_code)) {
            return back()->with('error', 'This shared report link is currently disabled.');
        }

        $validated = $request->validate([
            'auth_code' => ['required', 'digits:4'],
        ], [
            'auth_code.required' => 'Please enter the 4-digit authentication code.',
            'auth_code.digits' => 'Authentication code must be exactly 4 digits.',
        ]);

        if (! hash_equals((string) $liveStream->report_auth_code, (string) $validated['auth_code'])) {
            return back()->withInput()->with('error', 'Incorrect 4-digit authentication code. Access denied.');
        }

        $request->session()->put(
            LiveStream::reportSessionKey($liveStream->id),
            $liveStream->expectedReportSessionHash()
        );

        return redirect()->route('sod-report.show', $liveStream->report_share_token);
    }

    /**
     * Lock the shared SOD report session on this browser.
     */
    public function lock(Request $request, string $token): RedirectResponse
    {
        $liveStream = LiveStream::where('report_share_token', $token)->firstOrFail();
        $request->session()->forget(LiveStream::reportSessionKey($liveStream->id));

        return redirect()->route('sod-report.show', $liveStream->report_share_token)
            ->with('success', 'Report locked. Enter the 4-digit code to view again.');
    }

    /**
     * Export shared SOD report as CSV (strictly requires active 4-digit code session).
     */
    public function export(Request $request, string $token): StreamedResponse|RedirectResponse
    {
        $liveStream = LiveStream::where('report_share_token', $token)->firstOrFail();

        if (! $liveStream->report_share_enabled || ! $this->isAuthenticated($request, $liveStream)) {
            return redirect()->route('sod-report.show', $token)
                ->with('error', 'Please enter the 4-digit authentication code to export this report.');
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
                'Paid At (EAT)',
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
                    $pass->paid_at?->timezone('Africa/Nairobi')->format('Y-m-d H:i:s') ?? '',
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
        $stored = $request->session()->get(LiveStream::reportSessionKey($liveStream->id));

        return is_string($stored) && hash_equals($liveStream->expectedReportSessionHash(), $stored);
    }
}
