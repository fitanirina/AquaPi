<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use App\Models\Concerns\FlushesDashboardCache;
use Illuminate\Database\Eloquent\Model;

class OperationFinanciere extends Model
{
    use FlushesDashboardCache;
    use HasFactory;

    protected $table = 'operations_financieres';
    protected $fillable = ['exploitation_id', 'campagne_id', 'utilisateur_id', 'paiement_id', 'facture_id', 'type_operation', 'categorie', 'libelle', 'montant', 'date_operation', 'reference', 'observations'];
    protected $casts = ['montant' => 'decimal:2', 'date_operation' => 'date'];

    public function exploitation() { return $this->belongsTo(Exploitation::class); }
    public function campagne() { return $this->belongsTo(Campagne::class); }
    public function utilisateur() { return $this->belongsTo(User::class, 'utilisateur_id'); }
    public function paiement() { return $this->belongsTo(Paiement::class); }
    public function facture() { return $this->belongsTo(Facture::class); }
}
