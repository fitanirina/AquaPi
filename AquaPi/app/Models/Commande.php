<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Commande extends Model
{
    protected $table = 'commandes';
    protected $fillable = ['exploitation_id', 'client_id', 'utilisateur_id', 'reference', 'idempotency_key', 'date_commande', 'statut', 'notes'];
    protected $dates = ['date_commande'];

    public function client() { return $this->belongsTo(Client::class); }
    public function exploitation() { return $this->belongsTo(Exploitation::class); }
    public function lignes() { return $this->hasMany(LigneCommande::class); }
    public function facture() { return $this->hasOne(Facture::class); }
    public function livraison() { return $this->hasOne(Livraison::class); }
    public function montantTotal() { return $this->lignes->sum('total_mga'); }
}
