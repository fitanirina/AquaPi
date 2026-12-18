<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use App\Models\Concerns\FlushesDashboardCache;
use Illuminate\Database\Eloquent\Model;

class Bassin extends Model
{
    use FlushesDashboardCache;
    use HasFactory;

    protected $table = 'bassins';
    protected $fillable = ['exploitation_id', 'nom', 'type', 'volume_m3', 'capacite_max', 'statut', 'description', 'map_x', 'map_y', 'map_width', 'map_height', 'map_rotation', 'map_shape'];
    protected $casts = [
        'volume_m3' => 'decimal:2', 'capacite_max' => 'integer', 'map_x' => 'integer', 'map_y' => 'integer',
        'map_width' => 'integer', 'map_height' => 'integer', 'map_rotation' => 'integer',
    ];

    public function exploitation() { return $this->belongsTo(Exploitation::class); }
    public function campagnes() { return $this->hasMany(Campagne::class); }
    public function capteurs() { return $this->hasMany(Capteur::class); }
    public function activites() { return $this->hasMany(Activite::class); }
    public function alertes() { return $this->hasMany(Alerte::class); }
}
