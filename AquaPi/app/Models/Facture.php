<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Facture extends Model
{
    protected $table = 'factures';
    protected $fillable = ['exploitation_id', 'commande_id', 'numero', 'date_emission', 'date_echeance', 'total_mga', 'statut'];
    protected $dates = ['date_emission', 'date_echeance'];
    public function commande() { return $this->belongsTo(Commande::class); }
    public function paiements() { return $this->hasMany(Paiement::class); }
    public function paiementsTotal() { return $this->paiements->sum('montant_mga'); }
    public function soldeDu() { return max(0, (float) $this->total_mga - (float) $this->paiementsTotal()); }

    public function statutAffiche()
    {
        if ($this->statut === 'payee') return 'Payée';
        if ($this->statut === 'annulee') return 'Annulée';
        if ($this->soldeDu() <= 0.0001) return 'Payée';
        if ($this->date_echeance && $this->date_echeance->lt(now()->startOfDay())) return 'En retard';
        return $this->paiementsTotal() > 0 ? 'Partiellement payée' : 'Impayée';
    }
}
