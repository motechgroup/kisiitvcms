<?php

namespace Tests\Feature;

use App\Models\NodeActivityLog;
use App\Models\NodeAllowedIp;
use App\Models\Role;
use App\Models\User;
use App\Services\ServerCapacityService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ServerCapacityTest extends TestCase
{
    use RefreshDatabase;

    protected User $superAdmin;

    protected User $regularUser;

    protected function setUp(): void
    {
        parent::setUp();

        $adminRole = Role::firstOrCreate(
            ['slug' => 'super-admin'],
            ['name' => 'Super Admin']
        );

        $this->superAdmin = User::factory()->create(['is_active' => true]);
        $this->superAdmin->roles()->syncWithoutDetaching([$adminRole->id]);

        $this->regularUser = User::factory()->create(['is_active' => true]);
    }

    public function test_non_admin_cannot_access_server_capacity_console(): void
    {
        $this->get(route('admin.node.index'))
            ->assertRedirect(route('login'));

        $this->actingAs($this->regularUser)
            ->get(route('admin.node.index'))
            ->assertStatus(403);

        $this->actingAs($this->regularUser)
            ->getJson(route('admin.node.telemetry'))
            ->assertStatus(403);
    }

    public function test_admin_can_view_pure_standalone_cmd_terminal_without_side_menu_or_white_cards(): void
    {
        $response = $this->actingAs($this->superAdmin)
            ->get(route('admin.node.index'));

        $response->assertOk()
            ->assertSee('kisiitvLinuxCmdShell')
            ->assertSee('[0:bash*]')
            ->assertSee('[watch: off]')
            ->assertSee('lscpu')
            ->assertSee('free -h')
            ->assertSee('df -h')
            ->assertSee('systemctl status')
            ->assertSee('[export .txt]')
            ->assertDontSee("this.appendEntry('neofetch'", false)
            ->assertDontSee("this.appendEntry('capacity'", false)
            ->assertDontSee('32 vCPU | 128 GiB RAM')
            ->assertDontSee('Type any server command')
            ->assertDontSee('Live Stream Studio')
            ->assertDontSee('Newsroom Staff &amp; Users', false)
            ->assertDontSee('10,000 Concurrent Load Bandwidth Budget')
            ->assertDontSee('paid passes');
    }

    public function test_admin_can_query_live_dynamic_spec_telemetry_json_and_download_10k_report(): void
    {
        $telemetry = $this->actingAs($this->superAdmin)
            ->getJson(route('admin.node.telemetry'));

        $telemetry->assertOk()
            ->assertJsonPath('capacity_model.target_concurrent_load', 10000)
            ->assertJsonPath('compute.cpu_cores', 32)
            ->assertJsonPath('compute.cpu_model', 'AMD EPYC 9355P (AMD Turin 32 Cores · 3.55 GHz / 4.20 GHz Boost)')
            ->assertJsonPath('memory.total_gb', 128)
            ->assertJsonPath('storage.total_gb', 2000)
            ->assertJsonPath('runtime.web_engine', 'Nginx')
            ->assertJsonStructure([
                'generated_at_eat',
                'host' => ['hostname', 'os', 'server_ip', 'kernel', 'arch'],
                'compute' => ['cpu_model', 'load_1m', 'uptime'],
                'memory' => ['php_memory_limit', 'php_current_mb'],
                'storage' => ['total_gb', 'free_gb', 'used_gb'],
                'runtime' => ['php_version', 'laravel_version', 'web_engine', 'db_driver', 'db_latency_ms', 'mysql_status', 'loaded_extensions'],
                'network',
                'security' => ['blocked_ips', 'attacks_24h'],
                'capacity_model' => [
                    'target_concurrent_load',
                    'effective_cores',
                    'effective_ram_gb',
                    'dynamic_origin_rps',
                    'estimated_max_concurrent_users',
                    'headroom_multiple',
                    'peak_edge_egress_gbps',
                    'tiers',
                ],
            ]);

        $emptyExport = $this->actingAs($this->superAdmin)
            ->get(route('admin.node.report'));

        $emptyExport->assertOk();
        $emptyExport->assertHeader('content-type', 'text/plain; charset=UTF-8');

        $emptyContent = $emptyExport->getContent();
        $this->assertStringContainsString('SERVER CONSOLE QUERIED SESSION REPORT', $emptyContent);
        $this->assertStringContainsString('No server queries have been executed in this session yet.', $emptyContent);
        $this->assertStringNotContainsString('10,000 simultaneous connections', $emptyContent);

        $queriedExport = $this->actingAs($this->superAdmin)
            ->post(route('admin.node.report'), [
                'entries' => [
                    [
                        'cmd' => 'sites',
                        'cwd' => '/var/www',
                        'ts' => '00:10:00',
                        'output' => 'kisiitv.co.ke  metricapolls.com  getembetv.co.ke  usap.co.ke',
                    ],
                ],
            ]);

        $queriedExport->assertOk();
        $queriedContent = $queriedExport->getContent();
        $this->assertStringContainsString('Queries Run   : 1', $queriedContent);
        $this->assertStringContainsString('/var/www# sites', $queriedContent);
        $this->assertStringContainsString('kisiitv.co.ke  metricapolls.com  getembetv.co.ke  usap.co.ke', $queriedContent);
        $this->assertStringNotContainsString('10,000 simultaneous connections', $queriedContent);
    }

    public function test_node_enforces_backend_ip_whitelist_then_root_username_and_password(): void
    {
        $service = app(ServerCapacityService::class);
        $report = $service->gatherReport();
        $this->assertSame('198.244.209.74', (string) $report['host']['server_ip']);

        $password = $service->ensureConsolePassword();
        $this->assertSame('8b~HphG57R0]', $password);

        $visitorIp = '198.51.100.77';

        // 1. Unwhitelisted IP is blocked at /node WITHOUT exposing server IP, port, hostname, or visitor IP
        $this->withServerVariables(['REMOTE_ADDR' => $visitorIp])
            ->get(route('node.show'))
            ->assertStatus(403)
            ->assertSee('Access denied: you are not authorized to access this server.')
            ->assertDontSee($visitorIp)
            ->assertDontSee('198.244.209.74')
            ->assertDontSee('port 22')
            ->assertDontSee('cloud-01.kisiitv.co.ke')
            ->assertDontSee('login as:');

        $this->withServerVariables(['REMOTE_ADDR' => $visitorIp])
            ->getJson(route('node.telemetry'))
            ->assertStatus(403);

        // 2. Main Admin Dashboard & Security Center show the Server Node IP Whitelist panel; Admin whitelists visitor IP
        $this->withServerVariables(['REMOTE_ADDR' => '127.0.0.1'])
            ->actingAs($this->superAdmin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Server Node (/node) IP Whitelist');

        $this->actingAs($this->superAdmin)
            ->get(route('admin.security.index'))
            ->assertOk()
            ->assertSee('Server Node (/node) IP Whitelist');

        $this->from(route('admin.dashboard'))
            ->actingAs($this->superAdmin)
            ->post(route('admin.node.ips.store'), [
                'ip_address' => $visitorIp,
                'label' => 'IT Engineer Laptop',
            ])
            ->assertRedirect(route('admin.dashboard'))
            ->assertSessionHas('success');

        $allowedIp = NodeAllowedIp::where('ip_address', $visitorIp)->firstOrFail();
        $this->assertTrue($allowedIp->is_active);

        // 3. Now backend confirms visitor IP and opens clean 2-step SSH entry point (still without exposing server IP)
        auth()->logout();
        $this->flushSession();

        $this->withServerVariables(['REMOTE_ADDR' => $visitorIp])
            ->get(route('node.show'))
            ->assertOk()
            ->assertSee('login as:')
            ->assertSee("@node's password:", false)
            ->assertDontSee('198.244.209.74')
            ->assertDontSee($visitorIp)
            ->assertDontSee('kisiitvLinuxCmdShell');

        // 4. Wrong username or wrong password is rejected & logged by brute-force shield
        $this->withServerVariables(['REMOTE_ADDR' => $visitorIp])
            ->post(route('node.authenticate'), [
                'username' => 'admin',
                'password' => $password,
            ])
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->withServerVariables(['REMOTE_ADDR' => $visitorIp])
            ->post(route('node.authenticate'), [
                'username' => 'root',
                'password' => 'wrong-password-123',
            ])
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertDatabaseHas('security_events', [
            'ip_address' => $visitorIp,
            'attack_type' => 'brute_force',
        ]);

        // 5. Valid username (root) + password (8b~HphG57R0]) unlocks full standalone CMD shell
        $this->withServerVariables(['REMOTE_ADDR' => $visitorIp])
            ->post(route('node.authenticate'), [
                'username' => 'root',
                'password' => '8b~HphG57R0]',
            ])
            ->assertRedirect(route('node.show'));

        $this->withServerVariables(['REMOTE_ADDR' => $visitorIp])
            ->get(route('node.show'))
            ->assertOk()
            ->assertSee('kisiitvLinuxCmdShell')
            ->assertDontSee('Live Stream Studio')
            ->assertDontSee('[rotate pass]');

        $this->withServerVariables(['REMOTE_ADDR' => $visitorIp])
            ->getJson(route('node.telemetry'))
            ->assertOk()
            ->assertJsonPath('host.server_ip', '198.244.209.74');

        // 6. Disabling visitor IP in backend immediately terminates their /node access
        $this->withServerVariables(['REMOTE_ADDR' => '127.0.0.1'])
            ->actingAs($this->superAdmin)
            ->from(route('admin.dashboard'))
            ->patch(route('admin.node.ips.toggle', $allowedIp))
            ->assertRedirect(route('admin.dashboard'));

        $this->assertFalse($allowedIp->fresh()->is_active);

        auth()->logout();
        $this->withServerVariables(['REMOTE_ADDR' => $visitorIp])
            ->get(route('node.show'))
            ->assertStatus(403);

        $this->withServerVariables(['REMOTE_ADDR' => $visitorIp])
            ->getJson(route('node.telemetry'))
            ->assertStatus(403);

        // Re-enable, test logout & admin delete/rotate password cleanly
        $allowedIp->refresh()->update(['is_active' => true]);
        $this->withServerVariables(['REMOTE_ADDR' => $visitorIp])
            ->post(route('node.logout'))
            ->assertRedirect(route('node.show'));

        $this->withServerVariables(['REMOTE_ADDR' => $visitorIp])
            ->getJson(route('node.telemetry'))
            ->assertStatus(401);

        $this->withServerVariables(['REMOTE_ADDR' => '127.0.0.1'])
            ->actingAs($this->superAdmin)
            ->from(route('admin.dashboard'))
            ->delete(route('admin.node.ips.destroy', $allowedIp))
            ->assertRedirect(route('admin.dashboard'));

        $this->assertDatabaseMissing('node_allowed_ips', ['id' => $allowedIp->id]);

        $this->actingAs($this->superAdmin)
            ->post(route('admin.node.rotate-pin'))
            ->assertRedirect(route('admin.node.index'))
            ->assertSessionHas('pin_rotated');

        $this->assertNotSame($password, $service->ensureConsolePassword());
    }

    public function test_node_user_activities_are_logged_and_visible_in_admin(): void
    {
        $visitorIp = '41.139.181.99';

        // 1. Unlisted visitor trying /node is logged once
        $this->withServerVariables(['REMOTE_ADDR' => $visitorIp])
            ->get(route('node.show'))
            ->assertStatus(403);

        $this->assertDatabaseHas('node_activity_logs', [
            'ip_address' => $visitorIp,
            'event_type' => 'blocked_unlisted_ip',
        ]);

        // 2. Admin whitelists visitor IP
        $this->actingAs($this->superAdmin)
            ->from(route('admin.dashboard'))
            ->post(route('admin.node.ips.store'), [
                'ip_address' => $visitorIp,
                'label' => 'Field Ops',
            ])
            ->assertRedirect(route('admin.dashboard'));

        auth()->logout();
        $this->flushSession();

        // 3. Whitelisted visitor opens /node gate, fails once, then logs in
        $this->withServerVariables(['REMOTE_ADDR' => $visitorIp])
            ->get(route('node.show'))
            ->assertOk();

        $this->assertDatabaseHas('node_activity_logs', [
            'ip_address' => $visitorIp,
            'event_type' => 'login_prompt_opened',
        ]);

        $this->withServerVariables(['REMOTE_ADDR' => $visitorIp])
            ->post(route('node.authenticate'), [
                'username' => 'root',
                'password' => 'wrong-pass',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('node_activity_logs', [
            'ip_address' => $visitorIp,
            'event_type' => 'login_failed',
            'command' => 'username: root',
        ]);

        $this->withServerVariables(['REMOTE_ADDR' => $visitorIp])
            ->post(route('node.authenticate'), [
                'username' => 'root',
                'password' => '8b~HphG57R0]',
            ])
            ->assertRedirect(route('node.show'));

        $this->assertDatabaseHas('node_activity_logs', [
            'ip_address' => $visitorIp,
            'event_type' => 'login_success',
            'client_label' => 'Field Ops',
        ]);

        // 4. Console includes populated hosted site directories, and commands (including denied probes & piped commands) are logged cleanly
        $this->withServerVariables(['REMOTE_ADDR' => $visitorIp])
            ->get(route('node.show'))
            ->assertOk()
            ->assertSee('serverFsCatalog')
            ->assertSee('kisiitv.co.ke')
            ->assertSee('metricapolls.com')
            ->assertSee('getembetv.co.ke')
            ->assertSee('usap.co.ke')
            ->assertSee('kmtvc.ac.ke')
            ->assertSee('nationalerttv.co.ke')
            ->assertSee('schoolpro.co.ke')
            ->assertSee('resipro.co.ke')
            ->assertSee('masomoflex.co.ke')
            ->assertSee('desiredgadgets.co.ke')
            ->assertSee('Permission not granted');

        $this->withServerVariables(['REMOTE_ADDR' => $visitorIp])
            ->postJson(route('node.telemetry'), [
                'command' => 'lscpu',
                'command_status' => 'ok',
            ])
            ->assertOk();

        $this->withServerVariables(['REMOTE_ADDR' => $visitorIp])
            ->postJson(route('node.telemetry'), [
                'command' => 'cat .env',
                'command_status' => 'denied',
            ])
            ->assertOk();

        $this->withServerVariables(['REMOTE_ADDR' => $visitorIp])
            ->postJson(route('node.telemetry'), [
                'command' => 'cat /etc/hosts | whoami',
                'command_status' => 'ok',
            ])
            ->assertOk();

        $nodeExport = $this->withServerVariables(['REMOTE_ADDR' => $visitorIp])
            ->post(route('node.report'), [
                'entries' => [
                    [
                        'cmd' => 'lscpu',
                        'cwd' => '/var/www',
                        'ts' => '00:12:00',
                        'output' => 'CPU(s): 32 vCPU cores',
                    ],
                    [
                        'cmd' => 'cat .env',
                        'cwd' => '/var/www/kisiitv.co.ke',
                        'ts' => '00:12:05',
                        'output' => 'cat: .env: Permission not granted',
                    ],
                ],
            ])
            ->assertOk();

        $nodeReportBody = $nodeExport->getContent();
        $this->assertStringContainsString('Queries Run   : 2', $nodeReportBody);
        $this->assertStringContainsString('CPU(s): 32 vCPU cores', $nodeReportBody);
        $this->assertStringContainsString('cat: .env: Permission not granted', $nodeReportBody);
        $this->assertStringNotContainsString('10,000 simultaneous connections', $nodeReportBody);

        $sessionReport = $this->withServerVariables(['REMOTE_ADDR' => $visitorIp])
            ->get(route('node.report'))
            ->assertOk();

        $this->assertStringContainsString('lscpu', $sessionReport->getContent());
        $this->assertStringContainsString('cat /etc/hosts | whoami', $sessionReport->getContent());
        $this->assertStringNotContainsString('10,000 simultaneous connections', $sessionReport->getContent());

        $this->withServerVariables(['REMOTE_ADDR' => $visitorIp])
            ->post(route('node.logout'))
            ->assertRedirect(route('node.show'));

        $this->assertDatabaseHas('node_activity_logs', [
            'ip_address' => $visitorIp,
            'event_type' => 'command',
            'command' => 'lscpu',
            'command_status' => 'ok',
        ]);
        $this->assertDatabaseHas('node_activity_logs', [
            'ip_address' => $visitorIp,
            'event_type' => 'command',
            'command' => 'cat .env',
            'command_status' => 'denied',
        ]);
        $this->assertDatabaseHas('node_activity_logs', [
            'ip_address' => $visitorIp,
            'event_type' => 'command',
            'command' => 'cat /etc/hosts | whoami',
        ]);
        $this->assertDatabaseHas('node_activity_logs', [
            'ip_address' => $visitorIp,
            'event_type' => 'report_export',
        ]);
        $this->assertDatabaseHas('node_activity_logs', [
            'ip_address' => $visitorIp,
            'event_type' => 'logout',
        ]);

        // 5. Admin dashboard, security center, and /admin/node display the visitor activity log & allow clearing
        $this->withServerVariables(['REMOTE_ADDR' => '127.0.0.1'])
            ->actingAs($this->superAdmin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('/node User Activity Log')
            ->assertSee('cat /etc/hosts | whoami')
            ->assertSee('Field Ops');

        $this->actingAs($this->superAdmin)
            ->get(route('admin.security.index'))
            ->assertOk()
            ->assertSee('cat /etc/hosts | whoami');

        $this->actingAs($this->superAdmin)
            ->get(route('admin.node.index'))
            ->assertOk()
            ->assertSee('lscpu')
            ->assertSee('Field Ops');

        $this->actingAs($this->superAdmin)
            ->from(route('admin.dashboard'))
            ->delete(route('admin.node.activities.clear'))
            ->assertRedirect(route('admin.dashboard'))
            ->assertSessionHas('success');

        $this->assertSame(0, NodeActivityLog::count());
    }
}
