<?php

namespace Tests\Feature;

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

        $download = $this->actingAs($this->superAdmin)
            ->get(route('admin.node.report'));

        $download->assertOk();
        $download->assertHeader('content-type', 'text/plain; charset=UTF-8');

        $content = $download->getContent();
        $this->assertStringContainsString('KISII TV LINUX CLOUD SERVER & 10,000 CONCURRENT LOAD CAPACITY REPORT', $content);
        $this->assertStringContainsString('10,000 simultaneous connections', $content);
        $this->assertStringContainsString('CPU Hardware', $content);
        $this->assertStringNotContainsString('SOD heartbeat', $content);
    }

    public function test_shareable_server_console_authenticates_with_server_ip_and_pin_and_blocks_bad_attempts(): void
    {
        $service = app(ServerCapacityService::class);
        $report = $service->gatherReport();
        $serverIp = (string) $report['host']['server_ip'];
        $this->assertSame('198.244.209.74', $serverIp);

        $password = $service->ensureConsolePassword();
        $this->assertSame('8b~HphG57R0]', $password);

        // /node always shows the 2-step SSH host/ip -> password prompt before unlock
        $this->get(route('node.show'))
            ->assertOk()
            ->assertSee('ssh host/ip:')
            ->assertSee("'s password:", false)
            ->assertDontSee('kisiitvLinuxCmdShell');

        $this->getJson(route('node.telemetry'))
            ->assertStatus(401);

        // Wrong IP is rejected & logged by brute-force shield
        $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.61'])
            ->post(route('node.authenticate'), [
                'host_ip' => '127.0.0.1',
                'password' => $password,
            ])
            ->assertRedirect()
            ->assertSessionHas('error');

        // Wrong password is rejected & logged by brute-force shield
        $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.61'])
            ->post(route('node.authenticate'), [
                'host_ip' => '198.244.209.74',
                'password' => 'wrong-password-123',
            ])
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertDatabaseHas('security_events', [
            'ip_address' => '198.51.100.61',
            'attack_type' => 'brute_force',
        ]);

        // Valid Server IP (198.244.209.74) + password (8b~HphG57R0]) unlocks full standalone CMD shell
        $this->withServerVariables(['REMOTE_ADDR' => '127.0.0.1'])
            ->post(route('node.authenticate'), [
                'host_ip' => '198.244.209.74',
                'password' => '8b~HphG57R0]',
            ])
            ->assertRedirect(route('node.show'));

        $this->get(route('node.show'))
            ->assertOk()
            ->assertSee('kisiitvLinuxCmdShell')
            ->assertDontSee('Live Stream Studio')
            ->assertDontSee('[rotate pass]');

        $this->getJson(route('node.telemetry'))
            ->assertOk()
            ->assertJsonPath('host.server_ip', '198.244.209.74');

        // Logout closes session
        $this->post(route('node.logout'))
            ->assertRedirect(route('node.show'));

        $this->getJson(route('node.telemetry'))
            ->assertStatus(401);

        // Admin can rotate share password cleanly
        $this->actingAs($this->superAdmin)
            ->post(route('admin.node.rotate-pin'))
            ->assertRedirect(route('admin.node.index'))
            ->assertSessionHas('pin_rotated');

        $this->assertNotSame($password, $service->ensureConsolePassword());
    }
}
