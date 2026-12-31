<?php

namespace Tests\Feature;

use App\Models\BlockedIp;
use App\Models\Donation;
use App\Models\Event;
use App\Models\EventTicketOrder;
use App\Models\EventTicketType;
use App\Models\LiveStream;
use App\Models\PaymentGateway;
use App\Models\Role;
use App\Models\SecurityEvent;
use App\Models\StreamAccessPass;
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
            ->assertSee('Attack Instances')
            ->assertSee('Export CSV')
            ->assertDontSee('Real-Time Attack Monitor')
            ->assertDontSee('Auto-Ban WAF Active')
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

    public function test_rate_limit_abuse_automatically_bans_repeat_offending_ip(): void
    {
        $attackerIp = '203.0.113.77';

        // api-lookup allows 15 requests per minute; 16th & 17th trigger 429 + auto-ban at 2 violations
        for ($i = 1; $i <= 15; $i++) {
            $this->withServerVariables(['REMOTE_ADDR' => $attackerIp])
                ->getJson('/events/lookup-attendee?phone=0712345678')
                ->assertOk();
        }

        $this->withServerVariables(['REMOTE_ADDR' => $attackerIp])
            ->getJson('/events/lookup-attendee?phone=0712345678')
            ->assertStatus(429);

        $this->withServerVariables(['REMOTE_ADDR' => $attackerIp])
            ->getJson('/events/lookup-attendee?phone=0712345678')
            ->assertStatus(429);

        $this->assertDatabaseHas('security_events', [
            'ip_address' => $attackerIp,
            'attack_type' => 'rate_limit_abuse',
            'action_taken' => 'blocked_and_ip_banned',
        ]);
        $this->assertTrue(BlockedIp::isIpBlocked($attackerIp));

        // Subsequent request from the abusive IP is stopped at the firewall with 403
        $this->withServerVariables(['REMOTE_ADDR' => $attackerIp])
            ->get(route('home'))
            ->assertStatus(403);

        // Clean IP remains unaffected
        $this->withServerVariables(['REMOTE_ADDR' => '127.0.0.1'])
            ->get(route('home'))
            ->assertOk();
    }

    public function test_manual_payment_complete_bypass_on_live_gateway_is_blocked_and_bans_ip(): void
    {
        config()->set([
            'services.mpesa_checkout.consumer_key' => 'test-key',
            'services.mpesa_checkout.consumer_secret' => 'test-secret',
            'services.mpesa_checkout.shortcode' => '174379',
            'services.mpesa_checkout.passkey' => 'test-passkey',
        ]);

        $event = Event::create([
            'title' => 'Hardened Event',
            'slug' => 'hardened-event',
            'venue' => 'Kisii Stadium',
            'city' => 'Kisii',
            'starts_at' => now()->addDays(4),
            'currency' => 'KES',
            'is_published' => true,
        ]);

        $ticketType = EventTicketType::create([
            'event_id' => $event->id,
            'name' => 'VIP',
            'price' => 1000,
            'is_active' => true,
        ]);

        $order = EventTicketOrder::create([
            'event_id' => $event->id,
            'event_ticket_type_id' => $ticketType->id,
            'order_reference' => 'ORD-HARDEN-001',
            'buyer_name' => 'Bypass Attacker',
            'buyer_phone' => '+254712345678',
            'quantity' => 1,
            'unit_price' => 1000,
            'total_amount' => 1000,
            'currency' => 'KES',
            'gateway_code' => 'mpesa',
            'status' => 'pending',
        ]);

        $attackerIp = '203.0.113.88';

        $this->withServerVariables(['REMOTE_ADDR' => $attackerIp])
            ->post(route('events.checkout.complete', $order->order_reference))
            ->assertStatus(403);

        $this->assertSame('pending', $order->fresh()->status);
        $this->assertDatabaseHas('security_events', [
            'ip_address' => $attackerIp,
            'attack_type' => 'payment_tampering',
            'action_taken' => 'blocked_and_ip_banned',
        ]);
        $this->assertTrue(BlockedIp::isIpBlocked($attackerIp));

        $stream = LiveStream::create([
            'title' => 'Hardened SOD Stream',
            'slug' => 'hardened-sod-stream',
            'platform' => 'twitch',
            'stream_url' => 'https://www.twitch.tv/kisiitv_channel',
            'status' => 'live',
            'is_active' => true,
            'is_sod' => true,
            'sod_price' => 300,
            'sod_currency' => 'KES',
        ]);

        $pass = StreamAccessPass::create([
            'live_stream_id' => $stream->id,
            'order_reference' => 'SOD-HARDEN-001',
            'access_token' => 'SOD-ACCESS-HARDEN-001',
            'buyer_name' => 'SOD Bypass Attacker',
            'buyer_phone' => '+254712345678',
            'amount' => 300,
            'currency' => 'KES',
            'gateway_code' => 'mpesa',
            'status' => 'pending',
        ]);

        $attackerIp2 = '203.0.113.89';
        $this->withServerVariables(['REMOTE_ADDR' => $attackerIp2])
            ->post(route('sod.complete', $pass->order_reference))
            ->assertStatus(403);

        $this->assertSame('pending', $pass->fresh()->status);
        $this->assertTrue(BlockedIp::isIpBlocked($attackerIp2));

        $this->withServerVariables(['REMOTE_ADDR' => '127.0.0.1']);
    }

    public function test_forged_paystack_webhook_signature_is_rejected_and_auto_bans_attacker_ip(): void
    {
        PaymentGateway::updateOrCreate(
            ['code' => 'paystack'],
            [
                'name' => 'Paystack',
                'provider_label' => 'Paystack',
                'is_active' => true,
                'is_test_mode' => false,
                'secret_key' => 'sk_live_kisiitv_secret_key',
                'currency' => 'KES',
                'display_order' => 1,
            ]
        );

        $donation = Donation::create([
            'transaction_reference' => 'DON-TEST-SEC-01',
            'donor_name' => 'Test Donor',
            'donor_email' => 'donor@example.com',
            'amount' => 500,
            'currency' => 'KES',
            'gateway_code' => 'paystack',
            'status' => 'pending',
        ]);

        $attackerIp = '198.51.100.91';
        $this->withServerVariables(['REMOTE_ADDR' => $attackerIp])
            ->postJson(route('donations.webhook', 'paystack'), [
                'event' => 'charge.success',
                'data' => ['reference' => 'DON-TEST-SEC-01'],
            ], [
                'x-paystack-signature' => 'forged-hmac-signature',
            ])
            ->assertStatus(401);

        $this->assertSame('pending', $donation->fresh()->status);
        $this->assertDatabaseHas('security_events', [
            'ip_address' => $attackerIp,
            'attack_type' => 'webhook_forgery',
            'action_taken' => 'blocked_and_ip_banned',
        ]);
        $this->assertTrue(BlockedIp::isIpBlocked($attackerIp));

        $this->withServerVariables(['REMOTE_ADDR' => '127.0.0.1']);
    }

    public function test_public_lookup_protects_pii_email_and_validates_inputs(): void
    {
        User::factory()->create([
            'name' => 'PII Protected User',
            'email' => 'private.person@example.com',
            'phone' => '+254712345678',
            'is_active' => true,
        ]);

        // Unauthenticated lookup returns attendee name for checkout convenience, but NEVER leaks email PII
        $this->getJson('/events/lookup-attendee?phone=0712345678')
            ->assertOk()
            ->assertJson([
                'found' => true,
                'name' => 'PII Protected User',
                'email' => '',
            ]);

        // Malformed phone triggers strict 422 validation error
        $this->getJson('/events/lookup-attendee?phone=abc')
            ->assertStatus(422)
            ->assertJsonValidationErrors('phone');
    }

    public function test_firewall_runs_after_trust_proxies_and_admin_can_unban_all_ips(): void
    {
        $adminRole = Role::firstOrCreate(['slug' => 'super-admin'], ['name' => 'Super Admin']);
        $superAdmin = User::factory()->create(['is_active' => true]);
        $superAdmin->roles()->sync([$adminRole->id]);

        BlockedIp::ban('198.51.100.55', 'Blocked attacker', 'auto', 'high');

        // Proxied request from banned X-Forwarded-For IP is blocked cleanly without blocking clean proxy visitors
        $this->withServerVariables(['REMOTE_ADDR' => '172.16.0.10'])
            ->withHeaders(['X-Forwarded-For' => '198.51.100.55'])
            ->get(route('home'))
            ->assertStatus(403);

        $this->withServerVariables(['REMOTE_ADDR' => '172.16.0.10'])
            ->withHeaders(['X-Forwarded-For' => '198.51.100.56'])
            ->get(route('home'))
            ->assertOk();

        // Admin Unban All IPs clears active firewall bans and cache immediately
        $this->actingAs($superAdmin)
            ->delete(route('admin.security.unban-all'))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertFalse(BlockedIp::isIpBlocked('198.51.100.55'));

        $this->withServerVariables(['REMOTE_ADDR' => '172.16.0.10'])
            ->withHeaders(['X-Forwarded-For' => '198.51.100.55'])
            ->get(route('home'))
            ->assertOk();
    }

    public function test_high_volume_sod_and_payment_requests_are_never_rate_limited_or_banned_unless_attack(): void
    {
        PaymentGateway::ensureDefaultsExist();
        PaymentGateway::where('code', 'payhero')->update([
            'is_active' => true,
            'is_test_mode' => true,
        ]);

        $stream = LiveStream::create([
            'title' => 'Concert SOD Stream',
            'slug' => 'concert-sod-stream',
            'platform' => 'twitch',
            'stream_url' => 'https://www.twitch.tv/kisiitv_channel',
            'status' => 'live',
            'is_active' => true,
            'is_sod' => true,
            'sod_price' => 300,
            'sod_currency' => 'KES',
        ]);

        $sharedCgnatIp = '41.90.195.223';

        // Simulate 40 SOD checkout submissions + 10 STK retries from the same shared mobile CGNAT IP
        for ($i = 1; $i <= 40; $i++) {
            $response = $this->withServerVariables(['REMOTE_ADDR' => $sharedCgnatIp])
                ->post(route('sod.purchase', $stream->slug), [
                    'gateway_code' => 'payhero',
                    'buyer_phone' => '0712345678',
                ]);

            $this->assertNotSame(429, $response->getStatusCode());
            $this->assertNotSame(403, $response->getStatusCode());
        }

        for ($i = 1; $i <= 10; $i++) {
            $this->withServerVariables(['REMOTE_ADDR' => $sharedCgnatIp])
                ->postJson(route('sod.stk-push', 'KTV-SOD-NOOP'), ['phone' => '0712345678'])
                ->assertStatus(404);
        }

        $this->assertFalse(BlockedIp::isIpBlocked($sharedCgnatIp));

        // Actual attack payload on the SOD purchase route MUST still be blocked and IP-banned
        $this->withServerVariables(['REMOTE_ADDR' => $sharedCgnatIp])
            ->post(route('sod.purchase', $stream->slug), [
                'gateway_code' => 'payhero',
                'buyer_phone' => '0712345678',
                'buyer_name' => "' UNION SELECT * FROM users --",
            ])
            ->assertStatus(403);

        $this->assertTrue(BlockedIp::isIpBlocked($sharedCgnatIp));
    }
}
