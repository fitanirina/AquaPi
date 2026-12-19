<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use App\Models\Concerns\FlushesDashboardCache;
use Illuminate\Database\Eloquent\Model;

class MesureEau extends Model
{
    use FlushesDashboardCache;
    use HasFactory;

    protected $table = 'mesures_eau';
    protected $fillable = ['capteur_id', 'date_mesure', 'temperature', 'ph', 'oxygene_dissous', 'transparence_cm', 'donnees_brutes'];
    protected $casts = [
        'date_mesure' => 'datetime', 'temperature' => 'decimal:2', 'ph' => 'decimal:2',
        'oxygene_dissous' => 'decimal:2', 'transparence_cm' => 'decimal:2', 'donnees_brutes' => 'array',
    ];

    public function capteur() { return $this->belongsTo(Capteur::class); }
    public function alertes() { return $this->hasMany(Alerte::class); }
}
