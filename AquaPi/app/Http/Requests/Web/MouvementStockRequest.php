<?php

namespace App\Http\Requests\Web;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MouvementStockRequest extends FormRequest
{
    public function authorize()
    {
        $user = $this->user();
        if (! $user || ! $user->exploitation_id || ! in_array($user->role, ['admin', 'responsable', 'technicien'], true)) {
            return false;
        }

        return ! in_array($this->input('type_mouvement'), ['entree', 'ajustement'], true)
            || in_array($user->role, ['admin', 'responsable'], true);
    }

    public function rules()
    {
        return [
            'intrant_id' => ['required', 'integer', Rule::exists('intrants', 'id')],
            'type_mouvement' => ['required', Rule::in(['entree', 'sortie', 'ajustement'])],
            'quantite' => ['required', 'numeric', 'min:0', 'max:999999999.999'],
            'campagne_id' => ['nullable', 'integer', Rule::exists('campagnes', 'id')],
            'fournisseur_id' => ['nullable', 'integer', Rule::exists('fournisseurs', 'id')],
            'motif' => ['nullable', 'string', 'max:255'],
            'reference' => ['nullable', 'string', 'max:100'],
        ];
    }
}
