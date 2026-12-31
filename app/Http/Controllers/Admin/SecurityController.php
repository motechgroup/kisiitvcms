<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BlockedIp;
use App\Models\NodeActivityLog;
use App\Models\NodeAllowedIp;
use App\Models\SecurityEvent;
use App\Services\SecurityShieldService;
use App\Services\ServerCapacityService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class SecurityController extends Controller
{
    public function __construct(
        protected SecurityShieldService $shield
    ) {}

    /**
     * Security & Intrusion Prevention Center: attack instances, targeted URLs, and IP blocklist.
     */
    public function index(Request $request): View
    {
        $attackType = trim((string) $request->query('type', ''));
        $search = trim((string) $request->query('q', ''));

        $events = SecurityEvent::query()
            ->when($attackType !== '', fn ($q) => $q->where('attack_type', $attackType))
            ->when($search !== '', function ($q) use ($search): void {
                $q->where(function ($sub) use ($search): void {
                    $sub->where('ip_address', 'like', "%{$search}%")
                        ->orWhere('target_url', 'like', "%{$search}%")
                        ->orWhere('payload_snippet', 'like', "%{$search}%")
                        ->orWhere('user_agent', 'like', "%{$search}%");
                });
            })
            ->latest('occurred_at')
            ->paginate(25, ['*'], 'events_page')
            ->withQueryString();

        $blockedIps = BlockedIp::query()
            ->with('blocker')
            ->orderByDesc('is_active')
            ->orderByDesc('blocked_at')
            ->paginate(20, ['*'], 'ips_page')
            ->withQueryString();

        $activeBlockedIpSet = BlockedIp::active()->pluck('id', 'ip_address')->all();

        $targetBreakdown = SecurityEvent::query()
            ->selectRaw('target_url, COUNT(*) as hits_count, COUNT(DISTINCT ip_address) as unique_ips, MAX(occurred_at) as last_attacked_at, MAX(attack_type) as top_attack_type')
            ->groupBy('target_url')
            ->orderByDesc('hits_count')
            ->limit(10)
            ->get();

        $stats = [
            'total_attacks' => SecurityEvent::count(),
            'last_24h_attacks' => SecurityEvent::where('occurred_at', '>=', now()->subDay())->count(),
            'blocked_ips_count' => BlockedIp::active()->count(),
            'firewall_hits_stopped' => (int) BlockedIp::sum('hits_blocked'),
            'unique_targets' => (int) SecurityEvent::distinct('target_url')->count('target_url'),
            'unblocked_attackers' => (int) SecurityEvent::whereIn('attack_type', [
                'sql_injection',
                'xss',
                'rce_command_injection',
                'path_traversal',
                'scanner_probe',
                'bad_bot',
                'webhook_forgery',
                'brute_force',
            ])
                ->whereNotIn('ip_address', array_keys($activeBlockedIpSet))
                ->distinct('ip_address')
                ->count('ip_address'),
        ];

        $attackTypeCounts = SecurityEvent::query()
            ->selectRaw('attack_type, COUNT(*) as total')
            ->groupBy('attack_type')
            ->pluck('total', 'attack_type')
            ->all();

        $nodeAllowedIps = collect();
        $recentNodeActivities = collect();
        try {
            if (Schema::hasTable('node_allowed_ips')) {
                $nodeAllowedIps = NodeAllowedIp::latest('id')->get();
            }
            if (Schema::hasTable('node_activity_logs')) {
                $recentNodeActivities = NodeActivityLog::latest('occurred_at')->limit(40)->get();
            }
        } catch (Throwable) {
            $nodeAllowedIps = collect();
            $recentNodeActivities = collect();
        }

        $capacityService = app(ServerCapacityService::class);
        $nodeCredentials = [
            'url' => route('node.show'),
            'username' => $capacityService->ensureConsoleUsername(),
            'password' => $capacityService->ensureConsolePassword(),
        ];

        return view('admin.security.index', compact(
            'events',
            'blockedIps',
            'activeBlockedIpSet',
            'targetBreakdown',
            'stats',
            'attackTypeCounts',
            'attackType',
            'search',
            'nodeAllowedIps',
            'recentNodeActivities',
            'nodeCredentials'
        ));
    }

    /**
     * Block a single IP address manually or from an attack log row.
     */
    public function blockIp(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'ip_address' => ['required', 'ip'],
            'reason' => ['nullable', 'string', 'max:255'],
            'severity' => ['nullable', 'in:low,medium,high,critical'],
        ]);

        $ip = trim($validated['ip_address']);
        $reason = trim((string) ($validated['reason'] ?? '')) ?: 'Blocked by administrator from Security Firewall Center.';
        $severity = $validated['severity'] ?? 'high';

        BlockedIp::ban(
            ip: $ip,
            reason: $reason,
            source: 'manual',
            severity: $severity,
            blockedBy: auth()->id()
        );

        return back()->with('success', "IP address {$ip} is now permanently blocked by the firewall.");
    }

    /**
     * Block ALL attacker IPs currently recorded in attack telemetry.
     */
    public function blockAllAttackers(): RedirectResponse
    {
        $newlyBlocked = $this->shield->blockAllAttackerIps(auth()->id());

        $message = $newlyBlocked > 0
            ? "Blocked {$newlyBlocked} attacker IP address".($newlyBlocked === 1 ? '' : 'es').'. All recorded attackers are now banned at the firewall.'
            : 'All recorded attacker IPs are already blocked on the active firewall.';

        return back()->with('success', $message);
    }

    /**
     * Toggle an IP block entry active/inactive (unblock or re-block).
     */
    public function toggleIp(BlockedIp $blockedIp): RedirectResponse
    {
        $next = ! $blockedIp->is_active;

        $blockedIp->update([
            'is_active' => $next,
            'blocked_at' => $next ? now() : $blockedIp->blocked_at,
        ]);

        $state = $next ? 're-blocked' : 'unblocked';

        return back()->with('success', "IP {$blockedIp->ip_address} has been {$state}.");
    }

    /**
     * Delete an IP block entry from the firewall table.
     */
    public function destroyIp(BlockedIp $blockedIp): RedirectResponse
    {
        $ip = $blockedIp->ip_address;
        $blockedIp->delete();

        return back()->with('success', "Removed {$ip} from the firewall blocklist.");
    }

    /**
     * Clear recorded attack logs (while preserving active blocked IPs unless deleted separately).
     */
    public function clearLogs(): RedirectResponse
    {
        $deleted = SecurityEvent::query()->delete();

        return back()->with('success', "Cleared {$deleted} security attack log entries.");
    }

    /**
     * Remove all active IP bans from the firewall blocklist and flush cache immediately.
     */
    public function unbanAllIps(): RedirectResponse
    {
        $deleted = BlockedIp::query()->delete();
        Cache::forget(BlockedIp::CACHE_KEY);

        return back()->with('success', "Unblocked all {$deleted} IP address".($deleted === 1 ? '' : 'es').' from the active firewall blocklist.');
    }

    /**
     * Export recorded attack instances to CSV for incident response & auditing.
     */
    public function export(): StreamedResponse
    {
        $filename = 'kisiitv-security-attacks-'.now()->format('Ymd-His').'.csv';
        $events = SecurityEvent::latest('occurred_at')->limit(5000)->get();

        return response()->streamDownload(function () use ($events): void {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                return;
            }

            fputcsv($handle, [
                'Time (EAT)',
                'Attacker IP',
                'Attack Type',
                'Severity',
                'HTTP Method',
                'Target URL',
                'Payload / Evidence',
                'User Agent',
                'Action Taken',
            ]);

            foreach ($events as $event) {
                fputcsv($handle, [
                    $event->occurred_at?->timezone('Africa/Nairobi')->format('Y-m-d H:i:s'),
                    $event->ip_address,
                    $event->attackLabel(),
                    strtoupper($event->severity),
                    $event->http_method,
                    $event->target_url,
                    $event->payload_snippet ?? '',
                    $event->user_agent ?? '',
                    $event->actionLabel(),
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
