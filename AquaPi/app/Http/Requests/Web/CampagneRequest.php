<?php

namespace App\Http\Requests\Web;

use App\Models\Campagne;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CampagneRequest extends FormRequest
{
    public function authorize()
    {
        $user = $this->user();
        $campagne = $this->route('campagne');

        return $user && ($campagne ? $user->can('update', $campagne) : $user->can('create', Campagne::class));
    }

    public function rules()
    {
        $exploitationId = $this->user()->exploitation_id;

        return [
            'bassin_id' => [
                'required', 'integer',
                Rule::exists('bassins', 'id')->where(function ($query) use ($exploitationId) {
                    return $query->where('exploitation_id', $exploitationId);
                }),
            ],
            'espece_id' => ['required', 'integer', Rule::exists('especes', 'id')->where('actif', true)],
            'nom' => ['required', 'string', 'max:120'],
            'date_debut' => ['required', 'date'],
            'date_fin_prevue' => ['nullable', 'date', 'after_or_equal:date_debut'],
            'date_fin_reelle' => ['nullable', 'date', 'after_or_equal:date_debut'],
            'statut' => ['required', Rule::in(['prevue', 'en_cours', 'terminee', 'annulee'])],
            'objectif_production_kg' => ['nullable', 'numeric', 'min:0', 'max:9999999999.99'],
            'observations' => ['nullable', 'string', 'max:5000'],
        ];
    }
}
