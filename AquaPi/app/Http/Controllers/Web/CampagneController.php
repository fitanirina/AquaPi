<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\Web\CampagneRequest;
use App\Models\Bassin;
use App\Models\Campagne;
use App\Models\Espece;
use App\Services\CampagneService;
use App\Services\CampaignPerformanceService;
use Illuminate\Http\Request;

class CampagneController extends Controller
{
    public function create()
    {
        $this->authorize('create', Campagne::class);

        return $this->form(new Campagne(), auth()->user()->exploitation_id);
    }

    public function store(CampagneRequest $request, CampagneService $service)
    {
        $service->create($request->user(), $request->validated());

        return redirect()->route('operations.campagnes')->with('status', 'La campagne a été créée.');
    }

    public function show(Request $request, Campagne $campagne, CampaignPerformanceService $performanceService)
    {
        $this->authorize('view', $campagne);
        $metrics = $performanceService->forCampaign($campagne);
        $activities = $campagne->activites()->with('utilisateur')->orderByDesc('date_activite')->limit(10)->get();
        $harvests = $campagne->lotPoisson
            ? $campagne->lotPoisson->recoltes()->with('utilisateur')->orderByDesc('date_recolte')->limit(10)->get()
            : collect();
        $sort = $request->validate(['classement' => ['nullable', 'in:production,marge,survie']]);
        $sortKey = ['production' => 'harvested_kg', 'marge' => 'margin', 'survie' => 'survival_rate'][$sort['classement'] ?? 'production'];
        $comparison = $performanceService->forExploitation(auth()->user()->exploitation_id)
            ->sortByDesc($sortKey)->take(8)->values();
        return view('operations.campaign-show', compact('campagne', 'metrics', 'activities', 'harvests', 'comparison'));
    }

    public function exportCsv(CampaignPerformanceService $performanceService)
    {
        $rows = $performanceService->forExploitation(auth()->user()->exploitation_id);
        return response()->streamDownload(function () use ($rows) {
            $output = fopen('php://output', 'w');
            fwrite($output, "\xEF\xBB\xBF");
            fputcsv($output, ['Campagne', 'Bassin', 'Espèce', 'Statut', 'Effectif initial', 'Mortalités', 'Survie estimée (%)', 'Poissons récoltés', 'Récolte (kg)', 'Aliment (kg)', 'Recettes (MGA)', 'Dépenses (MGA)', 'Marge (MGA)', 'Objectif (kg)', 'Objectif atteint (%)'], ';');
            foreach ($rows as $row) {
                $campaign = $row['campaign'];
                $cells = [$campaign->nom, optional($campaign->bassin)->nom, optional($campaign->espece)->nom, $campaign->statut,
                    $row['initial_fish'], $row['mortality_count'], $row['survival_rate'], $row['harvested_fish'], $row['harvested_kg'],
                    $row['feed_kg'], $row['income'], $row['expenses'], $row['margin'], $row['production_goal_kg'], $row['goal_rate']];
                fputcsv($output, array_map(function ($value) {
                    $value = (string) ($value === null ? '' : $value);
                    return preg_match('/^[-=+@]/', $value) ? "'".$value : $value;
                }, $cells), ';');
            }
            fclose($output);
        }, 'aquapi-campagnes.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function printReport(CampaignPerformanceService $performanceService)
    {
        $rows = $performanceService->forExploitation(auth()->user()->exploitation_id);
        return view('exports.campaigns-print', ['rows' => $rows, 'exploitation' => auth()->user()->exploitation]);
    }

    public function edit(Campagne $campagne)
    {
        $this->authorize('update', $campagne);

        return $this->form($campagne, auth()->user()->exploitation_id);
    }

    public function update(CampagneRequest $request, Campagne $campagne, CampagneService $service)
    {
        $service->update($request->user(), $campagne, $request->validated());

        return redirect()->route('operations.campagnes')->with('status', 'La campagne a été mise à jour.');
    }

    private function form(Campagne $campagne, $exploitationId)
    {
        $bassins = Bassin::where('exploitation_id', $exploitationId)->orderBy('nom')->get();
        $especes = Espece::where('actif', true)->orderBy('nom')->get();

        return view('operations.campagne-form', compact('campagne', 'bassins', 'especes'));
    }
}
