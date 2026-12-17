<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\Web\CampagneRequest;
use App\Models\Bassin;
use App\Models\Campagne;
use App\Models\Espece;
use App\Services\CampagneService;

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
