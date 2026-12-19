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

class ActivitiesAndHarvestTest extends TestCase
{
    use RefreshDatabase;

    private function makeActiveLot($role = 'technicien', $capacity = 1000)
    {
        $farm = Exploitation::factory()->create();
        $user = User::factory()->create(['exploitation_id' => $farm->id, 'role' => $role]);
        $basin = Bassin::create([
            'exploitation_id' => $farm->id,
            'nom' => 'Bassin opérations',
            'type' => 'etang',
            'capacite_max' => $capacity,
            'statut' => 'occupe',
        ]);
        $species = Espece::create(['nom' => 'Tilapia opérations '.$user->id, 'actif' => true]);
        $campaign = Campagne::create([
            'bassin_id' => $basin->id,
            'espece_id' => $species->id,
            'nom' => 'Campagne opérations',
            'date_debut' => now()->subDay()->toDateString(),
            'statut' => 'en_cours',
        ]);
        $lot = LotPoisson::create([
            'campagne_id' => $campaign->id,
            'date_empoissonnement' => now()->subDay()->toDateString(),
            'quantite_initiale' => 100,
            'quantite_actuelle' => 100,
            'statut' => 'en_elevage',
        ]);

        return [$user, $basin, $campaign, $lot];
    }

    public function test_technician_can_record_mortality_and_lot_balance_is_reduced()
    {
        list($user, $basin, $campaign, $lot) = $this->makeActiveLot();

        $this->actingAs($user)->post(route('operations.activites.store'), [
            'type_activite' => 'mortalite',
            'bassin_id' => $basin->id,
            'campagne_id' => $campaign->id,
            'lot_poisson_id' => $lot->id,
            'date_activite' => now()->toDateTimeString(),
            'nombre_morts' => 12,
            'description' => 'Contrôle quotidien',
        ])->assertRedirect(route('operations.activites'));

        $this->assertDatabaseHas('lots_poissons', ['id' => $lot->id, 'quantite_actuelle' => 88]);
        $this->assertDatabaseHas('activites', ['lot_poisson_id' => $lot->id, 'type_activite' => 'mortalite', 'nombre_morts' => 12]);
    }

    public function test_responsable_can_record_partial_harvest_and_income_atomically()
    {
        list($user, $basin, $campaign, $lot) = $this->makeActiveLot('responsable');

        $this->actingAs($user)->post(route('operations.recoltes.store'), [
            'lot_poisson_id' => $lot->id,
            'date_recolte' => now()->toDateTimeString(),
            'nombre_poissons' => 20,
            'poids_total_kg' => 2.4,
            'prix_total' => 240000,
            'observations' => 'Échantillon commercial.',
        ])->assertRedirect(route('operations.recoltes'));

        $this->assertDatabaseHas('lots_poissons', ['id' => $lot->id, 'quantite_actuelle' => 80]);
        $this->assertDatabaseHas('recoltes', ['lot_poisson_id' => $lot->id, 'nombre_poissons' => 20]);
        $this->assertDatabaseHas('operations_financieres', [
            'exploitation_id' => $user->exploitation_id,
            'type_operation' => 'recette',
            'montant' => 240000,
        ]);
    }

    public function test_harvest_cannot_exceed_current_fish_count()
    {
        list($user, $basin, $campaign, $lot) = $this->makeActiveLot('responsable');

        $this->actingAs($user)->from(route('operations.recoltes.create'))->post(route('operations.recoltes.store'), [
            'lot_poisson_id' => $lot->id,
            'date_recolte' => now()->toDateTimeString(),
            'nombre_poissons' => 101,
            'poids_total_kg' => 10,
        ])->assertRedirect(route('operations.recoltes.create'))->assertSessionHasErrors('nombre_poissons');

        $this->assertDatabaseHas('lots_poissons', ['id' => $lot->id, 'quantite_actuelle' => 100]);
        $this->assertDatabaseMissing('recoltes', ['lot_poisson_id' => $lot->id]);
    }
}
