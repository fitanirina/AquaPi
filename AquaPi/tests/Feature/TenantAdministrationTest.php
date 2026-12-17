<?php

namespace Tests\Feature;

use App\Models\Exploitation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class TenantAdministrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_global_admin_can_create_and_deactivate_an_exploitation()
    {
        $admin = User::factory()->create(['exploitation_id' => null, 'role' => 'admin']);
        $this->actingAs($admin)->post(route('platform.exploitations.store'), [
            'nom' => 'Ferme Analamanga', 'type_exploitation' => 'Pisciculture', 'superficie_ha' => 1.25,
            'responsable' => 'Miora R.', 'telephone' => '+261 34 00 000 00',
        ])->assertRedirect(route('platform.exploitations'));

        $farm = Exploitation::where('nom', 'Ferme Analamanga')->firstOrFail();
        $this->assertSame('MGA', $farm->devise);
        $this->assertSame('active', $farm->statut);
        $this->assertSame('Pisciculture', $farm->type_exploitation);
        $this->assertSame('1.25', $farm->superficie_ha);

        $this->patch(route('platform.exploitations.status', $farm), ['statut' => 'inactive'])
            ->assertRedirect();
        $this->assertDatabaseHas('exploitations', ['id' => $farm->id, 'statut' => 'inactive']);
        $this->put(route('platform.exploitations.update', $farm), [
            'nom' => 'Ferme Analamanga rénovée', 'type_exploitation' => 'Pisciculture', 'capacite_m3' => 250,
            'responsable' => 'Miora R.', 'adresse' => 'Antananarivo',
        ])->assertRedirect(route('platform.exploitations'));
        $this->assertDatabaseHas('exploitations', ['id' => $farm->id, 'nom' => 'Ferme Analamanga rénovée', 'capacite_m3' => 250]);
    }

    public function test_global_admin_can_create_tenant_accounts_without_assigning_themself_to_a_farm()
    {
        $admin = User::factory()->create(['exploitation_id' => null, 'role' => 'admin']);
        $farm = Exploitation::factory()->create();

        $this->actingAs($admin)->post(route('platform.exploitation.users.store', $farm), [
            'first_name' => 'Hery', 'name' => 'Rakoto', 'email' => 'hery@ferme.test',
            'role' => 'responsable', 'password' => 'Temporary-123', 'password_confirmation' => 'Temporary-123',
        ])->assertRedirect(route('platform.exploitation.users', $farm));

        $user = User::where('email', 'hery@ferme.test')->firstOrFail();
        $this->assertSame($farm->id, $user->exploitation_id);
        $this->assertTrue(Hash::check('Temporary-123', $user->password));
        $this->assertNull($admin->fresh()->exploitation_id);
    }

    public function test_responsable_can_create_only_technicians_in_own_farm()
    {
        $farm = Exploitation::factory()->create();
        $otherFarm = Exploitation::factory()->create();
        $manager = User::factory()->create(['exploitation_id' => $farm->id, 'role' => 'responsable']);

        $this->actingAs($manager)->post(route('operations.users.store'), [
            'name' => 'Technicien', 'email' => 'tech@farm.test', 'role' => 'technicien',
            'password' => 'Temporary-123', 'password_confirmation' => 'Temporary-123',
        ])->assertRedirect(route('operations.users'));
        $this->assertDatabaseHas('users', ['email' => 'tech@farm.test', 'exploitation_id' => $farm->id, 'role' => 'technicien']);

        $this->get(route('platform.exploitation.users', $otherFarm))->assertForbidden();
        $this->post(route('operations.users.store'), [
            'name' => 'Escalade', 'email' => 'admin-attempt@farm.test', 'role' => 'responsable',
            'password' => 'Temporary-123', 'password_confirmation' => 'Temporary-123',
        ])->assertSessionHasErrors('role');
    }

    public function test_platform_admin_cannot_disable_the_last_active_responsable()
    {
        $admin = User::factory()->create(['exploitation_id' => null, 'role' => 'admin']);
        $farm = Exploitation::factory()->create();
        $manager = User::factory()->create(['exploitation_id' => $farm->id, 'role' => 'responsable']);

        $this->actingAs($admin)->patch(route('platform.exploitation.users.status', [$farm, $manager]), ['status' => 'inactive'])
            ->assertSessionHasErrors('status');
        $this->assertDatabaseHas('users', ['id' => $manager->id, 'status' => 'active']);
    }

    public function test_user_of_inactive_exploitation_cannot_access_operational_pages()
    {
        $farm = Exploitation::factory()->create(['statut' => 'inactive']);
        $user = User::factory()->create(['exploitation_id' => $farm->id, 'role' => 'responsable']);

        $this->actingAs($user)->get(route('dashboard'))->assertForbidden();
    }
}
