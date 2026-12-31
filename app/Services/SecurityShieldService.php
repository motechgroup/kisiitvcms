<?php

namespace App\Services;

use App\Models\BlockedIp;
use App\Models\NodeAllowedIp;
use App\Models\SecurityEvent;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class SecurityShieldService
{
    /**
     * Inspect an incoming HTTP request for known attack & penetration signatures.
     *
     * @return ?array{attack_type: string, severity: string, payload_snippet: string, reason: string}
     */
    public function inspectRequest(Request $request): ?array
    {
        // Skip webhook endpoints and payment gateway redirect callbacks from WAF payload inspection
        if (
            $request->is('donations/webhook/*')
            || $request->is('sod/webhook/*')
            || $request->is('paystack/webhook')
            || $request->is('mpesa/checkout/callback')
            || $request->is('payhero/callback')
        ) {
            return null;
        }

        $rawUri = rawurldecode($request->getRequestUri());
        $path = '/'.ltrim(rawurldecode($request->path()), '/');
        $userAgent = (string) $request->userAgent();

        // 1. Exploit scanner User-Agents (sqlmap, nikto, nuclei, etc.)
        if ($matchedUa = $this->matchExploitUserAgent($userAgent)) {
            return [
                'attack_type' => 'bad_bot',
                'severity' => 'high',
                'payload_snippet' => 'User-Agent: '.substr($userAgent, 0, 220),
                'reason' => "Automated vulnerability scanner detected ({$matchedUa}).",
            ];
        }

        // 2. Path Traversal / LFI (../, php://filter, /etc/passwd)
        if ($matchedTraversal = $this->matchPathTraversal($rawUri)) {
            return [
                'attack_type' => 'path_traversal',
                'severity' => 'critical',
                'payload_snippet' => substr($matchedTraversal, 0, 300),
                'reason' => 'Directory traversal / local file inclusion attempt detected.',
            ];
        }

        // 3. Sensitive file & CMS probe paths (.env, .git, wp-login.php, phpmyadmin, phpunit RCE)
        if ($matchedPath = $this->matchSensitiveProbePath($path)) {
            return [
                'attack_type' => 'scanner_probe',
                'severity' => 'critical',
                'payload_snippet' => substr($rawUri, 0, 300),
                'reason' => "Sensitive file / penetration probe detected ({$matchedPath}).",
            ];
        }

        $valuesToScan = $this->collectRequestValues($request);

        $adminRichFields = ['content', 'excerpt', 'description', 'embed_url', 'stream_url', 'ad_code', 'header_scripts', 'footer_scripts', 'instructions'];

        foreach ($valuesToScan as $field => $value) {
            if ($request->is('admin/*') && in_array($field, $adminRichFields, true)) {
                continue;
            }

            if ($request->isMethod('post') && $request->is('node/telemetry') && $field === 'command' && NodeAllowedIp::isIpAllowed((string) $request->ip())) {
                continue;
            }

            if ($request->isMethod('post') && ($request->is('node/report') || $request->is('admin/node/report')) && str_starts_with((string) $field, 'entries.') && ($request->is('admin/*') || NodeAllowedIp::isIpAllowed((string) $request->ip()))) {
                continue;
            }

            // 4. RCE / Command Injection / JNDI / SSTI / SSRF
            if ($matchedRce = $this->matchCommandInjection($value)) {
                return [
                    'attack_type' => 'rce_command_injection',
                    'severity' => 'critical',
                    'payload_snippet' => "{$field}: ".substr($matchedRce, 0, 280),
                    'reason' => 'Remote code execution / template / SSRF injection payload detected.',
                ];
            }

            // 5. SQL Injection
            if ($matchedSqli = $this->matchSqlInjection($value)) {
                return [
                    'attack_type' => 'sql_injection',
                    'severity' => 'critical',
                    'payload_snippet' => "{$field}: ".substr($matchedSqli, 0, 280),
                    'reason' => 'SQL injection attack payload detected.',
                ];
            }

            // 6. Cross-Site Scripting (XSS)
            if ($matchedXss = $this->matchXss($value)) {
                return [
                    'attack_type' => 'xss',
                    'severity' => 'high',
                    'payload_snippet' => "{$field}: ".substr($matchedXss, 0, 280),
                    'reason' => 'Cross-site scripting (XSS) injection attempt detected.',
                ];
            }
        }

        return null;
    }

    /**
     * Log an attack instance and immediately auto-ban the attacker IP.
     */
    public function logAttackAndBan(
        Request $request,
        string $attackType,
        string $severity,
        string $payloadSnippet,
        string $reason,
        bool $banIp = true
    ): void {
        try {
            if (! Schema::hasTable('security_events') || ! Schema::hasTable('blocked_ips')) {
                return;
            }

            $ip = (string) ($request->ip() ?: '0.0.0.0');
            $targetUrl = substr('/'.ltrim($request->getRequestUri(), '/'), 0, 500);
            $userId = auth()->id();

            // Do not auto-ban an active admin session working inside admin
            $shouldBan = $banIp && ! ($request->is('admin/*') && auth()->check() && auth()->user()->canAccessAdmin());

            SecurityEvent::create([
                'ip_address' => $ip,
                'attack_type' => $attackType,
                'severity' => $severity,
                'target_url' => $targetUrl,
                'http_method' => strtoupper($request->method()),
                'payload_snippet' => substr($payloadSnippet, 0, 1000),
                'user_agent' => substr((string) $request->userAgent(), 0, 500),
                'action_taken' => $shouldBan ? 'blocked_and_ip_banned' : 'blocked_request',
                'user_id' => $userId,
                'occurred_at' => now(),
            ]);

            if ($shouldBan && $ip !== '0.0.0.0') {
                BlockedIp::ban(
                    ip: $ip,
                    reason: $reason,
                    source: 'auto',
                    severity: $severity
                );
            }
        } catch (\Throwable) {
            // Never crash application response flow due to logging failures
        }
    }

    /**
     * Record repeated hits from an already-blocked IP (throttled event logging, atomic hit counter).
     */
    public function recordBlockedIpAttempt(Request $request, string $ip): void
    {
        try {
            if (! Schema::hasTable('blocked_ips')) {
                return;
            }

            BlockedIp::where('ip_address', $ip)->increment('hits_blocked');
            BlockedIp::where('ip_address', $ip)->update(['last_seen_at' => now()]);

            $throttleKey = 'sec_blocked_log_'.md5($ip.'|'.$request->path());
            if (! Cache::has($throttleKey) && Schema::hasTable('security_events')) {
                Cache::put($throttleKey, true, now()->addSeconds(60));

                SecurityEvent::create([
                    'ip_address' => $ip,
                    'attack_type' => 'blocked_ip_attempt',
                    'severity' => 'medium',
                    'target_url' => substr('/'.ltrim($request->getRequestUri(), '/'), 0, 500),
                    'http_method' => strtoupper($request->method()),
                    'payload_snippet' => 'Request rejected because IP is on active firewall blocklist.',
                    'user_agent' => substr((string) $request->userAgent(), 0, 500),
                    'action_taken' => 'blocked_request',
                    'user_id' => auth()->id(),
                    'occurred_at' => now(),
                ]);
            }
        } catch (\Throwable) {
            // Ignore telemetry failure
        }
    }

    /**
     * Track repeated failed login or 4-digit auth code attempts and auto-ban brute-force attackers.
     */
    public function recordBruteForceAttempt(Request $request, string $targetLabel, string $detail): void
    {
        try {
            if (! Schema::hasTable('security_events')) {
                return;
            }

            $ip = (string) ($request->ip() ?: '0.0.0.0');
            $cacheKey = 'sec_bf_attempts_'.md5($ip);
            $attempts = (int) Cache::get($cacheKey, 0) + 1;
            Cache::put($cacheKey, $attempts, now()->addMinutes(10));

            $thresholdReached = $attempts >= 3;

            SecurityEvent::create([
                'ip_address' => $ip,
                'attack_type' => 'brute_force',
                'severity' => $thresholdReached ? 'critical' : 'medium',
                'target_url' => substr('/'.ltrim($request->getRequestUri(), '/'), 0, 500),
                'http_method' => strtoupper($request->method()),
                'payload_snippet' => "{$targetLabel}: {$detail} (attempt #{$attempts})",
                'user_agent' => substr((string) $request->userAgent(), 0, 500),
                'action_taken' => $thresholdReached ? 'blocked_and_ip_banned' : 'logged_warning',
                'occurred_at' => now(),
            ]);

            if ($thresholdReached && $ip !== '0.0.0.0' && Schema::hasTable('blocked_ips')) {
                BlockedIp::ban(
                    ip: $ip,
                    reason: "Brute force attack on {$targetLabel} ({$attempts} failed attempts in 10 mins).",
                    source: 'auto',
                    severity: 'critical'
                );
            }
        } catch (\Throwable) {
            // Ignore logging failures
        }
    }

    /**
     * Automatically log HTTP 429 rate-limit hits and auto-ban repeat flood/API abusers.
     */
    public function recordRateLimitAbuse(Request $request, string $limiterName): void
    {
        try {
            if (
                in_array($limiterName, ['checkout-submit', 'stk-push', 'api-polling', 'webhook-ingest', 'public-browse'], true)
                || $request->is('sod/*', 'events/*/purchase', 'events/checkout/*', 'donations*', 'payhero/*', 'paystack/*', 'mpesa/*')
            ) {
                return;
            }

            if (! Schema::hasTable('security_events')) {
                return;
            }

            $ip = (string) ($request->ip() ?: '0.0.0.0');
            $cacheKey = 'sec_rl_abuse_'.md5($ip);
            $hits = (int) Cache::get($cacheKey, 0) + 1;
            Cache::put($cacheKey, $hits, now()->addMinutes(5));

            $banSensitiveLimiters = ['api-lookup', 'auth-strict', 'scanner-verify'];
            $shouldBan = $hits >= 2 && in_array($limiterName, $banSensitiveLimiters, true);

            SecurityEvent::create([
                'ip_address' => $ip,
                'attack_type' => 'rate_limit_abuse',
                'severity' => $shouldBan ? 'high' : 'medium',
                'target_url' => substr('/'.ltrim($request->getRequestUri(), '/'), 0, 500),
                'http_method' => strtoupper($request->method()),
                'payload_snippet' => "Rate limiter [{$limiterName}] exceeded (violation #{$hits} in 5m).",
                'user_agent' => substr((string) $request->userAgent(), 0, 500),
                'action_taken' => $shouldBan ? 'blocked_and_ip_banned' : 'blocked_request',
                'user_id' => auth()->id(),
                'occurred_at' => now(),
            ]);

            if ($shouldBan && $ip !== '0.0.0.0' && Schema::hasTable('blocked_ips')) {
                BlockedIp::ban(
                    ip: $ip,
                    reason: "Automated API/rate-limit flood on {$limiterName} ({$hits} violations).",
                    source: 'auto',
                    severity: 'high'
                );
            }
        } catch (\Throwable) {
            // Ignore telemetry failure
        }
    }

    /**
     * Block ALL unique attacker IPs found in security_events that are not currently banned.
     */
    public function blockAllAttackerIps(?int $adminUserId = null): int
    {
        if (! Schema::hasTable('security_events') || ! Schema::hasTable('blocked_ips')) {
            return 0;
        }

        $alreadyBlocked = BlockedIp::active()->pluck('ip_address')->all();

        $attackerRows = SecurityEvent::query()
            ->selectRaw('ip_address, MAX(severity) as max_severity, COUNT(*) as attempts_count')
            ->whereIn('attack_type', [
                'sql_injection',
                'xss',
                'rce_command_injection',
                'path_traversal',
                'scanner_probe',
                'bad_bot',
                'webhook_forgery',
                'brute_force',
            ])
            ->whereNotIn('ip_address', $alreadyBlocked)
            ->groupBy('ip_address')
            ->get();

        $newlyBlocked = 0;

        foreach ($attackerRows as $row) {
            $ip = trim((string) $row->ip_address);
            if ($ip === '' || $ip === '0.0.0.0') {
                continue;
            }

            BlockedIp::ban(
                ip: $ip,
                reason: "Bulk firewall ban ({$row->attempts_count} attack instance(s) recorded).",
                source: $adminUserId ? 'manual' : 'auto',
                severity: (string) ($row->max_severity ?: 'high'),
                blockedBy: $adminUserId
            );
            $newlyBlocked++;
        }

        return $newlyBlocked;
    }

    protected function matchExploitUserAgent(string $ua): ?string
    {
        if ($ua === '') {
            return null;
        }

        $signatures = [
            'sqlmap',
            'nikto',
            'acunetix',
            'nessus',
            'openvas',
            'masscan',
            'zgrab',
            'gobuster',
            'dirbuster',
            'feroxbuster',
            'wpscan',
            'nuclei',
            'havij',
            'commix',
            'thc-hydra',
        ];

        $lower = strtolower($ua);
        foreach ($signatures as $sig) {
            if (str_contains($lower, $sig)) {
                return $sig;
            }
        }

        return null;
    }

    protected function matchSensitiveProbePath(string $path): ?string
    {
        $lower = strtolower($path);

        $probes = [
            '/.env',
            '/.git',
            '/.svn',
            '/.hg',
            '/.htaccess',
            '/.htpasswd',
            '/.ds_store',
            '/wp-login.php',
            '/wp-admin',
            '/wp-content',
            '/wp-includes',
            '/xmlrpc.php',
            '/phpmyadmin',
            '/pma/',
            '/adminer',
            '/composer.json',
            '/composer.lock',
            '/vendor/phpunit',
            '/eval-stdin.php',
            '/cgi-bin/',
            '/shell.php',
            '/c99.php',
            '/r57.php',
            '/_profiler',
            '/actuator/env',
            '/etc/passwd',
            '/proc/self/environ',
        ];

        foreach ($probes as $probe) {
            if (str_contains($lower, $probe)) {
                return $probe;
            }
        }

        return null;
    }

    protected function matchPathTraversal(string $input): ?string
    {
        if (preg_match('/(\.\.\/|\.\.\\\\|%2e%2e%2f|%2e%2e\/|\.\.%2f|\/etc\/passwd|\/etc\/shadow|boot\.ini|win\.ini|php:\/\/filter|php:\/\/input|phar:\/\/|expect:\/\/)/i', $input, $m)) {
            return $m[0];
        }

        return null;
    }

    protected function matchCommandInjection(string $value): ?string
    {
        if (preg_match('/(\$\{jndi:|O:\d+:"[a-zA-Z0-9_\\\\]+":\d+:\{|eval\s*\(\s*base64_decode|shell_exec\s*\(|passthru\s*\(|\|\s*(?:whoami|id|uname|cat\s+\/etc)|;\s*(?:wget|curl)\s+https?:\/\/|@(?:php|inject)\b|169\.254\.169\.254|metadata\.google\.internal)/i', $value, $m)) {
            return $m[0];
        }

        return null;
    }

    protected function matchSqlInjection(string $value): ?string
    {
        $patterns = [
            '/\bunion\s+(?:all\s+)?select\b/i',
            '/\b(?:sleep|pg_sleep|benchmark)\s*\(\s*\d+/i',
            '/\bwaitfor\s+delay\s+[\'"][0-9:]+[\'"]/i',
            '/\binformation_schema\b/i',
            '/\b(?:load_file|into\s+outfile|into\s+dumpfile)\b/i',
            '/[\'"\)]\s*(?:or|and)\s+[\'"]?\d+[\'"]?\s*=\s*[\'"]?\d+/i',
            '/;\s*(?:drop|truncate|alter|delete)\s+(?:table|database|from)\b/i',
        ];

        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $value, $m)) {
                return $m[0];
            }
        }

        return null;
    }

    protected function matchXss(string $value): ?string
    {
        $patterns = [
            '/<\s*script\b/i',
            '/<\s*\/\s*script\s*>/i',
            '/javascript\s*:/i',
            '/\bon(?:error|load|mouseover|focus|click|submit|mouseenter)\s*=/i',
            '/\bdocument\.cookie\b/i',
            '/<\s*iframe\b[^>]*srcdoc/i',
        ];

        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $value, $m)) {
                return $m[0];
            }
        }

        return null;
    }

    /**
     * Collect query string and flat form/JSON payload strings for inspection.
     *
     * @return array<string, string>
     */
    protected function collectRequestValues(Request $request): array
    {
        $collected = [];

        $queryString = (string) $request->getQueryString();
        if ($queryString !== '') {
            $collected['query_string'] = rawurldecode($queryString);
        }

        $inputs = $request->except(['_token', '_method', 'password', 'password_confirmation', 'current_password']);
        $this->flattenInputs($inputs, '', $collected);

        return $collected;
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array<string, string>  $collected
     */
    protected function flattenInputs(array $data, string $prefix, array &$collected): void
    {
        foreach ($data as $key => $value) {
            $fieldKey = $prefix === '' ? (string) $key : "{$prefix}.{$key}";
            if (is_array($value)) {
                $this->flattenInputs($value, $fieldKey, $collected);
            } elseif (is_string($value) && $value !== '') {
                $collected[$fieldKey] = $value;
            }
        }
    }
}
