<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use App\Models\Concerns\FlushesDashboardCache;
use Illuminate\Database\Eloquent\Model;

class Intrant extends Model
{
    use FlushesDashboardCache;
    use HasFactory;

    protected $table = 'intrants';
    protected $fillable = ['exploitation_id', 'nom', 'categorie', 'unite', 'quantite_stock', 'stock_minimum', 'prix_unitaire', 'actif'];
    protected $casts = ['quantite_stock' => 'decimal:3', 'stock_minimum' => 'decimal:3', 'prix_unitaire' => 'decimal:2', 'actif' => 'boolean'];

    public function exploitation() { return $this->belongsTo(Exploitation::class); }
    public function mouvementsStock() { return $this->hasMany(MouvementStock::class); }

    public function scopeAtOrBelowMinimum($query)
    {
        return $query->whereColumn('quantite_stock', '<=', 'stock_minimum');
    }

    public function stockState()
    {
        if ((float) $this->quantite_stock <= 0) {
            return 'epuise';
        }
        if ((float) $this->quantite_stock < (float) $this->stock_minimum) {
            return 'faible';
        }
        if ((float) $this->quantite_stock === (float) $this->stock_minimum) {
            return 'au_seuil';
        }
        return 'suffisant';
    }

    public function isAtOrBelowMinimum()
    {
        return in_array($this->stockState(), ['epuise', 'faible', 'au_seuil'], true);
    }

    public function isExhausted()
    {
        return $this->stockState() === 'epuise';
    }
}
