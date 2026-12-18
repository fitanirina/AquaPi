<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use App\Models\Concerns\FlushesDashboardCache;
use Illuminate\Database\Eloquent\Model;

class Campagne extends Model
{
    use FlushesDashboardCache;
    use HasFactory;

    protected $table = 'campagnes';
    protected $fillable = ['bassin_id', 'espece_id', 'nom', 'date_debut', 'date_fin_prevue', 'date_fin_reelle', 'statut', 'objectif_production_kg', 'observations'];
    protected $casts = [
        'date_debut' => 'date', 'date_fin_prevue' => 'date', 'date_fin_reelle' => 'date',
        'objectif_production_kg' => 'decimal:2',
    ];

    public function bassin() { return $this->belongsTo(Bassin::class); }
    public function espece() { return $this->belongsTo(Espece::class); }
    public function lotPoisson() { return $this->hasOne(LotPoisson::class); }
    public function activites() { return $this->hasMany(Activite::class); }
    public function mouvementsStock() { return $this->hasMany(MouvementStock::class); }
    public function operationsFinancieres() { return $this->hasMany(OperationFinanciere::class); }
}
