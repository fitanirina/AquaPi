<?php

namespace App\Http\Requests\Web;

use App\Models\LotPoisson;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class LotPoissonRequest extends FormRequest
{
    public function authorize()
    {
        return $this->user() && $this->user()->can('create', LotPoisson::class);
    }

    public function rules()
    {
        return [
            'campagne_id' => [
                'required', 'integer',
                Rule::exists('campagnes', 'id'),
                Rule::unique('lots_poissons', 'campagne_id'),
            ],
            'date_empoissonnement' => ['required', 'date'],
            'quantite_initiale' => ['required', 'integer', 'min:1', 'max:2147483647'],
            'poids_moyen_initial_g' => ['nullable', 'numeric', 'gt:0', 'max:99999999.99'],
            'observations' => ['nullable', 'string', 'max:5000'],
        ];
    }
}
