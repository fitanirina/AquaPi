<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\Web\RecolteRequest;
use App\Models\LotPoisson;
use App\Services\HarvestService;

class RecolteController extends Controller
{
    public function create()
    {
        $exploitationId = auth()->user()->exploitation_id;
        $lots = LotPoisson::with(['campagne.bassin', 'campagne.espece'])
            ->where('quantite_actuelle', '>', 0)
            ->whereHas('campagne', function ($query) use ($exploitationId) {
                $query->where('statut', 'en_cours')->whereHas('bassin', function ($basinQuery) use ($exploitationId) {
                    $basinQuery->where('exploitation_id', $exploitationId);
                });
            })->orderBy('id', 'desc')->get();
        $selectedLotId = $lots->contains('id', request('lot_poisson_id')) ? request('lot_poisson_id') : null;

        return view('operations.recolte-form', compact('lots', 'selectedLotId'));
    }

    public function store(RecolteRequest $request, HarvestService $service)
    {
        $data = $request->validated();
        $lot = LotPoisson::whereKey($data['lot_poisson_id'])
            ->whereHas('campagne.bassin', function ($query) use ($request) {
                $query->where('exploitation_id', $request->user()->exploitation_id);
            })->firstOrFail();

        $service->record(
            $lot,
            $request->user(),
            $data['nombre_poissons'],
            $data['poids_total_kg'],
            $data['prix_total'] ?? null,
            $data['observations'] ?? null,
            $data['date_recolte']
        );

        return redirect()->route('operations.recoltes')->with('status', 'La récolte a été enregistrée; le lot et la recette éventuelle ont été mis à jour.');
    }
}
