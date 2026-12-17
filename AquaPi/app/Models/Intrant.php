<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Intrant extends Model
{
    use HasFactory;

    protected $table = 'intrants';
    protected $fillable = ['exploitation_id', 'nom', 'categorie', 'unite', 'quantite_stock', 'stock_minimum', 'prix_unitaire', 'actif'];
    protected $casts = ['quantite_stock' => 'decimal:3', 'stock_minimum' => 'decimal:3', 'prix_unitaire' => 'decimal:2', 'actif' => 'boolean'];

    public function exploitation() { return $this->belongsTo(Exploitation::class); }
    public function mouvementsStock() { return $this->hasMany(MouvementStock::class); }
}
