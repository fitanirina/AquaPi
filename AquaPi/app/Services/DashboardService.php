<?php

namespace App\Services;

use App\Models\Activite;
use App\Models\Alerte;
use App\Models\Bassin;
use App\Models\Campagne;
use App\Models\Exploitation;
use App\Models\Intrant;
use App\Models\LotPoisson;
use App\Models\OperationFinanciere;
use App\Models\PlatformSetting;
use Illuminate\Support\Facades\Cache;

class DashboardService
{
    private $campaignPerformanceService;

    public function __construct(CampaignPerformanceService $campaignPerformanceService)
    {
        $this->campaignPerformanceService = $campaignPerformanceService;
    }

    public function forExploitation(Exploitation $exploitation)
    {
        $ttl = (int) PlatformSetting::valueFor('dashboard_cache_seconds', 60);
        $resolver = function () use ($exploitation) {
            $campaigns = Campagne::whereHas('bassin', function ($query) use ($exploitation) {
                $query->where('exploitation_id', $exploitation->id);
            });
            $activeCampaigns = (clone $campaigns)->where('statut', 'en_cours')->count();
            $basinCount = Bassin::where('exploitation_id', $exploitation->id)->count();
            $occupiedBasinCount = Bassin::where('exploitation_id', $exploitation->id)->where('statut', 'occupe')->count();
            $availableBasinCount = Bassin::where('exploitation_id', $exploitation->id)->where('statut', 'disponible')->count();
            $maintenanceBasinCount = Bassin::where('exploitation_id', $exploitation->id)->where('statut', 'maintenance')->count();

            $lots = LotPoisson::whereHas('campagne.bassin', function ($query) use ($exploitation) {
                $query->where('exploitation_id', $exploitation->id);
            })->get(['quantite_initiale', 'quantite_actuelle', 'poids_moyen_actuel_g']);

            $fishCount = (int) $lots->sum('quantite_actuelle');
            $biomassKg = $lots->sum(function ($lot) {
                return ((int) $lot->quantite_actuelle * (float) $lot->poids_moyen_actuel_g) / 1000;
            });
            $initialCount = (int) $lots->sum('quantite_initiale');
            $mortalityCount = (int) Activite::where('type_activite', 'mortalite')
                ->whereHas('lotPoisson.campagne.bassin', function ($query) use ($exploitation) {
                    $query->where('exploitation_id', $exploitation->id);
                })->sum('nombre_morts');
            // Les poissons récoltés ne doivent pas être assimilés à des pertes de survie.
            $survivalRate = $initialCount > 0
                ? round((max(0, $initialCount - $mortalityCount) / $initialCount) * 100, 1)
                : null;

            $activeAlerts = Alerte::where('exploitation_id', $exploitation->id)->active()->count();
            $criticalAlerts = Alerte::where('exploitation_id', $exploitation->id)->active()->critical()->count();
            $criticalStocks = Intrant::where('exploitation_id', $exploitation->id)->atOrBelowMinimum()->count();

            $expenses = OperationFinanciere::where('exploitation_id', $exploitation->id)
                ->where('type_operation', 'depense')->sum('montant');
            $income = OperationFinanciere::where('exploitation_id', $exploitation->id)
                ->where('type_operation', 'recette')->sum('montant');
            $billedValue = OperationFinanciere::where('exploitation_id', $exploitation->id)
                ->where('type_operation', 'valorisation_facturee')->sum('montant');

            $campaignPerformance = $this->campaignPerformanceService->forExploitation($exploitation->id)
                ->sortByDesc('harvested_kg')->take(5)->values()->map(function ($row) {
                    $campaign = $row['campaign'];
                    return [
                        'id' => $campaign->id,
                        'name' => $campaign->nom,
                        'basin' => optional($campaign->bassin)->nom,
                        'species' => optional($campaign->espece)->nom,
                        'status' => $campaign->statut,
                        'harvested_kg' => $row['harvested_kg'],
                        'goal_rate' => $row['goal_rate'],
                        'margin' => $row['margin'],
                        'has_lot' => $row['has_lot'],
                    ];
                });
            $criticalStockItems = Intrant::where('exploitation_id', $exploitation->id)
                ->atOrBelowMinimum()
                ->orderBy('quantite_stock')->limit(5)
                ->get(['id', 'nom', 'quantite_stock', 'stock_minimum', 'unite']);

            $recommendations = [];
            if ($activeAlerts > 0) {
                $recommendations[] = 'Des alertes de qualité de l’eau sont actives. Vérifiez les mesures et leur évolution avant toute intervention.';
            }
            if ($criticalStocks > 0) {
                $recommendations[] = 'Au moins un intrant est au niveau ou sous son seuil minimum; planifiez son réapprovisionnement.';
            }
            if ($survivalRate > 0 && $survivalRate < 85) {
                $recommendations[] = 'Le taux de survie calculé est inférieur à 85 %. Contrôlez les mortalités et les relevés; cet indicateur dépend de la qualité des saisies.';
            }
            if (empty($recommendations)) {
                $recommendations[] = 'Aucun risque prioritaire n’est identifié dans les données enregistrées. Cela ne garantit pas l’absence de problème sur le terrain.';
            }

            $basinOverview = Bassin::where('exploitation_id', $exploitation->id)
                ->orderBy('nom')->get(['id', 'nom', 'statut', 'map_x', 'map_y']);

            return [
                'basin_overview' => $basinOverview,
                'basin_count' => $basinCount,
                'occupied_basin_count' => $occupiedBasinCount,
                'available_basin_count' => $availableBasinCount,
                'maintenance_basin_count' => $maintenanceBasinCount,
                'active_campaigns' => $activeCampaigns,
                'fish_count' => $fishCount,
                'biomass_kg' => round($biomassKg, 2),
                'survival_rate' => $survivalRate,
                'mortality_count' => $mortalityCount,
                'active_alerts' => $activeAlerts,
                'critical_alerts' => $criticalAlerts,
                'critical_stocks' => $criticalStocks,
                'expenses' => (float) $expenses,
                'income' => (float) $income,
                'billed_value' => (float) $billedValue,
                'margin' => (float) $income - (float) $expenses,
                'recent_activities' => Activite::with(['bassin', 'utilisateur'])
                    ->where('exploitation_id', $exploitation->id)
                    ->latest('date_activite')->limit(6)->get(),
                'campaign_performance' => $campaignPerformance,
                'critical_stock_items' => $criticalStockItems,
                'recommendations' => $recommendations,
            ];
        };

        return $ttl > 0
            ? Cache::remember('aquapi:dashboard:'.$exploitation->id, $ttl, $resolver)
            : $resolver();
    }

    public function forget($exploitationId)
    {
        Cache::forget('aquapi:dashboard:'.$exploitationId);
    }
}
