<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Activite;
use App\Models\Alerte;
use App\Models\Bassin;
use App\Models\Campagne;
use App\Models\Intrant;
use App\Models\OperationFinanciere;
use App\Models\Recolte;
use Illuminate\Http\Request;

class OperationalPagesController extends Controller
{
    public function bassins(Request $request)
    {
        $query = Bassin::where('exploitation_id', $request->user()->exploitation_id);
        $this->search($query, $request, ['nom', 'type']);
        if ($request->filled('statut')) {
            $query->where('statut', $request->input('statut'));
        }

        return $this->table($request, $query, 'Bassins', 'Suivi des unités de production', ['Nom', 'Type', 'Volume', 'Capacité', 'Statut'], function ($item) {
            return [$item->nom, $item->type, $item->volume_m3.' m³', $item->capacite_max ?: '—', $item->statut];
        }, 'created_at', 'operations.bassins.edit');
    }

    public function campagnes(Request $request)
    {
        $query = Campagne::with(['bassin', 'espece'])->whereHas('bassin', function ($builder) use ($request) {
            $builder->where('exploitation_id', $request->user()->exploitation_id);
        });
        $this->search($query, $request, ['nom', 'statut']);
        if ($request->filled('statut')) {
            $query->where('statut', $request->input('statut'));
        }

        return $this->table($request, $query, 'Campagnes', 'Cycles de production par bassin', ['Campagne', 'Bassin', 'Espèce', 'Début', 'Fin prévue', 'Statut'], function ($item) {
            return [$item->nom, optional($item->bassin)->nom, optional($item->espece)->nom, optional($item->date_debut)->format('d/m/Y'), optional($item->date_fin_prevue)->format('d/m/Y') ?: '—', $item->statut];
        }, 'created_at', 'operations.campagnes.edit', [], 'operations.campagnes.show');
    }

    public function activites(Request $request)
    {
        $request->validate([
            'du' => ['nullable', 'date'], 'au' => ['nullable', 'date'],
            'bassin_id' => ['nullable', 'integer'], 'campagne_id' => ['nullable', 'integer'],
            'utilisateur_id' => ['nullable', 'integer'],
        ]);
        $farmId = $request->user()->exploitation_id;
        $query = Activite::with(['bassin', 'campagne', 'utilisateur'])
            ->where('exploitation_id', $farmId);
        $this->search($query, $request, ['type_activite', 'description']);
        if ($request->filled('type')) {
            $query->where('type_activite', $request->input('type'));
        }
        foreach (['bassin_id', 'campagne_id', 'utilisateur_id'] as $filter) {
            if ($request->filled($filter)) {
                $query->where($filter, $request->input($filter));
            }
        }
        if ($request->filled('du')) {
            $query->whereDate('date_activite', '>=', $request->input('du'));
        }
        if ($request->filled('au')) {
            $query->whereDate('date_activite', '<=', $request->input('au'));
        }

        return $this->table($request, $query, 'Activités', 'Historique filtrable des opérations', ['Date', 'Type', 'Bassin', 'Campagne', 'Utilisateur', 'Détail'], function ($item) {
            return [optional($item->date_activite)->format('d/m/Y H:i'), $item->type_activite, optional($item->bassin)->nom, optional($item->campagne)->nom ?: '—', optional($item->utilisateur)->name ?: '—', $item->description ?: ($item->nombre_morts ? $item->nombre_morts.' morts' : '—')];
        }, 'date_activite', null, [
            'bassins' => Bassin::where('exploitation_id', $farmId)->orderBy('nom')->get(),
            'campagnes' => Campagne::whereHas('bassin', function ($builder) use ($farmId) {
                $builder->where('exploitation_id', $farmId);
            })->orderBy('nom')->get(),
            'users' => \App\Models\User::where('exploitation_id', $farmId)->orderBy('first_name')->orderBy('name')->get(),
        ]);
    }

    public function stocks(Request $request)
    {
        $query = Intrant::where('exploitation_id', $request->user()->exploitation_id);
        $this->search($query, $request, ['nom', 'categorie']);
        if ($request->boolean('critique')) {
            $query->atOrBelowMinimum();
        }

        return $this->table($request, $query, 'Stocks et intrants', 'Niveaux disponibles et seuils minimums', ['Intrant', 'Catégorie', 'Disponible', 'Seuil minimum', 'Prix unitaire', 'État'], function ($item) {
            $state = $item->stockState();
            $label = ['epuise' => 'Épuisé', 'faible' => 'Stock faible', 'au_seuil' => 'Au seuil', 'suffisant' => 'Suffisant'][$state];
            return [$item->nom, $item->categorie, $item->quantite_stock.' '.$item->unite, $item->stock_minimum.' '.$item->unite, $item->prix_unitaire ? number_format((float) $item->prix_unitaire, 0, ',', ' ').' MGA' : '—', $label];
        }, 'nom', null, [], null, function ($item) {
            return route('operations.stocks.mouvements.create', ['intrant_id' => $item->id]);
        }, 'Mouvement');
    }

    public function alertes(Request $request)
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:120'],
            'statut' => ['nullable', 'in:actives,active,en_cours,resolue,toutes'],
            'gravite' => ['nullable', 'in:critique,avertissement,information'],
            'alerte_id' => ['nullable', 'integer'],
        ]);
        $query = Alerte::with(['bassin', 'traiteePar'])->where('exploitation_id', $request->user()->exploitation_id);
        $this->search($query, $request, ['type_alerte', 'parametre', 'message']);
        $status = $filters['statut'] ?? 'actives';
        if ($status === 'actives') {
            $query->active();
        } elseif ($status !== 'toutes') {
            $query->where('statut', $status);
        }
        if (! empty($filters['gravite'])) {
            $query->where('gravite', $filters['gravite']);
        }
        if (! empty($filters['alerte_id'])) {
            $query->whereKey($filters['alerte_id']);
        }

        $items = $query->orderByDesc('date_detection')->paginate(12)->appends($request->query());
        return view('operations.alerts', compact('items'));
    }

    public function recoltes(Request $request)
    {
        $request->validate(['du' => ['nullable', 'date'], 'au' => ['nullable', 'date']]);
        $query = Recolte::with(['lotPoisson.campagne.bassin', 'utilisateur'])
            ->whereHas('lotPoisson.campagne.bassin', function ($builder) use ($request) {
                $builder->where('exploitation_id', $request->user()->exploitation_id);
            });
        if ($request->filled('du')) {
            $query->whereDate('date_recolte', '>=', $request->input('du'));
        }
        if ($request->filled('au')) {
            $query->whereDate('date_recolte', '<=', $request->input('au'));
        }

        return $this->table($request, $query, 'Récoltes', 'Historique des prélèvements partiels et totaux', ['Date', 'Bassin', 'Campagne', 'Poissons', 'Poids total', 'Poids moyen', 'Prix total'], function ($item) {
            return [optional($item->date_recolte)->format('d/m/Y H:i'), optional(optional(optional($item->lotPoisson)->campagne)->bassin)->nom, optional(optional($item->lotPoisson)->campagne)->nom, number_format($item->nombre_poissons, 0, ',', ' '), $item->poids_total_kg.' kg', $item->poids_moyen_g.' g', $item->prix_total ? number_format((float) $item->prix_total, 0, ',', ' ').' MGA' : '—'];
        }, 'date_recolte');
    }

    public function finances(Request $request)
    {
        $request->validate(['du' => ['nullable', 'date'], 'au' => ['nullable', 'date']]);
        $query = OperationFinanciere::with('campagne')->where('exploitation_id', $request->user()->exploitation_id);
        $this->search($query, $request, ['libelle', 'categorie', 'reference']);
        if ($request->filled('type')) {
            $query->where('type_operation', $request->input('type'));
        }
        if ($request->filled('du')) {
            $query->whereDate('date_operation', '>=', $request->input('du'));
        }
        if ($request->filled('au')) {
            $query->whereDate('date_operation', '<=', $request->input('au'));
        }

        return $this->table($request, $query, 'Finances', 'Dépenses, recettes et marge simplifiée', ['Date', 'Type', 'Catégorie', 'Libellé', 'Campagne', 'Montant'], function ($item) {
            $typeLabel = $item->type_operation === 'valorisation_facturee' ? 'Valorisation facturée (non encaissée)' : ucfirst($item->type_operation);
            return [optional($item->date_operation)->format('d/m/Y'), $typeLabel, $item->categorie, $item->libelle, optional($item->campagne)->nom ?: '—', number_format((float) $item->montant, 0, ',', ' ').' MGA'];
        }, 'date_operation');
    }

    private function search($query, Request $request, array $columns)
    {
        $term = trim((string) $request->input('q', ''));
        if ($term === '') {
            return;
        }

        $query->where(function ($builder) use ($columns, $term) {
            foreach ($columns as $column) {
                $builder->orWhere($column, 'like', '%'.$term.'%');
            }
        });
    }

    private function table(Request $request, $query, $title, $subtitle, array $columns, callable $transform, $orderBy = 'created_at', $editRoute = null, array $filterOptions = [], $viewRoute = null, $customAction = null, $customActionLabel = null)
    {
        $direction = $request->input('sort') === 'oldest' ? 'asc' : 'desc';
        $items = $query->orderBy($orderBy, $direction)->paginate(12)->appends($request->query());
        $items->getCollection()->transform(function ($item) use ($transform, $editRoute, $viewRoute, $customAction, $customActionLabel) {
            return [
                'cells' => $transform($item),
                'edit_url' => $editRoute ? route($editRoute, $item) : null,
                'view_url' => $viewRoute ? route($viewRoute, $item) : null,
                'custom_action_url' => $customAction ? $customAction($item) : null,
                'custom_action_label' => $customActionLabel,
            ];
        });

        return view('operations.index', compact('title', 'subtitle', 'columns', 'items', 'editRoute', 'filterOptions', 'viewRoute', 'customAction'));
    }
}
