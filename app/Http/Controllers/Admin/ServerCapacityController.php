<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\NodeActivityLog;
use App\Models\NodeAllowedIp;
use App\Services\ServerCapacityService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;
use Throwable;

class ServerCapacityController extends Controller
{
    public function __construct(
        protected ServerCapacityService $capacityService
    ) {}

    /**
     * Display full-screen CMD Linux Cloud Terminal & backend IP whitelist controls.
     */
    public function index(Request $request): View
    {
        $report = $this->capacityService->gatherReport();
        $recentNodeActivities = collect();

        try {
            if (Schema::hasTable('node_activity_logs')) {
                $recentNodeActivities = NodeActivityLog::latest('occurred_at')->limit(40)->get();
            }
        } catch (Throwable) {
            $recentNodeActivities = collect();
        }

        return view('admin.server-capacity.index', [
            'report' => $report,
            'telemetryUrl' => route('admin.node.telemetry'),
            'downloadUrl' => route('admin.node.report'),
            'logoutUrl' => null,
            'isAdminView' => true,
            'shareConsole' => [
                'url' => route('node.show'),
                'ip' => $report['host']['server_ip'],
                'username' => $this->capacityService->ensureConsoleUsername(),
                'password' => $this->capacityService->ensureConsolePassword(),
            ],
            'allowedIps' => NodeAllowedIp::latest('id')->get(),
            'recentNodeActivities' => $recentNodeActivities,
            'currentClientIp' => (string) ($request->ip() ?: '127.0.0.1'),
        ]);
    }

    /**
     * Live read-only JSON telemetry endpoint polled by terminal shell commands.
     */
    public function telemetry(): JsonResponse
    {
        return response()->json($this->capacityService->gatherReport());
    }

    /**
     * Whitelist a client IP address so that device can access /node.
     */
    public function storeAllowedIp(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'ip_address' => ['required', 'ip'],
            'label' => ['nullable', 'string', 'max:100'],
        ]);

        $ip = trim($validated['ip_address']);
        $label = trim((string) ($validated['label'] ?? ''));

        NodeAllowedIp::updateOrCreate(
            ['ip_address' => $ip],
            [
                'label' => $label !== '' ? $label : null,
                'is_active' => true,
                'added_by' => auth()->id(),
            ]
        );

        return redirect()->back()
            ->with('success', "Whitelisted client IP {$ip} for /node access.")
            ->with('node_notice', "Whitelisted client IP {$ip} for /node access.");
    }

    /**
     * Enable or disable a whitelisted client IP address.
     */
    public function toggleAllowedIp(NodeAllowedIp $allowedIp): RedirectResponse
    {
        $allowedIp->update([
            'is_active' => ! $allowedIp->is_active,
        ]);

        $state = $allowedIp->is_active ? 'enabled' : 'disabled';

        return redirect()->back()
            ->with('success', "Node IP {$allowedIp->ip_address} {$state}.")
            ->with('node_notice', "IP {$allowedIp->ip_address} {$state}.");
    }

    /**
     * Remove a client IP address from the /node whitelist.
     */
    public function destroyAllowedIp(NodeAllowedIp $allowedIp): RedirectResponse
    {
        $ip = $allowedIp->ip_address;
        $allowedIp->delete();

        return redirect()->back()
            ->with('success', "Removed {$ip} from /node whitelist.")
            ->with('node_notice', "Removed {$ip} from /node whitelist.");
    }

    /**
     * Rotate the /node SSH access password cleanly.
     */
    public function rotatePin(): RedirectResponse
    {
        $newPassword = $this->capacityService->rotateConsolePassword();

        return redirect()->route('admin.node.index')
            ->with('pin_rotated', $newPassword);
    }

    /**
     * Clear recorded external /node activity audit logs.
     */
    public function clearActivityLogs(): RedirectResponse
    {
        if (Schema::hasTable('node_activity_logs')) {
            NodeActivityLog::query()->delete();
        }

        return redirect()->back()
            ->with('success', 'Cleared /node user activity logs.')
            ->with('node_notice', 'Cleared /node user activity logs.');
    }

    /**
     * Download a plain-text report containing only the queried commands & outputs.
     */
    public function downloadReport(Request $request): Response
    {
        $entries = [];

        if ($request->isMethod('post')) {
            $validated = $request->validate([
                'entries' => ['required', 'array', 'max:500'],
                'entries.*.cmd' => ['required', 'string', 'max:500'],
                'entries.*.output' => ['nullable', 'string', 'max:50000'],
                'entries.*.cwd' => ['nullable', 'string', 'max:255'],
                'entries.*.ts' => ['nullable', 'string', 'max:40'],
            ]);
            $entries = $validated['entries'];
        } elseif (Schema::hasTable('node_activity_logs')) {
            $entries = NodeActivityLog::query()
                ->where('event_type', 'command')
                ->latest('occurred_at')
                ->limit(100)
                ->get()
                ->reverse()
                ->values()
                ->map(fn (NodeActivityLog $log): array => [
                    'cmd' => (string) $log->command,
                    'cwd' => '/var/www',
                    'ts' => $log->occurred_at?->timezone('Africa/Nairobi')->format('H:i:s') ?? '',
                    'output' => 'Client IP: '.$log->ip_address.' | Status: '.($log->command_status ?? 'ok'),
                ])
                ->all();
        }

        $reportText = $this->capacityService->buildQueriedTranscriptReport(
            $entries,
            (string) ($request->ip() ?: '127.0.0.1')
        );
        $filename = 'kisiitv-node-queried-report-'.now()->format('Ymd-His').'.txt';

        return response($reportText, 200, [
            'Content-Type' => 'text/plain; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }
}
