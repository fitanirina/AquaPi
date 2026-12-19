<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Fournisseur extends Model
{
    protected $table = 'fournisseurs';
    protected $fillable = ['exploitation_id', 'nom', 'contact', 'telephone', 'email', 'adresse', 'actif'];
    protected $casts = ['actif' => 'boolean'];

    public function exploitation() { return $this->belongsTo(Exploitation::class); }
    public function mouvementsStock() { return $this->hasMany(MouvementStock::class); }
}
