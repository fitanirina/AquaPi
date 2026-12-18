<?php

namespace Tests\Feature;

use App\Models\Exploitation;
use App\Models\User;
use App\Models\PlatformSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PlatformAdministrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_platform_admin_can_open_overview_exploitation_and_global_user_directory()
    {
        $admin = User::factory()->create(['exploitation_id' => null, 'role' => 'admin']);
        $farm = Exploitation::factory()->create(['nom' => 'Ferme test platform']);
        User::factory()->create(['exploitation_id' => $farm->id, 'name' => 'Rasoanaivo', 'first_name' => 'Mamy', 'email' => 'mamy@platform.test']);

        $this->actingAs($admin)->get('/')
            ->assertRedirect(route('platform.dashboard'));
        $this->get(route('platform.dashboard'))
            ->assertOk()->assertSee('Vue d’ensemble')->assertSee('Ferme test platform');
        $this->get(route('platform.exploitations', ['q' => 'Ferme test platform']))
            ->assertOk()->assertSee('Total exploitations')->assertSee('Ferme test platform');
        $this->get(route('platform.users', ['q' => 'mamy']))
            ->assertOk()->assertSee('Annuaire des utilisateurs')->assertSee('mamy@platform.test')->assertSee('Ferme test platform');
    }

    public function test_platform_admin_login_is_redirected_to_platform_overview()
    {
        $admin = User::factory()->create([
            'exploitation_id' => null, 'role' => 'admin', 'email' => 'admin-platform@aquapi.test',
            'password' => bcrypt('Secret-12345'),
        ]);

        $this->post(route('login.submit'), ['email' => $admin->email, 'password' => 'Secret-12345'])
            ->assertRedirect(route('platform.dashboard'));
    }

    public function test_missing_settings_migration_uses_safe_dashboard_defaults()
    {
        Schema::shouldReceive('hasTable')->once()->with('platform_settings')->andReturn(false);
        $this->assertSame(60, PlatformSetting::valueFor('dashboard_cache_seconds', 60));
    }

    public function test_platform_admin_can_configure_dashboard_and_sensor_alert_thresholds()
    {
        $admin = User::factory()->create(['exploitation_id' => null, 'role' => 'admin']);
        $this->actingAs($admin)->put(route('platform.settings.save'), [
            'offline_sensor_minutes' => 25, 'dashboard_cache_seconds' => 0,
        ])->assertRedirect()->assertSessionHas('status');

        $this->get(route('platform.settings'))->assertOk()->assertSee('value="25"', false)->assertSee('value="0"', false);
        $this->get(route('platform.system'))->assertOk()->assertSee('Files & système', false);
    }

    public function test_tenant_responsable_cannot_access_platform_admin_pages()
    {
        $manager = User::factory()->create(['role' => 'responsable']);
        $this->actingAs($manager)->get(route('platform.dashboard'))->assertForbidden();
    }
}
