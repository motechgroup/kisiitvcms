<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SodReportPin extends Model
{
    use HasFactory;

    protected $fillable = [
        'live_stream_id',
        'label',
        'pin_code',
        'is_active',
        'device_fingerprint_hash',
        'device_bound_at',
        'device_bound_ip',
        'device_bound_agent',
        'last_accessed_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'device_bound_at' => 'datetime',
            'last_accessed_at' => 'datetime',
        ];
    }

    public function liveStream(): BelongsTo
    {
        return $this->belongsTo(LiveStream::class);
    }

    public function isBoundToDevice(): bool
    {
        return filled($this->device_fingerprint_hash);
    }

    public function matchesDeviceKey(?string $plainDeviceKey): bool
    {
        if (! $plainDeviceKey || ! $this->device_fingerprint_hash) {
            return false;
        }

        return hash_equals($this->device_fingerprint_hash, hash('sha256', $plainDeviceKey));
    }

    public function expectedSessionHash(): string
    {
        $token = (string) ($this->liveStream?->report_share_token ?? '');

        return hash('sha256', $token.'|'.$this->id.'|'.$this->pin_code);
    }

    /**
     * Generate a unique 4-digit PIN for a given live stream.
     *
     * @param  array<int, string>  $excludeCodes
     */
    public static function generateUniquePinCode(int $liveStreamId, array $excludeCodes = []): string
    {
        $existing = self::where('live_stream_id', $liveStreamId)
            ->pluck('pin_code')
            ->all();

        $used = array_flip(array_merge($existing, $excludeCodes));
        $attempts = 0;

        do {
            $code = str_pad((string) random_int(1000, 9999), 4, '0', STR_PAD_LEFT);
            $attempts++;
        } while (isset($used[$code]) && $attempts < 200);

        return $code;
    }
}
