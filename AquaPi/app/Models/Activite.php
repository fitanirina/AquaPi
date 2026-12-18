<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use App\Models\Concerns\FlushesDashboardCache;
use Illuminate\Database\Eloquent\Model;

class Activite extends Model
{
    use FlushesDashboardCache;
    use HasFactory;

    protected $table = 'activites';
    protected $fillable = ['exploitation_id', 'bassin_id', 'campagne_id', 'lot_poisson_id', 'utilisateur_id', 'type_activite', 'date_activite', 'quantite_aliment_kg', 'nombre_poissons_mesures', 'poids_moyen_g', 'taille_moyenne_cm', 'nombre_morts', 'description'];
    protected $casts = [
        'date_activite' => 'datetime', 'quantite_aliment_kg' => 'decimal:3',
        'nombre_poissons_mesures' => 'integer', 'poids_moyen_g' => 'decimal:2',
        'taille_moyenne_cm' => 'decimal:2', 'nombre_morts' => 'integer',
    ];

    public function exploitation() { return $this->belongsTo(Exploitation::class); }
    public function bassin() { return $this->belongsTo(Bassin::class); }
    public function campagne() { return $this->belongsTo(Campagne::class); }
    public function lotPoisson() { return $this->belongsTo(LotPoisson::class); }
    public function utilisateur() { return $this->belongsTo(User::class, 'utilisateur_id'); }
}
