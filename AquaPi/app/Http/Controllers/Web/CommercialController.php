<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\Commande;
use App\Models\Facture;
use App\Models\LigneCommande;
use App\Models\OperationFinanciere;
use App\Models\Paiement;
use App\Models\Recolte;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class CommercialController extends Controller
{
    public function index(Request $request)
    {
        $farm = $request->user()->exploitation_id;
        $invoices = Facture::with(['commande.client', 'paiements'])
            ->where('exploitation_id', $farm)->orderByDesc('date_emission')->limit(100)->get();
        $harvests = Recolte::with(['lotPoisson.campagne.espece', 'lignesCommande' => function ($query) {
            $query->whereHas('commande', function ($orders) { $orders->where('statut', '<>', 'annulee'); });
        }])->whereHas('lotPoisson.campagne.bassin', function ($query) use ($farm) {
            $query->where('exploitation_id', $farm);
        })->orderByDesc('date_recolte')->limit(300)->get()->map(function ($harvest) {
            $reserved = (float) $harvest->lignesCommande->sum('quantite_kg');
            $harvest->available_quantity_kg = max(0, round((float) $harvest->poids_total_kg - $reserved, 3));
            return $harvest;
        })->filter(function ($harvest) { return $harvest->available_quantity_kg > 0; })->values();
        $paymentKeys = [];
        foreach ($invoices as $invoice) {
            if ($invoice->soldeDu() > 0) $paymentKeys[$invoice->id] = (string) Str::uuid();
        }

        return view('operations.commercial', [
            'clients' => Client::where('exploitation_id', $farm)->where('actif', true)->orderBy('nom')->get(),
            'canManage' => in_array($request->user()->role, ['admin', 'responsable'], true),
            'commandes' => Commande::with(['client', 'lignes.recolte', 'facture.paiements', 'livraison'])
                ->where('exploitation_id', $farm)->orderByDesc('date_commande')->paginate(12, ['*'], 'orders_page'),
            'factures' => $invoices,
            'harvests' => $harvests,
            'harvestOptions' => $harvests->map(function ($harvest) {
                return ['id' => $harvest->id, 'label' => '#'.$harvest->id.' · '.optional(optional($harvest->lotPoisson)->campagne)->nom.' · reste '.number_format($harvest->available_quantity_kg, 3, ',', ' ').' kg'];
            })->values(),
            'paymentKeys' => $paymentKeys,
            'orderKey' => (string) Str::uuid(),
        ]);
    }

    public function printInvoice(Request $request, Facture $facture)
    {
        abort_unless((int) $facture->exploitation_id === (int) $request->user()->exploitation_id, 404);
        $facture->load(['commande.client', 'commande.lignes', 'paiements', 'commande.exploitation']);
        return view('operations.invoice-print', compact('facture'));
    }

    public function storeClient(Request $request)
    {
        $data = $request->validate(['nom' => 'required|string|max:150', 'email' => 'nullable|email|max:180', 'telephone' => 'nullable|string|max:40', 'adresse' => 'nullable|string|max:255', 'notes' => 'nullable|string|max:3000']);
        $data['exploitation_id'] = $request->user()->exploitation_id;
        Client::create($data);
        return back()->with('success', 'Client enregistré.');
    }

    public function storeOrder(Request $request)
    {
        $farm = (int) $request->user()->exploitation_id;
        $data = $request->validate([
            'client_id' => ['required', 'integer', Rule::exists('clients', 'id')->where('exploitation_id', $farm)],
            'idempotency_key' => ['nullable', 'uuid'],
            'date_commande' => 'required|date', 'notes' => 'nullable|string|max:3000',
            'lignes' => 'required|array|min:1|max:40', 'lignes.*.description' => 'nullable|string|max:180',
            'lignes.*.recolte_id' => ['nullable', 'integer'],
            'lignes.*.quantite_kg' => 'required|numeric|min:0.001|max:1000000', 'lignes.*.prix_unitaire_mga' => 'required|numeric|min:0|max:1000000000',
        ]);
        $idempotencyKey = $data['idempotency_key'] ?? (string) Str::uuid();
        $orderId = DB::transaction(function () use ($data, $farm, $request, $idempotencyKey) {
            $existing = Commande::where('exploitation_id', $farm)->where('idempotency_key', $idempotencyKey)->lockForUpdate()->first();
            if ($existing) return $existing->id;

            $reference = 'CMD-'.now()->format('ymdHis').'-'.strtoupper(bin2hex(random_bytes(3)));
            $order = Commande::create(['exploitation_id' => $farm, 'client_id' => $data['client_id'], 'utilisateur_id' => $request->user()->id, 'reference' => $reference, 'idempotency_key' => $idempotencyKey, 'date_commande' => $data['date_commande'], 'statut' => 'confirmee', 'notes' => $data['notes'] ?? null]);
            $total = 0;
            foreach ($data['lignes'] as $line) {
                $harvest = null;
                $description = trim((string) ($line['description'] ?? ''));
                if (! empty($line['recolte_id'])) {
                    $harvest = Recolte::whereKey($line['recolte_id'])->whereHas('lotPoisson.campagne.bassin', function ($query) use ($farm) {
                        $query->where('exploitation_id', $farm);
                    })->with('lotPoisson.campagne.espece')->lockForUpdate()->firstOrFail();
                    $reservedKg = (float) LigneCommande::where('recolte_id', $harvest->id)->whereHas('commande', function ($query) {
                        $query->where('statut', '<>', 'annulee');
                    })->sum('quantite_kg');
                    $availableKg = max(0, (float) $harvest->poids_total_kg - $reservedKg);
                    if ((float) $line['quantite_kg'] > $availableKg + 0.0005) {
                        throw ValidationException::withMessages(['lignes' => 'La quantité demandée dépasse le poids récolté encore disponible ('.number_format($availableKg, 3, ',', ' ').' kg).']);
                    }
                    if ($description === '') {
                        $description = 'Récolte #'.$harvest->id.' · '.optional(optional($harvest->lotPoisson)->campagne)->nom;
                    }
                } elseif ($description === '') {
                    throw ValidationException::withMessages(['lignes' => 'Chaque ligne doit désigner une récolte ou préciser un produit.']);
                }
                $amount = round((float) $line['quantite_kg'] * (float) $line['prix_unitaire_mga'], 2);
                $order->lignes()->create(['recolte_id' => $harvest ? $harvest->id : null, 'description' => $description, 'quantite_kg' => $line['quantite_kg'], 'prix_unitaire_mga' => $line['prix_unitaire_mga'], 'total_mga' => $amount]);
                $total += $amount;
            }
            $invoiceNumber = 'FAC-'.now()->format('ymd').'-'.strtoupper(bin2hex(random_bytes(4)));
            $invoice = Facture::create(['exploitation_id' => $farm, 'commande_id' => $order->id, 'numero' => $invoiceNumber, 'date_emission' => $data['date_commande'], 'date_echeance' => \Illuminate\Support\Carbon::parse($data['date_commande'])->addDays(30), 'total_mga' => $total, 'statut' => 'emise']);
            $order->livraison()->create(['statut' => 'preparation']);

            foreach ($order->lignes()->whereNotNull('recolte_id')->get() as $line) {
                $harvestIncome = OperationFinanciere::where('reference', 'RECOLTE-'.$line->recolte_id)
                    ->where('type_operation', 'recette')->first();
                if ($harvestIncome && ! $harvestIncome->facture_id) {
                    $harvestIncome->facture_id = $invoice->id;
                    $harvestIncome->type_operation = 'valorisation_facturee';
                    $harvestIncome->observations = trim(($harvestIncome->observations ? $harvestIncome->observations.' ' : '').'Valeur de récolte suivie par la facture '.$invoice->numero);
                    $harvestIncome->save();
                }
            }
            return $order->id;
        });
        return redirect()->route('operations.commercial')->with('success', 'Commande #'.$orderId.' créée (ou déjà reçue) avec sa facture en MGA.');
    }

    public function updateOrder(Request $request, Commande $commande)
    {
        abort_unless((int) $commande->exploitation_id === (int) $request->user()->exploitation_id, 404);
        if ($commande->statut === 'annulee' && $request->input('statut') !== 'annulee') {
            return back()->withErrors(['statut' => 'Une commande annulée ne peut pas être réouverte; créez une nouvelle commande.']);
        }
        $data = $request->validate([
            'statut' => ['required', Rule::in(['confirmee', 'en_preparation', 'prete', 'livree', 'annulee'])],
            'transporteur' => 'nullable|string|max:120', 'reference_suivi' => 'nullable|string|max:120',
            'date_livraison_prevue' => 'nullable|date',
            'lignes' => ['sometimes', 'array', 'min:1', 'max:40'],
            'lignes.*.id' => ['required_with:lignes', 'integer'],
            'lignes.*.description' => ['required_with:lignes', 'string', 'max:180'],
            'lignes.*.quantite_kg' => ['required_with:lignes', 'numeric', 'min:0.001', 'max:1000000'],
            'lignes.*.prix_unitaire_mga' => ['required_with:lignes', 'numeric', 'min:0', 'max:1000000000'],
        ]);

        DB::transaction(function () use ($commande, $data, $request) {
            $lockedOrder = Commande::whereKey($commande->id)->lockForUpdate()->firstOrFail();
            if ((int) $lockedOrder->exploitation_id !== (int) $request->user()->exploitation_id) {
                abort(404);
            }
            $invoice = $lockedOrder->facture()->lockForUpdate()->first();
            if ($invoice && (int) $invoice->exploitation_id !== (int) $lockedOrder->exploitation_id) {
                abort(404);
            }
            if ($data['statut'] === 'annulee' && $invoice && $invoice->paiements()->exists()) {
                throw ValidationException::withMessages(['statut' => 'Une commande ayant reçu un paiement ne peut pas être annulée ici. Enregistrez un avoir selon votre procédure comptable.']);
            }
            if (isset($data['lignes'])) {
                if (! $invoice || $invoice->statut === 'annulee' || $invoice->paiements()->exists()) {
                    throw ValidationException::withMessages(['lignes' => 'Les lignes ne peuvent être modifiées qu’avant tout encaissement et sur une facture non annulée.']);
                }
                $existingLines = $lockedOrder->lignes()->lockForUpdate()->get()->keyBy('id');
                $submittedIds = array_map('intval', array_column($data['lignes'], 'id'));
                if (count($submittedIds) !== $existingLines->count() || count(array_unique($submittedIds)) !== count($submittedIds)) {
                    throw ValidationException::withMessages(['lignes' => 'La liste doit contenir une seule fois chaque ligne existante.']);
                }
                $newTotal = 0;
                $submittedLines = [];
                $reservedByHarvest = [];
                foreach ($data['lignes'] as $lineData) {
                    $line = $existingLines->get((int) $lineData['id']);
                    if (! $line) {
                        throw ValidationException::withMessages(['lignes' => 'Une ligne ne correspond pas à cette commande.']);
                    }
                    $submittedLines[] = [$line, $lineData];
                    if ($line->recolte_id) {
                        $harvestId = (int) $line->recolte_id;
                        $reservedByHarvest[$harvestId] = ($reservedByHarvest[$harvestId] ?? 0) + (float) $lineData['quantite_kg'];
                    }
                }
                ksort($reservedByHarvest);
                foreach ($reservedByHarvest as $harvestId => $requestedKg) {
                    $harvest = Recolte::whereKey($harvestId)
                        ->whereHas('lotPoisson.campagne.bassin', function ($query) use ($lockedOrder) {
                            $query->where('exploitation_id', $lockedOrder->exploitation_id);
                        })->lockForUpdate()->firstOrFail();
                    $reservedElsewhere = LigneCommande::where('recolte_id', $harvestId)
                        ->where('commande_id', '<>', $lockedOrder->id)
                        ->whereHas('commande', function ($query) { $query->where('statut', '<>', 'annulee'); })
                        ->sum('quantite_kg');
                    $availableKg = max(0, (float) $harvest->poids_total_kg - (float) $reservedElsewhere);
                    if ($requestedKg > $availableKg + 0.0005) {
                        throw ValidationException::withMessages(['lignes' => 'La quantité modifiée dépasse le poids de récolte encore disponible ('.number_format($availableKg, 3, ',', ' ').' kg).']);
                    }
                }
                foreach ($submittedLines as $submitted) {
                    list($line, $lineData) = $submitted;
                    $line->description = $lineData['description'];
                    $line->quantite_kg = $lineData['quantite_kg'];
                    $line->prix_unitaire_mga = $lineData['prix_unitaire_mga'];
                    $line->total_mga = round((float) $lineData['quantite_kg'] * (float) $lineData['prix_unitaire_mga'], 2);
                    $line->save();
                    $newTotal += (float) $line->total_mga;
                }
                $invoice->total_mga = round($newTotal, 2);
                $invoice->save();
                $harvestLines = $lockedOrder->lignes()->whereNotNull('recolte_id')->with('recolte.lotPoisson.campagne')->get();
                foreach ($harvestLines->groupBy('recolte_id') as $harvestId => $linesForHarvest) {
                    $campaignId = optional(optional(optional($linesForHarvest->first()->recolte)->lotPoisson)->campagne)->id;
                    OperationFinanciere::where('reference', 'RECOLTE-'.$harvestId)
                        ->where('facture_id', $invoice->id)->where('type_operation', 'valorisation_facturee')
                        ->update(['montant' => $linesForHarvest->sum('total_mga'), 'campagne_id' => $campaignId]);
                }
            }

            $lockedOrder->statut = $data['statut'];
            $lockedOrder->save();
            $delivery = $lockedOrder->livraison()->firstOrCreate([], ['statut' => 'preparation']);
            $delivery->fill([
                'utilisateur_id' => $request->user()->id,
                'statut' => $data['statut'] === 'livree' ? 'livree' : ($data['statut'] === 'annulee' ? 'annulee' : ($data['statut'] === 'prete' ? 'prete' : 'preparation')),
                'transporteur' => $data['transporteur'] ?? $delivery->transporteur,
                'reference_suivi' => $data['reference_suivi'] ?? $delivery->reference_suivi,
                'date_livraison_prevue' => $data['date_livraison_prevue'] ?? $delivery->date_livraison_prevue,
                'date_livraison_reelle' => $data['statut'] === 'livree' ? now() : $delivery->date_livraison_reelle,
            ])->save();

            if ($data['statut'] === 'annulee' && $invoice) {
                $invoice->statut = 'annulee';
                $invoice->save();
                $valuations = OperationFinanciere::where('facture_id', $invoice->id)->where('type_operation', 'valorisation_facturee')->get();
                foreach ($valuations as $valuation) {
                    $valuation->facture_id = null;
                    $valuation->type_operation = 'recette';
                    $valuation->observations = trim(($valuation->observations ? $valuation->observations.' ' : '').'Commande annulée; valorisation rétablie en recette non facturée.');
                    $valuation->save();
                }
            }
        });
        return back()->with('success', 'Commande, lignes éventuelles et livraison mises à jour.');
    }

    public function storePayment(Request $request, Facture $facture)
    {
        abort_unless((int) $facture->exploitation_id === (int) $request->user()->exploitation_id, 404);
        $data = $request->validate([
            'idempotency_key' => ['nullable', 'uuid'],
            'montant_mga' => 'required|numeric|min:0.01|max:100000000000',
            'mode' => ['required', Rule::in(['especes', 'mobile_money', 'virement', 'cheque', 'autre'])],
            'reference' => 'nullable|string|max:100', 'date_paiement' => 'required|date', 'notes' => 'nullable|string|max:2000',
        ]);
        $idempotencyKey = $data['idempotency_key'] ?? (string) Str::uuid();
        $recorded = DB::transaction(function () use ($facture, $data, $request, $idempotencyKey) {
            $locked = Facture::whereKey($facture->id)->lockForUpdate()->firstOrFail();
            $duplicate = $locked->paiements()->where('idempotency_key', $idempotencyKey)->first();
            if ($duplicate) return false;

            $paid = (float) $locked->paiements()->sum('montant_mga');
            $amount = round((float) $data['montant_mga'], 2);
            if ($amount > (float) $locked->total_mga - $paid + 0.0001) {
                throw ValidationException::withMessages(['montant_mga' => 'Le paiement dépasse le solde de la facture.']);
            }
            $payment = $locked->paiements()->create([
                'utilisateur_id' => $request->user()->id,
                'idempotency_key' => $idempotencyKey,
                'montant_mga' => $amount,
                'mode' => $data['mode'],
                'reference' => $data['reference'] ?? null,
                'date_paiement' => $data['date_paiement'],
                'notes' => $data['notes'] ?? null,
            ]);

            $campaignIds = LigneCommande::where('commande_id', $locked->commande_id)->whereNotNull('recolte_id')
                ->with('recolte.lotPoisson.campagne')->get()->map(function ($line) {
                    return optional(optional(optional($line->recolte)->lotPoisson)->campagne)->id;
                })->filter()->unique()->values();
            $campaignId = $campaignIds->count() === 1 ? $campaignIds->first() : null;
            $payment->operationFinanciere()->create([
                'exploitation_id' => $locked->exploitation_id,
                'campagne_id' => $campaignId,
                'utilisateur_id' => $request->user()->id,
                'facture_id' => $locked->id,
                'type_operation' => 'recette',
                'categorie' => 'vente_poissons',
                'libelle' => 'Encaissement facture '.$locked->numero,
                'montant' => $amount,
                'date_operation' => \Illuminate\Support\Carbon::parse($data['date_paiement'])->toDateString(),
                'reference' => ! empty($data['reference']) ? $data['reference'] : 'PAIEMENT-'.$payment->id,
                'observations' => 'Généré automatiquement depuis le paiement '.$payment->id.' ('.$data['mode'].').',
            ]);

            $locked->statut = $paid + $amount >= (float) $locked->total_mga - 0.0001
                ? 'payee'
                : 'partiellement_payee';
            $locked->save();
            Cache::forget('aquapi:dashboard:'.$locked->exploitation_id);
            return true;
        });
        return back()->with('success', $recorded ? 'Paiement enregistré dans les finances.' : 'Ce paiement avait déjà été enregistré; aucun doublon n’a été créé.');
    }
}
