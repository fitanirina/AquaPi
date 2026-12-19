<?php

namespace App\Http\Requests\Web;

use App\Models\Recolte;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RecolteRequest extends FormRequest
{
    public function authorize()
    {
        return $this->user()
            && $this->user()->exploitation_id !== null
            && in_array($this->user()->role, ['admin', 'responsable'], true);
    }

    public function rules()
    {
        return [
            'lot_poisson_id' => ['required', 'integer', Rule::exists('lots_poissons', 'id')],
            'date_recolte' => ['required', 'date'],
            'nombre_poissons' => ['required', 'integer', 'min:1'],
            'poids_total_kg' => ['required', 'numeric', 'gt:0', 'max:999999999.999'],
            'prix_total' => ['nullable', 'numeric', 'min:0', 'max:999999999999.99'],
            'observations' => ['nullable', 'string', 'max:5000'],
        ];
    }
}
