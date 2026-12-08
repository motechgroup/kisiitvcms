<?php

namespace App\Http\Controllers;

use App\Services\SecurityShieldService;
use App\Services\ServerCapacityService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class ServerConsoleController extends Controller
{
    public function __construct(
        protected ServerCapacityService $capacityService
    ) {}

    /**
     * Show pure CMD SSH login prompt OR live Linux Cloud Terminal if authenticated.
     */
    public function show(Request $request): View
    {
        $report = $this->capacityService->gatherReport();

        if (! $this->isAuthorized($request)) {
            return view('server-console.login', [
                'hostname' => $report['host']['hostname'],
                'os' => $report['host']['os'],
            ]);
        }

        $isAdmin = auth()->check() && auth()->user()->canAccessAdmin();

        return view('admin.server-capacity.index', [
            'report' => $report,
            'telemetryUrl' => route('server-console.telemetry'),
            'downloadUrl' => route('server-console.report'),
            'logoutUrl' => route('server-console.logout'),
            'isAdminView' => $isAdmin,
            'shareConsole' => $isAdmin ? $this->buildShareMeta($report['host']['server_ip']) : null,
        ]);
    }

    /**
     * Authenticate external IT engineer using Server IP / Hostname + 4-digit Access PIN.
     */
    public function authenticate(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'host_ip' => ['required', 'string', 'max:120'],
            'access_code' => ['required', 'digits:4'],
        ], [
            'host_ip.required' => 'Enter the server IP address or hostname.',
            'access_code.required' => 'Enter the 4-digit console access PIN.',
            'access_code.digits' => 'Access PIN must be 4 digits.',
        ]);

        if (! $this->capacityService->verifyConsoleCredentials($validated['host_ip'], $validated['access_code'])) {
            app(SecurityShieldService::class)->recordBruteForceAttempt(
                request: $request,
                targetLabel: 'Server SSH Console (/server-console)',
                detail: 'Invalid Server IP / Access PIN authentication attempt'
            );

            return back()
                ->withInput(['host_ip' => $validated['host_ip']])
                ->with('error', 'Permission denied: invalid server IP or access PIN.');
        }

        $request->session()->put(
            'server_console_auth_hash',
            $this->capacityService->expectedConsoleSessionHash()
        );

        return redirect()->route('server-console.show');
    }

    /**
     * Live JSON host telemetry for authenticated external IT shell sessions.
     */
    public function telemetry(Request $request): JsonResponse
    {
        if (! $this->isAuthorized($request)) {
            return response()->json(['error' => 'Unauthorized SSH console session.'], 401);
        }

        return response()->json($this->capacityService->gatherReport());
    }

    /**
     * Download server telemetry report from authenticated SSH console session.
     */
    public function downloadReport(Request $request): Response|RedirectResponse
    {
        if (! $this->isAuthorized($request)) {
            return redirect()->route('server-console.show')
                ->with('error', 'Authenticate with Server IP & Access PIN first.');
        }

        $report = $this->capacityService->gatherReport();
        $filename = 'server-capacity-report-'.now()->format('Ymd-His').'.txt';

        return response($report['full_text_report'], 200, [
            'Content-Type' => 'text/plain; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }

    /**
     * Close SSH console session and return to IP login prompt.
     */
    public function logout(Request $request): RedirectResponse
    {
        $request->session()->forget('server_console_auth_hash');

        return redirect()->route('server-console.show')
            ->with('status', 'Connection to server console closed.');
    }

    protected function isAuthorized(Request $request): bool
    {
        if (auth()->check() && auth()->user()->canAccessAdmin()) {
            return true;
        }

        $stored = $request->session()->get('server_console_auth_hash');

        return is_string($stored) && hash_equals($this->capacityService->expectedConsoleSessionHash(), $stored);
    }

    /**
     * @return array<string, string>
     */
    protected function buildShareMeta(string $serverIp): array
    {
        return [
            'url' => route('server-console.show'),
            'ip' => $serverIp,
            'pin' => $this->capacityService->ensureConsoleAccessPin(),
        ];
    }
}
