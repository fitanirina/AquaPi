<?php

namespace Tests\Feature;

use App\Models\Activite;
use App\Models\Bassin;
use App\Models\Campagne;
use App\Models\Espece;
use App\Models\Exploitation;
use App\Models\Intrant;
use App\Models\LotPoisson;
use App\Models\MouvementStock;
use App\Models\OperationFinanciere;
use App\Models\Recolte;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CampaignPerformanceTest extends TestCase
{
    use RefreshDatabase;

    public function test_campaign_detail_aggregates_production_survival_feed_and_margin()
    {
        $farm = Exploitation::factory()->create();
        $manager = User::factory()->create(['exploitation_id' => $farm->id, 'role' => 'responsable']);
        $basin = Bassin::create(['exploitation_id' => $farm->id, 'nom' => 'Bassin KPI', 'type' => 'etang', 'statut' => 'occupe']);
        $species = Espece::create(['nom' => 'Tilapia KPI', 'actif' => true]);
        $campaign = Campagne::create([
            'bassin_id' => $basin->id, 'espece_id' => $species->id, 'nom' => 'Cycle KPI',
            'date_debut' => now()->subDays(60)->toDateString(), 'statut' => 'en_cours', 'objectif_production_kg' => 8,
        ]);
        $lot = LotPoisson::create([
            'campagne_id' => $campaign->id, 'date_empoissonnement' => now()->subDays(60)->toDateString(),
            'quantite_initiale' => 100, 'quantite_actuelle' => 80, 'poids_moyen_initial_g' => 20,
            'poids_moyen_actuel_g' => 100, 'statut' => 'en_elevage',
        ]);
        Activite::create([
            'exploitation_id' => $farm->id, 'bassin_id' => $basin->id, 'campagne_id' => $campaign->id,
            'lot_poisson_id' => $lot->id, 'utilisateur_id' => $manager->id, 'type_activite' => 'mortalite',
            'date_activite' => now()->subDays(10), 'nombre_morts' => 10,
        ]);
        Recolte::create([
            'lot_poisson_id' => $lot->id, 'utilisateur_id' => $manager->id, 'date_recolte' => now()->subDays(5),
            'nombre_poissons' => 10, 'poids_total_kg' => 4, 'poids_moyen_g' => 400, 'prix_total' => 100000,
        ]);
        $feed = Intrant::create([
            'exploitation_id' => $farm->id, 'nom' => 'Aliment KPI', 'categorie' => 'aliment', 'unite' => 'kg',
            'quantite_stock' => 20, 'stock_minimum' => 2, 'actif' => true,
        ]);
        MouvementStock::create([
            'intrant_id' => $feed->id, 'utilisateur_id' => $manager->id, 'campagne_id' => $campaign->id,
            'type_mouvement' => 'sortie', 'quantite' => 5, 'date_mouvement' => now()->subDays(7),
        ]);
        foreach ([['depense', 30000], ['recette', 100000]] as $operation) {
            OperationFinanciere::create([
                'exploitation_id' => $farm->id, 'campagne_id' => $campaign->id, 'utilisateur_id' => $manager->id,
                'type_operation' => $operation[0], 'categorie' => 'test', 'libelle' => 'Opération KPI',
                'montant' => $operation[1], 'date_operation' => now()->toDateString(),
            ]);
        }

        Intrant::create([
            'exploitation_id' => $farm->id, 'nom' => 'Stock faible KPI', 'categorie' => 'consommable', 'unite' => 'sac',
            'quantite_stock' => 1, 'stock_minimum' => 3, 'actif' => true,
        ]);

        $this->actingAs($manager)->get(route('operations.campagnes.show', $campaign))
            ->assertOk()
            ->assertSee(route('operations.activites.create', ['campagne_id' => $campaign->id]))
            ->assertSee(route('operations.stocks.mouvements.create', ['campagne_id' => $campaign->id]))
            ->assertSee(route('operations.recoltes.create', ['lot_poisson_id' => $lot->id]))
            ->assertSee(route('operations.finances.create', ['campagne_id' => $campaign->id]))
            ->assertViewHas('metrics', function ($metrics) {
                return $metrics['harvested_kg'] === 4.0
                    && $metrics['harvested_fish'] === 10
                    && $metrics['mortality_count'] === 10
                    && $metrics['survival_rate'] === 90.0
                    && $metrics['feed_kg'] === 5.0
                    && $metrics['income'] === 100000.0
                    && $metrics['expenses'] === 30000.0
                    && $metrics['margin'] === 70000.0
                    && $metrics['goal_rate'] === 50.0;
            });
        $this->get(route('operations.activites.create', ['campagne_id' => $campaign->id]))
            ->assertOk()->assertViewHas('selectedCampaignId', $campaign->id);
        $this->get(route('operations.stocks.mouvements.create', ['campagne_id' => $campaign->id]))
            ->assertOk()->assertViewHas('selectedCampaignId', (string) $campaign->id);
        $this->get(route('operations.recoltes.create', ['lot_poisson_id' => $lot->id]))
            ->assertOk()->assertViewHas('selectedLotId', (string) $lot->id);
        $this->get(route('operations.finances.create', ['campagne_id' => $campaign->id]))
            ->assertOk()->assertViewHas('selectedCampaignId', (string) $campaign->id);
        \Illuminate\Support\Facades\Cache::forget('aquapi:dashboard:'.$farm->id);
        $this->get(route('dashboard'))->assertOk()->assertViewHas('stats', function ($stats) {
            return count($stats['campaign_performance']) === 1
                && $stats['survival_rate'] === 90.0
                && $stats['mortality_count'] === 10
                && $stats['campaign_performance'][0]['harvested_kg'] === 4.0
                && $stats['critical_stock_items']->contains('nom', 'Stock faible KPI');
        });
        $this->get(route('operations.campagnes.print'))->assertOk()->assertSee('Enregistrer en PDF');
        $this->get(route('operations.campagnes.export'))->assertOk()->assertHeader('content-type', 'text/csv; charset=UTF-8');
    }

    public function test_activity_list_can_be_filtered_by_campaign_and_keeps_tenant_scope()
    {
        $farm = Exploitation::factory()->create();
        $manager = User::factory()->create(['exploitation_id' => $farm->id, 'role' => 'responsable']);
        $basin = Bassin::create(['exploitation_id' => $farm->id, 'nom' => 'Bassin filtre', 'type' => 'etang', 'statut' => 'occupe']);
        $species = Espece::create(['nom' => 'Espèce filtre', 'actif' => true]);
        $campaignA = Campagne::create(['bassin_id' => $basin->id, 'espece_id' => $species->id, 'nom' => 'Campagne filtre A', 'date_debut' => now()->toDateString(), 'statut' => 'en_cours']);
        $campaignB = Campagne::create(['bassin_id' => $basin->id, 'espece_id' => $species->id, 'nom' => 'Campagne filtre B', 'date_debut' => now()->toDateString(), 'statut' => 'prevue']);
        foreach ([[$campaignA, 'Activité visible ciblée'], [$campaignB, 'Activité à exclure']] as $row) {
            Activite::create([
                'exploitation_id' => $farm->id, 'bassin_id' => $basin->id, 'campagne_id' => $row[0]->id,
                'utilisateur_id' => $manager->id, 'type_activite' => 'entretien', 'date_activite' => now(), 'description' => $row[1],
            ]);
        }

        $this->actingAs($manager)->get(route('operations.activites', ['campagne_id' => $campaignA->id]))
            ->assertOk()->assertSee('Activité visible ciblée')->assertDontSee('Activité à exclure');
    }

    public function test_campaign_detail_is_forbidden_across_exploitations()
    {
        $farmA = Exploitation::factory()->create();
        $farmB = Exploitation::factory()->create();
        $manager = User::factory()->create(['exploitation_id' => $farmA->id, 'role' => 'responsable']);
        $basin = Bassin::create(['exploitation_id' => $farmB->id, 'nom' => 'Autre bassin KPI', 'type' => 'etang', 'statut' => 'occupe']);
        $species = Espece::create(['nom' => 'Tilapia autre KPI', 'actif' => true]);
        $campaign = Campagne::create([
            'bassin_id' => $basin->id, 'espece_id' => $species->id, 'nom' => 'Cycle autre KPI',
            'date_debut' => now()->toDateString(), 'statut' => 'en_cours',
        ]);

        $this->actingAs($manager)->get(route('operations.campagnes.show', $campaign))->assertForbidden();
    }
}
