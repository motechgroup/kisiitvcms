<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class EventScanner extends Model
{
    use HasFactory;

    protected $fillable = [
        'event_id',
        'name',
        'scanner_token',
        'activation_code',
        'is_active',
        'activated_at',
        'last_scanned_at',
        'scans_count',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'activated_at' => 'datetime',
            'last_scanned_at' => 'datetime',
            'scans_count' => 'integer',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'scanner_token';
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function scans(): HasMany
    {
        return $this->hasMany(EventTicketScan::class);
    }

    public function admittedTickets(): HasMany
    {
        return $this->hasMany(EventTicket::class, 'checked_in_scanner_id');
    }

    public function scannerUrl(): string
    {
        return route('scanner.show', $this->scanner_token);
    }

    public static function sessionKey(int $scannerId): string
    {
        return "kisiitv_scanner_auth_{$scannerId}";
    }

    public function expectedSessionHash(): string
    {
        return hash('sha256', $this->scanner_token.'|'.$this->activation_code);
    }

    public static function generateToken(): string
    {
        do {
            $token = Str::random(36);
        } while (self::where('scanner_token', $token)->exists());

        return $token;
    }

    public static function generateActivationCode(int $eventId): string
    {
        do {
            $code = str_pad((string) random_int(1000, 9999), 4, '0', STR_PAD_LEFT);
        } while (self::where('event_id', $eventId)->where('activation_code', $code)->exists());

        return $code;
    }
}
