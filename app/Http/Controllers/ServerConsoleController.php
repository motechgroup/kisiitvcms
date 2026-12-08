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

        return view('admin.server-capacity.index', [
            'report' => $report,
            'telemetryUrl' => route('node.telemetry'),
            'downloadUrl' => route('node.report'),
            'logoutUrl' => route('node.logout'),
            'isAdminView' => false,
            'shareConsole' => null,
        ]);
    }

    /**
     * Authenticate external IT engineer using Server IP / Hostname + 4-digit Access PIN.
     */
    public function authenticate(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'host_ip' => ['required', 'string', 'max:120'],
            'password' => ['required', 'string', 'max:120'],
        ], [
            'host_ip.required' => 'Enter the server IP address.',
            'password.required' => 'Enter the server root password.',
        ]);

        if (! $this->capacityService->verifyConsoleCredentials($validated['host_ip'], $validated['password'])) {
            app(SecurityShieldService::class)->recordBruteForceAttempt(
                request: $request,
                targetLabel: 'Server Node Console (/node)',
                detail: 'Invalid Server IP / Password authentication attempt'
            );

            return back()
                ->withInput(['host_ip' => $validated['host_ip']])
                ->with('error', 'Permission denied, please try again.');
        }

        $request->session()->put(
            'server_node_auth_hash',
            $this->capacityService->expectedConsoleSessionHash()
        );

        return redirect()->route('node.show');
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
            return redirect()->route('node.show')
                ->with('error', 'Authenticate with Server IP & Access PIN first.');
        }

        $report = $this->capacityService->gatherReport();
        $filename = 'kisiitv-node-report-'.now()->format('Ymd-His').'.txt';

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
        $request->session()->forget('server_node_auth_hash');

        return redirect()->route('node.show')
            ->with('status', 'Connection to server node closed.');
    }

    protected function isAuthorized(Request $request): bool
    {
        $stored = $request->session()->get('server_node_auth_hash');

        return is_string($stored) && hash_equals($this->capacityService->expectedConsoleSessionHash(), $stored);
    }
}
