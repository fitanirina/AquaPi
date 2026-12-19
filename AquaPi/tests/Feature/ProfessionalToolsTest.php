<?php

namespace Tests\Feature;

use App\Models\Bassin;
use App\Models\Exploitation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class ProfessionalToolsTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_update_profile_and_rotate_password()
    {
        $farm = Exploitation::factory()->create();
        $user = User::factory()->create(['exploitation_id' => $farm->id, 'role' => 'responsable', 'password' => bcrypt('Current-Pass-2026')]);

        $this->actingAs($user)->put(route('profile.update'), [
            'first_name' => 'Tiana', 'name' => 'Rakoto', 'email' => $user->email,
        ])->assertRedirect()->assertSessionHas('status');
        $this->put(route('profile.password'), [
            'current_password' => 'Current-Pass-2026', 'password' => 'New-Password-Phrase-2026',
            'password_confirmation' => 'New-Password-Phrase-2026',
        ])->assertRedirect()->assertSessionHas('status');
        $this->assertTrue(Hash::check('New-Password-Phrase-2026', $user->fresh()->password));
    }

    public function test_notifications_are_private_and_can_be_marked_read()
    {
        $farm = Exploitation::factory()->create();
        $user = User::factory()->create(['exploitation_id' => $farm->id, 'role' => 'technicien']);
        $other = User::factory()->create(['exploitation_id' => $farm->id]);
        $notification = $user->notifications()->create([
            'id' => (string) Str::uuid(), 'type' => 'test',
            'data' => ['type' => 'stock_critique', 'message' => 'Stock bas test'],
        ]);
        $otherNotification = $other->notifications()->create([
            'id' => (string) Str::uuid(), 'type' => 'test', 'data' => ['message' => 'Privé'],
        ]);

        $this->actingAs($user)->get(route('notifications.index'))->assertOk()->assertSee('Stock bas test')->assertDontSee('Privé');
        $this->post(route('notifications.read', $notification->id))->assertRedirect();
        $this->assertNotNull($notification->fresh()->read_at);
        $this->post(route('notifications.read', $otherNotification->id))->assertNotFound();
    }

    public function test_global_search_is_tenant_scoped_and_writes_are_audited_read_only()
    {
        $farm = Exploitation::factory()->create();
        $otherFarm = Exploitation::factory()->create();
        $user = User::factory()->create(['exploitation_id' => $farm->id, 'role' => 'responsable']);
        $basin = Bassin::create(['exploitation_id' => $farm->id, 'nom' => 'Bassin Recherche Aqua', 'type' => 'etang', 'statut' => 'disponible']);
        $otherBasin = Bassin::create(['exploitation_id' => $otherFarm->id, 'nom' => 'Bassin Recherche Secret', 'type' => 'etang', 'statut' => 'disponible']);

        $this->actingAs($user)->get(route('operations.search', ['q' => 'Recherche']))
            ->assertOk()->assertSee('Bassin Recherche Aqua')->assertDontSee('Bassin Recherche Secret');
        $this->post(route('operations.users.store'), [
            'name' => 'Journalisé', 'email' => 'audited@farm.test', 'role' => 'technicien',
            'password' => 'Temporary-Password-2026', 'password_confirmation' => 'Temporary-Password-2026',
        ])->assertRedirect();
        $this->get(route('audit.index'))->assertOk()->assertSee('Utilisateur d’exploitation créé')->assertSee($user->email);
        $this->assertDatabaseHas('audit_logs', ['user_id' => $user->id, 'exploitation_id' => $farm->id, 'method' => 'POST']);
    }
}
