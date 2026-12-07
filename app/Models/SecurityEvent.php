<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SecurityEvent extends Model
{
    use HasFactory;

    protected $fillable = [
        'ip_address',
        'attack_type',
        'severity',
        'target_url',
        'http_method',
        'payload_snippet',
        'user_agent',
        'action_taken',
        'user_id',
        'occurred_at',
    ];

    protected function casts(): array
    {
        return [
            'occurred_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function attackLabel(): string
    {
        return match ($this->attack_type) {
            'sql_injection' => 'SQL Injection',
            'xss' => 'XSS / Script Injection',
            'path_traversal' => 'Path Traversal / LFI',
            'rce_command_injection' => 'RCE / Command Injection',
            'scanner_probe' => 'Sensitive File / Scanner Probe',
            'brute_force' => 'Credential Brute Force',
            'rate_limit_abuse' => 'Rate Limit / Flood Abuse',
            'payment_tampering' => 'Payment Bypass / Tampering',
            'webhook_forgery' => 'Webhook Signature Forgery',
            'bad_bot' => 'Exploit Scanner Bot',
            'blocked_ip_attempt' => 'Blocked IP Attempt',
            default => ucwords(str_replace('_', ' ', (string) $this->attack_type)),
        };
    }

    public function actionLabel(): string
    {
        return match ($this->action_taken) {
            'blocked_and_ip_banned' => 'Blocked & IP Banned',
            'blocked_request' => 'Blocked (403)',
            'ip_banned' => 'IP Banned',
            'logged_warning' => 'Logged Warning',
            default => ucwords(str_replace('_', ' ', (string) $this->action_taken)),
        };
    }
}
