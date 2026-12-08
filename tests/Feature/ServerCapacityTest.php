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
    }

    public function test_admin_can_view_server_specs_15k_capacity_cloud_and_terminal_outputs(): void
    {
        $response = $this->actingAs($this->superAdmin)
            ->get(route('admin.server-capacity.index'));

        $response->assertOk()
            ->assertSee('Kisii TV Streaming Cloud')
            ->assertSee('15,000')
            ->assertSee('Interactive Streaming Concurrency')
            ->assertSee('Cloud Streaming Topology')
            ->assertSee('Live Server Spec Sheet')
            ->assertSee('kisiitv-cloud status --verify-capacity=15000')
            ->assertSee('360p Mobile Saver')
            ->assertSee('1080p Studio Full HD')
            ->assertSee('PHP '.PHP_VERSION);
    }

    public function test_admin_can_download_full_server_capacity_text_report(): void
    {
        $download = $this->actingAs($this->superAdmin)
            ->get(route('admin.server-capacity.report'));

        $download->assertOk();
        $download->assertHeader('content-type', 'text/plain; charset=UTF-8');

        $content = $download->getContent();
        $this->assertStringContainsString('KISII TV CLOUD INFRASTRUCTURE & 15K STREAMING CAPACITY REPORT', $content);
        $this->assertStringContainsString('15,000 concurrent devices', $content);
        $this->assertStringContainsString('TOTAL EDGE DELIVERY', $content);
        $this->assertStringContainsString('CPU Architecture', $content);
    }
}
