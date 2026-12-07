<?php

namespace App\Http\Middleware;

use App\Models\BlockedIp;
use App\Services\SecurityShieldService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SecurityShieldMiddleware
{
    public function __construct(
        protected SecurityShieldService $shield
    ) {}

    /**
     * Block banned attacker IPs, detect & stop penetration payloads, and harden HTTP response headers.
     *
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $ip = (string) ($request->ip() ?: '0.0.0.0');

        // 1. Immediately reject requests from any IP on the active firewall blocklist
        if (BlockedIp::isIpBlocked($ip)) {
            $this->shield->recordBlockedIpAttempt($request, $ip);

            return $this->blockedResponse($request, 'Your IP address has been blocked by Kisii TV Security Firewall.');
        }

        // 2. Inspect request URI, headers, and payloads for attacks / penetration probes
        if ($threat = $this->shield->inspectRequest($request)) {
            $this->shield->logAttackAndBan(
                request: $request,
                attackType: $threat['attack_type'],
                severity: $threat['severity'],
                payloadSnippet: $threat['payload_snippet'],
                reason: $threat['reason'],
                banIp: true
            );

            return $this->blockedResponse($request, 'Request blocked by Kisii TV Web Application Firewall.');
        }

        $response = $next($request);

        return $this->applySecurityHeaders($response);
    }

    protected function blockedResponse(Request $request, string $message): Response
    {
        if ($request->expectsJson() || $request->is('api/*')) {
            return $this->applySecurityHeaders(
                response()->json([
                    'message' => $message,
                    'status' => 403,
                ], 403)
            );
        }

        return $this->applySecurityHeaders(
            response()->view('errors.blocked-ip', ['message' => $message], 403)
        );
    }

    protected function applySecurityHeaders(Response $response): Response
    {
        $response->headers->set('X-Frame-Options', 'SAMEORIGIN', false);
        $response->headers->set('X-Content-Type-Options', 'nosniff', false);
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin', false);
        $response->headers->set('Permissions-Policy', 'geolocation=(), microphone=(), camera=(self)', false);

        return $response;
    }
}
