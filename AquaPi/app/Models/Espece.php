<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Espece extends Model
{
    use HasFactory;

    protected $table = 'especes';
    protected $fillable = ['nom', 'nom_scientifique', 'description', 'temperature_min', 'temperature_max', 'ph_min', 'ph_max', 'oxygene_min', 'actif'];
    protected $casts = [
        'temperature_min' => 'decimal:2', 'temperature_max' => 'decimal:2',
        'ph_min' => 'decimal:2', 'ph_max' => 'decimal:2', 'oxygene_min' => 'decimal:2',
        'actif' => 'boolean',
    ];

    public function campagnes() { return $this->hasMany(Campagne::class); }
    public function seuilsQualite() { return $this->hasMany(SeuilQualite::class); }
}
