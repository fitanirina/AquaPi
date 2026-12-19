<?php

namespace App\Http\Requests\Web;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ActiviteRequest extends FormRequest
{
    public function authorize()
    {
        return $this->user()
            && $this->user()->exploitation_id !== null
            && in_array($this->user()->role, ['admin', 'responsable', 'technicien'], true);
    }

    public function rules()
    {
        $exploitationId = $this->user()->exploitation_id;

        return [
            'type_activite' => ['required', Rule::in(['pesee', 'mortalite', 'nettoyage', 'traitement', 'entretien', 'changement_eau', 'autre'])],
            'bassin_id' => ['required', 'integer', Rule::exists('bassins', 'id')->where('exploitation_id', $exploitationId)],
            'campagne_id' => ['nullable', 'integer', Rule::exists('campagnes', 'id')],
            'lot_poisson_id' => ['nullable', 'integer', Rule::exists('lots_poissons', 'id')],
            'date_activite' => ['required', 'date'],
            'nombre_morts' => ['required_if:type_activite,mortalite', 'nullable', 'integer', 'min:1'],
            'nombre_poissons_mesures' => ['required_if:type_activite,pesee', 'nullable', 'integer', 'min:1'],
            'poids_moyen_g' => ['required_if:type_activite,pesee', 'nullable', 'numeric', 'gt:0', 'max:99999999.99'],
            'taille_moyenne_cm' => ['nullable', 'numeric', 'gt:0', 'max:99999999.99'],
            'description' => ['nullable', 'string', 'max:5000'],
        ];
    }
}
