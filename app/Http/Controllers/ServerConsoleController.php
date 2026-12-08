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
     * Download plain-text report of the commands actually queried in the active /node session.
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

        $entries = $this->extractQueriedEntries($request, $clientIp);

        NodeActivityLog::record($request, 'report_export', 'kisiitv-node-queried-report.txt ('.count($entries).' queries)');

        $reportText = $this->capacityService->buildQueriedTranscriptReport($entries, $clientIp);
        $filename = 'kisiitv-node-queried-report-'.now()->format('Ymd-His').'.txt';

        return response($reportText, 200, [
            'Content-Type' => 'text/plain; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }

    /**
     * Extract queried terminal entries from POST body or fallback to recorded session commands.
     *
     * @return array<int, array<string, mixed>>
     */
    protected function extractQueriedEntries(Request $request, string $clientIp): array
    {
        if ($request->isMethod('post')) {
            $validated = $request->validate([
                'entries' => ['required', 'array', 'max:500'],
                'entries.*.cmd' => ['required', 'string', 'max:500'],
                'entries.*.output' => ['nullable', 'string', 'max:50000'],
                'entries.*.cwd' => ['nullable', 'string', 'max:255'],
                'entries.*.ts' => ['nullable', 'string', 'max:40'],
            ]);

            return $validated['entries'];
        }

        $since = NodeActivityLog::query()
            ->where('ip_address', $clientIp)
            ->where('event_type', 'login_success')
            ->latest('occurred_at')
            ->value('occurred_at');

        return NodeActivityLog::query()
            ->where('ip_address', $clientIp)
            ->where('event_type', 'command')
            ->when($since !== null, fn ($q) => $q->where('occurred_at', '>=', $since))
            ->orderBy('occurred_at')
            ->limit(250)
            ->get()
            ->map(fn (NodeActivityLog $log): array => [
                'cmd' => (string) $log->command,
                'cwd' => '/var/www',
                'ts' => $log->occurred_at?->timezone('Africa/Nairobi')->format('H:i:s') ?? '',
                'output' => 'Status: '.($log->command_status ?? 'ok').' (executed via /node)',
            ])
            ->all();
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
