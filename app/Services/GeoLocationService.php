<?php

namespace App\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class GeoLocationService
{
    /**
     * Resolve the visitor's 2-letter ISO country code from proxy/CDN headers or cached GeoIP lookup.
     * Falls back to 'KE' for private/loopback IPs or when external lookups are unavailable.
     */
    public function resolveCountryCode(Request $request, bool $allowExternalLookup = true): string
    {
        $memoized = $request->attributes->get('_kisiitv_geo_country');
        if (is_string($memoized) && $memoized !== '') {
            return $memoized;
        }

        $code = $this->detectCountryCode($request, $allowExternalLookup);
        $request->attributes->set('_kisiitv_geo_country', $code);

        return $code;
    }

    /**
     * Determine whether the visitor is located in Kenya.
     */
    public function isKenya(Request $request): bool
    {
        return $this->resolveCountryCode($request) === 'KE';
    }

    /**
     * Extract the real public client IP, accounting for reverse proxies and CDNs.
     */
    public function resolveClientIp(Request $request): ?string
    {
        foreach (['CF-Connecting-IP', 'True-Client-IP', 'X-Real-IP'] as $header) {
            $candidate = $this->firstPublicIp((string) $request->header($header));
            if ($candidate !== null) {
                return $candidate;
            }
        }

        $forwarded = $this->firstPublicIp((string) $request->header('X-Forwarded-For'));
        $requestIp = trim((string) $request->ip());
        $serverAddr = trim((string) $request->server('SERVER_ADDR'));

        if ($requestIp !== '' && $requestIp !== $serverAddr && $this->isPublicIp($requestIp)) {
            // Prefer leftmost public X-Forwarded-For IP if the direct peer is also proxied
            return $forwarded ?? $requestIp;
        }

        if ($forwarded !== null) {
            return $forwarded;
        }

        return $this->isPublicIp($requestIp) && $requestIp !== $serverAddr ? $requestIp : null;
    }

    protected function detectCountryCode(Request $request, bool $allowExternalLookup = true): string
    {
        foreach ([
            'CF-IPCountry',
            'CloudFront-Viewer-Country',
            'X-Vercel-IP-Country',
            'Fastly-GeoIP-CountryCode',
            'X-Country-Code',
            'X-AppEngine-Country',
            'X-Geo-Country',
            'X-GeoIP-Country-Code',
        ] as $header) {
            $code = $this->normalizeCountryCode($request->header($header));
            if ($code !== null) {
                return $code;
            }
        }

        foreach (['GEOIP_COUNTRY_CODE', 'HTTP_CF_IPCOUNTRY', 'HTTP_GEOIP_COUNTRY_CODE', 'MM_COUNTRY_CODE'] as $serverKey) {
            $code = $this->normalizeCountryCode($request->server($serverKey));
            if ($code !== null) {
                return $code;
            }
        }

        $ip = $this->resolveClientIp($request);
        if ($ip === null) {
            return 'KE';
        }

        $cacheKey = "geoip_country_v2:{$ip}";
        $cached = Cache::get($cacheKey);
        if (is_string($cached)) {
            $normalizedCached = $this->normalizeCountryCode($cached);
            if ($normalizedCached !== null) {
                return $normalizedCached;
            }
        }

        if (! $allowExternalLookup) {
            return 'KE';
        }

        if (Cache::has('geoip_circuit_open_v1')) {
            return 'KE';
        }

        $resolved = $this->lookupIpCountry($ip);
        if ($resolved !== null) {
            Cache::forget('geoip_consecutive_failures_v1');
            Cache::put($cacheKey, $resolved, now()->addHours(24));

            return $resolved;
        }

        // Trip a brief 60s circuit breaker only after repeated consecutive failures across requests
        // so single transient hiccups still recover immediately on the next request.
        $failures = (int) Cache::get('geoip_consecutive_failures_v1', 0) + 1;
        Cache::put('geoip_consecutive_failures_v1', $failures, now()->addMinutes(2));
        if ($failures >= 3) {
            Cache::put('geoip_circuit_open_v1', true, now()->addSeconds(60));
        }

        return 'KE';
    }

    protected function lookupIpCountry(string $ip): ?string
    {
        try {
            $primary = Http::connectTimeout(1)
                ->timeout(2)
                ->withHeaders(['User-Agent' => 'KisiiTV/1.0'])
                ->acceptJson()
                ->get("https://api.country.is/{$ip}");

            if ($primary->successful()) {
                $code = $this->normalizeCountryCode($primary->json('country'));
                if ($code !== null) {
                    return $code;
                }
            }
        } catch (\Throwable) {
            // Continue to next GeoIP provider.
        }

        try {
            $secondary = Http::connectTimeout(1)
                ->timeout(2)
                ->withHeaders(['User-Agent' => 'KisiiTV/1.0'])
                ->acceptJson()
                ->get("https://ipwho.is/{$ip}", ['fields' => 'success,country_code']);

            if ($secondary->successful() && $secondary->json('success') === true) {
                $code = $this->normalizeCountryCode($secondary->json('country_code'));
                if ($code !== null) {
                    return $code;
                }
            }
        } catch (\Throwable) {
            // Continue to next GeoIP provider.
        }

        try {
            $tertiary = Http::connectTimeout(1)
                ->timeout(2)
                ->withHeaders(['User-Agent' => 'KisiiTV/1.0'])
                ->accept('text/plain')
                ->get("https://ipapi.co/{$ip}/country/");

            if ($tertiary->successful()) {
                $code = $this->normalizeCountryCode($tertiary->body());
                if ($code !== null) {
                    return $code;
                }
            }
        } catch (\Throwable) {
            // Fall through to null.
        }

        return null;
    }

    protected function firstPublicIp(string $raw): ?string
    {
        if (trim($raw) === '') {
            return null;
        }

        foreach (explode(',', $raw) as $part) {
            $ip = trim($part);
            if ($this->isPublicIp($ip)) {
                return $ip;
            }
        }

        return null;
    }

    protected function isPublicIp(string $ip): bool
    {
        return $ip !== '' && filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== false;
    }

    protected function normalizeCountryCode(mixed $raw): ?string
    {
        $code = strtoupper(trim((string) $raw));

        if (preg_match('/^[A-Z]{2}$/', $code) !== 1) {
            return null;
        }

        if (in_array($code, ['XX', 'T1'], true)) {
            return null;
        }

        return $code;
    }
}
