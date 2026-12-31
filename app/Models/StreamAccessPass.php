<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class StreamAccessPass extends Model
{
    use HasFactory;

    public const GATEWAY_ADMIN_SHARE = 'admin_share';

    protected $fillable = [
        'live_stream_id',
        'user_id',
        'payment_gateway_id',
        'gateway_code',
        'order_reference',
        'external_reference',
        'checkout_request_id',
        'buyer_name',
        'buyer_email',
        'buyer_phone',
        'amount',
        'currency',
        'status',
        'access_token',
        'device_fingerprint_hash',
        'active_session_id',
        'paid_at',
        'last_watched_at',
        'expires_at',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'paid_at' => 'datetime',
            'last_watched_at' => 'datetime',
            'expires_at' => 'datetime',
            'metadata' => 'array',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'order_reference';
    }

    public function liveStream(): BelongsTo
    {
        return $this->belongsTo(LiveStream::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function paymentGateway(): BelongsTo
    {
        return $this->belongsTo(PaymentGateway::class);
    }

    public function isPaidAndActive(): bool
    {
        if ($this->status !== 'paid') {
            return false;
        }

        if ($this->expires_at && $this->expires_at->isPast()) {
            return false;
        }

        return true;
    }

    /**
     * Whether this pass is an admin-issued single-device VIP/guest shareable link.
     */
    public function isAdminShareLink(): bool
    {
        return $this->gateway_code === self::GATEWAY_ADMIN_SHARE
            || (($this->metadata['share_type'] ?? null) === 'admin_device_link');
    }

    /**
     * Whether this pass is currently locked to a browser/device.
     */
    public function isBoundToDevice(): bool
    {
        return filled($this->device_fingerprint_hash);
    }

    /**
     * Public share URL for an admin-issued single-device stream link.
     */
    public function shareUrl(): string
    {
        return route('sod.share', $this->access_token);
    }

    /**
     * Whether this pass was issued without payment (e.g. while the stream was temporarily free).
     * Admin-shared single-device VIP links are intentional complimentary grants, not legacy free passes.
     */
    public function isFreePass(): bool
    {
        if ($this->isAdminShareLink()) {
            return false;
        }

        return (float) $this->amount <= 0
            || $this->external_reference === 'FREE-SOD'
            || $this->gateway_code === 'free';
    }

    /**
     * Verify this pass authorizes playback for the stream's current pricing.
     * Prevents free passes granted while a stream was free from bypassing a reactivated paywall.
     *
     * @param  array{price: float, currency: string, is_international: bool, country_code: string}  $pricing
     */
    public function isValidForStreamPricing(array $pricing): bool
    {
        if (! $this->isPaidAndActive()) {
            return false;
        }

        if ((float) ($pricing['price'] ?? 0) > 0 && $this->isFreePass()) {
            return false;
        }

        return true;
    }

    public function matchesDeviceKey(?string $plainDeviceKey): bool
    {
        if (! $plainDeviceKey || ! $this->device_fingerprint_hash) {
            return false;
        }

        return hash_equals($this->device_fingerprint_hash, hash('sha256', $plainDeviceKey));
    }

    /**
     * Build a normalized payment-details payload combining gateway verification metadata and pass fields.
     *
     * @return array<string, mixed>
     */
    public function paymentDetails(): array
    {
        $meta = is_array($this->metadata) ? $this->metadata : [];
        $stored = is_array($meta['payment_details'] ?? null) ? $meta['payment_details'] : [];

        $channel = (string) ($stored['channel'] ?? '');
        $defaultMethod = match (true) {
            $this->isAdminShareLink() => 'Admin Single-Device Link (VIP)',
            $this->isFreePass() => 'Free Access (No Charge)',
            $this->gateway_code === 'mpesa' => 'M-Pesa STK Push',
            $this->gateway_code === 'paystack' => 'Paystack Hosted Checkout',
            $this->gateway_code === 'flutterwave' => 'Flutterwave Checkout',
            $this->gateway_code === 'paypal' => 'PayPal Checkout',
            default => strtoupper((string) ($this->gateway_code ?: 'DIRECT')),
        };

        $phone = $stored['mobile_money_number']
            ?? $stored['customer_phone']
            ?? ($meta['stk_phone'] ?? null)
            ?? $this->buyer_phone;

        $countryCode = strtoupper(trim((string) ($meta['pricing_country'] ?? ($stored['country_code'] ?? 'KE')))) ?: 'KE';
        $countryName = self::resolveCountryName($countryCode);
        $watchCountry = strtoupper(trim((string) ($meta['watch_country'] ?? $countryCode))) ?: $countryCode;
        $watchCountryName = self::resolveCountryName($watchCountry);
        $isIntl = (bool) ($meta['is_international_pricing'] ?? false);
        $pricingTier = $this->isAdminShareLink()
            ? 'Admin VIP Link (Single-Device)'
            : ($this->isFreePass()
                ? 'Free Access'
                : ($isIntl ? 'International Rate' : 'Kenya Local Rate'));

        $isWatchingNow = $this->isWatchingNow();
        $locationMismatch = filled($meta['pricing_country'] ?? null)
            && filled($meta['watch_country'] ?? null)
            && strtoupper((string) $meta['pricing_country']) !== strtoupper((string) $meta['watch_country']);

        return array_merge([
            'provider' => $this->gateway_code,
            'channel' => $channel !== '' ? $channel : null,
            'method_label' => $stored['method_label'] ?? $defaultMethod,
            'gateway_status' => $stored['gateway_status'] ?? $this->status,
            'gateway_response' => $stored['gateway_response'] ?? ($meta['stk_message'] ?? $meta['stk_error'] ?? null),
            'transaction_id' => $stored['transaction_id'] ?? $this->checkout_request_id,
            'receipt_number' => $stored['receipt_number'] ?? $this->external_reference,
            'mobile_money_number' => $phone,
            'customer_email' => $stored['customer_email'] ?? $this->buyer_email,
            'pricing_country' => $countryCode,
            'country_label' => $countryName !== '' ? "{$countryName} ({$countryCode})" : $countryCode,
            'watch_country' => $watchCountry,
            'watch_country_label' => $watchCountryName !== '' ? "{$watchCountryName} ({$watchCountry})" : $watchCountry,
            'location_mismatch' => $locationMismatch,
            'is_international_pricing' => $isIntl,
            'pricing_tier' => $pricingTier,
            'ip_address' => $stored['ip_address'] ?? ($meta['buyer_ip'] ?? null),
            'watch_ip' => $meta['watch_ip'] ?? ($meta['buyer_ip'] ?? ($stored['ip_address'] ?? null)),
            'device_summary' => self::summarizeUserAgent((string) ($meta['watch_user_agent'] ?? ($meta['user_agent'] ?? ''))),
            'watch_pings' => (int) ($meta['watch_pings'] ?? 0),
            'first_watched_at' => $meta['first_watched_at'] ?? null,
            'is_watching_now' => $isWatchingNow,
            'device_bound_at' => $meta['device_bound_at'] ?? null,
            'device_bound_ip' => $meta['device_bound_ip'] ?? null,
            'multi_device_blocked_count' => (int) ($meta['multi_device_blocked_count'] ?? 0),
            'last_blocked_at' => $meta['last_blocked_at'] ?? null,
            'last_blocked_ip' => $meta['last_blocked_ip'] ?? null,
            'initiated_at' => $meta['initiated_at'] ?? null,
            'fees' => $stored['fees'] ?? null,
            'net_amount' => $stored['net_amount'] ?? null,
        ], $stored);
    }

    /**
     * Whether this device pass is currently authorized AND pinged playback/heartbeat within the live window.
     */
    public function isWatchingNow(int $windowMinutes = 2): bool
    {
        return $this->isPaidAndActive()
            && $this->last_watched_at !== null
            && $this->last_watched_at->greaterThanOrEqualTo(now()->subMinutes($windowMinutes));
    }

    protected static function resolveCountryName(string $code): string
    {
        $common = [
            'KE' => 'Kenya',
            'US' => 'United States',
            'GB' => 'United Kingdom',
            'UK' => 'United Kingdom',
            'CA' => 'Canada',
            'AU' => 'Australia',
            'DE' => 'Germany',
            'AE' => 'United Arab Emirates',
            'UG' => 'Uganda',
            'TZ' => 'Tanzania',
            'RW' => 'Rwanda',
            'ZA' => 'South Africa',
            'NG' => 'Nigeria',
        ];

        if (isset($common[$code])) {
            return $common[$code];
        }

        if (class_exists(\Locale::class)) {
            $name = \Locale::getDisplayRegion('-'.$code, 'en');
            if (is_string($name) && $name !== '' && strtoupper($name) !== $code) {
                return $name;
            }
        }

        return '';
    }

    protected static function summarizeUserAgent(string $ua): string
    {
        if (trim($ua) === '') {
            return 'Not recorded';
        }

        $os = match (true) {
            stripos($ua, 'iPhone') !== false => 'iPhone (iOS)',
            stripos($ua, 'iPad') !== false => 'iPad (iPadOS)',
            stripos($ua, 'Android') !== false => 'Android',
            stripos($ua, 'Macintosh') !== false || stripos($ua, 'Mac OS') !== false => 'macOS',
            stripos($ua, 'Windows') !== false => 'Windows',
            stripos($ua, 'Linux') !== false => 'Linux',
            default => 'Device',
        };

        $browser = match (true) {
            stripos($ua, 'Edg/') !== false => 'Edge',
            stripos($ua, 'OPR/') !== false || stripos($ua, 'Opera') !== false => 'Opera',
            stripos($ua, 'Chrome/') !== false || stripos($ua, 'CriOS/') !== false => 'Chrome',
            stripos($ua, 'Firefox/') !== false || stripos($ua, 'FxiOS/') !== false => 'Firefox',
            stripos($ua, 'Safari/') !== false => 'Safari',
            default => 'Browser',
        };

        return "{$browser} on {$os}";
    }

    /**
     * Concise payment channel badge shown beside the gateway in Admin tables.
     */
    public function paymentChannelBadge(): ?string
    {
        $details = $this->paymentDetails();
        $channel = strtolower((string) ($details['channel'] ?? ''));

        if ($this->isAdminShareLink()) {
            return 'VIP 1-Device';
        }

        if ($channel === 'mobile_money') {
            $bank = trim((string) ($details['bank'] ?? 'M-Pesa'));

            return $bank !== '' ? $bank : 'M-Pesa';
        }

        if ($channel === 'card') {
            $brand = strtoupper(trim((string) ($details['brand'] ?? ($details['card_type'] ?? 'Card'))));
            $last4 = trim((string) ($details['last4'] ?? ''));

            return $last4 !== '' ? "{$brand} •••• {$last4}" : $brand;
        }

        if ($channel === 'apple_pay') {
            return 'Apple Pay';
        }

        if ($channel === 'bank' || $channel === 'bank_transfer') {
            return 'Bank Transfer';
        }

        return null;
    }

    public static function generateOrderReference(): string
    {
        return 'KTV-SOD-'.strtoupper(Str::random(10));
    }

    public static function generateAccessToken(): string
    {
        return Str::random(48);
    }

    public static function deviceCookieName(int $streamId): string
    {
        return "kisiitv_sod_pass_{$streamId}";
    }
}
