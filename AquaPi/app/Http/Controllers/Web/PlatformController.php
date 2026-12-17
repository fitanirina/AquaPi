<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Exploitation;
use Illuminate\Http\Request;

class PlatformController extends Controller
{
    public function exploitations()
    {
        $items = Exploitation::withCount('users')->orderBy('nom')->paginate(15);
        return view('platform.exploitations', compact('items'));
    }

    public function storeExploitation(Request $request)
    {
        $data = $request->validate([
            'nom' => ['required', 'string', 'max:150'],
            'responsable' => ['nullable', 'string', 'max:150'],
            'adresse' => ['nullable', 'string', 'max:255'],
            'telephone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:150'],
        ]);
        $data['devise'] = 'MGA';
        $data['statut'] = 'active';
        Exploitation::create($data);
        return redirect()->route('platform.exploitations')->with('status', 'Exploitation créée et activée.');
    }

    public function updateStatus(Request $request, Exploitation $exploitation)
    {
        $data = $request->validate(['statut' => ['required', 'in:active,inactive']]);
        $exploitation->statut = $data['statut'];
        $exploitation->save();
        return back()->with('status', $data['statut'] === 'active' ? 'Exploitation réactivée.' : 'Exploitation désactivée.');
    }
}
