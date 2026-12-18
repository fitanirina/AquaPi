<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MouvementStock extends Model
{
    protected $table = 'mouvements_stock';
    protected $fillable = ['intrant_id', 'utilisateur_id', 'campagne_id', 'fournisseur_id', 'type_mouvement', 'quantite', 'date_mouvement', 'motif', 'reference'];
    protected $casts = ['quantite' => 'decimal:3', 'date_mouvement' => 'datetime'];

    public function intrant() { return $this->belongsTo(Intrant::class); }
    public function utilisateur() { return $this->belongsTo(User::class, 'utilisateur_id'); }
    public function campagne() { return $this->belongsTo(Campagne::class); }
    public function fournisseur() { return $this->belongsTo(Fournisseur::class); }
}
