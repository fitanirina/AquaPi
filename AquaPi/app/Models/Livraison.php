<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Livraison extends Model
{
    protected $table = 'livraisons';
    protected $fillable = ['utilisateur_id', 'statut', 'transporteur', 'reference_suivi', 'date_expedition', 'date_livraison_prevue', 'date_livraison_reelle', 'notes'];
    protected $dates = ['date_expedition', 'date_livraison_prevue', 'date_livraison_reelle'];
    public function commande() { return $this->belongsTo(Commande::class); }
}
