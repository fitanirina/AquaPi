<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Fournisseur;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class FournisseurController extends Controller
{
    public function index(Request $request)
    {
        $request->validate(['q' => ['nullable', 'string', 'max:100'], 'statut' => ['nullable', 'in:actif,inactif']]);
        $query = Fournisseur::withCount(['mouvementsStock as approvisionnements_count' => function ($builder) {
            $builder->where('type_mouvement', 'entree');
        }])->where('exploitation_id', $request->user()->exploitation_id);
        if ($request->filled('q')) {
            $term = trim($request->input('q'));
            $query->where(function ($builder) use ($term) {
                $builder->where('nom', 'like', '%'.$term.'%')
                    ->orWhere('contact', 'like', '%'.$term.'%')
                    ->orWhere('telephone', 'like', '%'.$term.'%');
            });
        }
        if ($request->filled('statut')) $query->where('actif', $request->input('statut') === 'actif');
        $items = $query->orderBy('nom')->paginate(15)->appends($request->query());
        return view('operations.fournisseurs', compact('items'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'nom' => ['required', 'string', 'max:150', Rule::unique('fournisseurs', 'nom')->where(function ($query) use ($request) {
                return $query->where('exploitation_id', $request->user()->exploitation_id);
            })],
            'contact' => ['nullable', 'string', 'max:150'],
            'telephone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:150'],
            'adresse' => ['nullable', 'string', 'max:255'],
        ]);
        $data['exploitation_id'] = $request->user()->exploitation_id;
        Fournisseur::create($data);
        return back()->with('status', 'Fournisseur ajouté à votre exploitation.');
    }

    public function updateStatus(Request $request, Fournisseur $fournisseur)
    {
        abort_unless((int) $fournisseur->exploitation_id === (int) $request->user()->exploitation_id, 404);
        $data = $request->validate(['actif' => ['required', 'boolean']]);
        $fournisseur->actif = (bool) $data['actif'];
        $fournisseur->save();
        return back()->with('status', $fournisseur->actif ? 'Fournisseur réactivé.' : 'Fournisseur désactivé.');
    }
}
