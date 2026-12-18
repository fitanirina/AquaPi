<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use App\Models\Concerns\FlushesDashboardCache;
use Illuminate\Database\Eloquent\Model;

class Alerte extends Model
{
    use FlushesDashboardCache;
    use HasFactory;

    protected $table = 'alertes';
    protected $fillable = ['exploitation_id', 'mesure_eau_id', 'bassin_id', 'type_alerte', 'parametre', 'valeur_detectee', 'seuil_reference', 'gravite', 'message', 'statut', 'date_detection', 'date_resolution', 'traitee_par_id', 'commentaire_resolution'];
    protected $casts = [
        'valeur_detectee' => 'decimal:3', 'seuil_reference' => 'decimal:3',
        'date_detection' => 'datetime', 'date_resolution' => 'datetime',
    ];

    public function exploitation() { return $this->belongsTo(Exploitation::class); }
    public function mesureEau() { return $this->belongsTo(MesureEau::class); }
    public function bassin() { return $this->belongsTo(Bassin::class); }
    public function traiteePar() { return $this->belongsTo(User::class, 'traitee_par_id'); }

    public function scopeActive($query)
    {
        return $query->whereIn('statut', ['active', 'en_cours']);
    }

    public function scopeCritical($query)
    {
        return $query->where('gravite', 'critique');
    }

    public function isActive()
    {
        return in_array($this->statut, ['active', 'en_cours'], true);
    }
}
