<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\Web\LotPoissonRequest;
use App\Models\Campagne;
use App\Models\LotPoisson;
use App\Services\LotPoissonService;

class LotPoissonController extends Controller
{
    public function create()
    {
        $this->authorize('create', LotPoisson::class);
        $exploitationId = auth()->user()->exploitation_id;
        $campaigns = Campagne::with(['bassin', 'espece'])
            ->where('statut', 'en_cours')
            ->whereHas('bassin', function ($query) use ($exploitationId) {
                $query->where('exploitation_id', $exploitationId);
            })
            ->whereDoesntHave('lotPoisson')
            ->orderBy('date_debut', 'desc')
            ->get();

        $selectedCampaignId = request('campagne_id');

        return view('operations.lot-form', compact('campaigns', 'selectedCampaignId'));
    }

    public function store(LotPoissonRequest $request, LotPoissonService $service)
    {
        $service->create($request->user(), $request->validated());

        return redirect()->route('operations.campagnes')->with('status', 'Le lot de poissons a été créé.');
    }
}
