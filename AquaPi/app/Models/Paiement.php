<?php

namespace App\Models;

use App\Models\Concerns\FlushesDashboardCache;
use Illuminate\Database\Eloquent\Model;

class Paiement extends Model
{
    use FlushesDashboardCache;

    protected $table = 'paiements';
    protected $fillable = ['utilisateur_id', 'idempotency_key', 'montant_mga', 'mode', 'reference', 'date_paiement', 'notes'];
    protected $dates = ['date_paiement'];
    public function facture() { return $this->belongsTo(Facture::class); }
    public function operationFinanciere() { return $this->hasOne(OperationFinanciere::class); }
}
