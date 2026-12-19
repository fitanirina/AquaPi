<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LigneCommande extends Model
{
    protected $table = 'lignes_commande';
    protected $fillable = ['recolte_id', 'description', 'quantite_kg', 'prix_unitaire_mga', 'total_mga'];
    protected $casts = ['quantite_kg' => 'decimal:3', 'prix_unitaire_mga' => 'decimal:2', 'total_mga' => 'decimal:2'];
    public function commande() { return $this->belongsTo(Commande::class); }
    public function recolte() { return $this->belongsTo(Recolte::class); }
}
