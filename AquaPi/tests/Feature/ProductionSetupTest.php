<?php

namespace Tests\Feature;

use App\Models\Bassin;
use App\Models\Campagne;
use App\Models\Espece;
use App\Models\Exploitation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductionSetupTest extends TestCase
{
    use RefreshDatabase;

    public function test_responsable_can_create_a_basin_attached_to_their_exploitation()
    {
        $farm = Exploitation::factory()->create();
        $manager = User::factory()->create(['exploitation_id' => $farm->id, 'role' => 'responsable']);

        $this->actingAs($manager)->post(route('operations.bassins.store'), [
            'nom' => 'Bassin test B1',
            'type' => 'etang',
            'volume_m3' => 80,
            'capacite_max' => 1000,
            'statut' => 'disponible',
        ])->assertRedirect(route('operations.bassins'));

        $this->assertDatabaseHas('bassins', [
            'exploitation_id' => $farm->id,
            'nom' => 'Bassin test B1',
        ]);
    }

    public function test_technician_cannot_create_a_basin()
    {
        $farm = Exploitation::factory()->create();
        $technician = User::factory()->create(['exploitation_id' => $farm->id, 'role' => 'technicien']);

        $this->actingAs($technician)->post(route('operations.bassins.store'), [
            'nom' => 'Bassin interdit',
            'type' => 'etang',
            'statut' => 'disponible',
        ])->assertForbidden();

        $this->assertDatabaseMissing('bassins', ['nom' => 'Bassin interdit']);
    }

    public function test_a_basin_cannot_have_two_active_campaigns()
    {
        $farm = Exploitation::factory()->create();
        $manager = User::factory()->create(['exploitation_id' => $farm->id, 'role' => 'responsable']);
        $basin = Bassin::create([
            'exploitation_id' => $farm->id,
            'nom' => 'Bassin cycle',
            'type' => 'etang',
            'statut' => 'occupe',
        ]);
        $species = Espece::create(['nom' => 'Tilapia tests', 'actif' => true]);
        Campagne::create([
            'bassin_id' => $basin->id,
            'espece_id' => $species->id,
            'nom' => 'Cycle actif existant',
            'date_debut' => now()->subDay()->toDateString(),
            'statut' => 'en_cours',
        ]);

        $this->actingAs($manager)->from(route('operations.campagnes.create'))
            ->post(route('operations.campagnes.store'), [
                'bassin_id' => $basin->id,
                'espece_id' => $species->id,
                'nom' => 'Deuxième cycle actif',
                'date_debut' => now()->toDateString(),
                'statut' => 'en_cours',
            ])->assertRedirect(route('operations.campagnes.create'))
            ->assertSessionHasErrors('bassin_id');

        $this->assertDatabaseMissing('campagnes', ['nom' => 'Deuxième cycle actif']);
    }
}
