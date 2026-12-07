<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class BlockedIp extends Model
{
    use HasFactory;

    public const CACHE_KEY = 'security_active_blocked_ips_v1';

    protected $fillable = [
        'ip_address',
        'reason',
        'source',
        'severity',
        'hits_blocked',
        'is_active',
        'blocked_at',
        'expires_at',
        'last_seen_at',
        'blocked_by',
    ];

    protected function casts(): array
    {
        return [
            'hits_blocked' => 'integer',
            'is_active' => 'boolean',
            'blocked_at' => 'datetime',
            'expires_at' => 'datetime',
            'last_seen_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::saved(fn () => Cache::forget(self::CACHE_KEY));
        static::deleted(fn () => Cache::forget(self::CACHE_KEY));
    }

    public function blocker(): BelongsTo
    {
        return $this->belongsTo(User::class, 'blocked_by');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true)
            ->where(function (Builder $sub): void {
                $sub->whereNull('expires_at')->orWhere('expires_at', '>', now());
            });
    }

    /**
     * Fast cached lookup map of active blocked IPs (plain array for serializable_classes = false compatibility).
     *
     * @return array<string, int>
     */
    public static function activeIpMap(): array
    {
        try {
            if (! Schema::hasTable('blocked_ips')) {
                return [];
            }

            return Cache::remember(self::CACHE_KEY, 180, function (): array {
                return self::active()
                    ->pluck('id', 'ip_address')
                    ->map(fn ($id): int => (int) $id)
                    ->all();
            });
        } catch (\Throwable) {
            return [];
        }
    }

    public static function isIpBlocked(?string $ip): bool
    {
        if (! is_string($ip) || trim($ip) === '') {
            return false;
        }

        $map = self::activeIpMap();

        return array_key_exists(trim($ip), $map);
    }

    /**
     * Permanently or temporarily ban an IP address (idempotent).
     */
    public static function ban(
        string $ip,
        string $reason,
        string $source = 'auto',
        string $severity = 'high',
        ?int $blockedBy = null
    ): self {
        $existing = self::where('ip_address', $ip)->first();

        if ($existing) {
            $existing->update([
                'reason' => substr($reason, 0, 255),
                'source' => $existing->source === 'manual' ? 'manual' : $source,
                'severity' => $severity,
                'is_active' => true,
                'blocked_at' => $existing->is_active ? ($existing->blocked_at ?? now()) : now(),
                'expires_at' => null,
                'last_seen_at' => now(),
                'blocked_by' => $blockedBy ?? $existing->blocked_by,
            ]);

            return $existing->fresh();
        }

        return self::create([
            'ip_address' => $ip,
            'reason' => substr($reason, 0, 255),
            'source' => $source,
            'severity' => $severity,
            'hits_blocked' => 0,
            'is_active' => true,
            'blocked_at' => now(),
            'last_seen_at' => now(),
            'blocked_by' => $blockedBy,
        ]);
    }
}
