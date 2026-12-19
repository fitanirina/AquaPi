<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SeuilQualite extends Model
{
    use HasFactory;

    protected $table = 'seuils_qualite';
    protected $fillable = ['exploitation_id', 'espece_id', 'temperature_min', 'temperature_max', 'ph_min', 'ph_max', 'oxygene_min', 'transparence_min_cm', 'transparence_max_cm'];
    protected $casts = [
        'temperature_min' => 'decimal:2', 'temperature_max' => 'decimal:2', 'ph_min' => 'decimal:2',
        'ph_max' => 'decimal:2', 'oxygene_min' => 'decimal:2', 'transparence_min_cm' => 'decimal:2',
        'transparence_max_cm' => 'decimal:2',
    ];

    public function exploitation() { return $this->belongsTo(Exploitation::class); }
    public function espece() { return $this->belongsTo(Espece::class); }
}
