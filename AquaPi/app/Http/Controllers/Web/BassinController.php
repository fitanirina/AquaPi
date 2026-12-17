<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\Web\BassinRequest;
use App\Models\Bassin;
use Illuminate\Support\Facades\Cache;

class BassinController extends Controller
{
    public function create()
    {
        $this->authorize('create', Bassin::class);

        return view('operations.bassin-form', ['bassin' => new Bassin()]);
    }

    public function store(BassinRequest $request)
    {
        Bassin::create(array_merge($request->validated(), [
            'exploitation_id' => $request->user()->exploitation_id,
        ]));
        Cache::forget('aquapi:dashboard:'.$request->user()->exploitation_id);

        return redirect()->route('operations.bassins')->with('status', 'Le bassin a été créé.');
    }

    public function edit(Bassin $bassin)
    {
        $this->authorize('update', $bassin);

        return view('operations.bassin-form', compact('bassin'));
    }

    public function update(BassinRequest $request, Bassin $bassin)
    {
        $bassin->update($request->validated());
        Cache::forget('aquapi:dashboard:'.$request->user()->exploitation_id);

        return redirect()->route('operations.bassins')->with('status', 'Le bassin a été mis à jour.');
    }

    public function destroy(Bassin $bassin)
    {
        $this->authorize('delete', $bassin);
        $exploitationId = $bassin->exploitation_id;
        $bassin->delete();
        Cache::forget('aquapi:dashboard:'.$exploitationId);

        return redirect()->route('operations.bassins')->with('status', 'Le bassin a été supprimé.');
    }
}
