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
    public function resolveCountryCode(Request $request): string
    {
        foreach ([
            'CF-IPCountry',
            'CloudFront-Viewer-Country',
            'X-Country-Code',
            'X-AppEngine-Country',
            'X-Geo-Country',
        ] as $header) {
            $code = $this->normalizeCountryCode($request->header($header));
            if ($code !== null) {
                return $code;
            }
        }

        foreach (['GEOIP_COUNTRY_CODE', 'HTTP_CF_IPCOUNTRY', 'HTTP_GEOIP_COUNTRY_CODE'] as $serverKey) {
            $code = $this->normalizeCountryCode($request->server($serverKey));
            if ($code !== null) {
                return $code;
            }
        }

        $ip = trim((string) $request->ip());

        if ($ip === '' || ! filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
            return 'KE';
        }

        return Cache::remember("geoip_country_v1:{$ip}", now()->addHours(24), function () use ($ip): string {
            try {
                $response = Http::timeout(2)
                    ->accept('text/plain')
                    ->get("https://ipapi.co/{$ip}/country/");

                if ($response->successful()) {
                    $code = $this->normalizeCountryCode($response->body());
                    if ($code !== null) {
                        return $code;
                    }
                }
            } catch (\Throwable) {
                // Fall back to secondary provider or default 'KE' below.
            }

            try {
                $fallback = Http::timeout(2)
                    ->acceptJson()
                    ->get("https://ipwho.is/{$ip}", ['fields' => 'success,country_code']);

                if ($fallback->successful() && $fallback->json('success') === true) {
                    $code = $this->normalizeCountryCode((string) $fallback->json('country_code'));
                    if ($code !== null) {
                        return $code;
                    }
                }
            } catch (\Throwable) {
                // Default cleanly to KE if GeoIP providers time out or are unreachable.
            }

            return 'KE';
        });
    }

    /**
     * Determine whether the visitor is located in Kenya.
     */
    public function isKenya(Request $request): bool
    {
        return $this->resolveCountryCode($request) === 'KE';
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
