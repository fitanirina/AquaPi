<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\Web\ActiviteRequest;
use App\Models\Activite;
use App\Models\Bassin;
use App\Models\Campagne;
use App\Models\LotPoisson;
use App\Services\ProductionService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ActiviteController extends Controller
{
    public function create()
    {
        $exploitationId = auth()->user()->exploitation_id;
        abort_unless($exploitationId, 403);
        $bassins = Bassin::where('exploitation_id', $exploitationId)->orderBy('nom')->get();
        $campaigns = Campagne::with('bassin')->where('statut', 'en_cours')
            ->whereHas('bassin', function ($query) use ($exploitationId) {
                $query->where('exploitation_id', $exploitationId);
            })->orderBy('nom')->get();
        $lots = LotPoisson::with('campagne.bassin')
            ->whereHas('campagne', function ($query) use ($exploitationId) {
                $query->where('statut', 'en_cours')->whereHas('bassin', function ($basinQuery) use ($exploitationId) {
                    $basinQuery->where('exploitation_id', $exploitationId);
                });
            })->get();
        $selectedCampaign = $campaigns->firstWhere('id', request('campagne_id'));
        $selectedCampaignId = $selectedCampaign ? $selectedCampaign->id : null;
        $selectedBasinId = $selectedCampaign ? $selectedCampaign->bassin_id : request('bassin_id');
        $selectedLot = $selectedCampaignId ? $lots->firstWhere('campagne_id', $selectedCampaignId) : null;
        $selectedLotId = $selectedLot ? $selectedLot->id : null;

        return view('operations.activite-form', compact('bassins', 'campaigns', 'lots', 'selectedCampaignId', 'selectedBasinId', 'selectedLotId'));
    }

    public function store(ActiviteRequest $request, ProductionService $productionService)
    {
        $data = $request->validated();
        $user = $request->user();
        $basin = Bassin::whereKey($data['bassin_id'])
            ->where('exploitation_id', $user->exploitation_id)->firstOrFail();
        $campaign = null;

        if (! empty($data['campagne_id'])) {
            $campaign = Campagne::with('bassin')->whereKey($data['campagne_id'])
                ->where('bassin_id', $basin->id)->firstOrFail();
        }

        if (in_array($data['type_activite'], ['mortalite', 'pesee'], true)) {
            if (! $campaign || $campaign->statut !== 'en_cours' || empty($data['lot_poisson_id'])) {
                throw ValidationException::withMessages(['campagne_id' => 'Une campagne en cours et son lot sont obligatoires pour un suivi de poissons.']);
            }
            $lot = LotPoisson::whereKey($data['lot_poisson_id'])
                ->where('campagne_id', $campaign->id)->firstOrFail();

            if ($data['type_activite'] === 'mortalite') {
                $productionService->recordMortality($lot, $user, $data['nombre_morts'], $data['description'] ?? null, $data['date_activite']);
            } else {
                $productionService->recordWeighing(
                    $lot,
                    $user,
                    $data['nombre_poissons_mesures'],
                    $data['poids_moyen_g'],
                    $data['taille_moyenne_cm'] ?? null,
                    $data['description'] ?? null,
                    $data['date_activite']
                );
            }
        } else {
            DB::transaction(function () use ($data, $user, $basin, $campaign) {
                Activite::create([
                    'exploitation_id' => $user->exploitation_id,
                    'bassin_id' => $basin->id,
                    'campagne_id' => $campaign ? $campaign->id : null,
                    'utilisateur_id' => $user->id,
                    'type_activite' => $data['type_activite'],
                    'date_activite' => $data['date_activite'],
                    'description' => $data['description'] ?? null,
                ]);
                Cache::forget('aquapi:dashboard:'.$user->exploitation_id);
            });
        }

        return redirect()->route('operations.activites')->with('status', 'L’activité a été enregistrée.');
    }
}
