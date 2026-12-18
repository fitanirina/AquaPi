<?php

namespace App\Services;

use App\Models\Campagne;

class CampaignPerformanceService
{
    public function forCampaign(Campagne $campaign)
    {
        $campaign->loadMissing([
            'bassin', 'espece', 'lotPoisson.recoltes', 'lotPoisson.activites',
            'mouvementsStock.intrant', 'operationsFinancieres',
        ]);
        return $this->metrics($campaign);
    }

    public function forExploitation($exploitationId)
    {
        $campaigns = Campagne::with([
            'bassin', 'espece', 'lotPoisson.recoltes', 'lotPoisson.activites',
            'mouvementsStock.intrant', 'operationsFinancieres',
        ])->whereHas('bassin', function ($query) use ($exploitationId) {
            $query->where('exploitation_id', $exploitationId);
        })->get();

        return $campaigns->map(function (Campagne $campaign) {
            return $this->metrics($campaign);
        });
    }

    private function metrics(Campagne $campaign)
    {
        $lot = $campaign->lotPoisson;
        $harvests = $lot ? $lot->recoltes : collect();
        $activities = $lot ? $lot->activites : collect();
        $harvestedFish = (int) $harvests->sum('nombre_poissons');
        $harvestedKg = (float) $harvests->sum('poids_total_kg');
        $deaths = (int) $activities->where('type_activite', 'mortalite')->sum('nombre_morts');
        $initial = $lot ? (int) $lot->quantite_initiale : 0;
        $survivalRate = $initial > 0 ? max(0, round((($initial - $deaths) / $initial) * 100, 1)) : null;
        $feedKg = $campaign->mouvementsStock->filter(function ($movement) {
            $intrant = $movement->intrant;
            return $movement->type_mouvement === 'sortie' && $intrant
                && $intrant->categorie === 'aliment' && strtolower($intrant->unite) === 'kg';
        })->sum('quantite');
        $expenses = (float) $campaign->operationsFinancieres->where('type_operation', 'depense')->sum('montant');
        $income = (float) $campaign->operationsFinancieres->where('type_operation', 'recette')->sum('montant');
        $billedValue = (float) $campaign->operationsFinancieres->where('type_operation', 'valorisation_facturee')->sum('montant');
        $goal = $campaign->objectif_production_kg !== null ? (float) $campaign->objectif_production_kg : null;

        return [
            'campaign' => $campaign,
            'initial_fish' => $initial,
            'current_fish' => $lot ? (int) $lot->quantite_actuelle : null,
            'harvested_fish' => $harvestedFish,
            'mortality_count' => $deaths,
            'survival_rate' => $survivalRate,
            'harvested_kg' => round($harvestedKg, 2),
            'feed_kg' => round((float) $feedKg, 3),
            'income' => $income,
            'billed_value' => $billedValue,
            'expenses' => $expenses,
            'margin' => $income - $expenses,
            'production_goal_kg' => $goal,
            'goal_rate' => $goal && $goal > 0 ? round(($harvestedKg / $goal) * 100, 1) : null,
            'has_lot' => (bool) $lot,
        ];
    }
}
