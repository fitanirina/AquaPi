<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use App\Models\Concerns\FlushesDashboardCache;
use Illuminate\Database\Eloquent\Model;

class LotPoisson extends Model
{
    use FlushesDashboardCache;
    use HasFactory;

    protected $table = 'lots_poissons';
    protected $fillable = ['campagne_id', 'date_empoissonnement', 'quantite_initiale', 'quantite_actuelle', 'poids_moyen_initial_g', 'poids_moyen_actuel_g', 'statut', 'observations'];
    protected $casts = [
        'date_empoissonnement' => 'date', 'quantite_initiale' => 'integer', 'quantite_actuelle' => 'integer',
        'poids_moyen_initial_g' => 'decimal:2', 'poids_moyen_actuel_g' => 'decimal:2',
    ];

    public function campagne() { return $this->belongsTo(Campagne::class); }
    public function activites() { return $this->hasMany(Activite::class); }
    public function recoltes() { return $this->hasMany(Recolte::class); }
}
