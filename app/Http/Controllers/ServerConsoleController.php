<?php

namespace App\Http\Controllers;

use App\Models\NodeActivityLog;
use App\Models\NodeAllowedIp;
use App\Services\SecurityShieldService;
use App\Services\ServerCapacityService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class ServerConsoleController extends Controller
{
    public function __construct(
        protected ServerCapacityService $capacityService
    ) {}

    /**
     * Confirm visitor IP is backend-whitelisted first, then show SSH login (root + password)
     * or live Server Node CMD terminal once authenticated.
     */
    public function show(Request $request): View|Response
    {
        $report = $this->capacityService->gatherReport();
        $clientIp = (string) ($request->ip() ?: '0.0.0.0');

        if (! NodeAllowedIp::isIpAllowed($clientIp)) {
            $request->session()->forget(['server_node_auth_hash', 'server_node_auth_ip']);

            if (Cache::add('node_denied_log_'.md5($clientIp), true, now()->addSeconds(60))) {
                NodeActivityLog::record($request, 'blocked_unlisted_ip');
            }

            return response()->view('server-console.denied', [], 403);
        }

        NodeAllowedIp::touchSeen($clientIp);

        if (! $this->isAuthorized($request)) {
            if (Cache::add('node_gate_log_'.md5($clientIp), true, now()->addMinutes(5))) {
                NodeActivityLog::record($request, 'login_prompt_opened');
            }

            return view('server-console.login');
        }

        return view('admin.server-capacity.index', [
            'report' => $report,
            'telemetryUrl' => route('node.telemetry'),
            'downloadUrl' => route('node.report'),
            'logoutUrl' => route('node.logout'),
            'isAdminView' => false,
            'shareConsole' => null,
            'allowedIps' => collect(),
            'recentNodeActivities' => collect(),
            'currentClientIp' => $clientIp,
        ]);
    }

    /**
     * Authenticate whitelisted client using username (root) + configured password.
     */
    public function authenticate(Request $request): RedirectResponse
    {
        $clientIp = (string) ($request->ip() ?: '0.0.0.0');

        if (! NodeAllowedIp::isIpAllowed($clientIp)) {
            $request->session()->forget(['server_node_auth_hash', 'server_node_auth_ip']);

            return redirect()->route('node.show');
        }

        $validated = $request->validate([
            'username' => ['required', 'string', 'max:60'],
            'password' => ['required', 'string', 'max:120'],
        ], [
            'username.required' => 'Enter SSH username.',
            'password.required' => 'Enter SSH password.',
        ]);

        if (! $this->capacityService->verifyConsoleCredentials($validated['username'], $validated['password'])) {
            NodeActivityLog::record($request, 'login_failed', 'username: '.$validated['username']);

            app(SecurityShieldService::class)->recordBruteForceAttempt(
                request: $request,
                targetLabel: 'Server Node Console (/node)',
                detail: 'Invalid SSH username or password attempt'
            );

            return back()
                ->withInput(['username' => $validated['username']])
                ->with('error', 'Permission denied, please try again.');
        }

        NodeAllowedIp::touchSeen($clientIp);
        NodeActivityLog::record($request, 'login_success', 'username: '.$validated['username']);

        $request->session()->put([
            'server_node_auth_hash' => $this->capacityService->expectedConsoleSessionHash(),
            'server_node_auth_ip' => $clientIp,
        ]);

        return redirect()->route('node.show');
    }

    /**
     * Live JSON host telemetry for whitelisted & authenticated node sessions.
     */
    public function telemetry(Request $request): JsonResponse
    {
        $clientIp = (string) ($request->ip() ?: '0.0.0.0');
        if (! NodeAllowedIp::isIpAllowed($clientIp)) {
            return response()->json(['error' => 'Source IP is not whitelisted.'], 403);
        }

        if (! $this->isAuthorized($request)) {
            return response()->json(['error' => 'Unauthorized SSH console session.'], 401);
        }

        NodeAllowedIp::touchSeen($clientIp);

        if ($request->isMethod('post') && filled($request->input('command'))) {
            $validated = $request->validate([
                'command' => ['required', 'string', 'max:255'],
                'command_status' => ['nullable', 'in:ok,unknown_cmd,denied,watch'],
            ]);

            NodeActivityLog::record(
                $request,
                'command',
                $validated['command'],
                $validated['command_status'] ?? 'ok'
            );
        }

        return response()->json($this->capacityService->gatherReport());
    }

    /**
     * Download server telemetry report from whitelisted & authenticated node session.
     */
    public function downloadReport(Request $request): Response|RedirectResponse
    {
        $clientIp = (string) ($request->ip() ?: '0.0.0.0');
        if (! NodeAllowedIp::isIpAllowed($clientIp)) {
            abort(403, 'Source IP is not whitelisted.');
        }

        if (! $this->isAuthorized($request)) {
            return redirect()->route('node.show')
                ->with('error', 'Authenticate with username & password first.');
        }

        NodeActivityLog::record($request, 'report_export', 'kisiitv-node-report.txt');

        $report = $this->capacityService->gatherReport();
        $filename = 'kisiitv-node-report-'.now()->format('Ymd-His').'.txt';

        return response($report['full_text_report'], 200, [
            'Content-Type' => 'text/plain; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }

    /**
     * Close SSH console session cleanly.
     */
    public function logout(Request $request): RedirectResponse
    {
        if ($this->isAuthorized($request)) {
            NodeActivityLog::record($request, 'logout');
        }

        $request->session()->forget(['server_node_auth_hash', 'server_node_auth_ip']);

        return redirect()->route('node.show')
            ->with('status', 'Connection to server node closed.');
    }

    protected function isAuthorized(Request $request): bool
    {
        $clientIp = (string) ($request->ip() ?: '0.0.0.0');
        if (! NodeAllowedIp::isIpAllowed($clientIp)) {
            return false;
        }

        $storedHash = $request->session()->get('server_node_auth_hash');
        $storedIp = $request->session()->get('server_node_auth_ip');

        return is_string($storedHash)
            && is_string($storedIp)
            && hash_equals($clientIp, $storedIp)
            && hash_equals($this->capacityService->expectedConsoleSessionHash(), $storedHash);
    }
}
