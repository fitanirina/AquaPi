<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Capteur extends Model
{
    use HasFactory;

    protected $table = 'capteurs';
    protected $fillable = ['bassin_id', 'identifiant', 'type_capteur', 'mode', 'date_derniere_communication', 'statut'];
    protected $casts = ['date_derniere_communication' => 'datetime'];

    public function bassin() { return $this->belongsTo(Bassin::class); }
    public function mesuresEau() { return $this->hasMany(MesureEau::class); }
}
