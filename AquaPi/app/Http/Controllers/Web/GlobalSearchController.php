<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Bassin;
use App\Models\Campagne;
use App\Models\Capteur;
use App\Models\Espece;
use App\Models\Fournisseur;
use App\Models\LotPoisson;
use App\Models\OperationFinanciere;
use App\Models\Recolte;
use Illuminate\Http\Request;

class GlobalSearchController extends Controller
{
    public function __invoke(Request $request)
    {
        $data = $request->validate(['q' => ['required', 'string', 'min:2', 'max:100']]);
        $term = trim($data['q']);
        $farmId = $request->user()->exploitation_id;
        $results = collect();

        $this->append($results, 'Bassins', Bassin::where('exploitation_id', $farmId)->where(function ($query) use ($term) {
            $query->where('nom', 'like', '%'.$term.'%')->orWhere('type', 'like', '%'.$term.'%');
        })->limit(5)->get(), function ($row) { return ['label' => $row->nom, 'detail' => 'Bassin · '.$row->type, 'url' => route('operations.bassins')]; });

        $campaigns = Campagne::with(['bassin', 'espece'])->whereHas('bassin', function ($query) use ($farmId) {
            $query->where('exploitation_id', $farmId);
        })->where(function ($query) use ($term) {
            $query->where('nom', 'like', '%'.$term.'%')->orWhereHas('espece', function ($species) use ($term) {
                $species->where('nom', 'like', '%'.$term.'%');
            });
        })->limit(5)->get();
        $this->append($results, 'Campagnes', $campaigns, function ($row) { return ['label' => $row->nom, 'detail' => optional($row->bassin)->nom.' · '.optional($row->espece)->nom, 'url' => route('operations.campagnes.show', $row)]; });

        $lots = LotPoisson::with('campagne')->whereHas('campagne.bassin', function ($query) use ($farmId) {
            $query->where('exploitation_id', $farmId);
        })->where(function ($query) use ($term) {
            $query->where('statut', 'like', '%'.$term.'%')->orWhere('observations', 'like', '%'.$term.'%');
        })->limit(5)->get();
        $this->append($results, 'Lots de poissons', $lots, function ($row) { return ['label' => 'Lot #'.$row->id.' · '.number_format($row->quantite_actuelle, 0, ',', ' '), 'detail' => optional($row->campagne)->nom.' · '.$row->statut, 'url' => route('operations.campagnes.show', $row->campagne_id)]; });

        $species = Espece::whereHas('campagnes.bassin', function ($query) use ($farmId) {
            $query->where('exploitation_id', $farmId);
        })->where('nom', 'like', '%'.$term.'%')->limit(5)->get();
        $this->append($results, 'Espèces', $species, function ($row) { return ['label' => $row->nom, 'detail' => $row->nom_scientifique ?: 'Espèce utilisée par votre exploitation', 'url' => route('operations.campagnes')]; });

        $sensors = Capteur::with('bassin')->whereHas('bassin', function ($query) use ($farmId) {
            $query->where('exploitation_id', $farmId);
        })->where('identifiant', 'like', '%'.$term.'%')->limit(5)->get();
        $this->append($results, 'Capteurs', $sensors, function ($row) { return ['label' => $row->identifiant, 'detail' => optional($row->bassin)->nom.' · '.$row->statut, 'url' => route('operations.water.sensors')]; });

        if (in_array($request->user()->role, ['admin', 'responsable'], true)) {
            $suppliers = Fournisseur::where('exploitation_id', $farmId)->where('nom', 'like', '%'.$term.'%')->limit(5)->get();
            $this->append($results, 'Fournisseurs', $suppliers, function ($row) { return ['label' => $row->nom, 'detail' => $row->contact ?: 'Fournisseur', 'url' => route('operations.fournisseurs')]; });
        }

        $harvests = Recolte::with('lotPoisson.campagne')->whereHas('lotPoisson.campagne.bassin', function ($query) use ($farmId) {
            $query->where('exploitation_id', $farmId);
        })->where('observations', 'like', '%'.$term.'%')->limit(5)->get();
        $this->append($results, 'Récoltes', $harvests, function ($row) { return ['label' => 'Récolte #'.$row->id, 'detail' => optional($row->lotPoisson->campagne)->nom.' · '.$row->poids_total_kg.' kg', 'url' => route('operations.recoltes')]; });

        $finance = OperationFinanciere::where('exploitation_id', $farmId)->where(function ($query) use ($term) {
            $query->where('libelle', 'like', '%'.$term.'%')->orWhere('reference', 'like', '%'.$term.'%')->orWhere('categorie', 'like', '%'.$term.'%');
        })->limit(5)->get();
        $this->append($results, 'Finances', $finance, function ($row) { return ['label' => $row->libelle, 'detail' => $row->type_operation.' · '.number_format((float) $row->montant, 0, ',', ' ').' MGA', 'url' => route('operations.finances')]; });

        return view('operations.search-results', compact('results', 'term'));
    }

    private function append($results, $category, $rows, callable $transform)
    {
        foreach ($rows as $row) $results->push(array_merge(['category' => $category], $transform($row)));
    }
}
