<?php

namespace Tests\Feature;

use App\Models\Activite;
use App\Models\Bassin;
use App\Models\Campagne;
use App\Models\Espece;
use App\Models\Exploitation;
use App\Models\LotPoisson;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AquaPredictTest extends TestCase
{
    use RefreshDatabase;

    public function test_insufficient_growth_and_feed_history_is_reported_without_invented_forecasts()
    {
        $farm = Exploitation::factory()->create();
        $manager = User::factory()->create(['exploitation_id' => $farm->id, 'role' => 'responsable']);
        $basin = Bassin::create(['exploitation_id' => $farm->id, 'nom' => 'Bassin sans historique', 'type' => 'etang', 'statut' => 'occupe']);
        $species = Espece::create(['nom' => 'Espèce sans pesée', 'actif' => true]);
        $campaign = Campagne::create(['bassin_id' => $basin->id, 'espece_id' => $species->id, 'nom' => 'Campagne à données insuffisantes', 'date_debut' => now()->toDateString(), 'statut' => 'en_cours']);
        LotPoisson::create(['campagne_id' => $campaign->id, 'date_empoissonnement' => now()->toDateString(), 'quantite_initiale' => 50, 'quantite_actuelle' => 50, 'poids_moyen_initial_g' => 50, 'poids_moyen_actuel_g' => 50, 'statut' => 'en_elevage']);

        $this->actingAs($manager)->get(route('operations.predict'))->assertOk()
            ->assertSee('Insuffisant · 2 pesées espacées nécessaires')
            ->assertViewHas('forecasts', function ($forecasts) {
                return $forecasts->count() === 1
                    && $forecasts->first()['growth_g_day'] === null
                    && $forecasts->first()['projected_biomass_30d'] === null
                    && $forecasts->first()['feed_30d_kg'] === null
                    && $forecasts->first()['confidence'] === 'insuffisante';
            });
    }

    public function test_predictions_use_recorded_weighings_and_feeding_and_remain_tenant_scoped()
    {
        $farm = Exploitation::factory()->create();
        $otherFarm = Exploitation::factory()->create();
        $manager = User::factory()->create(['exploitation_id' => $farm->id, 'role' => 'responsable']);
        $basin = Bassin::create(['exploitation_id' => $farm->id, 'nom' => 'Bassin projection', 'type' => 'etang', 'statut' => 'occupe']);
        $species = Espece::create(['nom' => 'Tilapia projection', 'actif' => true]);
        $campaign = Campagne::create(['bassin_id' => $basin->id, 'espece_id' => $species->id, 'nom' => 'Cycle projection', 'date_debut' => now()->subDays(20)->toDateString(), 'statut' => 'en_cours']);
        $lot = LotPoisson::create(['campagne_id' => $campaign->id, 'date_empoissonnement' => now()->subDays(20)->toDateString(), 'quantite_initiale' => 120, 'quantite_actuelle' => 100, 'poids_moyen_initial_g' => 80, 'poids_moyen_actuel_g' => 150, 'statut' => 'en_elevage']);
        foreach ([[10, 100], [2, 150]] as $sample) {
            Activite::create([
                'exploitation_id' => $farm->id, 'bassin_id' => $basin->id, 'campagne_id' => $campaign->id,
                'lot_poisson_id' => $lot->id, 'utilisateur_id' => $manager->id, 'type_activite' => 'pesee',
                'date_activite' => now()->subDays($sample[0]), 'poids_moyen_g' => $sample[1], 'nombre_poissons_mesures' => 10,
            ]);
        }
        foreach ([[12, 5], [7, 4], [1, 5]] as $feeding) {
            Activite::create([
                'exploitation_id' => $farm->id, 'bassin_id' => $basin->id, 'campagne_id' => $campaign->id,
                'lot_poisson_id' => $lot->id, 'utilisateur_id' => $manager->id, 'type_activite' => 'alimentation',
                'date_activite' => now()->subDays($feeding[0]), 'quantite_aliment_kg' => $feeding[1],
            ]);
        }

        $foreignBasin = Bassin::create(['exploitation_id' => $otherFarm->id, 'nom' => 'Bassin privé projection', 'type' => 'etang', 'statut' => 'occupe']);
        $foreignSpecies = Espece::create(['nom' => 'Espèce privée projection', 'actif' => true]);
        Campagne::create(['bassin_id' => $foreignBasin->id, 'espece_id' => $foreignSpecies->id, 'nom' => 'Cycle privé', 'date_debut' => now()->toDateString(), 'statut' => 'en_cours']);

        $this->actingAs($manager)->get(route('operations.predict'))->assertOk()->assertSee('AquaPredict')->assertSee('Cycle projection')->assertDontSee('Cycle privé')
            ->assertViewHas('forecasts', function ($forecasts) {
                $projection = $forecasts->first();
                return $forecasts->count() === 1
                    && $projection['current_fish'] === 100
                    && round($projection['growth_g_day'], 2) === 6.25
                    && round($projection['projected_weight_30d'], 1) === 337.5
                    && round($projection['projected_biomass_30d'], 1) === 33.8
                    && round($projection['feed_30d_kg'], 1) === 30.0
                    && $projection['feed_days'] === 3
                    && $projection['feed_span_days'] === 11
                    && $projection['confidence'] === 'faible';
            });
    }
}
