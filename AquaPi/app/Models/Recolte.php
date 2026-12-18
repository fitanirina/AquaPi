<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use App\Models\Concerns\FlushesDashboardCache;
use Illuminate\Database\Eloquent\Model;

class Recolte extends Model
{
    use FlushesDashboardCache;
    use HasFactory;

    protected $table = 'recoltes';
    protected $fillable = ['lot_poisson_id', 'utilisateur_id', 'date_recolte', 'nombre_poissons', 'poids_total_kg', 'poids_moyen_g', 'prix_total', 'observations'];
    protected $casts = [
        'date_recolte' => 'datetime', 'nombre_poissons' => 'integer', 'poids_total_kg' => 'decimal:3',
        'poids_moyen_g' => 'decimal:2', 'prix_total' => 'decimal:2',
    ];

    public function lotPoisson() { return $this->belongsTo(LotPoisson::class); }
    public function utilisateur() { return $this->belongsTo(User::class, 'utilisateur_id'); }
    public function lignesCommande() { return $this->hasMany(LigneCommande::class); }
}
