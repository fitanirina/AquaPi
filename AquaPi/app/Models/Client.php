<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Client extends Model
{
    protected $table = 'clients';
    protected $fillable = ['exploitation_id', 'nom', 'email', 'telephone', 'adresse', 'notes', 'actif'];
    protected $casts = ['actif' => 'boolean'];

    public function exploitation() { return $this->belongsTo(Exploitation::class); }
    public function commandes() { return $this->hasMany(Commande::class); }
}
