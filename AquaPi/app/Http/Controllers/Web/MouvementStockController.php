<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\Web\MouvementStockRequest;
use App\Models\Campagne;
use App\Models\Intrant;
use App\Services\StockService;

class MouvementStockController extends Controller
{
    public function create()
    {
        $user = auth()->user();
        $intrants = Intrant::where('exploitation_id', $user->exploitation_id)->where('actif', true)->orderBy('nom')->get();
        $campaigns = Campagne::with('bassin')->where('statut', 'en_cours')
            ->whereHas('bassin', function ($query) use ($user) {
                $query->where('exploitation_id', $user->exploitation_id);
            })->orderBy('nom')->get();

        return view('operations.stock-movement-form', [
            'intrants' => $intrants,
            'campaigns' => $campaigns,
            'selectedIntrantId' => request('intrant_id'),
            'selectedCampaignId' => $campaigns->contains('id', request('campagne_id')) ? request('campagne_id') : null,
        ]);
    }

    public function store(MouvementStockRequest $request, StockService $service)
    {
        $data = $request->validated();
        $intrant = Intrant::whereKey($data['intrant_id'])
            ->where('exploitation_id', $request->user()->exploitation_id)->firstOrFail();
        $campaign = null;

        if (! empty($data['campagne_id'])) {
            $campaign = Campagne::whereKey($data['campagne_id'])
                ->where('statut', 'en_cours')
                ->whereHas('bassin', function ($query) use ($request) {
                    $query->where('exploitation_id', $request->user()->exploitation_id);
                })->firstOrFail();
        }

        if ($data['type_mouvement'] === 'entree') {
            $service->receive($intrant, $request->user(), $data['quantite'], $data['motif'] ?? null, $data['reference'] ?? null);
        } elseif ($data['type_mouvement'] === 'ajustement') {
            $service->adjust($intrant, $request->user(), $data['quantite'], $data['motif'] ?? null, $data['reference'] ?? null);
        } else {
            $service->consume($intrant, $request->user(), $data['quantite'], $campaign, $data['motif'] ?? null, $data['reference'] ?? null);
        }

        return redirect()->route('operations.stocks')->with('status', 'Le mouvement de stock a été enregistré.');
    }
}
