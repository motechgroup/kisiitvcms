<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Schema;
use Throwable;

class NodeAllowedIp extends Model
{
    use HasFactory;

    protected $fillable = [
        'ip_address',
        'label',
        'is_active',
        'added_by',
        'last_seen_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'last_seen_at' => 'datetime',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'added_by');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public static function isIpAllowed(?string $ip): bool
    {
        $cleanIp = trim((string) $ip);
        if ($cleanIp === '') {
            return false;
        }

        try {
            if (! Schema::hasTable('node_allowed_ips')) {
                return false;
            }

            return self::query()
                ->where('ip_address', $cleanIp)
                ->where('is_active', true)
                ->exists();
        } catch (Throwable) {
            return false;
        }
    }

    public static function touchSeen(?string $ip): void
    {
        $cleanIp = trim((string) $ip);
        if ($cleanIp === '') {
            return;
        }

        try {
            self::query()
                ->where('ip_address', $cleanIp)
                ->where('is_active', true)
                ->update(['last_seen_at' => now()]);
        } catch (Throwable) {
            // Ignore non-critical timestamp update error
        }
    }
}
