<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\Web\OperationFinanciereRequest;
use App\Models\Campagne;
use App\Models\OperationFinanciere;
use Illuminate\Support\Facades\Cache;

class OperationFinanciereController extends Controller
{
    public function create()
    {
        $exploitationId = auth()->user()->exploitation_id;
        $campaigns = Campagne::with('bassin')->whereHas('bassin', function ($query) use ($exploitationId) {
            $query->where('exploitation_id', $exploitationId);
        })->orderByDesc('date_debut')->get();
        $selectedCampaignId = $campaigns->contains('id', request('campagne_id')) ? request('campagne_id') : null;

        return view('operations.finance-form', compact('campaigns', 'selectedCampaignId'));
    }

    public function store(OperationFinanciereRequest $request)
    {
        $data = $request->validated();
        $campaignId = $data['campagne_id'] ?? null;

        if ($campaignId) {
            Campagne::whereKey($campaignId)->whereHas('bassin', function ($query) use ($request) {
                $query->where('exploitation_id', $request->user()->exploitation_id);
            })->firstOrFail();
        }

        OperationFinanciere::create(array_merge($data, [
            'exploitation_id' => $request->user()->exploitation_id,
            'utilisateur_id' => $request->user()->id,
        ]));
        Cache::forget('aquapi:dashboard:'.$request->user()->exploitation_id);

        return redirect()->route('operations.finances')->with('status', 'L’opération financière a été enregistrée.');
    }
}
