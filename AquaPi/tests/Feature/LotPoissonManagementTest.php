<?php

namespace Tests\Feature;

use App\Models\Bassin;
use App\Models\Campagne;
use App\Models\Espece;
use App\Models\Exploitation;
use App\Models\LotPoisson;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LotPoissonManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_responsable_can_create_one_lot_for_an_active_campaign()
    {
        $farm = Exploitation::factory()->create();
        $manager = User::factory()->create(['exploitation_id' => $farm->id, 'role' => 'responsable']);
        $basin = Bassin::create([
            'exploitation_id' => $farm->id,
            'nom' => 'Bassin lot',
            'type' => 'etang',
            'capacite_max' => 1000,
            'statut' => 'occupe',
        ]);
        $species = Espece::create(['nom' => 'Carpe tests', 'actif' => true]);
        $campaign = Campagne::create([
            'bassin_id' => $basin->id,
            'espece_id' => $species->id,
            'nom' => 'Campagne lot test',
            'date_debut' => now()->subDay()->toDateString(),
            'statut' => 'en_cours',
        ]);

        $this->actingAs($manager)->post(route('operations.lots.store'), [
            'campagne_id' => $campaign->id,
            'date_empoissonnement' => now()->toDateString(),
            'quantite_initiale' => 800,
            'poids_moyen_initial_g' => 12.5,
        ])->assertRedirect(route('operations.campagnes'));

        $this->assertDatabaseHas('lots_poissons', [
            'campagne_id' => $campaign->id,
            'quantite_initiale' => 800,
            'quantite_actuelle' => 800,
        ]);
    }

    public function test_lot_cannot_exceed_basin_capacity()
    {
        $farm = Exploitation::factory()->create();
        $manager = User::factory()->create(['exploitation_id' => $farm->id, 'role' => 'responsable']);
        $basin = Bassin::create([
            'exploitation_id' => $farm->id,
            'nom' => 'Bassin capacité',
            'type' => 'etang',
            'capacite_max' => 100,
            'statut' => 'occupe',
        ]);
        $species = Espece::create(['nom' => 'Tilapia capacité', 'actif' => true]);
        $campaign = Campagne::create([
            'bassin_id' => $basin->id,
            'espece_id' => $species->id,
            'nom' => 'Campagne capacité',
            'date_debut' => now()->subDay()->toDateString(),
            'statut' => 'en_cours',
        ]);

        $this->actingAs($manager)->from(route('operations.lots.create'))
            ->post(route('operations.lots.store'), [
                'campagne_id' => $campaign->id,
                'date_empoissonnement' => now()->toDateString(),
                'quantite_initiale' => 101,
            ])->assertRedirect(route('operations.lots.create'))
            ->assertSessionHasErrors('quantite_initiale');

        $this->assertDatabaseMissing('lots_poissons', ['campagne_id' => $campaign->id]);
    }
}
