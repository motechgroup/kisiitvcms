<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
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
        $this->get(route('admin.server-capacity.index'))
            ->assertRedirect(route('login'));

        $this->actingAs($this->regularUser)
            ->get(route('admin.server-capacity.index'))
            ->assertStatus(403);

        $this->actingAs($this->regularUser)
            ->getJson(route('admin.server-capacity.telemetry'))
            ->assertStatus(403);
    }

    public function test_admin_can_view_interactive_linux_terminal_with_10k_concurrent_specs_and_no_fake_streams(): void
    {
        $response = $this->actingAs($this->superAdmin)
            ->get(route('admin.server-capacity.index'));

        $response->assertOk()
            ->assertSee('Linux Cloud Interactive Shell')
            ->assertSee('10,000 Concurrent Load Capacity')
            ->assertSee('10,000 Concurrent Load Bandwidth Budget')
            ->assertSee('kisiitvLinuxTerminal')
            ->assertSee('loadtest 10000')
            ->assertSee('lscpu')
            ->assertSee('free -h')
            ->assertSee('PHP '.PHP_VERSION)
            ->assertDontSee('paid passes')
            ->assertDontSee('active_viewers_5m')
            ->assertDontSee('360p Mobile Saver');
    }

    public function test_admin_can_query_live_terminal_telemetry_json_and_download_10k_report(): void
    {
        $telemetry = $this->actingAs($this->superAdmin)
            ->getJson(route('admin.server-capacity.telemetry'));

        $telemetry->assertOk()
            ->assertJsonPath('capacity_model.target_concurrent_load', 10000)
            ->assertJsonStructure([
                'generated_at_eat',
                'host' => ['hostname', 'os', 'server_ip', 'kernel', 'arch'],
                'compute' => ['cpu_model', 'load_1m', 'uptime'],
                'memory' => ['php_memory_limit', 'php_current_mb'],
                'storage' => ['total_gb', 'free_gb', 'used_gb'],
                'runtime' => ['php_version', 'laravel_version', 'db_driver', 'db_latency_ms'],
                'security' => ['blocked_ips', 'attacks_24h'],
                'capacity_model' => ['target_concurrent_load', 'peak_edge_egress_gbps', 'tiers'],
            ]);

        $download = $this->actingAs($this->superAdmin)
            ->get(route('admin.server-capacity.report'));

        $download->assertOk();
        $download->assertHeader('content-type', 'text/plain; charset=UTF-8');

        $content = $download->getContent();
        $this->assertStringContainsString('KISII TV LINUX CLOUD SERVER & 10,000 CONCURRENT LOAD CAPACITY REPORT', $content);
        $this->assertStringContainsString('10,000 simultaneous connections', $content);
        $this->assertStringContainsString('CPU Hardware', $content);
        $this->assertStringNotContainsString('SOD heartbeat', $content);
    }
}
