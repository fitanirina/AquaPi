<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\Commande;
use App\Models\Facture;
use App\Models\Livraison;
use App\Models\Paiement;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class CommercialController extends Controller
{
    public function index(Request $request)
    {
        $farm = $request->user()->exploitation_id;
        return view('operations.commercial', [
            'clients' => Client::where('exploitation_id', $farm)->where('actif', true)->orderBy('nom')->get(),
            'commandes' => Commande::with(['client', 'lignes', 'facture.paiements', 'livraison'])
                ->where('exploitation_id', $farm)->orderByDesc('date_commande')->paginate(12, ['*'], 'orders_page'),
            'factures' => Facture::with(['commande.client', 'paiements'])->where('exploitation_id', $farm)->orderByDesc('date_emission')->limit(100)->get(),
        ]);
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
            'date_commande' => 'required|date', 'notes' => 'nullable|string|max:3000',
            'lignes' => 'required|array|min:1|max:40', 'lignes.*.description' => 'required|string|max:180',
            'lignes.*.quantite_kg' => 'required|numeric|min:0.001|max:1000000', 'lignes.*.prix_unitaire_mga' => 'required|numeric|min:0|max:1000000000',
        ]);
        DB::transaction(function () use ($data, $farm, $request) {
            $reference = 'CMD-'.now()->format('ymdHis').'-'.strtoupper(bin2hex(random_bytes(2)));
            $order = Commande::create(['exploitation_id' => $farm, 'client_id' => $data['client_id'], 'utilisateur_id' => $request->user()->id, 'reference' => $reference, 'date_commande' => $data['date_commande'], 'statut' => 'confirmee', 'notes' => $data['notes'] ?? null]);
            $total = 0;
            foreach ($data['lignes'] as $line) {
                $amount = round((float) $line['quantite_kg'] * (float) $line['prix_unitaire_mga'], 2);
                $order->lignes()->create(['description' => $line['description'], 'quantite_kg' => $line['quantite_kg'], 'prix_unitaire_mga' => $line['prix_unitaire_mga'], 'total_mga' => $amount]);
                $total += $amount;
            }
            $invoiceNumber = 'FAC-'.now()->format('ymd').'-'.strtoupper(bin2hex(random_bytes(3)));
            $invoice = Facture::create(['exploitation_id' => $farm, 'commande_id' => $order->id, 'numero' => $invoiceNumber, 'date_emission' => $data['date_commande'], 'date_echeance' => \Illuminate\Support\Carbon::parse($data['date_commande'])->addDays(30), 'total_mga' => $total, 'statut' => 'emise']);
            $order->livraison()->create(['statut' => 'preparation']);
        });
        return redirect()->route('operations.commercial')->with('success', 'Commande créée et facture émise en MGA.');
    }

    public function updateOrder(Request $request, Commande $commande)
    {
        abort_unless((int) $commande->exploitation_id === (int) $request->user()->exploitation_id, 404);
        $data = $request->validate(['statut' => ['required', Rule::in(['confirmee', 'en_preparation', 'prete', 'livree', 'annulee'])], 'transporteur' => 'nullable|string|max:120', 'reference_suivi' => 'nullable|string|max:120', 'date_livraison_prevue' => 'nullable|date']);
        if ($data['statut'] === 'annulee' && $commande->facture()->exists() && $commande->facture->paiements()->exists()) {
            return back()->withErrors(['statut' => 'Une commande ayant reçu un paiement ne peut être annulée ici. Enregistrez un avoir selon votre procédure comptable.']);
        }
        DB::transaction(function () use ($commande, $data, $request) {
            $commande->statut = $data['statut'];
            $commande->save();
            $delivery = $commande->livraison()->firstOrCreate([], ['statut' => 'preparation']);
            $delivery->fill(['utilisateur_id' => $request->user()->id, 'statut' => $data['statut'] === 'livree' ? 'livree' : ($data['statut'] === 'annulee' ? 'annulee' : ($data['statut'] === 'prete' ? 'prete' : 'preparation')), 'transporteur' => $data['transporteur'] ?? $delivery->transporteur, 'reference_suivi' => $data['reference_suivi'] ?? $delivery->reference_suivi, 'date_livraison_prevue' => $data['date_livraison_prevue'] ?? $delivery->date_livraison_prevue, 'date_livraison_reelle' => $data['statut'] === 'livree' ? now() : $delivery->date_livraison_reelle])->save();
        });
        return back()->with('success', 'Commande et livraison mises à jour.');
    }

    public function storePayment(Request $request, Facture $facture)
    {
        abort_unless((int) $facture->exploitation_id === (int) $request->user()->exploitation_id, 404);
        $data = $request->validate(['montant_mga' => 'required|numeric|min:0.01|max:100000000000', 'mode' => ['required', Rule::in(['especes', 'mobile_money', 'virement', 'cheque', 'autre'])], 'reference' => 'nullable|string|max:100', 'date_paiement' => 'required|date', 'notes' => 'nullable|string|max:2000']);
        DB::transaction(function () use ($facture, $data, $request) {
            $locked = Facture::whereKey($facture->id)->lockForUpdate()->firstOrFail();
            $paid = (float) $locked->paiements()->sum('montant_mga');
            $amount = (float) $data['montant_mga'];
            abort_if($amount > (float) $locked->total_mga - $paid + 0.001, 422, 'Le paiement dépasse le solde de la facture.');
            $locked->paiements()->create($data + ['utilisateur_id' => $request->user()->id]);
            $locked->statut = $paid + $amount >= (float) $locked->total_mga ? 'payee' : 'partiellement_payee';
            $locked->save();
        });
        return back()->with('success', 'Paiement enregistré.');
    }
}
