<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Throwable;

class NodeActivityLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'node_allowed_ip_id',
        'ip_address',
        'client_label',
        'event_type',
        'command',
        'command_status',
        'user_agent',
        'occurred_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'occurred_at' => 'datetime',
        ];
    }

    public function allowedIp(): BelongsTo
    {
        return $this->belongsTo(NodeAllowedIp::class, 'node_allowed_ip_id');
    }

    public function eventLabel(): string
    {
        return match ($this->event_type) {
            'login_success' => 'Login Success',
            'login_failed' => 'Login Failed',
            'command' => 'Command Run',
            'report_export' => 'Report Export',
            'logout' => 'Session Closed',
            'blocked_unlisted_ip' => 'Blocked (Unlisted IP)',
            'login_prompt_opened' => 'Opened Login Gate',
            default => Str::title(str_replace('_', ' ', (string) $this->event_type)),
        };
    }

    public static function record(
        Request $request,
        string $eventType,
        ?string $command = null,
        ?string $status = null,
        ?NodeAllowedIp $allowedIp = null
    ): void {
        try {
            if (! Schema::hasTable('node_activity_logs')) {
                return;
            }

            $ip = trim((string) ($request->ip() ?: '0.0.0.0'));
            if (! $allowedIp && $ip !== '' && Schema::hasTable('node_allowed_ips')) {
                $allowedIp = NodeAllowedIp::where('ip_address', $ip)->first();
            }

            self::create([
                'node_allowed_ip_id' => $allowedIp?->id,
                'ip_address' => substr($ip, 0, 45),
                'client_label' => $allowedIp?->label ? Str::limit($allowedIp->label, 100, '') : null,
                'event_type' => Str::limit($eventType, 40, ''),
                'command' => $command !== null ? Str::limit(trim($command), 255, '') : null,
                'command_status' => $status !== null ? Str::limit(trim($status), 30, '') : null,
                'user_agent' => $request->userAgent() ? Str::limit((string) $request->userAgent(), 255, '') : null,
                'occurred_at' => now(),
            ]);
        } catch (Throwable) {
            // Never interrupt user request flow if audit insert fails
        }
    }
}
