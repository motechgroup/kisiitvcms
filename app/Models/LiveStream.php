<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class LiveStream extends Model
{
    use HasFactory;

    protected $fillable = [
        'title',
        'slug',
        'description',
        'platform',
        'stream_url',
        'embed_url',
        'thumbnail',
        'status',
        'is_active',
        'is_featured',
        'is_sod',
        'sod_price',
        'sod_currency',
        'sod_international_price',
        'sod_international_currency',
        'serve_on_main_live',
        'report_share_token',
        'report_auth_code',
        'report_share_enabled',
        'report_device_fingerprint_hash',
        'report_device_bound_at',
        'report_device_bound_ip',
        'report_device_bound_agent',
        'promote_in_header',
        'donations_enabled',
        'donation_goal',
        'donation_call_to_action',
        'viewer_count',
        'scheduled_at',
        'started_at',
        'ended_at',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'is_featured' => 'boolean',
            'is_sod' => 'boolean',
            'sod_price' => 'decimal:2',
            'sod_international_price' => 'decimal:2',
            'serve_on_main_live' => 'boolean',
            'report_share_enabled' => 'boolean',
            'report_device_bound_at' => 'datetime',
            'promote_in_header' => 'boolean',
            'donations_enabled' => 'boolean',
            'donation_goal' => 'decimal:2',
            'viewer_count' => 'integer',
            'scheduled_at' => 'datetime',
            'started_at' => 'datetime',
            'ended_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::saved(fn () => Cache::forget('header_promoted_sod_stream_v1'));
        static::deleted(fn () => Cache::forget('header_promoted_sod_stream_v1'));
    }

    /**
     * Cached plain-array payload for the SOD stream promoted in the public site header.
     *
     * @return array<string, mixed>|null
     */
    public static function cachedHeaderSodStream(): ?array
    {
        return Cache::remember('header_promoted_sod_stream_v1', 300, function (): ?array {
            $stream = self::query()
                ->where('is_sod', true)
                ->where('is_active', true)
                ->where('promote_in_header', true)
                ->whereIn('status', ['live', 'scheduled'])
                ->latest('id')
                ->first();

            if (! $stream) {
                return null;
            }

            return [
                'id' => $stream->id,
                'title' => $stream->title,
                'slug' => $stream->slug,
                'description' => $stream->description,
                'status' => $stream->status,
                'is_scheduled' => $stream->isScheduledUpcoming() || $stream->hasUpcomingCountdown(),
                'scheduled_short' => $stream->scheduled_at
                    ? $stream->scheduled_at->timezone('Africa/Nairobi')->format('D, M j · g:i A').' EAT'
                    : null,
                'sod_price' => (float) $stream->sod_price,
                'sod_currency' => $stream->sod_currency ?: 'KES',
                'sod_international_price' => $stream->sod_international_price !== null ? (float) $stream->sod_international_price : null,
                'sod_international_currency' => $stream->sod_international_currency ?: 'USD',
                'poster_url' => $stream->posterUrl(),
            ];
        });
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function donations(): HasMany
    {
        return $this->hasMany(Donation::class);
    }

    public function completedDonations(): HasMany
    {
        return $this->hasMany(Donation::class)->where('status', 'completed');
    }

    public function accessPasses(): HasMany
    {
        return $this->hasMany(StreamAccessPass::class);
    }

    public function paidAccessPasses(): HasMany
    {
        return $this->hasMany(StreamAccessPass::class)->where('status', 'paid');
    }

    public function reportPins(): HasMany
    {
        return $this->hasMany(SodReportPin::class)->orderBy('id');
    }

    public function activeReportPins(): HasMany
    {
        return $this->hasMany(SodReportPin::class)->where('is_active', true)->orderBy('id');
    }

    public function sodUrl(): string
    {
        return route('sod.show', $this->slug);
    }

    /**
     * Resolve SOD pass price and currency for this stream based on visitor country.
     *
     * @return array{price: float, currency: string, is_international: bool, country_code: string}
     */
    public function resolveSodPricing(string $countryCode = 'KE'): array
    {
        return self::resolveRegionalSodPricing(
            kenyaPrice: (float) $this->sod_price,
            kenyaCurrency: $this->sod_currency,
            internationalPrice: $this->sod_international_price !== null ? (float) $this->sod_international_price : null,
            internationalCurrency: $this->sod_international_currency,
            countryCode: $countryCode,
        );
    }

    /**
     * Shared pricing resolver for Kenya vs. international visitors.
     *
     * @return array{price: float, currency: string, is_international: bool, country_code: string}
     */
    public static function resolveRegionalSodPricing(
        float $kenyaPrice,
        ?string $kenyaCurrency,
        ?float $internationalPrice,
        ?string $internationalCurrency,
        string $countryCode = 'KE'
    ): array {
        $normalizedCountry = strtoupper(trim($countryCode)) ?: 'KE';

        if ($normalizedCountry !== 'KE' && $internationalPrice !== null) {
            return [
                'price' => max(0.0, $internationalPrice),
                'currency' => strtoupper(trim((string) $internationalCurrency)) ?: 'USD',
                'is_international' => true,
                'country_code' => $normalizedCountry,
            ];
        }

        return [
            'price' => max(0.0, $kenyaPrice),
            'currency' => strtoupper(trim((string) $kenyaCurrency)) ?: 'KES',
            'is_international' => false,
            'country_code' => $normalizedCountry,
        ];
    }

    public function reportShareUrl(): ?string
    {
        if (! $this->report_share_token) {
            return null;
        }

        return route('sod-report.show', $this->report_share_token);
    }

    public static function reportSessionKey(int $streamId): string
    {
        return "kisiitv_sod_report_auth_{$streamId}";
    }

    public function expectedReportSessionHash(): string
    {
        return hash('sha256', (string) $this->report_share_token.'|'.(string) $this->report_auth_code);
    }

    public static function generateReportShareToken(): string
    {
        do {
            $token = Str::random(36);
        } while (self::where('report_share_token', $token)->exists());

        return $token;
    }

    public static function generateReportAuthCode(): string
    {
        return str_pad((string) random_int(1000, 9999), 4, '0', STR_PAD_LEFT);
    }

    public static function reportDeviceCookieName(int $streamId): string
    {
        return "kisiitv_sod_report_device_{$streamId}";
    }

    public function isReportBoundToDevice(): bool
    {
        return filled($this->report_device_fingerprint_hash)
            || $this->reportPins()->whereNotNull('device_fingerprint_hash')->exists();
    }

    public function hasActiveReportPins(): bool
    {
        return $this->activeReportPins()->exists() || filled($this->report_auth_code);
    }

    public function allActiveReportPinsBoundToOtherDevices(?string $plainDeviceKey): bool
    {
        $activePins = $this->activeReportPins()->get();

        if ($activePins->isEmpty()) {
            return $this->isReportBoundToDevice() && ! $this->matchesReportDeviceKey($plainDeviceKey);
        }

        $hasUnboundPin = $activePins->contains(fn (SodReportPin $pin): bool => ! $pin->isBoundToDevice());
        if ($hasUnboundPin) {
            return false;
        }

        if ($plainDeviceKey) {
            foreach ($activePins as $pin) {
                if ($pin->matchesDeviceKey($plainDeviceKey)) {
                    return false;
                }
            }
        }

        return true;
    }

    public function findActivePinByDeviceKey(?string $plainDeviceKey): ?SodReportPin
    {
        if (! $plainDeviceKey) {
            return null;
        }

        $hash = hash('sha256', $plainDeviceKey);

        return $this->activeReportPins()
            ->where('device_fingerprint_hash', $hash)
            ->first();
    }

    public function matchesReportDeviceKey(?string $plainDeviceKey): bool
    {
        if (! $plainDeviceKey) {
            return false;
        }

        if ($this->findActivePinByDeviceKey($plainDeviceKey)) {
            return true;
        }

        if (! $this->report_device_fingerprint_hash) {
            return false;
        }

        return hash_equals($this->report_device_fingerprint_hash, hash('sha256', $plainDeviceKey));
    }

    /**
     * Cache-busted shareable SOD URL so WhatsApp/Facebook/X always fetch the latest poster and details.
     */
    public function sodShareUrl(): string
    {
        $version = $this->updated_at?->timestamp;

        return $version
            ? route('sod.show', ['liveStream' => $this->slug, 'v' => $version])
            : $this->sodUrl();
    }

    /**
     * Resolve an absolute URL for the stream/event poster image (used on page and OG share previews).
     */
    public function posterUrl(): ?string
    {
        $path = trim((string) ($this->thumbnail ?? ''));
        if ($path === '') {
            return null;
        }

        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $path;
        }

        // Auto-migrate legacy /storage/streams/... paths into cPanel-safe public/uploads/streams/
        if (str_starts_with($path, '/storage/streams/')) {
            $relativeStoragePath = ltrim(substr($path, strlen('/storage/')), '/');
            $sourceFile = storage_path('app/public/'.$relativeStoragePath);
            $fileName = basename($path);
            $publicDir = public_path('uploads/streams');
            $publicFile = $publicDir.'/'.$fileName;

            if (is_file($sourceFile) && ! is_file($publicFile)) {
                if (! File::isDirectory($publicDir)) {
                    File::makeDirectory($publicDir, 0755, true);
                }
                @copy($sourceFile, $publicFile);
            }

            if (is_file($publicFile)) {
                return url('/uploads/streams/'.$fileName);
            }
        }

        if (str_starts_with($path, '/')) {
            return url($path);
        }

        return asset('uploads/streams/'.ltrim($path, '/'));
    }

    /**
     * Whether this stream is scheduled for an upcoming broadcast and not yet live.
     */
    public function isScheduledUpcoming(): bool
    {
        return $this->status === 'scheduled';
    }

    /**
     * Whether this stream uses a blank/waiting feed (shows countdown & poster even to paid users).
     */
    public function isBlankFeed(): bool
    {
        return strtolower((string) $this->platform) === 'blank';
    }

    /**
     * Whether a future event countdown should be displayed.
     */
    public function hasUpcomingCountdown(): bool
    {
        return $this->scheduled_at !== null && $this->scheduled_at->isFuture();
    }

    /**
     * Calculate pass expiry so advance buyers stay authorized through the scheduled event day + 24 hours.
     */
    public function defaultPassExpiresAt(): Carbon
    {
        if ($this->scheduled_at && $this->scheduled_at->isFuture()) {
            return $this->scheduled_at->copy()->addHours(24);
        }

        return now()->addHours(24);
    }

    /**
     * Calculate HttpOnly device cookie lifetime in minutes covering advance purchase through event day.
     */
    public function defaultPassCookieMinutes(): int
    {
        $expiresAt = $this->defaultPassExpiresAt();
        $minutesUntilExpiry = (int) now()->diffInMinutes($expiresAt, false);

        return max(60 * 24, $minutesUntilExpiry + 120);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeLive(Builder $query): Builder
    {
        return $query->where('is_active', true)->where('status', 'live');
    }

    public function scopeFeatured(Builder $query): Builder
    {
        return $query->where('is_active', true)->where('is_featured', true);
    }

    /**
     * Determine whether donations are active for this stream and globally.
     */
    public function areDonationsActive(): bool
    {
        return (bool) $this->donations_enabled && (bool) SiteSetting::get('live_donations_enabled', true);
    }

    /**
     * Calculate total completed donations raised for this live stream.
     */
    public function totalDonationsRaised(): float
    {
        return (float) $this->completedDonations()->where('gateway_code', '!=', 'payhero')->sum('amount');
    }

    /**
     * Calculate donation goal progress percentage (0 - 100).
     */
    public function donationProgressPercentage(): int
    {
        if (! $this->donation_goal || (float) $this->donation_goal <= 0) {
            return 0;
        }

        $percentage = (int) round(($this->totalDonationsRaised() / (float) $this->donation_goal) * 100);

        return min(100, max(0, $percentage));
    }

    /**
     * Resolve the iframe embed URL for YouTube, Twitch, or Facebook with autoplay enabled.
     */
    public function getComputedEmbedUrl(?string $parentHost = null): string
    {
        $host = $parentHost ?: (request()?->getHost() ?: 'localhost');
        if (in_array($host, ['0.0.0.0', '127.0.0.1', '::1'], true)) {
            $host = 'localhost';
        }

        $rawUrl = ! empty($this->embed_url)
            ? $this->embed_url
            : $this->stream_url;

        // If an HTML <iframe ... src="..."> snippet was pasted, extract its src URL
        if (preg_match('/<iframe[^>]+src=["\']([^"\']+)["\']/i', (string) $rawUrl, $matches)) {
            $rawUrl = html_entity_decode($matches[1], ENT_QUOTES | ENT_HTML5);
        } else {
            $rawUrl = self::resolveEmbedUrl($this->platform, (string) $rawUrl, $host);
        }

        return self::ensureAutoplayUrl($this->platform, (string) $rawUrl, $host);
    }

    /**
     * Convert a platform URL or iframe snippet (YouTube, Twitch, Facebook) into an embeddable iframe URL with autoplay.
     */
    public static function resolveEmbedUrl(string $platform, string $streamUrl, string $parentHost = 'localhost'): string
    {
        $url = trim($streamUrl);
        $platform = strtolower(trim($platform));

        if (in_array($parentHost, ['0.0.0.0', '127.0.0.1', '::1'], true)) {
            $parentHost = 'localhost';
        }

        // Extract src attribute if an <iframe> HTML tag was provided
        if (preg_match('/<iframe[^>]+src=["\']([^"\']+)["\']/i', $url, $matches)) {
            $url = html_entity_decode($matches[1], ENT_QUOTES | ENT_HTML5);
        }

        if ($platform === 'youtube') {
            if ($videoId = self::extractYoutubeVideoId($url)) {
                return 'https://www.youtube.com/embed/'.$videoId.'?autoplay=1&mute=1&playsinline=1&rel=0';
            }

            return self::ensureAutoplayUrl('youtube', $url, $parentHost);
        }

        if ($platform === 'twitch') {
            if (str_contains($url, 'player.twitch.tv')) {
                return self::ensureAutoplayUrl('twitch', $url, $parentHost);
            }

            if (preg_match('/twitch\.tv\/videos\/(\d+)/i', $url, $matches)) {
                return 'https://player.twitch.tv/?video='.$matches[1].'&parent='.urlencode($parentHost).'&autoplay=true';
            }

            if (preg_match('/twitch\.tv\/([a-zA-Z0-9_]+)/i', $url, $matches)) {
                return 'https://player.twitch.tv/?channel='.$matches[1].'&parent='.urlencode($parentHost).'&autoplay=true';
            }

            if (preg_match('/^[a-zA-Z0-9_]+$/', $url)) {
                return 'https://player.twitch.tv/?channel='.$url.'&parent='.urlencode($parentHost).'&autoplay=true';
            }

            return self::ensureAutoplayUrl('twitch', $url, $parentHost);
        }

        if ($platform === 'facebook') {
            if (str_contains($url, 'facebook.com/plugins/video.php')) {
                return self::ensureAutoplayUrl('facebook', $url, $parentHost);
            }

            return 'https://www.facebook.com/plugins/video.php?href='.urlencode($url).'&show_text=false&autoplay=true';
        }

        return $url;
    }

    /**
     * Guarantee autoplay query parameters on an existing embed URL.
     */
    public static function ensureAutoplayUrl(string $platform, string $url, string $parentHost = 'localhost'): string
    {
        $platform = strtolower(trim($platform));

        if (in_array($parentHost, ['0.0.0.0', '127.0.0.1', '::1'], true)) {
            $parentHost = 'localhost';
        }

        if (preg_match('/<iframe[^>]+src=["\']([^"\']+)["\']/i', $url, $matches)) {
            $url = html_entity_decode($matches[1], ENT_QUOTES | ENT_HTML5);
        }

        if ($platform === 'youtube' || str_contains($url, 'youtube.com') || str_contains($url, 'youtu.be') || str_contains($url, 'youtube-nocookie.com')) {
            if ($videoId = self::extractYoutubeVideoId($url)) {
                return 'https://www.youtube.com/embed/'.$videoId.'?autoplay=1&mute=1&playsinline=1&rel=0';
            }

            if (! str_contains($url, 'autoplay=1')) {
                $separator = str_contains($url, '?') ? '&' : '?';
                $url .= $separator.'autoplay=1&mute=1&playsinline=1';
            }

            return $url;
        }

        if ($platform === 'twitch' || str_contains($url, 'player.twitch.tv')) {
            $url = str_replace('autoplay=false', 'autoplay=true', $url);

            if (! str_contains($url, 'parent=')) {
                $separator = str_contains($url, '?') ? '&' : '?';
                $url .= $separator.'parent='.urlencode($parentHost);
            } else {
                $url = preg_replace('/parent=[^&]+/', 'parent='.urlencode($parentHost), $url) ?? $url;
            }

            if (! str_contains($url, 'autoplay=')) {
                $separator = str_contains($url, '?') ? '&' : '?';
                $url .= $separator.'autoplay=true';
            }

            return $url;
        }

        if ($platform === 'facebook' || str_contains($url, 'facebook.com/plugins/video.php')) {
            if (! str_contains($url, 'autoplay=')) {
                $separator = str_contains($url, '?') ? '&' : '?';
                $url .= $separator.'autoplay=true';
            }

            return $url;
        }

        return $url;
    }

    /**
     * Extract the 11-character YouTube video ID from any public or unlisted YouTube URL,
     * YouTube Studio link, mobile link, shortened youtu.be link, or iframe embed code.
     */
    public static function extractYoutubeVideoId(string $input): ?string
    {
        $source = trim($input);

        if (preg_match('/<iframe[^>]+src=["\']([^"\']+)["\']/i', $source, $matches)) {
            $source = html_entity_decode($matches[1], ENT_QUOTES | ENT_HTML5);
        }

        // Match ?v=VIDEO_ID or &v=VIDEO_ID
        if (preg_match('/[?&]v=([a-zA-Z0-9_-]{11})/', $source, $matches)) {
            return $matches[1];
        }

        // Match youtu.be/VIDEO_ID, youtube.com/live/VIDEO_ID, youtube.com/embed/VIDEO_ID,
        // youtube-nocookie.com/embed/VIDEO_ID, studio.youtube.com/video/VIDEO_ID, shorts/VIDEO_ID, v/VIDEO_ID
        if (preg_match('/(?:youtu\.be\/|youtube(?:-nocookie)?\.com\/(?:live\/|embed\/|shorts\/|v\/|video\/))([a-zA-Z0-9_-]{11})/i', $source, $matches)) {
            return $matches[1];
        }

        // Match plain 11-character video ID
        if (preg_match('/^[a-zA-Z0-9_-]{11}$/', $source)) {
            return $source;
        }

        return null;
    }

    /**
     * Set this stream as the primary default broadcast served on /live.
     * Standalone paid SOD event links stay active as direct /sod/{slug} links
     * while any previous regular /live stream is deactivated.
     */
    public static function activateOnly(self $stream): void
    {
        // Demote any other SOD stream from default /live while keeping its paid event link active
        self::where('id', '!=', $stream->id)
            ->where('is_sod', true)
            ->where('serve_on_main_live', true)
            ->update([
                'serve_on_main_live' => false,
                'is_featured' => false,
            ]);

        // Deactivate any other regular (non-SOD) stream so only one default /live broadcast exists
        self::where('id', '!=', $stream->id)
            ->where('is_sod', false)
            ->update([
                'is_active' => false,
                'is_featured' => false,
            ]);

        $preserveScheduled = $stream->is_sod && $stream->status === 'scheduled';

        $stream->update([
            'serve_on_main_live' => true,
            'status' => $preserveScheduled ? 'scheduled' : 'live',
            'is_active' => true,
            'is_featured' => true,
            'started_at' => $preserveScheduled ? $stream->started_at : ($stream->started_at ?? now()),
            'ended_at' => null,
        ]);
    }

    /**
     * Determine whether this stream is a Twitch stream.
     */
    public function isTwitch(): bool
    {
        $combined = strtolower((string) $this->platform.' '.(string) $this->stream_url.' '.(string) $this->embed_url);

        return strtolower($this->platform) === 'twitch'
            || str_contains($combined, 'twitch.tv')
            || str_contains($combined, 'twitch.player')
            || str_contains($combined, 'twitch.embed');
    }

    /**
     * Determine whether the admin provided an HTML <iframe> embed for Twitch.
     */
    public function usesTwitchIframe(): bool
    {
        if (! $this->isTwitch()) {
            return false;
        }

        $combined = strtolower((string) $this->embed_url.' '.(string) $this->stream_url);

        return str_contains($combined, '<iframe');
    }

    /**
     * Determine whether this Twitch stream should be rendered via the Twitch.Player JavaScript SDK.
     */
    public function usesTwitchJsPlayer(): bool
    {
        return $this->isTwitch() && ! $this->usesTwitchIframe();
    }

    /**
     * Extract Twitch.Player JavaScript configuration options (channel, video, or collection)
     * from a pasted Twitch JS embed snippet, URL, or channel handle.
     *
     * @return array<string, mixed>
     */
    public function getTwitchPlayerOptions(?string $parentHost = null): array
    {
        $host = $parentHost ?: (request()?->getHost() ?: 'localhost');
        if (in_array($host, ['0.0.0.0', '127.0.0.1', '::1'], true)) {
            $host = 'localhost';
        }

        // Prefer stream_url if it contains raw Twitch JS embed code, otherwise embed_url
        $rawStream = trim((string) $this->stream_url);
        $rawEmbed = trim((string) $this->embed_url);
        $source = (str_contains($rawStream, 'Twitch.') || str_contains($rawStream, '<script'))
            ? $rawStream
            : ($rawEmbed !== '' ? $rawEmbed : $rawStream);

        $options = [
            'width' => '100%',
            'height' => '100%',
            'autoplay' => true,
            'muted' => false,
            'parent' => [$host],
        ];

        // 1. Parse JavaScript embed object properties: channel: "xxx", video: "123", collection: "abc"
        if (preg_match('/["\']?channel["\']?\s*:\s*["\']([a-zA-Z0-9_]+)["\']/i', $source, $matches)) {
            $options['channel'] = $matches[1];

            return $options;
        }

        if (preg_match('/["\']?video["\']?\s*:\s*["\']?(?:v)?(\d+)["\']?/i', $source, $matches)) {
            $options['video'] = $matches[1];

            return $options;
        }

        if (preg_match('/["\']?collection["\']?\s*:\s*["\']([a-zA-Z0-9_-]+)["\']/i', $source, $matches)) {
            $options['collection'] = $matches[1];

            return $options;
        }

        // 2. Parse URL query parameters or path segments
        if (preg_match('/(?:twitch\.tv\/videos\/|[?&]video=)(\d+)/i', $source, $matches)) {
            $options['video'] = $matches[1];

            return $options;
        }

        if (preg_match('/[?&]collection=([a-zA-Z0-9_-]+)/i', $source, $matches)) {
            $options['collection'] = $matches[1];

            return $options;
        }

        if (preg_match('/[?&]channel=([a-zA-Z0-9_]+)/i', $source, $matches)) {
            $options['channel'] = $matches[1];

            return $options;
        }

        if (preg_match('/twitch\.tv\/([a-zA-Z0-9_]+)/i', $source, $matches)) {
            $options['channel'] = $matches[1];

            return $options;
        }

        if (preg_match('/^[a-zA-Z0-9_]+$/', $source)) {
            $options['channel'] = $source;

            return $options;
        }

        $options['channel'] = $source;

        return $options;
    }

    /**
     * Revoke any legacy free/zero-amount passes on this SOD stream for regions that now require payment.
     */
    public function revokeFreePassesForPaidRegions(): int
    {
        if (! $this->is_sod) {
            return 0;
        }

        $localPaid = (float) $this->sod_price > 0;
        $intlPaid = $this->sod_international_price !== null
            ? (float) $this->sod_international_price > 0
            : $localPaid;

        if (! $localPaid && ! $intlPaid) {
            return 0;
        }

        $freePassQuery = $this->accessPasses()
            ->where('status', 'paid')
            ->where('gateway_code', '!=', StreamAccessPass::GATEWAY_ADMIN_SHARE)
            ->where(function (Builder $query): void {
                $query->where('amount', '<=', 0)
                    ->orWhere('external_reference', 'FREE-SOD')
                    ->orWhere('gateway_code', 'free');
            });

        if ($localPaid && $intlPaid) {
            return $freePassQuery->update(['status' => 'revoked']);
        }

        if ($localPaid) {
            return $freePassQuery
                ->where('currency', strtoupper((string) ($this->sod_currency ?: 'KES')))
                ->update(['status' => 'revoked']);
        }

        return $freePassQuery
            ->where('currency', strtoupper((string) ($this->sod_international_currency ?: 'USD')))
            ->update(['status' => 'revoked']);
    }

    /**
     * Human-readable platform label.
     */
    public function platformLabel(): string
    {
        return match ($this->platform) {
            'youtube' => 'YouTube Live',
            'facebook' => 'Facebook Live',
            'twitch' => 'Twitch Stream',
            default => 'Custom Stream',
        };
    }
}
