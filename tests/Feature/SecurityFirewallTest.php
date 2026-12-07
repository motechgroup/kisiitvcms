<?php

namespace Tests\Feature;

use App\Models\BlockedIp;
use App\Models\Role;
use App\Models\SecurityEvent;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class SecurityFirewallTest extends TestCase
{
    use RefreshDatabase;

    protected User $superAdmin;

    protected User $regularUser;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();

        $adminRole = Role::firstOrCreate(
            ['slug' => 'super-admin'],
            ['name' => 'Super Admin']
        );

        $this->superAdmin = User::factory()->create([
            'is_active' => true,
        ]);
        $this->superAdmin->roles()->syncWithoutDetaching([$adminRole->id]);

        $this->regularUser = User::factory()->create([
            'is_active' => true,
        ]);
    }

    public function test_normal_requests_pass_with_hardened_security_headers(): void
    {
        $response = $this->get(route('home'));

        $response->assertOk();
        $response->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->assertHeader('Permissions-Policy', 'geolocation=(), microphone=(), camera=(self)');
    }

    public function test_sql_injection_is_blocked_logged_with_target_and_auto_bans_attacker_ip(): void
    {
        $attackerIp = '203.0.113.50';

        // Attacker sends SQL injection payload on public search/query
        $attack = $this->withServerVariables(['REMOTE_ADDR' => $attackerIp])
            ->get('/events?q='.urlencode("test' UNION SELECT username, password FROM users--"));

        $attack->assertStatus(403);
        $attack->assertSee('Kisii TV Security Firewall');

        // Attack telemetry logged with target URL & SQLi classification
        $event = SecurityEvent::where('ip_address', $attackerIp)->firstOrFail();
        $this->assertSame('sql_injection', $event->attack_type);
        $this->assertSame('critical', $event->severity);
        $this->assertStringStartsWith('/events', $event->target_url);
        $this->assertSame('blocked_and_ip_banned', $event->action_taken);

        // Attacker IP is automatically added to active firewall blocklist
        $this->assertTrue(BlockedIp::isIpBlocked($attackerIp));

        // Subsequent clean request from that same attacker IP is immediately stopped at firewall
        $this->withServerVariables(['REMOTE_ADDR' => $attackerIp])
            ->get(route('home'))
            ->assertStatus(403);

        $this->assertSame(1, BlockedIp::where('ip_address', $attackerIp)->firstOrFail()->hits_blocked);
    }

    public function test_penetration_probes_xss_path_traversal_and_exploit_bots_are_blocked_and_banned(): void
    {
        // 1. Sensitive file probe (/.env) from IP 1
        $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.11'])
            ->get('/.env')
            ->assertStatus(403);

        $this->assertDatabaseHas('security_events', [
            'ip_address' => '198.51.100.11',
            'attack_type' => 'scanner_probe',
            'target_url' => '/.env',
        ]);
        $this->assertTrue(BlockedIp::isIpBlocked('198.51.100.11'));

        // 2. Path traversal attempt from IP 2
        $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.22'])
            ->get('/articles/../../etc/passwd')
            ->assertStatus(403);

        $this->assertDatabaseHas('security_events', [
            'ip_address' => '198.51.100.22',
            'attack_type' => 'path_traversal',
        ]);
        $this->assertTrue(BlockedIp::isIpBlocked('198.51.100.22'));

        // 3. XSS payload from IP 3
        $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.33'])
            ->post(route('donations.store'), [
                'donor_name' => '<script>alert(document.cookie)</script>',
                'amount' => 500,
                'gateway_code' => 'paystack',
            ])
            ->assertStatus(403);

        $this->assertDatabaseHas('security_events', [
            'ip_address' => '198.51.100.33',
            'attack_type' => 'xss',
        ]);
        $this->assertTrue(BlockedIp::isIpBlocked('198.51.100.33'));

        // 4. Exploit scanner User-Agent (sqlmap) from IP 4
        $this->withServerVariables([
            'REMOTE_ADDR' => '198.51.100.44',
            'HTTP_USER_AGENT' => 'sqlmap/1.7.2#stable',
        ])->get(route('home'))->assertStatus(403);

        $this->assertDatabaseHas('security_events', [
            'ip_address' => '198.51.100.44',
            'attack_type' => 'bad_bot',
        ]);
        $this->assertTrue(BlockedIp::isIpBlocked('198.51.100.44'));
    }

    public function test_login_brute_force_auto_bans_attacker_after_threshold(): void
    {
        $attackerIp = '203.0.113.99';

        for ($i = 1; $i <= 5; $i++) {
            $this->withServerVariables(['REMOTE_ADDR' => $attackerIp])
                ->post(route('login'), [
                    'email' => 'admin@kisiitv.co.ke',
                    'password' => 'wrong-password-'.$i,
                ]);
        }

        $this->assertDatabaseHas('security_events', [
            'ip_address' => $attackerIp,
            'attack_type' => 'brute_force',
        ]);

        $this->assertTrue(BlockedIp::isIpBlocked($attackerIp));

        // Subsequent request from brute-force IP is blocked at firewall
        $this->withServerVariables(['REMOTE_ADDR' => $attackerIp])
            ->get(route('login'))
            ->assertStatus(403);
    }

    public function test_admin_security_center_shows_attacks_targets_and_blocks_all_attacker_ips(): void
    {
        // Seed two unblocked attack log entries (e.g. from pre-ban brute force warnings)
        SecurityEvent::create([
            'ip_address' => '192.0.2.10',
            'attack_type' => 'brute_force',
            'severity' => 'medium',
            'target_url' => '/login',
            'http_method' => 'POST',
            'payload_snippet' => 'Failed login #1',
            'action_taken' => 'logged_warning',
            'occurred_at' => now(),
        ]);

        SecurityEvent::create([
            'ip_address' => '192.0.2.20',
            'attack_type' => 'scanner_probe',
            'severity' => 'critical',
            'target_url' => '/wp-login.php',
            'http_method' => 'GET',
            'payload_snippet' => '/wp-login.php',
            'action_taken' => 'blocked_request',
            'occurred_at' => now(),
        ]);

        // Regular user cannot access /admin/security
        $this->actingAs($this->regularUser)
            ->get(route('admin.security.index'))
            ->assertStatus(403);

        // Super Admin views attack instances, targets, and clicks "Block All Attacker IPs"
        $this->actingAs($this->superAdmin)
            ->get(route('admin.security.index'))
            ->assertOk()
            ->assertSee('Real-Time Attack Monitor')
            ->assertSee('192.0.2.10')
            ->assertSee('192.0.2.20')
            ->assertSee('/wp-login.php')
            ->assertSee('/login');

        $this->actingAs($this->superAdmin)
            ->post(route('admin.security.block-all-attackers'))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertTrue(BlockedIp::isIpBlocked('192.0.2.10'));
        $this->assertTrue(BlockedIp::isIpBlocked('192.0.2.20'));

        // Blocked attacker IPs are now rejected at firewall
        $this->withServerVariables(['REMOTE_ADDR' => '192.0.2.20'])
            ->get(route('home'))
            ->assertStatus(403);

        // Super Admin can also unblock and export CSV (restore admin client IP cleanly)
        $entry = BlockedIp::where('ip_address', '192.0.2.10')->firstOrFail();
        $this->withServerVariables(['REMOTE_ADDR' => '127.0.0.1'])
            ->actingAs($this->superAdmin)
            ->patch(route('admin.security.ips.toggle', $entry))
            ->assertRedirect();

        $this->assertFalse(BlockedIp::isIpBlocked('192.0.2.10'));

        $csv = $this->actingAs($this->superAdmin)->get(route('admin.security.export'));
        $csv->assertOk();
        $this->assertStringContainsString('/wp-login.php', $csv->streamedContent());
    }
}
