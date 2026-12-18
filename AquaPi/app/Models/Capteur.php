<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use App\Models\Concerns\FlushesDashboardCache;
use Illuminate\Database\Eloquent\Model;

class Capteur extends Model
{
    use FlushesDashboardCache;
    use HasFactory;

    protected $table = 'capteurs';
    protected $fillable = ['bassin_id', 'identifiant', 'type_capteur', 'mode', 'date_derniere_communication', 'statut', 'api_secret_encrypted', 'api_secret_created_at', 'api_secret_revoked_at'];
    protected $hidden = ['api_secret_encrypted'];
    protected $casts = ['date_derniere_communication' => 'datetime', 'api_secret_created_at' => 'datetime', 'api_secret_revoked_at' => 'datetime'];

    public function bassin() { return $this->belongsTo(Bassin::class); }
    public function mesuresEau() { return $this->hasMany(MesureEau::class); }
}
